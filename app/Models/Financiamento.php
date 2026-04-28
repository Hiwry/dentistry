<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Financiamento extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'orcamento_id',
        'contrato_id_parceiro',
        'valor_financiado',
        'parcelas',
        'valor_parcela',
        'taxa_juros',
        'comissao_saas',
        'status',
        'link_assinatura',
        'aprovado_em',
    ];

    protected $casts = [
        'valor_financiado' => 'decimal:2',
        'valor_parcela' => 'decimal:2',
        'taxa_juros' => 'decimal:2',
        'comissao_saas' => 'decimal:2',
        'aprovado_em' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function orcamento(): BelongsTo
    {
        return $this->belongsTo(Orcamento::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
