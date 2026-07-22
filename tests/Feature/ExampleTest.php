<?php

namespace Tests\Feature;

use App\Models\Plano;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_home_route_redirects_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_an_authenticated_user_can_open_the_dashboard(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Teste',
            'slug' => 'clinica-teste',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard');
        $response->assertSee('Resumo financeiro');
    }

    public function test_an_authenticated_user_can_open_the_patients_page(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Pacientes',
            'slug' => 'clinica-pacientes',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get(route('pacientes.index'));

        $response->assertOk();
        $response->assertSee('Base de pacientes');
        $response->assertSee('Segmentações rápidas');
    }

    public function test_an_authenticated_user_can_open_the_agenda_with_default_appointment_types(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Agenda',
            'slug' => 'clinica-agenda',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get(route('agenda.index'));

        $response->assertOk();
        $response->assertSee('Tipo de consulta/exame');
        $response->assertSee('Avaliação');
        $this->assertDatabaseHas('consulta_tipos', [
            'tenant_id' => $tenant->id,
            'chave' => 'avaliacao',
        ]);
    }

    public function test_admin_can_create_an_appointment_type(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Tipos',
            'slug' => 'clinica-tipos',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $settingsResponse = $this->actingAs($user)->get(route('configuracoes.index', ['tab' => 'procedimentos']));
        $settingsResponse->assertOk();
        $settingsResponse->assertSee('Tipos de Consultas e Exames');

        $response = $this->actingAs($user)->post(route('consulta-tipos.store'), [
            'nome' => 'Tomografia odontológica',
            'categoria' => 'exame',
            'duracao_padrao_minutos' => 40,
            'ativo' => 1,
        ]);

        $response->assertRedirect(route('configuracoes.index', ['tab' => 'procedimentos']));

        $this->assertDatabaseHas('consulta_tipos', [
            'tenant_id' => $tenant->id,
            'nome' => 'Tomografia odontológica',
            'categoria' => 'exame',
            'duracao_padrao_minutos' => 40,
            'ativo' => true,
        ]);
    }

    public function test_admin_can_create_a_patient_plan(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Planos',
            'slug' => 'clinica-planos',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->post(route('planos.store'), [
            'nome' => 'Plano Sorriso',
            'descricao' => 'Plano preventivo recorrente',
            'valor' => 99.90,
            'recorrencia' => 'mensal',
            'itens_inclusos' => "1 limpeza por semestre\nRetornos de acompanhamento",
            'ativo' => 1,
        ]);

        $response->assertRedirect(route('configuracoes.index', ['tab' => 'planos']));

        $plan = Plano::where('tenant_id', $tenant->id)->where('nome', 'Plano Sorriso')->first();

        $this->assertNotNull($plan);
        $this->assertSame(['1 limpeza por semestre', 'Retornos de acompanhamento'], $plan->itens_inclusos);
    }

    public function test_admin_can_assign_a_plan_to_a_patient(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Paciente Plano',
            'slug' => 'clinica-paciente-plano',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $plan = Plano::create([
            'tenant_id' => $tenant->id,
            'nome' => 'Preventivo Plus',
            'valor' => 129.90,
            'recorrencia' => 'mensal',
            'itens_inclusos' => ['Limpeza semestral'],
            'ativo' => true,
        ]);

        $response = $this->actingAs($user)->post(route('pacientes.store'), [
            'nome' => 'Paciente Com Plano',
            'celular' => '(11) 99999-1111',
            'preferencia_lembrete' => 'whatsapp',
            'modalidade_atendimento' => 'plano',
            'plano_id' => $plan->id,
            'plano_inicio' => '2026-04-01',
        ]);

        $response->assertRedirect(route('pacientes.index'));

        $this->assertDatabaseHas('pacientes', [
            'tenant_id' => $tenant->id,
            'nome' => 'Paciente Com Plano',
            'modalidade_atendimento' => 'plano',
            'plano_id' => $plan->id,
        ]);
    }

    public function test_can_search_patients(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Busca',
            'slug' => 'clinica-busca',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $patient = \App\Models\Paciente::create([
            'tenant_id' => $tenant->id,
            'nome' => 'Maria Silva',
            'celular' => '11999992222',
            'modalidade_atendimento' => 'avulso',
        ]);

        $response = $this->actingAs($user)->get(route('pacientes.search', ['q' => 'Maria']));

        $response->assertOk();
        $response->assertJsonFragment([
            'nome' => 'Maria Silva',
        ]);
    }
}

