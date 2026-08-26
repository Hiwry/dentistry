<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\AtendimentoController;
use App\Http\Controllers\Web\ConsultaTipoController;
use App\Http\Controllers\Web\PacienteController;
use App\Http\Controllers\Web\CampanhaController;
use App\Http\Controllers\Web\PlanoController;
use App\Http\Controllers\Web\EvolutionApiController;
use App\Http\Controllers\Web\ConfiguracaoDoencaController;
use App\Http\Controllers\Web\ConfiguracaoMedicamentoController;
use App\Http\Controllers\Web\ConfiguracaoProcedimentoController;
use App\Http\Controllers\Web\ConfiguracaoExameController;
use App\Http\Controllers\Web\TemplateClinicoController;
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

Route::get('/agenda/confirmacao/{token}', [\App\Http\Controllers\Web\PublicConfirmationController::class, 'show'])
    ->name('agenda.confirmacao');

Route::post('/agenda/confirmacao/{token}', [\App\Http\Controllers\Web\PublicConfirmationController::class, 'confirm'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('agenda.confirmacao.submit');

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

    // Pacientes & Prontuários
    Route::get('/pacientes/search', [PacienteController::class, 'search'])->name('pacientes.search');
    Route::get('/pacientes', [PacienteController::class, 'index'])->name('pacientes.index');
    Route::post('/pacientes', [PacienteController::class, 'store'])->name('pacientes.store');
    Route::post('/pacientes/import', [PacienteController::class, 'import'])->name('pacientes.import');
    Route::get('/pacientes/{paciente}', [PacienteController::class, 'show'])->name('pacientes.show')->middleware('audit.prontuario');
    Route::post('/pacientes/{paciente}/evolucao', [PacienteController::class, 'storeEvolucao'])->name('pacientes.evolucao.store');
    Route::put('/pacientes/{paciente}', [PacienteController::class, 'update'])->name('pacientes.update');
    Route::delete('/pacientes/{paciente}', [PacienteController::class, 'destroy'])->name('pacientes.destroy');

    // Aliases e Rotas Diretas de Prontuário
    Route::get('/paciente/{paciente}', [PacienteController::class, 'show'])->name('paciente.show')->middleware('audit.prontuario');
    Route::get('/pacientes/{paciente}/prontuario', [PacienteController::class, 'show'])->name('pacientes.prontuario')->middleware('audit.prontuario');
    Route::get('/prontuario/{paciente}', [PacienteController::class, 'show'])->name('prontuario.show')->middleware('audit.prontuario');
    Route::get('/prontuarios/{paciente}', [PacienteController::class, 'show'])->name('prontuarios.show')->middleware('audit.prontuario');
    Route::get('/prontuario', fn () => redirect()->route('pacientes.index'))->name('prontuario.index');
    Route::get('/prontuarios', fn () => redirect()->route('pacientes.index'))->name('prontuarios.index');

    // Agenda
    Route::get('/agenda', [\App\Http\Controllers\Web\AgendaController::class, 'index'])->name('agenda.index');
    Route::post('/agenda', [\App\Http\Controllers\Web\AgendaController::class, 'store'])->name('agenda.store');
    Route::put('/agenda/{consulta}', [\App\Http\Controllers\Web\AgendaController::class, 'update'])->name('agenda.update');
    Route::delete('/agenda/{consulta}', [\App\Http\Controllers\Web\AgendaController::class, 'destroy'])->name('agenda.destroy');

    // Atendimento
    Route::get('/atendimento', [AtendimentoController::class, 'index'])->name('atendimento.index')->middleware('audit.prontuario');
    Route::get('/atendimento/{consulta}/imprimir', [AtendimentoController::class, 'print'])->name('atendimento.print')->middleware('audit.prontuario');
    Route::post('/atendimento/{consulta}/registro', [AtendimentoController::class, 'save'])->name('atendimento.registro.save');
    Route::post('/atendimento/{consulta}/anamnese', [\App\Http\Controllers\Web\AnamneseAtendimentoController::class, 'save'])->name('atendimento.anamnese.save');
    Route::post('/atendimento/{consulta}/plano-item', [\App\Http\Controllers\Web\PlanoTratamentoController::class, 'store'])->name('atendimento.plano.store');
    Route::put('/atendimento/{consulta}/plano-item/{item}', [\App\Http\Controllers\Web\PlanoTratamentoController::class, 'update'])->name('atendimento.plano.update');
    Route::delete('/atendimento/{consulta}/plano-item/{item}', [\App\Http\Controllers\Web\PlanoTratamentoController::class, 'destroy'])->name('atendimento.plano.destroy');
    Route::post('/atendimento/{consulta}/gerar-orcamento', [\App\Http\Controllers\Web\PlanoTratamentoController::class, 'gerarOrcamento'])->name('atendimento.orcamento.gerar');
    Route::post('/atendimento/{consulta}/procedimento', [\App\Http\Controllers\Web\ProcedimentoRealizadoController::class, 'store'])->name('atendimento.procedimento.store');
    Route::delete('/atendimento/{consulta}/procedimento/{procedimento}', [\App\Http\Controllers\Web\ProcedimentoRealizadoController::class, 'destroy'])->name('atendimento.procedimento.destroy');
    Route::get('/atendimento/{consulta}/evolucoes', [\App\Http\Controllers\Web\EvolucaoClinicaController::class, 'index'])->name('atendimento.evolucoes.index');
    Route::put('/atendimento/evolucao/{registro}', [\App\Http\Controllers\Web\EvolucaoClinicaController::class, 'update'])->name('atendimento.evolucao.update');
    Route::post('/atendimento/{consulta}/documento', [\App\Http\Controllers\Web\DocumentoClinicoController::class, 'store'])->name('atendimento.documento.store');
    Route::get('/atendimento/{consulta}/documento/{documento}', [\App\Http\Controllers\Web\DocumentoClinicoController::class, 'show'])->name('atendimento.documento.show');
    Route::put('/atendimento/{consulta}/documento/{documento}', [\App\Http\Controllers\Web\DocumentoClinicoController::class, 'update'])->name('atendimento.documento.update');
    Route::get('/atendimento/{consulta}/documento/{documento}/pdf', [\App\Http\Controllers\Web\DocumentoClinicoController::class, 'pdf'])->name('atendimento.documento.pdf');
    Route::post('/atendimento/{consulta}/anexo', [\App\Http\Controllers\Web\AnexoClinicoController::class, 'store'])->name('atendimento.anexo.store');
    Route::post('/atendimento/{consulta}/procedimento/{procedimento}/pagar', [\App\Http\Controllers\Web\ProcedimentoRealizadoController::class, 'registrarPagamento'])->name('atendimento.procedimento.pagar');
    Route::delete('/atendimento/{consulta}/anexo/{anexo}', [\App\Http\Controllers\Web\AnexoClinicoController::class, 'destroy'])->name('atendimento.anexo.destroy');
    Route::post('/atendimento/{consulta}/laboratorio', [\App\Http\Controllers\Web\PedidoLaboratorioController::class, 'store'])->name('atendimento.laboratorio.store');
    Route::post('/atendimento/{consulta}/whatsapp/orientacoes', [\App\Http\Controllers\Web\WhatsAppController::class, 'sendOrientations'])->name('atendimento.whatsapp.orientacoes');
    Route::post('/atendimento/{consulta}/whatsapp/resumo', [\App\Http\Controllers\Web\WhatsAppController::class, 'sendSummary'])->name('atendimento.whatsapp.resumo');
    Route::post('/atendimento/{consulta}/whatsapp/nps', [\App\Http\Controllers\Web\WhatsAppController::class, 'sendNps'])->name('atendimento.whatsapp.nps');
    Route::get('/atendimento/periodontograma/{periodontograma}', function (\App\Models\Periodontograma $periodontograma) {
        return response()->json($periodontograma);
    })->name('atendimento.periodontograma.show');

    Route::get('/atendimento/dente-detalhes/{paciente}/{dente}', [AtendimentoController::class, 'denteDetalhes'])->name('atendimento.dente.detalhes');
    Route::post('/atendimento/{consulta}/exame', [AtendimentoController::class, 'storeExame'])->name('atendimento.exame.store');
    Route::post('/atendimento/{consulta}/exame/{exame}/update', [AtendimentoController::class, 'updateExame'])->name('atendimento.exame.update');
    Route::delete('/atendimento/{consulta}/exame/{exame}', [AtendimentoController::class, 'destroyExame'])->name('atendimento.exame.destroy');

    Route::get('/atendimento/doenca-detalhes/{doenca}', [AtendimentoController::class, 'doencaDetalhes'])->name('atendimento.doenca.detalhes');
    Route::post('/atendimento/paciente-medicamento/adicionar', [AtendimentoController::class, 'adicionarMedicamentoPaciente'])->name('atendimento.paciente-medicamento.store');
    Route::delete('/atendimento/paciente-medicamento/{medicamento}/remover', [AtendimentoController::class, 'removerMedicamentoPaciente'])->name('atendimento.paciente-medicamento.destroy');

    Route::get('/prontuarios/{prontuario}/odontograma', function ($id) {
        $tenantId = Auth::user()->tenant_id;
        $prontuario = Prontuario::where('tenant_id', $tenantId)->find($id);

        if (!$prontuario) {
            $paciente = \App\Models\Paciente::where('tenant_id', $tenantId)->find($id);
            if ($paciente) {
                $prontuario = Prontuario::firstOrCreate(
                    ['tenant_id' => $tenantId, 'paciente_id' => $paciente->id],
                    ['dentes' => []]
                );
            }
        }

        abort_unless($prontuario && $prontuario->tenant_id === $tenantId, 404);

        $prontuario->load(['paciente.anamnese']);

        return view('prontuario.odontograma', compact('prontuario'));
    })->name('prontuarios.odontograma');

    // Financeiro
    Route::get('/financeiro', function () {
        return view('financeiro.index');
    })->name('financeiro.index');

    // Campanhas
    Route::get('/campanhas', [CampanhaController::class, 'index'])->name('campanhas.index');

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

    // Novas rotas de cadastros administrativos (Milestone 2)
    Route::post('/configuracoes/doencas', [ConfiguracaoDoencaController::class, 'store'])->name('configuracoes.doencas.store');
    Route::put('/configuracoes/doencas/{doenca}', [ConfiguracaoDoencaController::class, 'update'])->name('configuracoes.doencas.update');
    Route::delete('/configuracoes/doencas/{doenca}', [ConfiguracaoDoencaController::class, 'destroy'])->name('configuracoes.doencas.destroy');

    Route::post('/configuracoes/medicamentos', [ConfiguracaoMedicamentoController::class, 'store'])->name('configuracoes.medicamentos.store');
    Route::put('/configuracoes/medicamentos/{medicamento}', [ConfiguracaoMedicamentoController::class, 'update'])->name('configuracoes.medicamentos.update');
    Route::delete('/configuracoes/medicamentos/{medicamento}', [ConfiguracaoMedicamentoController::class, 'destroy'])->name('configuracoes.medicamentos.destroy');

    Route::post('/configuracoes/procedimentos', [ConfiguracaoProcedimentoController::class, 'store'])->name('configuracoes.procedimentos.store');
    Route::put('/configuracoes/procedimentos/{procedimento}', [ConfiguracaoProcedimentoController::class, 'update'])->name('configuracoes.procedimentos.update');
    Route::delete('/configuracoes/procedimentos/{procedimento}', [ConfiguracaoProcedimentoController::class, 'destroy'])->name('configuracoes.procedimentos.destroy');

    Route::post('/configuracoes/exames', [ConfiguracaoExameController::class, 'store'])->name('configuracoes.exames.store');
    Route::put('/configuracoes/exames/{exame}', [ConfiguracaoExameController::class, 'update'])->name('configuracoes.exames.update');
    Route::delete('/configuracoes/exames/{exame}', [ConfiguracaoExameController::class, 'destroy'])->name('configuracoes.exames.destroy');

    Route::post('/configuracoes/templates', [TemplateClinicoController::class, 'store'])->name('configuracoes.templates.store');
    Route::put('/configuracoes/templates/{template}', [TemplateClinicoController::class, 'update'])->name('configuracoes.templates.update');
    Route::delete('/configuracoes/templates/{template}', [TemplateClinicoController::class, 'destroy'])->name('configuracoes.templates.destroy');

    // Gestão de Usuários
    Route::post('/configuracoes/usuarios', [\App\Http\Controllers\Web\UserController::class, 'store'])->name('configuracoes.usuarios.store');
    Route::put('/configuracoes/usuarios/{user}', [\App\Http\Controllers\Web\UserController::class, 'update'])->name('configuracoes.usuarios.update');
    Route::delete('/configuracoes/usuarios/{user}', [\App\Http\Controllers\Web\UserController::class, 'destroy'])->name('configuracoes.usuarios.destroy');
});
