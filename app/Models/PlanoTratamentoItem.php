<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PlanoTratamentoItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'plano_tratamento_itens';

    protected $fillable = [
        'tenant_id', 'paciente_id', 'consulta_id', 'profissional_id',
        'diagnostico', 'procedimento', 'dente_regiao', 'prioridade',
        'sessoes', 'sessoes_realizadas', 'valor_estimado', 'status', 'alternativas',
        'riscos_beneficios', 'observacoes', 'aprovado_em', 'concluido_em',
    ];

    protected $casts = [
        'valor_estimado' => 'decimal:2',
        'aprovado_em' => 'datetime',
        'concluido_em' => 'datetime',
    ];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function paciente(): BelongsTo { return $this->belongsTo(Paciente::class); }
    public function consulta(): BelongsTo { return $this->belongsTo(Consulta::class); }
    public function profissional(): BelongsTo { return $this->belongsTo(User::class, 'profissional_id'); }
    public function procedimentosRealizados(): HasMany { return $this->hasMany(ProcedimentoRealizado::class, 'plano_item_id'); }

    public function progressPercent(): int
    {
        if ($this->sessoes <= 0) return 0;
        return min(100, (int) round(($this->sessoes_realizadas / $this->sessoes) * 100));
    }

    public function isCompleted(): bool
    {
        return $this->sessoes_realizadas >= $this->sessoes;
    }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }
}
