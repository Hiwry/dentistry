<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AnamneseController;
use App\Http\Controllers\Api\AutomacaoController;
use App\Http\Controllers\Api\ConsultaController;
use App\Http\Controllers\Api\DisponibilidadeController;
use App\Http\Controllers\Api\OrcamentoController;
use App\Http\Controllers\Api\PacienteController;
use App\Http\Controllers\Api\ProntuarioController;
use App\Http\Controllers\Api\TransacaoController;
use App\Http\Controllers\Api\WhatsAppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Extensão Chrome WhatsApp
|--------------------------------------------------------------------------
*/

// Rotas públicas (login)
Route::post('/login', [AuthController::class, 'login']);

// Webhook Evolution API (sem autenticação)
Route::post('/whatsapp/webhook', [WhatsAppController::class, 'webhook']);

// Links públicos também disponíveis sob o prefixo /api para clientes externos.
Route::post('/anamnese/{token}', [AnamneseController::class, 'preencher']);
Route::post('/orcamento/{token}/aceitar', [OrcamentoController::class, 'aceitar']);
Route::get('/orcamento/{token}/financiamento', [OrcamentoController::class, 'simularFinanciamento']);
Route::post('/orcamento/{token}/financiamento', [OrcamentoController::class, 'contratarFinanciamento']);

// Rotas protegidas (requerem autenticação Sanctum)
Route::middleware('auth:sanctum')->group(function () {
    // Autenticação
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Pacientes
    Route::get('/pacientes', [PacienteController::class, 'index']);
    Route::post('/pacientes/buscar-telefone', [PacienteController::class, 'buscarPorTelefone']);
    Route::post('/pacientes/buscar-whatsapp', [PacienteController::class, 'buscarPorWhatsApp']);
    Route::get('/pacientes/{id}', [PacienteController::class, 'show']);
    Route::post('/pacientes', [PacienteController::class, 'store']);
    Route::put('/pacientes/{id}', [PacienteController::class, 'update']);
    Route::delete('/pacientes/{id}', [PacienteController::class, 'destroy']);

    // WhatsApp
    Route::post('/whatsapp/send', [WhatsAppController::class, 'sendMessage']);
    Route::post('/whatsapp/send-reminder', [WhatsAppController::class, 'sendAppointmentReminder']);
    Route::get('/whatsapp/status', [WhatsAppController::class, 'status']);

    // Agenda
    Route::get('/dentistas', [ConsultaController::class, 'dentistas']);
    Route::get('/consultas', [ConsultaController::class, 'index']);
    Route::post('/consultas', [ConsultaController::class, 'store']);
    Route::get('/consultas/{id}', [ConsultaController::class, 'show']);
    Route::put('/consultas/{id}', [ConsultaController::class, 'update']);
    Route::delete('/consultas/{id}', [ConsultaController::class, 'destroy']);
    Route::get('/disponibilidade/{dentista}/{data}', [DisponibilidadeController::class, 'slots']);

    // Prontuário e anamnese
    Route::get('/prontuarios/paciente/{paciente_id}', [ProntuarioController::class, 'index']);
    Route::post('/prontuarios/paciente/{paciente_id}/sugestoes-ia', [ProntuarioController::class, 'sugestoesIa']);
    Route::post('/prontuarios', [ProntuarioController::class, 'store']);
    Route::get('/prontuarios/{id}', [ProntuarioController::class, 'show']);
    Route::put('/prontuarios/{id}', [ProntuarioController::class, 'update']);
    Route::post('/prontuarios/{id}/imagens', [ProntuarioController::class, 'uploadImagem']);
    Route::delete('/prontuarios/{id}', [ProntuarioController::class, 'destroy']);
    Route::post('/anamneses', [AnamneseController::class, 'store']);
    Route::get('/anamneses/paciente/{paciente_id}', [AnamneseController::class, 'show']);
    Route::put('/anamneses/{id}', [AnamneseController::class, 'update']);

    // Financeiro
    Route::get('/transacoes/resumo', [TransacaoController::class, 'resumo']);
    Route::get('/transacoes', [TransacaoController::class, 'index']);
    Route::post('/transacoes', [TransacaoController::class, 'store']);
    Route::put('/transacoes/{id}', [TransacaoController::class, 'update']);
    Route::delete('/transacoes/{id}', [TransacaoController::class, 'destroy']);
    Route::post('/orcamentos', [OrcamentoController::class, 'store']);
    Route::get('/orcamentos/{id}', [OrcamentoController::class, 'show']);
    Route::delete('/orcamentos/{id}', [OrcamentoController::class, 'destroy']);

    // Automações WhatsApp
    Route::get('/automacoes/logs', [AutomacaoController::class, 'logs']);
    Route::get('/automacoes', [AutomacaoController::class, 'index']);
    Route::post('/automacoes', [AutomacaoController::class, 'store']);
    Route::put('/automacoes/{id}', [AutomacaoController::class, 'update']);
    Route::delete('/automacoes/{id}', [AutomacaoController::class, 'destroy']);
});
