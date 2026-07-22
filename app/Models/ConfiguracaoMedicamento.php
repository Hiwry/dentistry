<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConfiguracaoMedicamento extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'configuracoes_medicamentos';

    protected $fillable = [
        'tenant_id',
        'nome',
        'principio_ativo',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function doencasRelacionadas(): BelongsToMany
    {
        return $this->belongsToMany(ConfiguracaoDoenca::class, 'configuracoes_doencas_medicamentos', 'medicamento_id', 'doenca_id');
    }

    public function medicamentosPaciente(): HasMany
    {
        return $this->hasMany(MedicamentoPaciente::class, 'medicamento_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
