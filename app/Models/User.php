<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'profissional_id');
    }

    public function consultasComoDentista(): HasMany
    {
        return $this->hasMany(Consulta::class, 'dentista_id');
    }

    public function orcamentos(): HasMany
    {
        return $this->hasMany(Orcamento::class, 'dentista_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isDentista(): bool
    {
        return $this->role === 'dentista';
    }

    public function isRecepcionista(): bool
    {
        return $this->role === 'recepcionista';
    }
}
