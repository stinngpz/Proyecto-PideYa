<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Comercio;

class ComercioController extends Controller
{
    private const DIAS = [1 => 'lunes', 2 => 'martes', 3 => 'miercoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sabado', 7 => 'domingo'];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $comercios = Comercio::with('tipo:id_tipo_comercio,nombre')->select(['id_comercio','id_tipo_comercio','nombre','descripcion','logo','tiempo_promedio_min','costo_delivery_base','calificacion'])->where('estado_aprobacion','aprobado')->where('esta_activado',true);

        if($request->filled('tipo')){
            $comercios->where('id_tipo_comercio',$request->input('tipo'));
        }
        if($request->filled('buscar')){
            $comercios->where('nombre','like','%'.$request->input('buscar').'%');
        }
        return $comercios->orderBy('nombre')->paginate(12)->through(function (Comercio $c) {
            $c->logo = $this->urlArchivo($c->logo);
            return $c;
        });
    }

    /**
     * Store a newly created resource in storage.
     */


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $comercio = Comercio::with('tipo:id_tipo_comercio,nombre')
            ->select(['id_comercio', 'id_tipo_comercio', 'nombre', 'descripcion', 'logo', 'banner', 'tiempo_promedio_min', 'costo_delivery_base', 'calificacion'])
            ->where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', true)
            ->findOrFail($id);

        $comercio->logo   = $this->urlArchivo($comercio->logo);
        $comercio->banner = $this->urlArchivo($comercio->banner);

        return response()->json(array_merge(
            $comercio->toArray(),
            $this->menu($comercio->id_comercio),
            $this->sucursalesYHorarios($comercio->id_comercio)
        ));
    }

    /**
     * Update the specified resource in storage.
     */

    /**
     * Remove the specified resource from storage.
     */

    private function urlArchivo(?string $ruta): ?string
    {
        if (!$ruta) return null;

        return str_starts_with($ruta, 'http') ? $ruta : asset('storage/' . $ruta);
    }

    private function menu(int $idComercio): array
    {
        $filas = DB::table('comercio_productos as cp')
            ->join('productos as p', 'p.id_producto', '=', 'cp.id_producto')
            ->join('categorias as c', 'c.id_categoria', '=', 'p.id_categoria')
            ->where('cp.id_comercio', $idComercio)
            ->where('cp.esta_disponible', true)
            ->where('p.activo', true)
            ->where(fn ($q) => $q->whereNull('cp.stock')->orWhere('cp.stock', '>', 0))
            ->orderBy('c.orden')->orderBy('c.nombre')->orderBy('p.nombre')
            ->get([
                'cp.id_comercio_producto', 'cp.precio',
                DB::raw('COALESCE(cp.foto, p.foto) as foto'),
                'p.nombre', 'p.descripcion',
                'c.id_categoria', 'c.nombre as categoria',
            ]);

        $grupos = DB::table('grupos_opciones')
            ->whereIn('id_comercio_producto', $filas->pluck('id_comercio_producto'))
            ->get()
            ->groupBy('id_comercio_producto');

        $opciones = DB::table('opciones_producto')
            ->whereIn('id_grupo', $grupos->flatten()->pluck('id_grupo'))
            ->where('esta_disponible', true)
            ->orderBy('id_opcion')
            ->get()
            ->groupBy('id_grupo');

        $categorias = [];

        foreach ($filas as $f) {
            $categorias[$f->id_categoria] ??= [
                'id_categoria' => $f->id_categoria,
                'nombre'       => $f->categoria,
                'productos'    => [],
            ];

            $categorias[$f->id_categoria]['productos'][] = [
                'id_comercio_producto' => $f->id_comercio_producto,
                'nombre'               => $f->nombre,
                'descripcion'          => $f->descripcion,
                'foto'                 => $this->urlArchivo($f->foto),
                'precio'               => (float) $f->precio,
                'grupos'               => ($grupos[$f->id_comercio_producto] ?? collect())->map(fn ($g) => [
                    'id_grupo'     => $g->id_grupo,
                    'nombre'       => $g->nombre,
                    'tipo'         => $g->tipo,
                    'obligatorio'  => (bool) $g->obligatorio,
                    'max_opciones' => $g->max_opciones,
                    'opciones'     => ($opciones[$g->id_grupo] ?? collect())->map(fn ($o) => [
                        'id_opcion'        => $o->id_opcion,
                        'nombre'           => $o->nombre,
                        'precio_adicional' => (float) $o->precio_adicional,
                    ])->values(),
                ])->values(),
            ];
        }

        return ['categorias' => array_values($categorias)];
    }

    private function sucursalesYHorarios(int $idComercio): array
    {
        $ahora = now('America/Tegucigalpa');
        $hoy   = self::DIAS[$ahora->dayOfWeekIso];
        $ayer  = self::DIAS[$ahora->copy()->subDay()->dayOfWeekIso];
        $hora  = $ahora->format('H:i:s');

        $sucursales = DB::table('sucursales')
            ->where('id_comercio', $idComercio)
            ->where('esta_activa', true)
            ->get(['id_sucursal', 'nombre', 'direccion', 'latitud', 'longitud', 'telefono']);

        $horarios = DB::table('horarios_sucursal')
            ->whereIn('id_sucursal', $sucursales->pluck('id_sucursal'))
            ->get()
            ->groupBy('id_sucursal');

        $abierto = false;

        $sucursales = $sucursales->map(function ($s) use ($horarios, $hoy, $ayer, $hora, &$abierto) {
            $propios = $horarios[$s->id_sucursal] ?? collect();

            $abiertaAhora = $propios->contains(function ($h) use ($hoy, $ayer, $hora) {
                $cruzaMedianoche = $h->hora_cierre <= $h->hora_apertura;

                if ($h->dia_semana === $hoy) {
                    return $cruzaMedianoche
                        ? $hora >= $h->hora_apertura
                        : ($hora >= $h->hora_apertura && $hora < $h->hora_cierre);
                }

                return $h->dia_semana === $ayer && $cruzaMedianoche && $hora < $h->hora_cierre;
            });

            $abierto = $abierto || $abiertaAhora;

            return [
                'id_sucursal' => $s->id_sucursal,
                'nombre'      => $s->nombre,
                'direccion'   => $s->direccion,
                'latitud'     => (float) $s->latitud,
                'longitud'    => (float) $s->longitud,
                'telefono'    => $s->telefono,
                'abierta'     => $abiertaAhora,
                'horarios'    => $propios->map(fn ($h) => [
                    'dia'      => $h->dia_semana,
                    'apertura' => substr($h->hora_apertura, 0, 5),
                    'cierre'   => substr($h->hora_cierre, 0, 5),
                ])->values(),
            ];
        })->values();

        return ['abierto' => $abierto, 'sucursales' => $sucursales];
    }
}