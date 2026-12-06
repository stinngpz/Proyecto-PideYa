<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comercio;
use App\Models\ComercioProducto;
use App\Models\HorarioSucursal;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ComercioController extends Controller
{
    private const POR_PAGINA = 12;

    private function visibles()
    {
        return Comercio::where('estado_aprobacion', 'aprobado')->where('esta_activado', true);
    }

    private function url(?string $ruta): ?string
    {
        return $ruta ? asset('storage/' . $ruta) : null;
    }

    private function formato(Comercio $c): array
    {
        return [
            'id'                  => $c->id_comercio,
            'nombre'              => $c->nombre,
            'descripcion'         => $c->descripcion,
            'logo'                => $this->url($c->logo),
            'banner'              => $this->url($c->banner),
            'tipo'                => $c->tipo?->nombre,
            'es_restaurante'      => $c->tipo?->grupo === 'restaurante',
            'especialidades'      => $c->especialidades->pluck('nombre')->values(),
            'tiempo_promedio_min' => (int) $c->tiempo_promedio_min,
            'costo_delivery'      => (float) $c->costo_delivery_base,
            'calificacion'        => (float) $c->calificacion,
            'abierto'             => $c->sucursales->contains(fn ($s) => $s->estaAbierta()),
            // La promo más llamativa del comercio, para la etiqueta de la tarjeta
            'oferta'              => $c->ofertas->whereNull('codigo_cupon')
                ->sortByDesc(fn ($o) => $o->tipo_descuento === 'porcentaje' ? 1000 + (float) $o->descuento : (float) $o->descuento)
                ->first()?->etiqueta(),
            'cupon'               => $c->ofertas->whereNotNull('codigo_cupon')->first()?->codigo_cupon,
        ];
    }

    private function horarioHoy(Comercio $c): ?string
    {
        $hoy = array_keys(HorarioSucursal::DIAS)[now('America/Tegucigalpa')->dayOfWeekIso - 1];

        foreach ($c->sucursales as $sucursal) {
            $horario = $sucursal->horarios->firstWhere('dia_semana', $hoy);
            if ($horario) {
                return substr($horario->hora_apertura, 0, 5) . ' - ' . substr($horario->hora_cierre, 0, 5);
            }
        }

        return null;
    }

    private function conRelaciones()
    {
        return $this->visibles()->with([
            'tipo:id_tipo_comercio,nombre,grupo',
            'especialidades',
            'sucursales' => fn ($q) => $q->where('esta_activa', true)->with('horarios'),
            'ofertas'    => fn ($q) => $q->vigentes(),
        ]);
    }

    public function index(Request $request)
    {
        $request->validate([
            'tipo'         => ['nullable', 'integer'],
            'especialidad' => ['nullable', 'integer'],
            'ciudad'       => ['nullable', 'integer'],
            'zona'         => ['nullable', 'integer'],
            'buscar'       => ['nullable', 'string', 'max:80'],
            'max_tiempo'   => ['nullable', 'integer', 'min:1', 'max:240'],
            'max_costo'    => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'orden'        => ['nullable', 'in:calificacion,tiempo,costo'],
        ]);

        $consulta = $this->conRelaciones();

        if ($request->filled('tipo')) {
            $consulta->where('id_tipo_comercio', $request->integer('tipo'));
        }

        if ($request->filled('especialidad')) {
            $consulta->whereHas('especialidades', fn ($q) => $q->where('especialidades.id_especialidad', $request->integer('especialidad')));
        }

        if ($request->filled('zona') || $request->filled('ciudad')) {
            $consulta->whereHas('sucursales', function ($q) use ($request) {
                $q->where('esta_activa', true);

                if ($request->filled('zona')) {
                    $q->where('id_zona', $request->integer('zona'));
                } else {
                    $q->whereHas('zona', fn ($z) => $z->where('id_ciudad', $request->integer('ciudad')));
                }
            });
        }

        if ($request->filled('buscar')) {
            $texto = '%' . addcslashes(trim($request->input('buscar')), '%_\\') . '%';

            $consulta->where(function ($q) use ($texto) {
                $q->where('nombre', 'like', $texto)
                    ->orWhereHas('especialidades', fn ($e) => $e->where('nombre', 'like', $texto))
                    ->orWhereHas('productos', fn ($p) => $p->where('esta_disponible', true)
                        ->whereHas('producto', fn ($x) => $x->where('activo', true)->where('nombre', 'like', $texto)));
            });
        }

        if ($request->filled('max_tiempo')) {
            $consulta->where('tiempo_promedio_min', '<=', $request->integer('max_tiempo'));
        }

        if ($request->filled('max_costo')) {
            $consulta->where('costo_delivery_base', '<=', (float) $request->input('max_costo'));
        }

        match ($request->input('orden')) {
            'tiempo' => $consulta->orderBy('tiempo_promedio_min'),
            'costo'  => $consulta->orderBy('costo_delivery_base'),
            default  => $consulta->orderByDesc('calificacion'),
        };

        $pagina = $consulta->orderBy('nombre')
            ->paginate(self::POR_PAGINA)
            ->through(fn (Comercio $c) => $this->formato($c));

        // Si la búsqueda no encontró nada, se sugieren comercios relacionados
        if ($pagina->total() === 0 && $request->filled('buscar')) {
            return $pagina->toArray() + ['sugerencias' => $this->sugerencias($request->input('buscar'))];
        }

        return $pagina;
    }

    // "furo" -> Furiwa: se compara lo escrito con el nombre, las categorías y los productos de cada comercio.
    // similar_text da qué tanto se parecen dos textos (0 a 100 %). El nombre pesa más que los productos
    // y suma si empieza igual (las primeras 3 letras), que es el error más común al escribir.
    private function sugerencias(string $texto): array
    {
        $buscado = $this->normalizar($texto);
        $comercios = $this->conRelaciones()->with('productos.producto:id_producto,nombre')->get();

        $parecidos = $comercios
            ->map(function (Comercio $c) use ($buscado) {
                $grupos = [
                    [1.0, [$c->nombre]],
                    [0.9, array_merge([$c->tipo?->nombre], $c->especialidades->pluck('nombre')->all())],
                    [0.8, $c->productos->pluck('producto.nombre')->all()],
                ];

                $mejor = 0;
                foreach ($grupos as [$peso, $frases]) {
                    foreach (array_filter($frases) as $frase) {
                        foreach (array_merge([$frase], explode(' ', $frase)) as $palabra) {
                            $palabra = $this->normalizar($palabra);
                            if (strlen($palabra) < 3) {
                                continue;
                            }
                            similar_text($buscado, $palabra, $porcentaje);
                            $prefijo = substr($palabra, 0, 3) === substr($buscado, 0, 3) ? 15 : 0;
                            $mejor = max($mejor, ($porcentaje + $prefijo) * $peso);
                        }
                    }
                }

                return ['comercio' => $c, 'parecido' => $mejor];
            })
            ->filter(fn ($r) => $r['parecido'] >= 60)
            ->sortByDesc('parecido')
            ->take(4);

        if ($parecidos->isNotEmpty()) {
            return ['motivo' => 'parecidos', 'comercios' => $parecidos->map(fn ($r) => $this->formato($r['comercio']))->values()];
        }

        // Nada parecido: los mejor calificados
        return [
            'motivo'    => 'populares',
            'comercios' => $comercios->sortByDesc('calificacion')->take(4)->map(fn ($c) => $this->formato($c))->values(),
        ];
    }

    private function normalizar(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }

    public function show(string $id)
    {
        $comercio = $this->conRelaciones()->findOrFail($id);

        $ofertas = $comercio->ofertas()->vigentes()->with('ofertaProductos')->orderBy('fecha_fin')->get()
            ->map(fn ($o) => [
                'id'          => $o->id_oferta,
                'nombre'      => $o->nombre,
                'descripcion' => $o->descripcion,
                'etiqueta'    => $o->etiqueta(),
                'codigo'      => $o->codigo_cupon,
                'minimo'      => (float) $o->monto_minimo,
                'hasta'       => $o->fecha_fin->format('d/m'),
                'productos'   => $o->ofertaProductos->pluck('id_comercio_producto')->values(),
            ]);

        // Todas las sucursales activas, para marcarlas en el mapa de la página del comercio
        $sucursales = $comercio->sucursales->load('zona.ciudad')->map(fn ($s) => [
            'id'        => $s->id_sucursal,
            'nombre'    => $s->nombre,
            'direccion' => $s->direccion,
            'zona'      => trim(($s->zona?->nombre ?? '') . ', ' . ($s->zona?->ciudad?->nombre ?? ''), ', '),
            'latitud'   => (float) $s->latitud,
            'longitud'  => (float) $s->longitud,
            'abierta'   => $s->estaAbierta(),
        ])->values();

        return $this->formato($comercio) + [
            'horario_hoy' => $this->horarioHoy($comercio),
            'ofertas'     => $ofertas,
            'sucursales'  => $sucursales,
        ];
    }

    public function menu(string $id)
    {
        $comercio = $this->visibles()->findOrFail($id);

        $items = ComercioProducto::where('id_comercio', $comercio->id_comercio)
            ->whereHas('producto', fn ($q) => $q->where('activo', true))
            ->with('producto.categoria')
            // Solo cuentan los grupos que el cliente puede ver: con alguna opción disponible
            ->withCount(['grupos' => fn ($q) => $q->whereHas('opciones', fn ($o) => $o->where('esta_disponible', true))])
            ->get();

        // Productos que están en alguna promo vigente del comercio => etiqueta de la promo
        $enOferta = [];
        foreach ($comercio->ofertas()->vigentes()->automaticas()->with('ofertaProductos')->get() as $oferta) {
            foreach ($oferta->ofertaProductos as $op) {
                $enOferta[$op->id_comercio_producto] ??= $oferta->etiqueta();
            }
        }

        $categorias = $items
            ->groupBy(fn ($i) => $i->producto->categoria?->id_categoria ?? 0)
            ->map(function ($grupo) use ($enOferta) {
                $categoria = $grupo->first()->producto->categoria;

                return [
                    'id'        => $categoria?->id_categoria ?? 0,
                    'nombre'    => $categoria?->nombre ?? 'Otros',
                    'orden'     => $categoria?->orden ?? 999,
                    'productos' => $grupo
                        ->sortBy(fn ($i) => $i->producto->nombre)
                        ->map(fn (ComercioProducto $i) => [
                            'id'             => $i->id_comercio_producto,
                            'nombre'         => $i->producto->nombre,
                            'descripcion'    => $i->producto->descripcion,
                            'precio'         => (float) $i->precio,
                            'foto'           => $this->url($i->foto ?? $i->producto->foto),
                            'disponible'     => $i->esta_disponible && ($i->stock === null || $i->stock > 0),
                            'personalizable' => $i->grupos_count > 0,
                            'oferta'         => $enOferta[$i->id_comercio_producto] ?? null,
                        ])
                        ->values(),
                ];
            })
            ->sortBy([['orden', 'asc'], ['nombre', 'asc']])
            ->values();

        return ['categorias' => $categorias];
    }

    public function producto(string $id, string $producto)
    {
        $comercio = $this->visibles()->findOrFail($id);

        $item = ComercioProducto::where('id_comercio', $comercio->id_comercio)
            ->whereHas('producto', fn ($q) => $q->where('activo', true))
            ->with([
                'producto',
                'grupos.opciones' => fn ($q) => $q->where('esta_disponible', true)->orderBy('id_opcion'),
            ])
            ->findOrFail($producto);

        $grupos = $item->grupos
            ->filter(fn ($g) => $g->opciones->isNotEmpty())
            ->map(fn ($g) => [
                'id'          => $g->id_grupo,
                'nombre'      => $g->nombre,
                'tipo'        => $g->tipo,
                'obligatorio' => (bool) $g->obligatorio,
                'max'         => $g->tipo === 'unica' ? 1 : ($g->max_opciones ?: $g->opciones->count()),
                'opciones'    => $g->opciones->map(fn ($o) => [
                    'id'     => $o->id_opcion,
                    'nombre' => $o->nombre,
                    'precio' => (float) $o->precio_adicional,
                ])->values(),
            ])
            ->values();

        return [
            'id'          => $item->id_comercio_producto,
            'nombre'      => $item->producto->nombre,
            'descripcion' => $item->producto->descripcion,
            'precio'      => (float) $item->precio,
            'foto'        => $this->url($item->foto ?? $item->producto->foto),
            'disponible'  => $item->esta_disponible && ($item->stock === null || $item->stock > 0),
            'grupos'      => $grupos,
        ];
    }
}
