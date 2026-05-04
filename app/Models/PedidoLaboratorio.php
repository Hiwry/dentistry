<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PedidoLaboratorio extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pedidos_laboratorio';

    protected $fillable = [
        'tenant_id',
        'consulta_id',
        'paciente_id',
        'profissional_id',
        'tipo_trabalho',
        'dente_regiao',
        'cor',
        'material',
        'laboratorio',
        'arquivos',
        'data_envio',
        'data_prevista',
        'data_entrega',
        'status',
        'custo',
        'observacoes',
    ];

    protected $casts = [
        'arquivos' => 'array',
        'data_envio' => 'date',
        'data_prevista' => 'date',
        'data_entrega' => 'date',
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
        return $query->where($this->getTable().'.tenant_id', $tenantId ?? auth()->user()?->tenant_id);
    }
}
