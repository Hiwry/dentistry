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
        'dor',
        'urgencia',
        'risco',
        'plano_dia',
        'odontograma',
        'notas_clinicas',
        'status',
        'finalizado_em',
    ];

    protected $casts = [
        'plano_dia' => 'array',
        'odontograma' => 'array',
        'finalizado_em' => 'datetime',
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
}
