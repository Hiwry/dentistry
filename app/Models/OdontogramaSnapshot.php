<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class OdontogramaSnapshot extends Model
{
    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'consulta_id',
        'odontograma_json',
    ];

    protected $casts = [
        'odontograma_json' => 'array',
    ];

    public function consulta()
    {
        return $this->belongsTo(Consulta::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        return $query->where($this->getTable().'.tenant_id', $tenantId ?? auth()->user()?->tenant_id);
    }
}
