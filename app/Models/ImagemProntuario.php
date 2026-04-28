<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImagemProntuario extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'imagens_prontuario';

    protected $fillable = [
        'tenant_id',
        'prontuario_id',
        'paciente_id',
        'nome_original',
        'caminho',
        'tipo',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function prontuario(): BelongsTo
    {
        return $this->belongsTo(Prontuario::class);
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
