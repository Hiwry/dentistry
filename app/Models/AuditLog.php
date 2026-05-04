<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = true;
    const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id', 'user_id', 'acao', 'entidade', 'entidade_id',
        'paciente_id', 'campo', 'valor_anterior', 'valor_novo',
        'ip', 'user_agent', 'detalhes',
    ];

    public const ACOES = [
        'acesso' => 'Acesso',
        'criacao' => 'Criação',
        'edicao' => 'Edição',
        'exclusao' => 'Exclusão',
        'finalizacao' => 'Finalização',
        'impressao' => 'Impressão',
        'exportacao' => 'Exportação',
    ];

    public static function registrar(string $acao, string $entidade, ?int $entidadeId = null, array $extras = []): self
    {
        $user = auth()->user();

        return static::create(array_merge([
            'tenant_id' => $user?->tenant_id,
            'user_id' => $user?->id,
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ], $extras));
    }

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function paciente(): BelongsTo { return $this->belongsTo(Paciente::class); }

    public function scopeDoTenant(Builder $q, ?int $t = null): Builder
    {
        return $q->where($this->getTable().'.tenant_id', $t ?? auth()->user()?->tenant_id);
    }
}
