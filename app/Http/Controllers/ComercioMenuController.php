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

// Menú del comercio: toma productos del catálogo global y les pone su precio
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
            ->get()
            ->sortBy(fn ($item) => $item->producto?->nombre)
            ->groupBy(fn ($item) => $item->producto?->categoria?->nombre ?? 'Sin categoría');

        // Productos del catálogo que todavía no están en su menú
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
        $item->update($request->validated());

        return response()->json(['mensaje' => 'Producto actualizado.']);
    }

    public function disponible(Request $request, int $id)
    {
        $item = $this->comercioDe($request)->productos()->findOrFail($id);
        $item->update(['esta_disponible' => !$item->esta_disponible]);

        return response()->json([
            'mensaje' => $item->esta_disponible ? 'El producto vuelve a estar disponible.' : 'Producto marcado como agotado.',
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $item = $this->comercioDe($request)->productos()->findOrFail($id);

        // Si ya se vendió, se conserva para el historial de pedidos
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
