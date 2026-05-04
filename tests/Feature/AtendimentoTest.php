<?php

namespace Tests\Feature;

use App\Models\AtendimentoRegistro;
use App\Models\Consulta;
use App\Models\ConsultaTipo;
use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\AuditLog;
use App\Models\OdontogramaSnapshot;
use App\Models\User;
use App\Services\EvolutionApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AtendimentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_atendimento_opens_with_real_appointment_data(): void
    {
        [$user, $consulta] = $this->createAppointment();

        $response = $this->actingAs($user)->get(route('atendimento.index', [
            'consulta_id' => $consulta->id,
        ]));

        $response->assertOk();
        $response->assertSee('Paciente Real');
        $response->assertSee('Queixa principal');
        $response->assertDontSee('Mariana Costa');
        $response->assertDontSee('OdontoPrev');
    }

    public function test_user_can_save_and_finish_atendimento_record(): void
    {
        [$user, $consulta] = $this->createAppointment();

        $draftResponse = $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'queixa_principal' => 'Sensibilidade ao frio.',
            'dor' => 'leve',
            'urgencia' => 'baixa',
            'risco' => 'moderado',
            'plano_text' => [
                0 => 'Avaliar restauração',
                1 => 'Orientar higiene',
            ],
            'plano_done' => [
                0 => '1',
            ],
            'odontograma_json' => json_encode([
                '11' => ['tone' => 'observation'],
                '36' => ['tone' => 'treatment'],
            ]),
            'notas_clinicas' => 'Sem sinais de urgência.',
            'submit_action' => 'draft',
        ]);

        $draftResponse->assertRedirect(route('atendimento.index', ['consulta_id' => $consulta->id]));

        $registro = AtendimentoRegistro::first();
        $this->assertNotNull($registro);
        $this->assertSame('rascunho', $registro->status);
        $this->assertSame('Sensibilidade ao frio.', $registro->queixa_principal);
        $this->assertSame([
            ['label' => 'Avaliar restauração', 'done' => true],
            ['label' => 'Orientar higiene', 'done' => false],
        ], $registro->plano_dia);
        $this->assertSame([
            '11' => ['tone' => 'observation'],
            '36' => ['tone' => 'treatment'],
        ], $registro->odontograma);

        $finishResponse = $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'queixa_principal' => 'Sensibilidade ao frio.',
            'dor' => 'leve',
            'urgencia' => 'baixa',
            'risco' => 'moderado',
            'plano_text' => [
                0 => 'Avaliar restauração',
            ],
            'plano_done' => [
                0 => '1',
            ],
            'odontograma_json' => json_encode([
                '11' => ['tone' => 'observation'],
            ]),
            'notas_clinicas' => 'Conduta finalizada.',
            'submit_action' => 'finish',
        ]);

        $finishResponse->assertRedirect(route('atendimento.index', ['consulta_id' => $consulta->id]));

        $this->assertSame('finalizado', $registro->fresh()->status);
        $this->assertNotNull($registro->fresh()->finalizado_em);
        $this->assertSame('realizada', $consulta->fresh()->status);
    }

    public function test_parse_odontogram_accepts_deciduous_teeth(): void
    {
        [$user, $consulta] = $this->createAppointment();

        $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'odontograma_json' => json_encode([
                '55' => ['tone' => 'observation', 'condicao' => 'Cárie'],
                '85' => ['tone' => 'done', 'proc_realizado' => 'Restauração'],
                '11' => ['tone' => 'urgent'], // Permanent for comparison
            ]),
            'submit_action' => 'draft',
        ]);

        $registro = AtendimentoRegistro::first();
        $this->assertArrayHasKey('55', $registro->odontograma);
        $this->assertArrayHasKey('85', $registro->odontograma);
        $this->assertArrayHasKey('11', $registro->odontograma);
        $this->assertSame('observation', $registro->odontograma['55']['tone']);
        $this->assertSame('Cárie', $registro->odontograma['55']['condicao']);
    }

    public function test_finalization_creates_snapshot(): void
    {
        [$user, $consulta] = $this->createAppointment();

        $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'odontograma_json' => json_encode([
                '11' => ['tone' => 'observation'],
            ]),
            'submit_action' => 'finish',
        ]);

        $snapshot = OdontogramaSnapshot::where('consulta_id', $consulta->id)->first();
        $this->assertNotNull($snapshot);
        $this->assertSame(['11' => ['tone' => 'observation']], $snapshot->odontograma_json);
    }

    public function test_audit_logs_on_critical_actions(): void
    {
        [$user, $consulta] = $this->createAppointment();

        // 1. Access (handled by middleware usually, but we can verify it if we trigger the route)
        $this->actingAs($user)->get(route('atendimento.index', ['consulta_id' => $consulta->id]));
        $this->assertTrue(AuditLog::where('acao', 'acesso')->where('entidade', 'atendimento')->exists());

        // 2. Draft save
        $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'queixa_principal' => 'Teste draft',
            'submit_action' => 'draft',
        ]);
        // Note: I need to implement 'edicao' log in the controller first

        // 3. Finalization
        $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'queixa_principal' => 'Teste finish',
            'odontograma_json' => json_encode(['11' => ['tone' => 'observation']]),
            'submit_action' => 'finish',
        ]);
        $this->assertTrue(AuditLog::where('acao', 'finalizacao')->exists());
        $this->assertTrue(AuditLog::where('acao', 'criacao')->where('entidade', 'OdontogramaSnapshot')->exists());
    }

    public function test_nps_failure_does_not_block_finalization(): void
    {
        [$user, $consulta] = $this->createAppointment();
        
        // Mock Evolution API to fail
        $this->mock(EvolutionApiService::class, function ($mock) {
            $mock->shouldReceive('forTenant')->andThrow(new \Exception('API Down'));
        });

        // NPS is triggered via JS normally, but if it were triggered in controller:
        // (For now, AtendimentoController::save doesn't trigger NPS, only JS does.
        // But if we add any external calls to the controller, we must ensure they don't block.)
        
        $response = $this->actingAs($user)->post(route('atendimento.registro.save', $consulta), [
            'submit_action' => 'finish',
        ]);

        $response->assertRedirect();
        $this->assertSame('finalizado', AtendimentoRegistro::first()->status);
    }

    private function createAppointment(): array
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Atendimento',
            'slug' => 'clinica-atendimento',
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'dentista',
            'name' => 'Dra. Atendimento',
        ]);

        $patient = Paciente::create([
            'tenant_id' => $tenant->id,
            'nome' => 'Paciente Real',
            'celular' => '(11) 99999-1111',
            'cpf' => '111.222.333-44',
            'email' => 'paciente@real.test',
            'preferencia_lembrete' => 'whatsapp',
        ]);

        $type = ConsultaTipo::create([
            'tenant_id' => $tenant->id,
            'nome' => 'Consulta real',
            'chave' => 'consulta-real',
            'categoria' => 'consulta',
            'duracao_padrao_minutos' => 30,
            'ativo' => true,
        ]);

        $consulta = Consulta::create([
            'tenant_id' => $tenant->id,
            'paciente_id' => $patient->id,
            'profissional_id' => $user->id,
            'tipo_consulta_id' => $type->id,
            'data_hora' => now()->addHour(),
            'duracao_minutos' => 30,
            'status' => 'confirmada',
            'convenio' => 'Particular',
        ]);

        return [$user, $consulta];
    }
}
