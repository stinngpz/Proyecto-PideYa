<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    use HasFactory;

    protected $table = 'pedidos';
    protected $primaryKey = 'id_pedido';

    protected $fillable = [
        'id_cliente',
        'id_comercio',
        'id_sucursal',
        'id_direccion',
        'id_estado',
        'latitud_entrega',
        'longitud_entrega',
        'direccion_entrega',
        'instrucciones_entrega',
        'distancia_km',
        'subtotal',
        'tarifa_envio',
        'pago_repartidor',
        'descuento',
        'descuento_tercera_edad',
        'base_gravada',
        'isv',
        'propina',
        'total',
        'eta_minutos',
        'motivo_cancelacion',
        'fecha_creacion',
        'fecha_listo',
        'fecha_entrega',
    ];

    protected function casts(): array
    {
        return [
            'latitud_entrega' => 'decimal:7',
            'longitud_entrega' => 'decimal:7',
            'distancia_km' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tarifa_envio' => 'decimal:2',
            'pago_repartidor' => 'decimal:2',
            'descuento' => 'decimal:2',
            'descuento_tercera_edad' => 'decimal:2',
            'base_gravada' => 'decimal:2',
            'isv' => 'decimal:2',
            'propina' => 'decimal:2',
            'total' => 'decimal:2',
            'eta_minutos' => 'integer',
            'fecha_creacion' => 'datetime',
            'fecha_listo' => 'datetime',
            'fecha_entrega' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    public function cliente()
    {
        return $this->belongsTo(User::class, 'id_cliente', 'id_usuario');
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function direccion()
    {
        return $this->belongsTo(Direccion::class, 'id_direccion', 'id_direccion');
    }

    public function estado()
    {
        return $this->belongsTo(EstadoPedido::class, 'id_estado', 'id_estado');
    }

    public function detalles()
    {
        return $this->hasMany(DetallePedido::class, 'id_pedido', 'id_pedido');
    }

    public function historialEstados()
    {
        return $this->hasMany(HistorialEstado::class, 'id_pedido', 'id_pedido');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'id_pedido', 'id_pedido');
    }

    public function comision()
    {
        return $this->hasOne(Comision::class, 'id_pedido', 'id_pedido');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'id_pedido', 'id_pedido');
    }

    public function asignaciones()
    {
        return $this->hasMany(AsignacionPedido::class, 'id_pedido', 'id_pedido');
    }

    public function postulaciones()
    {
        return $this->hasMany(PostulacionPedido::class, 'id_pedido', 'id_pedido');
    }

    // Estados en los que el pedido ya puede salir a buscar repartidor
    public const BUSCAN_REPARTIDOR = ['En Cocina'];

    // A quiénes les sale el pedido: los repartidores disponibles de la zona de la sucursal;
    // si en la zona no hay nadie, los de toda la ciudad (para que el pedido no se quede sin repartidor)
    public function repartidoresElegibles()
    {
        $this->loadMissing('sucursal.zona');

        $disponibles = fn () => Repartidor::where('estado', 'disponible')->where('estado_aprobacion', 'aprobado');

        $deLaZona = $disponibles()->where('id_zona', $this->sucursal->id_zona)->get();

        return $deLaZona->isNotEmpty()
            ? $deLaZona
            : $disponibles()->whereHas('zona', fn ($q) => $q->where('id_ciudad', $this->sucursal->zona?->id_ciudad))->get();
    }

    // Si el pedido se cancela, las unidades vuelven al inventario de la tienda
    public function devolverStock(): void
    {
        foreach ($this->detalles()->get()->groupBy('id_comercio_producto') as $idProducto => $lineas) {
            ComercioProducto::where('id_comercio_producto', $idProducto)
                ->whereNotNull('stock')
                ->increment('stock', $lineas->sum('cantidad'));
        }
    }

    // Datos para los mapas de seguimiento (cliente y repartidor)
    public function seguimiento(): array
    {
        $this->loadMissing(['estado', 'comercio', 'sucursal', 'asignaciones.repartidor.usuario']);

        $asignacion = $this->asignaciones->where('estado', 'aceptada')->first();
        $repartidor = $asignacion?->repartidor;
        $simulacion = $asignacion?->simulacion();

        if ($simulacion) {
            $repartidor->update([
                'latitud_actual'       => $simulacion['posicion']['lat'],
                'longitud_actual'      => $simulacion['posicion']['lng'],
                'ultima_actualizacion' => now(),
            ]);
        }

        return [
            'estado'     => $this->estado?->nombre,
            'listo'      => $this->fecha_listo !== null,
            'comercio'   => [
                'nombre' => $this->comercio?->nombre,
                'lat'    => (float) $this->sucursal?->latitud,
                'lng'    => (float) $this->sucursal?->longitud,
            ],
            'destino'    => [
                'direccion' => $this->direccion_entrega,
                'lat'       => (float) $this->latitud_entrega,
                'lng'       => (float) $this->longitud_entrega,
            ],
            'repartidor' => $repartidor && $repartidor->latitud_actual !== null ? [
                'nombre' => $repartidor->usuario?->nombre,
                'lat'    => (float) $repartidor->latitud_actual,
                'lng'    => (float) $repartidor->longitud_actual,
            ] : null,
            'simulacion' => $simulacion && !$simulacion['termino']
                ? ['ruta' => $simulacion['ruta'], 'km' => $simulacion['km'], 'min' => $simulacion['min']]
                : null,
        ];
    }
}