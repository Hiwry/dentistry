<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Odontograma extends Model
{
    use HasFactory;

    protected $table = 'odontograma';

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'dente_numero',
        'observacoes',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function condicoes(): BelongsToMany
    {
        return $this->belongsToMany(ConfiguracaoCondicao::class, 'odontograma_condicoes', 'odontograma_id', 'condicao_id')
            ->withPivot('face')
            ->withTimestamps();
    }

    public function odontogramaCondicoes(): HasMany
    {
        return $this->hasMany(OdontogramaCondicao::class, 'odontograma_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
