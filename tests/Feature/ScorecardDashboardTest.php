<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ScorecardDashboardTest extends TestCase
{
    public function test_el_inicio_del_superadmin_muestra_los_valores_por_fase_en_una_tabla_accesible(): void
    {
        $manager = $this->gerente();

        foreach (Phase::cases() as $index => $phase) {
            Project::factory()->managedBy($manager)->create([
                'code' => sprintf('CMI-T012-%02d', $index + 1),
                'name' => 'Proyecto de '.$phase->label(),
                'current_phase' => $phase->value,
            ]);
        }

        $response = $this->actingAs($this->superadmin())->get('/')->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $tables = $xpath->query('//table[.//th[@scope="col" and normalize-space(.)="Fase"] and .//th[@scope="col" and normalize-space(.)="Proyectos"]]');

        $this->assertNotFalse($tables);
        $this->assertCount(1, $tables);

        $distributionSections = $xpath->query('//*[@data-phase-distribution]');
        $this->assertNotFalse($distributionSections);
        $this->assertCount(1, $distributionSections);
        $distributionSection = $distributionSections->item(0);
        $this->assertNotNull($distributionSection);

        $expectedDistribution = array_map(
            static fn (Phase $phase): array => [
                'phase' => $phase->value,
                'label' => $phase->label(),
                'count' => 1,
            ],
            Phase::cases(),
        );
        $this->assertSame(
            $expectedDistribution,
            json_decode($distributionSection->getAttribute('data-phase-distribution'), true, 512, JSON_THROW_ON_ERROR),
        );

        $hiddenChart = $xpath->query('.//canvas[@data-phase-chart and @hidden]', $distributionSection);
        $this->assertNotFalse($hiddenChart);
        $this->assertCount(1, $hiddenChart, 'Sin JavaScript, el canvas permanece oculto y la tabla HTML está disponible.');

        $table = $tables->item(0);
        $this->assertNotNull($table);
        foreach (Phase::cases() as $phase) {
            $matchingRows = $xpath->query(
                './/tbody/tr[td[1][normalize-space(.)="'.$phase->label().'"] and td[2][normalize-space(.)="1"]]',
                $table,
            );

            $this->assertNotFalse($matchingRows);
            $this->assertCount(1, $matchingRows, 'La tabla debe mostrar el conteo esperado para '.$phase->label());
        }
    }

    public function test_el_inicio_del_gerente_muestra_sus_proyectos_y_omite_los_ajenos(): void
    {
        $gerente = $this->gerente();
        $otroGerente = $this->gerente();
        $proyectoPropio = Project::factory()->managedBy($gerente)->create([
            'code' => 'CMI-OWN-001',
            'name' => 'Proyecto asignado visible',
        ]);
        $proyectoAjeno = Project::factory()->managedBy($otroGerente)->create([
            'code' => 'CMI-OTHER-001',
            'name' => 'Proyecto de otro gerente',
        ]);

        $response = $this->actingAs($gerente)
            ->get('/')
            ->assertOk()
            ->assertSee('Proyecto asignado visible')
            ->assertDontSee('Proyecto de otro gerente')
            ->assertDontSee('/proyectos/'.$proyectoAjeno->getKey());

        $this->assertProjectCmiLink($response->getContent(), $proyectoPropio);
        $this->assertProjectCmiLinkAbsent($response->getContent(), $proyectoAjeno);
    }

    public function test_el_inicio_del_superadmin_muestra_los_agregados_del_portafolio(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00', 'America/Guayaquil'));

        $ana = $this->gerente();
        $ana->name = 'Ana Gerente';
        $ana->save();
        $luis = $this->gerente();
        $luis->name = 'Luis Gerente';
        $luis->save();

        Project::factory()->managedBy($ana)->create([
            'code' => 'CMI-001',
            'name' => 'Proyecto Inicio Activo',
            'current_phase' => Phase::Inicio->value,
        ]);
        $proyectoSuspendido = Project::factory()->managedBy($ana)->create([
            'code' => 'CMI-002',
            'name' => 'Proyecto Ejecución Suspendido',
            'status' => ProjectStatus::Suspendido->value,
            'current_phase' => Phase::Ejecucion->value,
        ]);
        $proyectoVencido = Project::factory()->managedBy($ana)->create([
            'code' => 'CMI-003',
            'name' => 'Proyecto Cierre Vencido',
            'status' => ProjectStatus::Cerrado->value,
            'current_phase' => Phase::Cierre->value,
            'end_date' => '2026-12-06',
        ]);
        Project::factory()->managedBy($luis)->create([
            'code' => 'CMI-004',
            'name' => 'Proyecto Planificación Activo',
            'current_phase' => Phase::Planificacion->value,
        ]);
        $proyectoPendiente = Project::factory()->managedBy($luis)->create([
            'code' => 'CMI-005',
            'name' => 'Proyecto Seguimiento Pendiente',
            'current_phase' => Phase::SeguimientoControl->value,
            'transitions' => [[
                'id' => 'transition-pending-005',
                'from' => Phase::SeguimientoControl->value,
                'to' => Phase::Cierre->value,
                'status' => 'pendiente',
                'requested_by' => (string) $luis->getKey(),
                'requested_by_name' => $luis->name,
                'requested_at' => now()->toIso8601String(),
                'request_comment' => null,
                'decided_by' => null,
                'decided_by_name' => null,
                'decided_at' => null,
                'decision_comment' => null,
            ]],
        ]);

        $response = $this->actingAs($this->superadmin())
            ->get('/')
            ->assertOk()
            ->assertSee('Proyectos por estado')
            ->assertSee('Proyectos por fase')
            ->assertSee('Proyectos por gerente')
            ->assertSee('CMI del portafolio · señales disponibles por proyecto')
            ->assertSee('Proyectos con alertas')
            ->assertSee('Aprobaciones pendientes')
            ->assertSeeInOrder(['Activo', '3', 'Suspendido', '1', 'Cerrado', '1'])
            ->assertSeeInOrder([
                'Inicio', '1',
                'Planificación', '1',
                'Ejecución', '1',
                'Seguimiento y control', '1',
                'Cierre', '1',
            ])
            ->assertSeeInOrder(['Ana Gerente', '3', 'Luis Gerente', '2'])
            ->assertSee('CMI-002')
            ->assertSee('CMI-003')
            ->assertSee('CMI-005');

        $this->assertProjectCmiLink($response->getContent(), $proyectoSuspendido);
        $this->assertProjectCmiLink($response->getContent(), $proyectoVencido);
        $this->assertProjectCmiLink($response->getContent(), $proyectoPendiente);
    }

    private function assertProjectCmiLink(string $html, Project $project): void
    {
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $links = $xpath->query('//a[contains(normalize-space(.), "'.$project->code.'")]');

        $this->assertNotFalse($links);
        $expectedPath = '/proyectos/'.$project->getKey().'/cmi';
        $matchingLinks = array_filter(iterator_to_array($links), static fn (\DOMElement $link): bool => parse_url($link->getAttribute('href'), PHP_URL_PATH) === $expectedPath
        );

        $this->assertCount(1, $matchingLinks, 'El código visible debe enlazar al CMI del mismo proyecto.');
    }

    private function assertProjectCmiLinkAbsent(string $html, Project $project): void
    {
        $document = new \DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $links = $xpath->query('//a[@href]');

        $this->assertNotFalse($links);
        $expectedPath = '/proyectos/'.$project->getKey().'/cmi';
        $matchingLinks = array_filter(iterator_to_array($links), static fn (\DOMElement $link): bool => parse_url($link->getAttribute('href'), PHP_URL_PATH) === $expectedPath
        );

        $this->assertCount(0, $matchingLinks, 'El resumen no debe enlazar el CMI de un proyecto ajeno.');
    }
}
