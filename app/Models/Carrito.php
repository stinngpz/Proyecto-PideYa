<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Carrito extends Model
{
    use HasFactory;

    protected $table = 'carritos';
    protected $primaryKey = 'id_carrito';

    protected $fillable = [
        'id_cliente',
        'token_invitado',
        'id_comercio',
        'expira_en',
    ];

    protected function casts(): array
    {
        return [
            'expira_en' => 'datetime',
        ];
    }

    // --- Relaciones ---

    public function cliente()
    {
        return $this->belongsTo(User::class, 'id_cliente', 'id_usuario');
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function items()
    {
        return $this->hasMany(CarritoItem::class, 'id_carrito', 'id_carrito');
    }

    // Quién es el dueño del carrito: el cliente con sesión o el invitado (por un token guardado en su sesión)
    public static function dueno(Request $request): array
    {
        if ($request->user()) {
            return ['id_cliente' => $request->user()->id_usuario];
        }

        if (!$request->session()->has('carrito_invitado')) {
            $request->session()->put('carrito_invitado', Str::random(40));
        }

        return ['token_invitado' => $request->session()->get('carrito_invitado')];
    }

    // Al iniciar sesión o registrarse, el carrito del invitado pasa a su cuenta.
    // Si ya tenía otro carrito, se queda el más reciente (el que armó como invitado).
    public static function pasarACuenta(Request $request, User $usuario): void
    {
        $token = $request->session()->pull('carrito_invitado');
        $invitado = $token ? self::where('token_invitado', $token)->first() : null;

        if (!$invitado || $invitado->expira_en->isPast()) {
            return;
        }

        self::where('id_cliente', $usuario->id_usuario)->delete();
        $invitado->update(['id_cliente' => $usuario->id_usuario, 'token_invitado' => null]);
    }
}
