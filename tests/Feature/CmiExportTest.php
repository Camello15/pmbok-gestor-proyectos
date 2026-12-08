<?php

namespace Tests\Feature;

use App\Models\EvmSnapshot;
use App\Models\Project;
use App\Services\CmiExportService;
use App\Services\EvmService;
use Tests\TestCase;
use ZipArchive;

class CmiExportTest extends TestCase
{
    public function test_exporta_el_cmi_de_proyecto_a_pdf_y_excel_con_datos_del_servicio(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create(['code' => 'CMI-EXPORT', 'name' => 'Proyecto Exportable']);
        $indicators = app(EvmService::class)->calculate(1000, 300, 250, 500);
        EvmSnapshot::create([
            'project_id' => (string) $project->getKey(), 'baseline_id' => 'baseline-export', 'baseline_version' => 1,
            'cutoff_date' => '2026-12-07', 'indicators' => $indicators,
            'inputs' => ['pv' => 300, 'ev' => 250, 'ac' => 500],
        ]);

        $data = app(CmiExportService::class)->projectRows($project);
        $this->assertContains(['Financiera', 'Cpi', '0.5', 'rojo'], $data['rows']);
        $this->assertContains(['Financiera', 'Vac', '-1000', ''], $data['rows']);
        $this->assertStringContainsString('0.5', view('cmi.export', $data)->render());

        $pdf = $this->actingAs($manager)->get(route('projects.cmi.export', [$project, 'format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertDownload('cmi-CMI-EXPORT.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());

        $xlsx = $this->actingAs($manager)->get(route('projects.cmi.export', [$project, 'format' => 'xlsx']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('cmi-CMI-EXPORT.xlsx');
        $bytes = $xlsx->streamedContent();
        $this->assertStringStartsWith("PK\x03\x04", $bytes);
        $tempPath = tempnam(sys_get_temp_dir(), 'cmi-test-');
        file_put_contents($tempPath, $bytes);
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($tempPath));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $sharedStrings = $archive->getFromName('xl/sharedStrings.xml') ?: '';
        $archive->close();
        unlink($tempPath);
        $this->assertIsString($sheet);
        $spreadsheetContent = $sheet.$sharedStrings;
        $this->assertStringContainsString('0.5', $spreadsheetContent);
        $this->assertStringContainsString('CMI-EXPORT', $spreadsheetContent);
    }

    public function test_exportacion_del_portafolio_es_solo_superadmin_y_aisla_el_acceso(): void
    {
        $manager = $this->gerente();
        Project::factory()->managedBy($manager)->create(['code' => 'CMI-PUBLIC', 'name' => 'Proyecto visible']);
        Project::factory()->managedBy($this->gerente())->create(['code' => 'CMI-PRIVATE', 'name' => 'Proyecto privado']);

        $this->actingAs($manager)->get(route('cmi.portfolio.export', 'xlsx'))->assertForbidden();
        $admin = $this->superadmin();
        $portfolioData = app(CmiExportService::class)->portfolioRows($admin);
        $portfolioHtml = view('cmi.export', $portfolioData)->render();
        $this->assertStringContainsString('CMI-PUBLIC', $portfolioHtml);
        $this->assertStringContainsString('CMI-PRIVATE', $portfolioHtml);
        $this->assertStringContainsString('Disponibilidad de indicadores', $portfolioHtml);
        $pdf = $this->actingAs($admin)->get(route('cmi.portfolio.export', 'pdf'))
            ->assertOk()
            ->assertDownload('cmi-portafolio.pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $xlsx = $this->actingAs($admin)->get(route('cmi.portfolio.export', 'xlsx'))
            ->assertOk()
            ->assertDownload('cmi-portafolio.xlsx');
        $tempPath = tempnam(sys_get_temp_dir(), 'cmi-portfolio-test-');
        file_put_contents($tempPath, $xlsx->streamedContent());
        $archive = new ZipArchive;
        $this->assertTrue($archive->open($tempPath));
        $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
        $sharedStrings = $archive->getFromName('xl/sharedStrings.xml') ?: '';
        $archive->close();
        unlink($tempPath);
        $this->assertIsString($sheet);
        $this->assertStringContainsString('CMI-PUBLIC', $sheet.$sharedStrings);
        $this->assertStringContainsString('CMI-PRIVATE', $sheet.$sharedStrings);
        $this->assertStringContainsString('Disponibilidad de indicadores', $sheet.$sharedStrings);

        $this->actingAs($manager)->get(route('projects.cmi.export', [Project::where('code', 'CMI-PRIVATE')->firstOrFail(), 'format' => 'pdf']))
            ->assertForbidden();
    }
}
