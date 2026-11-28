<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductoRequest;
use App\Models\Departamento;
use App\Models\Producto;
use Illuminate\Http\Request;

// Catálogo global de productos visto por el administrador.
// No pone precios (eso lo hace cada comercio en su menú); solo corrige u oculta productos.
class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $productos = Producto::with('categoria.departamento')
            ->withCount('comerciosProductos')
            ->when($request->filled('buscar'), fn ($q) => $q->where('nombre', 'like', '%' . $request->buscar . '%'))
            ->when($request->filled('categoria'), fn ($q) => $q->where('id_categoria', $request->categoria))
            ->when($request->input('estado') === 'ocultos', fn ($q) => $q->where('activo', false))
            ->when($request->input('estado') === 'visibles', fn ($q) => $q->where('activo', true))
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        $departamentos = Departamento::with(['categorias' => fn ($q) => $q->orderBy('orden')])->orderBy('orden')->get();

        return view('admin.productos', compact('productos', 'departamentos'));
    }

    public function update(ProductoRequest $request, Producto $producto)
    {
        $producto->update($request->validated());

        return response()->json(['mensaje' => 'Producto actualizado correctamente.']);
    }

    // Ocultar un producto lo saca del catálogo y de los menús que ve el cliente, sin borrar su historial
    public function alternar(Producto $producto)
    {
        $producto->update(['activo' => !$producto->activo]);

        return response()->json(['mensaje' => $producto->activo ? 'Producto visible otra vez.' : 'Producto ocultado.']);
    }

    public function destroy(Producto $producto)
    {
        if ($producto->comerciosProductos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: hay comercios que lo venden. Ocúltalo en su lugar.'], 422);
        }

        $producto->delete();

        return response()->json(['mensaje' => 'Producto eliminado correctamente.']);
    }
}
