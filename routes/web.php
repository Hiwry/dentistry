<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AtendimentoController;
use App\Http\Controllers\Web\ConsultaTipoController;
use App\Http\Controllers\Web\PacienteController;
use App\Http\Controllers\Web\PlanoController;
use App\Http\Controllers\Web\EvolutionApiController;
use App\Models\Financiamento;
use App\Models\Orcamento;
use App\Models\Prontuario;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Redireciona a home para o login
Route::get('/', function () {
    return redirect()->route('login');
});

// Rotas de autenticação
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::post('/anamnese/{token}', [\App\Http\Controllers\Api\AnamneseController::class, 'preencher'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('anamnese.preencher');

Route::get('/orcamento/{token}', function (string $token) {
    $orcamento = Orcamento::with(['tenant', 'paciente', 'dentista'])
        ->where('token_aceite', $token)
        ->firstOrFail();

    return view('orcamento-publico', compact('orcamento'));
})->name('orcamento.publico');

Route::post('/orcamento/{token}/aceitar', [\App\Http\Controllers\Api\OrcamentoController::class, 'aceitar'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('orcamento.aceitar');

Route::get('/orcamento/{token}/financiamento', [\App\Http\Controllers\Api\OrcamentoController::class, 'simularFinanciamento'])
    ->name('orcamento.financiamento.simular');

Route::post('/orcamento/{token}/financiamento', [\App\Http\Controllers\Api\OrcamentoController::class, 'contratarFinanciamento'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('orcamento.financiamento.contratar');

Route::get('/financiamento/contratos/{contrato}', function (string $contrato) {
    $financiamento = Financiamento::with(['orcamento.paciente', 'orcamento.dentista', 'paciente', 'tenant'])
        ->where('contrato_id_parceiro', $contrato)
        ->firstOrFail();

    return view('financiamento-contrato', compact('financiamento'));
})->name('financiamento.contrato');

Route::post('/webhook/whatsapp', \App\Http\Controllers\Api\WhatsAppWebhookController::class)
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhook.whatsapp');

// Rotas protegidas
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Pacientes
    Route::get('/pacientes/search', [PacienteController::class, 'search'])->name('pacientes.search');
    Route::get('/pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
    Route::post('/pacientes', [PacienteController::class, 'store'])->name('pacientes.store');
    Route::get('/pacientes/{paciente}', [PacienteController::class, 'show'])->name('pacientes.show');
    Route::put('/pacientes/{paciente}', [PacienteController::class, 'update'])->name('pacientes.update');
    Route::delete('/pacientes/{paciente}', [PacienteController::class, 'destroy'])->name('pacientes.destroy');

    // Agenda
    Route::get('/agenda', [\App\Http\Controllers\Web\AgendaController::class, 'index'])->name('agenda.index');
    Route::post('/agenda', [\App\Http\Controllers\Web\AgendaController::class, 'store'])->name('agenda.store');
    Route::put('/agenda/{consulta}', [\App\Http\Controllers\Web\AgendaController::class, 'update'])->name('agenda.update');
    Route::delete('/agenda/{consulta}', [\App\Http\Controllers\Web\AgendaController::class, 'destroy'])->name('agenda.destroy');

    // Atendimento
    Route::get('/atendimento', [AtendimentoController::class, 'index'])->name('atendimento.index');
    Route::post('/atendimento/{consulta}/registro', [AtendimentoController::class, 'save'])->name('atendimento.registro.save');

    Route::get('/prontuarios/{prontuario}/odontograma', function (Prontuario $prontuario) {
        abort_unless($prontuario->tenant_id === Auth::user()->tenant_id, 404);

        $prontuario->load(['paciente.anamnese']);

        return view('prontuario.odontograma', compact('prontuario'));
    })->name('prontuarios.odontograma');

    // Financeiro
    Route::get('/financeiro', function () {
        return view('financeiro.index');
    })->name('financeiro.index');

    // Campanhas
    Route::get('/campanhas', function () {
        return view('campanhas.index');
    })->name('campanhas.index');

    // Relatórios
    Route::get('/relatorios', function () {
        return view('relatorios.index');
    })->name('relatorios.index');

    // Configurações
    Route::get('/configuracoes', function () {
        return view('configuracoes.index');
    })->name('configuracoes.index');
    
    // Evolution API Config
    Route::post('/configuracoes/evolution-api', [EvolutionApiController::class, 'update'])->name('evolution-api.update');
    Route::post('/configuracoes/evolution-api/test', [EvolutionApiController::class, 'testConnection'])->name('evolution-api.test');

    Route::post('/configuracoes/tipos-consulta', [ConsultaTipoController::class, 'store'])->name('consulta-tipos.store');
    Route::put('/configuracoes/tipos-consulta/{consultaTipo}', [ConsultaTipoController::class, 'update'])->name('consulta-tipos.update');
    Route::delete('/configuracoes/tipos-consulta/{consultaTipo}', [ConsultaTipoController::class, 'destroy'])->name('consulta-tipos.destroy');
    Route::post('/configuracoes/planos', [PlanoController::class, 'store'])->name('planos.store');
    Route::put('/configuracoes/planos/{plano}', [PlanoController::class, 'update'])->name('planos.update');
    Route::delete('/configuracoes/planos/{plano}', [PlanoController::class, 'destroy'])->name('planos.destroy');
});
