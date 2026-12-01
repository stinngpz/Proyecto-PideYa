<?php

namespace App\Http\Controllers;

use App\Helpers\ArchivoHelper;
use App\Http\Requests\ProductoRequest;
use App\Models\Departamento;
use App\Models\Producto;
use Illuminate\Http\Request;

// El admin no pone precios, eso lo hace cada comercio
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

    public function store(ProductoRequest $request)
    {
        $datos = $request->safe()->except('foto');

        if ($request->hasFile('foto')) {
            $datos['foto'] = ArchivoHelper::guardar($request->file('foto'), 'productos', 'public');
        }

        Producto::create($datos + ['activo' => true]);

        return response()->json(['mensaje' => 'Producto agregado. Ya lo pueden elegir los comercios en su menú.']);
    }

    public function update(ProductoRequest $request, Producto $producto)
    {
        $producto->update($request->safe()->except('foto'));

        return response()->json(['mensaje' => 'Producto actualizado correctamente.']);
    }

    // ocultar en vez de borrar para no perder el historial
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
