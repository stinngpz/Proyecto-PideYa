<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comercio;
use App\Models\ComercioProducto;
use App\Models\HorarioSucursal;
use Illuminate\Http\Request;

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
            'especialidades'      => $c->especialidades->pluck('nombre')->values(),
            'tiempo_promedio_min' => (int) $c->tiempo_promedio_min,
            'costo_delivery'      => (float) $c->costo_delivery_base,
            'calificacion'        => (float) $c->calificacion,
            'abierto'             => $c->sucursales->contains(fn ($s) => $s->estaAbierta()),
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
            'tipo:id_tipo_comercio,nombre',
            'especialidades',
            'sucursales' => fn ($q) => $q->where('esta_activa', true)->with('horarios'),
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

        return $consulta->orderBy('nombre')
            ->paginate(self::POR_PAGINA)
            ->through(fn (Comercio $c) => $this->formato($c));
    }

    public function show(string $id)
    {
        $comercio = $this->conRelaciones()->findOrFail($id);

        return $this->formato($comercio) + ['horario_hoy' => $this->horarioHoy($comercio)];
    }

    public function menu(string $id)
    {
        $comercio = $this->visibles()->findOrFail($id);

        $items = ComercioProducto::where('id_comercio', $comercio->id_comercio)
            ->whereHas('producto', fn ($q) => $q->where('activo', true))
            ->with('producto.categoria')
            ->withCount('grupos')
            ->get();

        $categorias = $items
            ->groupBy(fn ($i) => $i->producto->categoria?->id_categoria ?? 0)
            ->map(function ($grupo) {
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
