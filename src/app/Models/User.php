<?php

namespace App\Models;

use App\Notifications\RestablecerPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /** Rol de los compradores registrados en el sitio público. */
    public const ROL_CLIENTE = 'Cliente';

    protected $fillable = [
        'name', 'email', 'password', 'telefono', 'puesto', 'avatar', 'activo', 'ultimo_acceso',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acceso' => 'datetime',
            'activo' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** Compras en línea hechas por este usuario (rol Cliente). */
    public function compras(): HasMany
    {
        return $this->hasMany(Pago::class)->where('estado', 'completado');
    }

    public function esCliente(): bool
    {
        return $this->hasRole(self::ROL_CLIENTE);
    }

    /** Página de inicio tras iniciar sesión según el tipo de cuenta. */
    public function inicio(): string
    {
        if ($this->esCliente()) {
            return route('cuenta');
        }

        return $this->can('dashboard.ver') ? route('panel.dashboard') : route('panel.perfil');
    }

    public function getAvatarUrlAttribute(): string
    {
        return $this->avatar
            ? asset($this->avatar)
            : 'https://ui-avatars.com/api/?background=1677ff&color=fff&bold=true&name='.urlencode($this->name);
    }

    public function getInicialesAttribute(): string
    {
        return collect(explode(' ', $this->name))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }

    /** Correo de recuperación de contraseña en español y con la marca. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new RestablecerPassword($token));
    }
}
