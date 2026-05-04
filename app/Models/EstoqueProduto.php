<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EstoqueProduto extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'estoque_produtos';

    protected $fillable = [
        'tenant_id', 'nome', 'sku', 'categoria', 'unidade_medida',
        'estoque_minimo', 'estoque_atual', 'preco_custo_medio', 'ativo',
    ];

    protected $casts = [
        'ativo' => 'boolean',
        'estoque_atual' => 'decimal:2',
        'estoque_minimo' => 'decimal:2',
    ];

    public function movimentacoes(): HasMany
    {
        return $this->hasMany(EstoqueMovimentacao::class, 'produto_id');
    }

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        return $query->where($this->getTable().'.tenant_id', $tenantId ?? auth()->user()?->tenant_id);
    }
}
