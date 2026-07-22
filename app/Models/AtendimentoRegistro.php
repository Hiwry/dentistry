<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AtendimentoRegistro extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'consulta_id',
        'paciente_id',
        'profissional_id',
        'queixa_principal',
        'exame_clinico',
        'diagnostico',
        'conduta_realizada',
        'procedimentos_executados',
        'dente_regiao',
        'materiais_utilizados',
        'anestesico',
        'intercorrencias',
        'orientacoes_paciente',
        'retorno_recomendado',
        'dor',
        'urgencia',
        'risco',
        'plano_dia',
        'odontograma',
        'notas_clinicas',
        'tipo_atendimento',
        'horario_inicio_real',
        'checklist_finalizacao',
        'campos_especialidade',
        'rascunho_privado',
        'status',
        'finalizado_em',
    ];

    protected $casts = [
        'plano_dia' => 'array',
        'odontograma' => 'array',
        'procedimentos_executados' => 'array',
        'checklist_finalizacao' => 'array',
        'campos_especialidade' => 'array',
        'finalizado_em' => 'datetime',
        'horario_inicio_real' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profissional_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }

    /**
     * Check if this record is locked (finalized > 24h ago).
     */
    public function isLocked(): bool
    {
        if ($this->status !== 'finalizado' || !$this->finalizado_em) {
            return false;
        }
        return $this->finalizado_em->diffInHours(now()) > 24;
    }

    /**
     * Get human-readable lock status label.
     */
    public function lockLabel(): string
    {
        if (!$this->finalizado_em || $this->status !== 'finalizado') {
            return 'Rascunho';
        }

        if ($this->isLocked()) {
            return 'Bloqueado (> 24h)';
        }

        $hoursLeft = 24 - $this->finalizado_em->diffInHours(now());
        return "Editável ({$hoursLeft}h restantes)";
    }
}
