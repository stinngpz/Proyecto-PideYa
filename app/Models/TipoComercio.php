<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoComercio extends Model
{
    protected $table = 'tipos_comercio';
    protected $primaryKey = 'id_tipo_comercio';
    protected $fillable = ['nombre', 'icono', 'grupo'];

    // Igual que PedidosYa: primero se elige si es restaurante o tienda
    public const GRUPOS = [
        'restaurante' => 'Restaurante y café',
        'tienda'      => 'Tienda',
    ];

    // Íconos disponibles: en la base se guarda la clave y en pantalla se muestra el nombre
    public const ICONOS = [
        'restaurante'  => 'Restaurante',
        'supermercado' => 'Supermercado',
        'farmacia'     => 'Farmacia',
        'tienda'       => 'Tienda',
        'bebidas'      => 'Bebidas',
        'mascotas'     => 'Mascotas',
    ];

    public function comercios()
    {
        return $this->hasMany(Comercio::class, 'id_tipo_comercio', 'id_tipo_comercio');
    }

    // Primera letra del nombre para la insignia de las tarjetas
    public function getInicialAttribute(): string
    {
        return mb_strtoupper(mb_substr($this->nombre, 0, 1));
    }
}
