<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plano extends Model
{
    use HasFactory, SoftDeletes;

    public const RECORRENCIAS = [
        'mensal' => 'Mensal',
        'trimestral' => 'Trimestral',
        'semestral' => 'Semestral',
        'anual' => 'Anual',
    ];

    protected $fillable = [
        'tenant_id',
        'nome',
        'descricao',
        'valor',
        'recorrencia',
        'itens_inclusos',
        'ativo',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'itens_inclusos' => 'array',
        'ativo' => 'boolean',
    ];

    public static function defaultPlans(): array
    {
        return [
            [
                'nome' => 'Preventivo',
                'descricao' => 'Acompanhamento básico para manutenção da saúde bucal.',
                'valor' => 89.90,
                'recorrencia' => 'mensal',
                'itens_inclusos' => [
                    '1 avaliação preventiva por semestre',
                    '1 limpeza a cada 6 meses',
                    'Retornos de acompanhamento sem custo',
                    'Prioridade no reagendamento',
                ],
            ],
            [
                'nome' => 'Família',
                'descricao' => 'Plano recorrente para pacientes que buscam acompanhamento contínuo.',
                'valor' => 149.90,
                'recorrencia' => 'mensal',
                'itens_inclusos' => [
                    '2 consultas preventivas por ano',
                    '2 limpezas por ano',
                    'Radiografia periapical quando indicada',
                    'Desconto em procedimentos eletivos',
                ],
            ],
            [
                'nome' => 'Ortodontia',
                'descricao' => 'Rotina de manutenção para tratamentos ortodônticos.',
                'valor' => 199.90,
                'recorrencia' => 'mensal',
                'itens_inclusos' => [
                    'Manutenção ortodôntica mensal',
                    'Ajustes emergenciais do aparelho',
                    'Orientação de higiene ortodôntica',
                    'Acompanhamento de evolução do tratamento',
                ],
            ],
        ];
    }

    public static function ensureDefaultsForTenant(?int $tenantId): void
    {
        if (!$tenantId || static::where('tenant_id', $tenantId)->exists()) {
            return;
        }

        foreach (static::defaultPlans() as $plan) {
            static::create([
                'tenant_id' => $tenantId,
                'ativo' => true,
                ...$plan,
            ]);
        }
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pacientes(): HasMany
    {
        return $this->hasMany(Paciente::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
