<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConfiguracaoCondicao extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'configuracoes_condicoes';

    protected $fillable = [
        'tenant_id',
        'nome',
        'codigo',
        'cor_legenda',
        'icone_legenda',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function odontogramas(): BelongsToMany
    {
        return $this->belongsToMany(Odontograma::class, 'odontograma_condicoes', 'condicao_id', 'odontograma_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
