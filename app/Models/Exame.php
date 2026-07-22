<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exame extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'exames';

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'exame_tipo_id',
        'dente_numero',
        'data_solicitacao',
        'data_realizacao',
        'resultado',
        'status',
    ];

    protected $casts = [
        'data_solicitacao' => 'date',
        'data_realizacao' => 'date',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function tipoExame(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoExame::class, 'exame_tipo_id');
    }

    public function anexos(): HasMany
    {
        return $this->hasMany(ExameAnexo::class, 'exame_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
