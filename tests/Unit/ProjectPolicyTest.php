<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Policies\ProjectPolicy;
use Tests\TestCase;

/**
 * Matriz de permisos del principio II (aislamiento por proyecto).
 */
class ProjectPolicyTest extends TestCase
{
    private ProjectPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ProjectPolicy;
    }

    public function test_el_superadmin_ve_todo_pero_no_gestiona_el_contenido(): void
    {
        $admin = $this->superadmin();
        $project = Project::factory()->create();

        $this->assertTrue($this->policy->view($admin, $project));
        $this->assertTrue($this->policy->create($admin));
        $this->assertTrue($this->policy->update($admin, $project));
        $this->assertTrue($this->policy->decideAdvance($admin, $project));
        $this->assertFalse($this->policy->manage($admin, $project));
        $this->assertFalse($this->policy->requestAdvance($admin, $project));
    }

    public function test_el_gerente_asignado_gestiona_su_proyecto(): void
    {
        $manager = $this->gerente();
        $project = Project::factory()->managedBy($manager)->create();

        $this->assertTrue($this->policy->view($manager, $project));
        $this->assertTrue($this->policy->manage($manager, $project));
        $this->assertTrue($this->policy->requestAdvance($manager, $project));
        $this->assertFalse($this->policy->create($manager));
        $this->assertFalse($this->policy->update($manager, $project));
        $this->assertFalse($this->policy->decideAdvance($manager, $project));
    }

    public function test_un_gerente_no_accede_a_proyectos_ajenos(): void
    {
        $intruso = $this->gerente();
        $project = Project::factory()->create();

        $this->assertFalse($this->policy->view($intruso, $project));
        $this->assertFalse($this->policy->manage($intruso, $project));
        $this->assertFalse($this->policy->requestAdvance($intruso, $project));
    }

    public function test_un_proyecto_cerrado_es_de_solo_lectura(): void
    {
        $manager = $this->gerente();
        $admin = $this->superadmin();
        $project = Project::factory()->managedBy($manager)->closed()->create();

        $this->assertTrue($this->policy->view($manager, $project));
        $this->assertFalse($this->policy->manage($manager, $project));
        $this->assertFalse($this->policy->update($admin, $project));
        $this->assertFalse($this->policy->decideAdvance($admin, $project));
    }
}
