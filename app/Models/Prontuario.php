<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prontuario extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'consulta_id',
        'evolucao',
        'dentes',
        'procedimentos_realizados',
        'observacoes',
    ];

    protected $casts = [
        'dentes' => 'array',
        'procedimentos_realizados' => 'array',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(ImagemProntuario::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
