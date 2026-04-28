<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LogAutomacao extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'logs_automacao';

    protected $fillable = [
        'tenant_id',
        'automacao_id',
        'paciente_id',
        'telefone',
        'mensagem_enviada',
        'status',
        'enviado_em',
        'erro_descricao',
    ];

    protected $casts = [
        'enviado_em' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function automacao(): BelongsTo
    {
        return $this->belongsTo(Automacao::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
