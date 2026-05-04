<?php

namespace Tests\Feature;

use App\Models\Paciente;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WhatsAppExtensionContactResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_extension_search_resolves_saved_whatsapp_contact_with_evolution_api(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Evolution',
            'slug' => 'clinica-evolution',
            'evolution_api_url' => 'https://evolution.test',
            'evolution_api_key' => 'tenant-key',
            'evolution_instance' => 'clinica-main',
        ]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);
        $paciente = Paciente::create([
            'tenant_id' => $tenant->id,
            'nome' => 'Fabricom Camiseteria',
            'celular' => '(21) 98659-8343',
            'preferencia_lembrete' => 'whatsapp',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), '/chat/findContacts/clinica-main')) {
                return Http::response([
                    [
                        'remoteJid' => '5521986598343@s.whatsapp.net',
                        'pushName' => 'fabricom camiseteria',
                        'profilePictureUrl' => 'https://img.test/fabricom.jpg',
                        'isGroup' => false,
                    ],
                ]);
            }

            return Http::response([], 404);
        });

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/pacientes/buscar-whatsapp', [
            'nome' => 'fabricom camiseteria',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('encontrado', true)
            ->assertJsonPath('paciente.id', $paciente->id)
            ->assertJsonPath('contato.telefone', '5521986598343')
            ->assertJsonPath('contato.foto', 'https://img.test/fabricom.jpg');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/chat/findContacts/clinica-main')
                && ($request->header('apikey')[0] ?? null) === 'tenant-key';
        });
    }

    public function test_extension_search_reports_unresolved_contact_when_evolution_api_is_not_configured(): void
    {
        $tenant = Tenant::create([
            'nome' => 'Clínica Sem Evolution',
            'slug' => 'clinica-sem-evolution',
        ]);
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        Http::fake();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/pacientes/buscar-whatsapp', [
            'nome' => 'Contato Salvo',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', false)
            ->assertJsonPath('encontrado', false)
            ->assertJsonPath('message', 'Evolution API não configurada para esta clínica.');

        Http::assertNothingSent();
    }
}
