<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentoClinico extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'documentos_clinicos';

    protected $fillable = [
        'tenant_id', 'paciente_id', 'consulta_id', 'profissional_id',
        'tipo', 'titulo', 'conteudo', 'status',
        'assinatura_paciente', 'assinatura_profissional', 'assinado_em',
    ];

    protected $casts = ['assinado_em' => 'datetime'];

    public const TIPOS = [
        'receita' => 'Receita Odontológica',
        'atestado' => 'Atestado',
        'declaracao' => 'Declaração de Comparecimento',
        'exame' => 'Solicitação de Exame',
        'encaminhamento' => 'Encaminhamento',
        'relatorio' => 'Relatório Clínico',
        'consentimento' => 'Termo de Consentimento',
        'recusa' => 'Termo de Recusa',
        'imagem' => 'Autorização de Imagem',
        'contrato' => 'Contrato/Plano de Tratamento',
    ];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function paciente(): BelongsTo { return $this->belongsTo(Paciente::class); }
    public function consulta(): BelongsTo { return $this->belongsTo(Consulta::class); }
    public function profissional(): BelongsTo { return $this->belongsTo(User::class, 'profissional_id'); }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }
}
