<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Anamnese extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'token_publico',
        'preenchida_em',
        'queixa_principal',
        'historia_doenca_atual',
        'historico_odontologico',
        'historico_medico',
        'cirurgias_anteriores',
        'alergias',
        'medicamentos_uso',
        'doencas_sistemicas',
        'pressao_arterial',
        'gravidez',
        'fumante',
        'habito_alcool',
        'habito_bruxismo',
        'habito_higiene_oral',
        'dor_localizacao',
        'dor_intensidade',
        'dor_duracao',
        'dor_gatilhos',
        'ansiedade_fobia',
        'risco_sangramento',
        'risco_infeccioso',
        'profilaxia_antibiotica',
        'termo_veracidade',
        'preenchido_por_id',
        'observacoes_medicas',
    ];

    protected $casts = [
        'preenchida_em' => 'datetime',
        'doencas_sistemicas' => 'array',
        'gravidez' => 'boolean',
        'fumante' => 'boolean',
        'habito_alcool' => 'boolean',
        'habito_bruxismo' => 'boolean',
        'ansiedade_fobia' => 'boolean',
        'risco_sangramento' => 'boolean',
        'risco_infeccioso' => 'boolean',
        'profilaxia_antibiotica' => 'boolean',
        'termo_veracidade' => 'boolean',
    ];

    public static function gerarTokenPublico(): string
    {
        do {
            $token = Str::random(32);
        } while (static::where('token_publico', $token)->exists());

        return $token;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function preenchidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preenchido_por_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
