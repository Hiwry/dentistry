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
        'alergias',
        'medicamentos_uso',
        'doencas_sistemicas',
        'pressao_arterial',
        'gravidez',
        'fumante',
        'observacoes_medicas',
    ];

    protected $casts = [
        'preenchida_em' => 'datetime',
        'doencas_sistemicas' => 'array',
        'gravidez' => 'boolean',
        'fumante' => 'boolean',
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

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
