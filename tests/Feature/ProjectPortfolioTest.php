<?php

namespace Tests\Feature;

use App\Enums\Phase;
use App\Models\Project;
use Tests\TestCase;

/**
 * Criterio de aceptación §8.1: un gerente no puede ver ni modificar proyectos ajenos.
 */
class ProjectPortfolioTest extends TestCase
{
    public function test_el_gerente_solo_ve_sus_proyectos(): void
    {
        $ana = $this->gerente();
        $luis = $this->gerente();
        Project::factory()->managedBy($ana)->create(['code' => 'ANA-1', 'name' => 'Proyecto de Ana']);
        Project::factory()->managedBy($luis)->create(['code' => 'LUIS-1', 'name' => 'Proyecto de Luis']);

        $this->actingAs($ana)->get('/proyectos')
            ->assertOk()
            ->assertSee('Proyecto de Ana')
            ->assertDontSee('Proyecto de Luis');
    }

    public function test_el_gerente_recibe_403_en_un_proyecto_ajeno(): void
    {
        $ajeno = Project::factory()->create();
        $this->actingAs($this->gerente());

        $this->get("/proyectos/{$ajeno->id}")->assertForbidden();
        $this->get("/proyectos/{$ajeno->id}/editar")->assertForbidden();
        $this->put("/proyectos/{$ajeno->id}", ['name' => 'Hackeado'])->assertForbidden();
        $this->patch("/proyectos/{$ajeno->id}/entregables/acta_constitucion", ['completed' => 1])->assertForbidden();
        $this->post("/proyectos/{$ajeno->id}/paso-de-fase")->assertForbidden();

        $this->assertNotSame('Hackeado', $ajeno->fresh()->name);
    }

    public function test_el_superadmin_ve_todo_el_portafolio_y_filtra(): void
    {
        Project::factory()->create(['name' => 'Uno en inicio']);
        Project::factory()->create(['name' => 'Otro en ejecución', 'current_phase' => Phase::Ejecucion->value]);

        $this->actingAs($this->superadmin());

        $this->get('/proyectos')->assertOk()->assertSee('Uno en inicio')->assertSee('Otro en ejecución');
        $this->get('/proyectos?phase=ejecucion')->assertOk()->assertSee('Otro en ejecución')->assertDontSee('Uno en inicio');
    }

    public function test_solo_el_superadmin_crea_proyectos(): void
    {
        $manager = $this->gerente();

        $this->actingAs($manager)->get('/proyectos/crear')->assertForbidden();

        $this->actingAs($this->superadmin())
            ->post('/proyectos', [
                'code' => 'pry-777', 'name' => 'Nuevo portal', 'manager_id' => (string) $manager->id, 'budget' => 5000,
            ])
            ->assertRedirect();

        $project = Project::where('code', 'PRY-777')->first();
        $this->assertNotNull($project);
        $this->assertSame((string) $manager->id, $project->manager_id);
    }

    public function test_validacion_del_alta(): void
    {
        $this->actingAs($this->superadmin())
            ->post('/proyectos', ['code' => 'mal código', 'name' => '', 'budget' => -1, 'manager_id' => ''])
            ->assertSessionHasErrors(['code', 'name', 'budget', 'manager_id']);
    }

    public function test_el_superadmin_reasigna_el_gerente(): void
    {
        $project = Project::factory()->create();
        $nuevo = $this->gerente();

        $this->actingAs($this->superadmin())
            ->put("/proyectos/{$project->id}", [
                'code' => $project->code, 'name' => $project->name, 'manager_id' => (string) $nuevo->id,
                'budget' => $project->budget, 'status' => 'activo',
            ])
            ->assertRedirect("/proyectos/{$project->id}");

        $this->assertSame((string) $nuevo->id, $project->fresh()->manager_id);
    }

    public function test_la_ficha_muestra_la_fase_y_lo_que_falta(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();

        $this->actingAs($manager)->get("/proyectos/{$project->id}")
            ->assertOk()
            ->assertSee('Fase actual')
            ->assertSee('Falta para avanzar')
            ->assertSee('Acta de constitución');
    }
}
