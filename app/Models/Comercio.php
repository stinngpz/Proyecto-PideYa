<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comercio extends Model
{
    protected $table = 'comercios';
    protected $primaryKey = 'id_comercio';

    protected $fillable = [
        'id_usuario',
        'id_tipo_comercio',
        'nombre',
        'rtn',
        'descripcion',
        'logo',
        'banner',
        'documento_rtn',
        'documento_identidad',
        'terminos_aceptados_at',
        'tiempo_promedio_min',
        'costo_delivery_base',
        'porcentaje_comision',
        'estado_aprobacion',
        'esta_activado',
        'calificacion',
    ];

    protected function casts(): array
    {
        return [
            'terminos_aceptados_at' => 'datetime',
            'costo_delivery_base'   => 'float',
            'calificacion'          => 'float',
        ];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }

    public function tipo()
    {
        return $this->belongsTo(TipoComercio::class, 'id_tipo_comercio', 'id_tipo_comercio');
    }

    public function sucursales()
    {
        return $this->hasMany(Sucursal::class, 'id_comercio', 'id_comercio');
    }

    public function comisiones()
    {
        return $this->hasManyThrough(
            Comision::class,
            Pedido::class,
            'id_comercio',
            'id_pedido',
            'id_comercio',
            'id_pedido'
        );
    }

    public function especialidades()
    {
        return $this->belongsToMany(Especialidad::class, 'comercio_especialidad', 'id_comercio', 'id_especialidad');
    }

    public function productos()
    {
        return $this->hasMany(ComercioProducto::class, 'id_comercio', 'id_comercio');
    }

    // A dónde mandar al comercio después de guardar: el primer paso que le falta
    public function siguientePaso(): string
    {
        $pendiente = collect($this->pasos())->first(fn ($paso) => !$paso['hecho'] && $paso['ruta']);

        return $pendiente['ruta'] ?? route('comercio.tablero');
    }

    public function tieneDocumentos(): bool
    {
        return $this->documento_rtn && $this->documento_identidad;
    }

    // Pasos para completar la cuenta, en el mismo orden que se muestran en el tablero
    public function pasos(): array
    {
        $tieneHorario = HorarioSucursal::whereIn('id_sucursal', $this->sucursales()->select('id_sucursal'))->exists();

        return [
            [
                'titulo'      => 'Registra tu negocio',
                'descripcion' => 'Datos básicos y tipo de negocio.',
                'hecho'       => true,
                'ruta'        => null,
            ],
            [
                'titulo'      => 'Sube tus documentos',
                'descripcion' => 'Constancia de RTN e identidad del propietario.',
                'hecho'       => $this->tieneDocumentos() && $this->terminos_aceptados_at,
                'ruta'        => route('comercio.documentos'),
            ],
            [
                'titulo'      => 'Completa tu perfil',
                'descripcion' => 'Logo, descripción y tiempo de entrega.',
                'hecho'       => $this->logo && trim((string) $this->descripcion) !== '',
                'ruta'        => route('comercio.configuracion'),
            ],
            [
                'titulo'      => 'Agrega una sucursal',
                'descripcion' => 'Dirección y ubicación en el mapa.',
                'hecho'       => $this->sucursales()->exists(),
                'ruta'        => route('sucursales.index'),
            ],
            [
                'titulo'      => 'Define tus horarios',
                'descripcion' => 'Días y horas en que atiendes.',
                'hecho'       => $tieneHorario,
                'ruta'        => route('comercio.horarios'),
            ],
            [
                'titulo'      => 'Carga tu menú',
                'descripcion' => 'Productos con su precio.',
                'hecho'       => $this->productos()->exists(),
                'ruta'        => route('comercio.menu'),
            ],
            [
                'titulo'      => 'Aprobación de PideYa',
                'descripcion' => 'Un administrador revisa tus datos.',
                'hecho'       => $this->estado_aprobacion === 'aprobado',
                'ruta'        => null,
            ],
        ];
    }
}
