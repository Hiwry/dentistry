<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AnexoClinico extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'anexos_clinicos';

    protected $fillable = [
        'tenant_id', 'paciente_id', 'consulta_id', 'procedimento_id',
        'dente', 'categoria', 'caminho', 'nome_original', 'observacoes',
    ];

    public const CATEGORIAS = [
        'foto_intraoral' => 'Foto Intraoral',
        'foto_extraoral' => 'Foto Extraoral',
        'radiografia' => 'Radiografia',
        'tomografia' => 'Tomografia',
        'laudo' => 'Laudo',
        'pdf' => 'PDF',
        'antes_depois' => 'Antes/Depois',
    ];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function paciente(): BelongsTo { return $this->belongsTo(Paciente::class); }
    public function consulta(): BelongsTo { return $this->belongsTo(Consulta::class); }
    public function procedimento(): BelongsTo { return $this->belongsTo(ProcedimentoRealizado::class, 'procedimento_id'); }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }
}
