<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Consulta extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'paciente_id',
        'dentista_id',
        'profissional_id',
        'tipo_consulta_id',
        'cadeira',
        'data_hora',
        'duracao_minutos',
        'status',
        'convenio',
        'observacoes',
        'origem',
        'token_confirmacao',
    ];

    protected $casts = [
        'data_hora' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($consulta) {
            if (empty($consulta->token_confirmacao)) {
                $consulta->token_confirmacao = \Illuminate\Support\Str::random(64);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function profissional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profissional_id');
    }

    public function dentista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dentista_id');
    }

    public function tipoConsulta(): BelongsTo
    {
        return $this->belongsTo(ConsultaTipo::class, 'tipo_consulta_id');
    }

    public function atendimentoRegistro(): HasOne
    {
        return $this->hasOne(AtendimentoRegistro::class);
    }

    public function prontuario(): HasOne
    {
        return $this->hasOne(Prontuario::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }

    public function scopeDodia(Builder $query, string|Carbon $data): Builder
    {
        return $query->whereDate($this->getTable() . '.data_hora', Carbon::parse($data)->toDateString());
    }
}
