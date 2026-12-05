<?php

namespace App\Http\Controllers;

use App\Helpers\ArchivoHelper;
use App\Http\Requests\MenuProductoActualizarRequest;
use App\Http\Requests\MenuProductoRequest;
use App\Models\Comercio;
use App\Models\Departamento;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ComercioMenuController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        return $request->user()->comercio
            ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');
    }

    public function index(Request $request)
    {
        $comercio = $this->comercioDe($request);

        $menu = $comercio->productos()
            ->with('producto.categoria')
            ->withCount('grupos')
            ->get()
            ->sortBy(fn ($item) => $item->producto?->nombre)
            ->groupBy(fn ($item) => $item->producto?->categoria?->nombre ?? 'Sin categoría');

        $yaTiene = $comercio->productos()->pluck('id_producto');
        $catalogo = Producto::where('activo', true)
            ->whereNotIn('id_producto', $yaTiene)
            ->with('categoria')
            ->orderBy('nombre')
            ->get()
            ->groupBy(fn ($producto) => $producto->categoria?->nombre ?? 'Sin categoría');

        $departamentos = Departamento::with(['categorias' => fn ($q) => $q->orderBy('orden')])
            ->where('activo', true)
            ->orderBy('orden')
            ->get();

        $total = $comercio->productos()->count();
        $disponibles = $comercio->productos()->where('esta_disponible', true)->count();

        return view('comercio.menu.index', compact('menu', 'catalogo', 'departamentos', 'total', 'disponibles'));
    }

    public function store(MenuProductoRequest $request)
    {
        $comercio = $this->comercioDe($request);
        $datos = $request->validated();

        DB::transaction(function () use ($comercio, $datos, $request) {
            // Si el producto no existe en el catálogo, se agrega para que otros comercios lo puedan usar
            $idProducto = $datos['modo'] === 'nuevo'
                ? Producto::create([
                    'id_categoria' => $datos['id_categoria'],
                    'nombre'       => $datos['nombre'],
                    'descripcion'  => $datos['descripcion'] ?? null,
                    'activo'       => true,
                ])->id_producto
                : $datos['id_producto'];

            $comercio->productos()->create([
                'id_producto'     => $idProducto,
                'precio'          => $datos['precio'],
                'stock'           => $datos['stock'] ?? null,
                'esta_disponible' => true,
                'foto'            => $request->hasFile('foto')
                    ? ArchivoHelper::guardar($request->file('foto'), 'productos', 'public')
                    : null,
            ]);
        });

        return response()->json(['mensaje' => 'Producto agregado a tu menú.'], 201);
    }

    public function update(MenuProductoActualizarRequest $request, int $id)
    {
        $item = $this->comercioDe($request)->productos()->findOrFail($id);
        $datos = $request->validated();

        // Con inventario, el stock manda: 0 lo deja agotado y más de 0 lo vuelve a habilitar
        if (isset($datos['stock'])) {
            $datos['esta_disponible'] = $datos['stock'] > 0;
        }
        $item->update($datos);

        return response()->json(['mensaje' => 'Producto actualizado.']);
    }

    public function disponible(Request $request, int $id)
    {
        $item = $this->comercioDe($request)->productos()->findOrFail($id);

        if (!$item->esta_disponible && $item->stock !== null && $item->stock <= 0) {
            return response()->json(['errors' => ['stock' => ['Ponle stock mayor a 0 y guarda para volver a venderlo.']]], 422);
        }

        // Al marcarlo agotado, un producto con inventario queda en 0
        $item->update([
            'esta_disponible' => !$item->esta_disponible,
            'stock'           => $item->esta_disponible && $item->stock !== null ? 0 : $item->stock,
        ]);

        return response()->json([
            'mensaje' => $item->esta_disponible ? 'El producto vuelve a estar disponible.' : 'Producto marcado como agotado.',
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $item = $this->comercioDe($request)->productos()->findOrFail($id);

        // si ya se vendio no se borra
        if ($item->detallesPedido()->exists()) {
            return response()->json(['message' => 'Este producto ya tiene pedidos; márcalo como agotado en lugar de quitarlo.'], 422);
        }

        if ($item->foto) {
            Storage::disk('public')->delete($item->foto);
        }
        $item->delete();

        return response()->json(['mensaje' => 'Producto quitado de tu menú.']);
    }
}
