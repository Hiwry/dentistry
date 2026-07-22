<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ConfiguracaoDoenca extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'configuracoes_doencas';

    protected $fillable = [
        'tenant_id',
        'nome',
        'descricao',
        'cuidados_odontologicos',
        'contraindicacoes',
        'alerta_clinico_grau',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pacientes(): BelongsToMany
    {
        return $this->belongsToMany(Paciente::class, 'paciente_doencas', 'doenca_id', 'paciente_id')
            ->withPivot('observacao')
            ->withTimestamps();
    }

    public function pacienteDoencas(): HasMany
    {
        return $this->hasMany(PacienteDoenca::class, 'doenca_id');
    }

    public function medicamentosSugeridos(): BelongsToMany
    {
        return $this->belongsToMany(ConfiguracaoMedicamento::class, 'configuracoes_doencas_medicamentos', 'doenca_id', 'medicamento_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;
        return $tenantId ? $query->where($this->table . '.tenant_id', $tenantId) : $query;
    }
}
