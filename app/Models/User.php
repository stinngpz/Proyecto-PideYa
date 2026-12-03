<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'usuarios';

    /**
     * The primary key associated with the table.
     */
    protected $primaryKey = 'id_usuario';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'password',
        'rol',
        'telefono',
        'rtn_para_sar',
        'activo',
        'dni',
        'fecha_nacimiento',
        'foto_dni',
        'tercera_edad_estado',
        'tercera_edad_motivo',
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
            'activo' => 'boolean',
            'fecha_nacimiento' => 'date',
        ];
    }

    public function edad(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    // Ley del Adulto Mayor: 25 % de 60 a 79 años y 35 % de 80 en adelante, solo si el admin lo aprobó
    public function porcentajeTerceraEdad(): int
    {
        if ($this->tercera_edad_estado !== 'aprobado' || $this->edad() === null) {
            return 0;
        }

        return match (true) {
            $this->edad() >= 80 => 35,
            $this->edad() >= 60 => 25,
            default             => 0,
        };
    }

    /**
     * El correo vive en la columna `correo`, no en `email`.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    public function routeNotificationForMail(): string
    {
        return $this->correo;
    }

    public function direcciones()
    {
        return $this->hasMany(Direccion::class, 'id_usuario', 'id_usuario');
    }

    public function comercio()
    {
        return $this->hasOne(Comercio::class, 'id_usuario', 'id_usuario');
    }

    public function repartidor()
    {
        return $this->hasOne(Repartidor::class, 'id_usuario', 'id_usuario');
    }
}