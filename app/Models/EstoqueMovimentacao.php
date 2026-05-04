<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstoqueMovimentacao extends Model
{
    use HasFactory;

    protected $table = 'estoque_movimentacoes';

    protected $fillable = [
        'tenant_id', 'produto_id', 'user_id', 'consulta_id',
        'tipo', 'quantidade', 'motivo', 'custo_unitario', 'saldo_anterior', 'saldo_novo',
    ];

    public function produto(): BelongsTo { return $this->belongsTo(EstoqueProduto::class, 'produto_id'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function consulta(): BelongsTo { return $this->belongsTo(Consulta::class); }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        return $query->where($this->getTable().'.tenant_id', $tenantId ?? auth()->user()?->tenant_id);
    }
}
