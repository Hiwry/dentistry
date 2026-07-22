<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;


class Paciente extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'nome',
        'celular',
        'cpf',
        'email',
        'data_nascimento',
        'foto_perfil',
        'preferencia_lembrete',
        'tipo_prontuario',
        'modalidade_atendimento',
        'plano_id',
        'plano_inicio',
        'plano_fim',
        'observacoes',
        'responsavel_nome',
        'responsavel_cpf',
        'responsavel_telefone',
        'termo_responsavel_path',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
        'plano_inicio' => 'date',
        'plano_fim' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (Paciente $paciente) {
            if ($paciente->data_nascimento) {
                $idade = $paciente->data_nascimento->age;
                if ($idade <= 12) {
                    $paciente->tipo_prontuario = 'infantil';
                } elseif ($paciente->tipo_prontuario === 'infantil') {
                    $paciente->tipo_prontuario = 'adulto';
                }
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class);
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(Plano::class);
    }

    public function transacoes(): HasMany
    {
        return $this->hasMany(Transacao::class);
    }

    public function atendimentoRegistros(): HasMany
    {
        return $this->hasMany(AtendimentoRegistro::class);
    }

    public function prontuarios(): HasMany
    {
        return $this->hasMany(Prontuario::class);
    }

    public function anamneses(): HasMany
    {
        return $this->hasMany(Anamnese::class);
    }

    public function anamnese(): HasOne
    {
        return $this->hasOne(Anamnese::class)->latestOfMany();
    }

    public function orcamentos(): HasMany
    {
        return $this->hasMany(Orcamento::class);
    }

    public function financiamentos(): HasMany
    {
        return $this->hasMany(Financiamento::class);
    }

    public function planoTratamentoItens(): HasMany
    {
        return $this->hasMany(PlanoTratamentoItem::class);
    }

    public function procedimentosRealizados(): HasMany
    {
        return $this->hasMany(ProcedimentoRealizado::class);
    }

    public function documentosClinicos(): HasMany
    {
        return $this->hasMany(DocumentoClinico::class);
    }

    public function anexosClinicos(): HasMany
    {
        return $this->hasMany(AnexoClinico::class);
    }

    public function pacienteDoencas(): HasMany
    {
        return $this->hasMany(PacienteDoenca::class);
    }

    public function doencas(): BelongsToMany
    {
        return $this->belongsToMany(ConfiguracaoDoenca::class, 'paciente_doencas', 'paciente_id', 'doenca_id')
            ->withPivot('observacao')
            ->withTimestamps();
    }

    public function medicamentosPaciente(): HasMany
    {
        return $this->hasMany(MedicamentoPaciente::class);
    }

    public function odontogramas(): HasMany
    {
        return $this->hasMany(Odontograma::class);
    }

    public function exames(): HasMany
    {
        return $this->hasMany(Exame::class);
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }

    /**
     * Busca paciente pelo número de celular (limpa formatação)
     */
    public static function buscarPorCelular(int $tenantId, string $celular): ?self
    {
        $celularLimpo = preg_replace('/\D/', '', $celular);
        
        return self::where('tenant_id', $tenantId)
            ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(celular, ' ', ''), '-', ''), '(', ''), ')', '') = ?", [$celularLimpo])
            ->first();
    }

    /**
     * Accessor para retornar o celular como telefone (compatibilidade)
     */
    public function getTelefoneAttribute(): string
    {
        return $this->celular;
    }
}
