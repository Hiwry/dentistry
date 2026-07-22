<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicamentoPaciente extends Model
{
    use HasFactory;

    protected $table = 'medicamentos_paciente';

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'medicamento_id',
        'nome_medicamento',
        'dosagem',
        'frequencia',
        'indicacao',
        'doenca_relacionada_id',
        'observacoes',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function medicamento(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoMedicamento::class, 'medicamento_id');
    }

    public function doencaRelacionada(): BelongsTo
    {
        return $this->belongsTo(ConfiguracaoDoenca::class, 'doenca_relacionada_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
