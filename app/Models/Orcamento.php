<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Orcamento extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'dentista_id',
        'consulta_id',
        'itens',
        'plano_itens_ids',
        'valor_total',
        'desconto',
        'valor_final',
        'parcelamento',
        'forma_pagamento',
        'status',
        'motivo_recusa',
        'token_aceite',
        'aceito_em',
        'validade',
        'observacoes',
    ];

    protected $casts = [
        'itens' => 'array',
        'plano_itens_ids' => 'array',
        'valor_total' => 'decimal:2',
        'desconto' => 'decimal:2',
        'valor_final' => 'decimal:2',
        'aceito_em' => 'datetime',
        'validade' => 'date',
    ];

    public static function gerarTokenAceite(): string
    {
        do {
            $token = Str::random(32);
        } while (static::where('token_aceite', $token)->exists());

        return $token;
    }

    public function calcularTotal(): void
    {
        $itens = collect($this->itens ?? [])->map(function (array $item) {
            $quantidade = (float) ($item['quantidade'] ?? 1);
            $valorUnitario = (float) ($item['valor_unitario'] ?? 0);
            $valorTotal = (float) ($item['valor_total'] ?? ($quantidade * $valorUnitario));

            return $item + [
                'quantidade' => $quantidade,
                'valor_unitario' => $valorUnitario,
                'valor_total' => round($valorTotal, 2),
            ];
        });

        $this->itens = $itens->values()->all();
        $this->valor_total = round($itens->sum('valor_total'), 2);
        $this->desconto = round((float) ($this->desconto ?? 0), 2);
        $this->valor_final = max(0, round($this->valor_total - $this->desconto, 2));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function dentista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentista_id');
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class);
    }

    public function financiamentos(): HasMany
    {
        return $this->hasMany(Financiamento::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
