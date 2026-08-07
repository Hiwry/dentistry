<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ConsultaTipo extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIAS = [
        'consulta' => 'Consulta',
        'exame' => 'Exame',
        'procedimento' => 'Procedimento',
    ];

    protected $fillable = [
        'tenant_id',
        'nome',
        'chave',
        'categoria',
        'duracao_padrao_minutos',
        'valor',
        'ativo',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'ativo' => 'boolean',
    ];

    public static function defaultTypes(): array
    {
        return [
            ['nome' => 'Avaliação', 'chave' => 'avaliacao', 'categoria' => 'consulta', 'duracao_padrao_minutos' => 30],
            ['nome' => 'Consulta clínica', 'chave' => 'consulta-clinica', 'categoria' => 'consulta', 'duracao_padrao_minutos' => 30],
            ['nome' => 'Retorno', 'chave' => 'retorno', 'categoria' => 'consulta', 'duracao_padrao_minutos' => 30],
            ['nome' => 'Limpeza', 'chave' => 'limpeza', 'categoria' => 'procedimento', 'duracao_padrao_minutos' => 45],
            ['nome' => 'Clareamento', 'chave' => 'clareamento', 'categoria' => 'procedimento', 'duracao_padrao_minutos' => 60],
            ['nome' => 'Ortodontia', 'chave' => 'ortodontia', 'categoria' => 'procedimento', 'duracao_padrao_minutos' => 45],
            ['nome' => 'Implante', 'chave' => 'implante', 'categoria' => 'procedimento', 'duracao_padrao_minutos' => 60],
            ['nome' => 'Tratamento de canal', 'chave' => 'tratamento-de-canal', 'categoria' => 'procedimento', 'duracao_padrao_minutos' => 60],
            ['nome' => 'Raio-X panorâmico', 'chave' => 'raio-x-panoramico', 'categoria' => 'exame', 'duracao_padrao_minutos' => 20],
            ['nome' => 'Radiografia periapical', 'chave' => 'radiografia-periapical', 'categoria' => 'exame', 'duracao_padrao_minutos' => 20],
            ['nome' => 'Escaneamento intraoral', 'chave' => 'escaneamento-intraoral', 'categoria' => 'exame', 'duracao_padrao_minutos' => 30],
        ];
    }

    public static function ensureDefaultsForTenant(?int $tenantId): void
    {
        if (!$tenantId || static::where('tenant_id', $tenantId)->exists()) {
            return;
        }

        foreach (static::defaultTypes() as $type) {
            static::create([
                'tenant_id' => $tenantId,
                'ativo' => true,
                ...$type,
            ]);
        }
    }

    public static function makeUniqueKey(int $tenantId, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'tipo-consulta';
        $key = $base;
        $suffix = 2;

        while (
            static::where('tenant_id', $tenantId)
                ->where('chave', $key)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $key = $base . '-' . $suffix;
            $suffix++;
        }

        return $key;
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'tipo_consulta_id');
    }

    public function scopeDoTenant(Builder $query, ?int $tenantId = null): Builder
    {
        $tenantId ??= auth()->user()?->tenant_id;

        return $tenantId ? $query->where($this->getTable() . '.tenant_id', $tenantId) : $query;
    }
}
