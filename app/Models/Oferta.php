<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Oferta extends Model
{
    use HasFactory;

    protected $table = 'ofertas';
    protected $primaryKey = 'id_oferta';

    protected $fillable = [
        'id_comercio',
        'nombre',
        'descripcion',
        'codigo_cupon',
        'tipo_descuento',
        'descuento',
        'fecha_inicio',
        'fecha_fin',
        'condiciones',
        'monto_minimo',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'descuento'    => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'fecha_inicio' => 'datetime',
            'fecha_fin'    => 'datetime',
            'activa'       => 'boolean',
        ];
    }

    // Activas y dentro de sus fechas
    public function scopeVigentes($query)
    {
        return $query->where('activa', true)
            ->where('fecha_inicio', '<=', now())
            ->where('fecha_fin', '>=', now());
    }

    // Las que se aplican solas; las que tienen código solo cuentan si el cliente lo escribe
    public function scopeAutomaticas($query)
    {
        return $query->whereNull('codigo_cupon');
    }

    public function etiqueta(): string
    {
        return $this->tipo_descuento === 'porcentaje'
            ? rtrim(rtrim(number_format((float) $this->descuento, 2), '0'), '.') . '% OFF'
            : 'L ' . number_format((float) $this->descuento, 0) . ' menos';
    }

    // Cuánto descuenta en un carrito: la de la plataforma cubre todo; la de un comercio, solo sus productos
    public function montoPara(array $lineas, float $subtotal): float
    {
        if ($subtotal < (float) $this->monto_minimo) {
            return 0.0;
        }

        $base = $this->id_comercio === null
            ? $subtotal
            : (float) collect($lineas)->whereIn('id_comercio_producto', $this->ofertaProductos->pluck('id_comercio_producto'))->sum('subtotal');

        if ($base <= 0) {
            return 0.0;
        }

        $monto = $this->tipo_descuento === 'porcentaje'
            ? $base * (float) $this->descuento / 100
            : min((float) $this->descuento, $base);

        return round($monto, 2);
    }

    // La que más le ahorra al cliente entre las del comercio y las de la plataforma
    public static function mejorPara(int $idComercio, array $lineas, float $subtotal, ?string $codigo = null): ?array
    {
        return self::vigentes()
            ->where(fn ($q) => $q->where('id_comercio', $idComercio)->orWhereNull('id_comercio'))
            ->where(fn ($q) => $q->whereNull('codigo_cupon')->when($codigo, fn ($q) => $q->orWhere('codigo_cupon', $codigo)))
            ->with('ofertaProductos')
            ->get()
            ->map(fn ($o) => ['oferta' => $o, 'monto' => $o->montoPara($lineas, $subtotal)])
            ->filter(fn ($r) => $r['monto'] > 0)
            ->sortByDesc('monto')
            ->first();
    }

    // --- Relaciones ---

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function carritoItems()
    {
        return $this->hasMany(CarritoItem::class, 'id_oferta', 'id_oferta');
    }

    public function detallesPedido()
    {
        return $this->hasMany(DetallePedido::class, 'id_oferta', 'id_oferta');
    }

    public function ofertasAplicadas()
    {
        return $this->hasMany(OfertaAplicada::class, 'id_oferta', 'id_oferta');
    }

    public function ofertaProductos()
    {
        return $this->hasMany(OfertaProducto::class, 'id_oferta', 'id_oferta');
    }
}