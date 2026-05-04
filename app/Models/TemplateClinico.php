<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TemplateClinico extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'templates_clinicos';

    protected $fillable = [
        'tenant_id', 'profissional_id', 'tipo', 'especialidade',
        'titulo', 'conteudo', 'ativo', 'uso_count',
    ];

    protected $casts = ['ativo' => 'boolean'];

    public const TIPOS = [
        'evolucao' => 'Evolução Clínica',
        'anamnese' => 'Anamnese',
        'prescricao' => 'Prescrição',
        'atestado' => 'Atestado',
        'orientacao' => 'Orientação',
        'plano' => 'Plano de Tratamento',
        'encaminhamento' => 'Encaminhamento',
        'consentimento' => 'Consentimento',
    ];

    public function incrementarUso(): void
    {
        $this->increment('uso_count');
    }

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function profissional(): BelongsTo { return $this->belongsTo(User::class, 'profissional_id'); }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }

    public function scopeAtivos(Builder $q): Builder
    {
        return $q->where('ativo', true);
    }

    public function scopeTipo(Builder $q, string $tipo): Builder
    {
        return $q->where('tipo', $tipo);
    }
}
