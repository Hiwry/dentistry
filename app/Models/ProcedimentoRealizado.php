<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProcedimentoRealizado extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'procedimentos_realizados';

    protected $fillable = [
        'tenant_id', 'paciente_id', 'consulta_id', 'plano_item_id',
        'profissional_id', 'auxiliar_id', 'orcamento_id',
        'procedimento', 'dente_regiao', 'codigo_tuss', 'quantidade',
        'materiais', 'valor', 'status_financeiro',
        'notas_evolucao', 'anexos_ids',
    ];

    protected $casts = ['valor' => 'decimal:2', 'anexos_ids' => 'array'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function paciente(): BelongsTo { return $this->belongsTo(Paciente::class); }
    public function consulta(): BelongsTo { return $this->belongsTo(Consulta::class); }
    public function planoItem(): BelongsTo { return $this->belongsTo(PlanoTratamentoItem::class, 'plano_item_id'); }
    public function profissional(): BelongsTo { return $this->belongsTo(User::class, 'profissional_id'); }
    public function auxiliar(): BelongsTo { return $this->belongsTo(User::class, 'auxiliar_id'); }
    public function orcamento(): BelongsTo { return $this->belongsTo(Orcamento::class); }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }
}
