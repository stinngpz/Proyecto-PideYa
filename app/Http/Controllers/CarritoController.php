<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarritoItemRequest;
use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\CarritoItemOpcion;
use App\Models\ComercioProducto;
use App\Models\GrupoOpcion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CarritoController extends Controller
{
    private const HORAS_VIGENCIA = 2;

    private function carritoDe(Request $request): ?Carrito
    {
        $carrito = Carrito::where('id_cliente', $request->user()->id_usuario)->first();

        if ($carrito && $carrito->expira_en->isPast()) {
            $carrito->delete();
            return null;
        }

        return $carrito;
    }

    private function respuesta(?Carrito $carrito, ?string $mensaje = null, int $estado = 200)
    {
        if (!$carrito) {
            return response()->json(['mensaje' => $mensaje, 'carrito' => null], $estado);
        }

        $carrito->load(['comercio', 'items.comercioProducto.producto', 'items.opciones']);

        $precios = DB::table('opciones_producto')
            ->whereIn('id_opcion', $carrito->items->flatMap->opciones->pluck('id_opcion'))
            ->get(['id_opcion', 'nombre', 'precio_adicional'])
            ->keyBy('id_opcion');

        $items = $carrito->items->map(function (CarritoItem $item) use ($precios) {
            $opciones = $item->opciones->map(fn ($o) => [
                'id'     => $o->id_opcion,
                'nombre' => $precios[$o->id_opcion]->nombre ?? '',
                'precio' => (float) ($precios[$o->id_opcion]->precio_adicional ?? 0),
            ])->values();

            $unitario = (float) $item->comercioProducto->precio + $opciones->sum('precio');

            return [
                'id'         => $item->id_item,
                'producto'   => $item->comercioProducto->producto?->nombre,
                'foto'       => $item->comercioProducto->foto ? asset('storage/' . $item->comercioProducto->foto) : null,
                'cantidad'   => $item->cantidad,
                'notas'      => $item->notas_comercio,
                'opciones'   => $opciones,
                'unitario'   => $unitario,
                'subtotal'   => round($unitario * $item->cantidad, 2),
                'disponible' => (bool) $item->comercioProducto->esta_disponible,
            ];
        })->values();

        return response()->json([
            'mensaje' => $mensaje,
            'carrito' => [
                'id'        => $carrito->id_carrito,
                'comercio'  => ['id' => $carrito->id_comercio, 'nombre' => $carrito->comercio?->nombre],
                'items'     => $items,
                'cantidad'  => $items->sum('cantidad'),
                'subtotal'  => round($items->sum('subtotal'), 2),
                'expira_en' => $carrito->expira_en->toIso8601String(),
            ],
        ], $estado);
    }

    public function show(Request $request)
    {
        return $this->respuesta($this->carritoDe($request));
    }

    public function agregar(CarritoItemRequest $request)
    {
        $datos = $request->validated();
        $producto = ComercioProducto::with(['producto', 'comercio'])->findOrFail($datos['id_comercio_producto']);

        if (!$producto->esta_disponible || !$producto->producto?->activo || $producto->comercio?->estado_aprobacion !== 'aprobado') {
            return response()->json(['message' => 'Este producto no está disponible en este momento.'], 422);
        }

        $opciones = array_map('intval', $datos['opciones'] ?? []);
        $validas = DB::table('opciones_producto')
            ->join('grupos_opciones', 'grupos_opciones.id_grupo', '=', 'opciones_producto.id_grupo')
            ->where('grupos_opciones.id_comercio_producto', $producto->id_comercio_producto)
            ->where('opciones_producto.esta_disponible', true)
            ->whereIn('opciones_producto.id_opcion', $opciones)
            ->count();

        if ($validas !== count($opciones)) {
            return response()->json(['message' => 'Alguna de las opciones elegidas no es válida para este producto.'], 422);
        }

        $grupos = GrupoOpcion::with(['opciones' => fn ($q) => $q->where('esta_disponible', true)])
            ->where('id_comercio_producto', $producto->id_comercio_producto)
            ->get();

        foreach ($grupos as $grupo) {
            $elegidas = $grupo->opciones->whereIn('id_opcion', $opciones)->count();
            $max = $grupo->tipo === 'unica' ? 1 : ($grupo->max_opciones ?: $grupo->opciones->count());

            if ($grupo->obligatorio && $grupo->opciones->isNotEmpty() && $elegidas === 0) {
                return response()->json(['message' => 'Elige una opción en «' . $grupo->nombre . '».'], 422);
            }

            if ($elegidas > $max) {
                return response()->json(['message' => 'En «' . $grupo->nombre . '» puedes elegir hasta ' . $max . '.'], 422);
            }
        }

        $carrito = $this->carritoDe($request);

        if ($carrito && $carrito->id_comercio !== $producto->id_comercio) {
            if (!$request->boolean('reemplazar')) {
                return response()->json([
                    'message'   => 'Tu carrito tiene productos de ' . $carrito->comercio?->nombre . '. ¿Quieres vaciarlo y empezar uno nuevo?',
                    'reemplazar' => true,
                ], 409);
            }
            $carrito->delete();
            $carrito = null;
        }

        $carrito = DB::transaction(function () use ($request, $carrito, $producto, $datos, $opciones) {
            $carrito ??= Carrito::create([
                'id_cliente'  => $request->user()->id_usuario,
                'id_comercio' => $producto->id_comercio,
                'expira_en'   => now()->addHours(self::HORAS_VIGENCIA),
            ]);

            $existente = empty($opciones) && empty($datos['notas'])
                ? $carrito->items()
                    ->where('id_comercio_producto', $producto->id_comercio_producto)
                    ->whereNull('notas_comercio')
                    ->whereDoesntHave('opciones')
                    ->first()
                : null;

            if ($existente) {
                $existente->update(['cantidad' => min(50, $existente->cantidad + ($datos['cantidad'] ?? 1))]);
            } else {
                $item = $carrito->items()->create([
                    'id_comercio'          => $producto->id_comercio,
                    'id_comercio_producto' => $producto->id_comercio_producto,
                    'cantidad'             => $datos['cantidad'] ?? 1,
                    'notas_comercio'       => $datos['notas'] ?? null,
                ]);

                foreach ($opciones as $idOpcion) {
                    CarritoItemOpcion::create(['id_carrito_item' => $item->id_item, 'id_opcion' => $idOpcion]);
                }
            }

            $carrito->update(['expira_en' => now()->addHours(self::HORAS_VIGENCIA)]);

            return $carrito;
        });

        return $this->respuesta($carrito, 'Agregado al carrito.', 201);
    }

    public function cantidad(Request $request, int $id)
    {
        $request->validate(['cantidad' => ['required', 'integer', 'min:1', 'max:50']]);

        $carrito = $this->carritoDe($request) ?? abort(404);
        $carrito->items()->findOrFail($id)->update(['cantidad' => $request->integer('cantidad')]);
        $carrito->update(['expira_en' => now()->addHours(self::HORAS_VIGENCIA)]);

        return $this->respuesta($carrito, 'Cantidad actualizada.');
    }

    public function quitar(Request $request, int $id)
    {
        $carrito = $this->carritoDe($request) ?? abort(404);
        $carrito->items()->findOrFail($id)->delete();

        if (!$carrito->items()->exists()) {
            $carrito->delete();
            return $this->respuesta(null, 'Tu carrito quedó vacío.');
        }

        return $this->respuesta($carrito, 'Producto quitado.');
    }

    public function vaciar(Request $request)
    {
        $this->carritoDe($request)?->delete();

        return $this->respuesta(null, 'Carrito vaciado.');
    }
}
