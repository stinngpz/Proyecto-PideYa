<?php

namespace App\Http\Controllers;

use App\Models\Cai;
use App\Models\Factura;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FacturaController extends Controller
{
    public function index()
    {
        $facturas = Factura::with(['pedido', 'cai'])
            ->orderByDesc('id_factura')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('facturas.index', compact('facturas'));
    }

    public function create()
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $cais = Cai::orderByDesc('id_cai')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('facturas.create', compact('pedidos', 'cais'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_cai' => ['required', 'integer', 'exists:cai,id_cai'],
            'numero_cai' => ['required', 'string', 'max:40'],
            'correlativo' => [
                'required',
                'string',
                'size:16',
                Rule::unique('facturas', 'correlativo')->where(
                    fn ($query) => $query->where('id_cai', $request->input('id_cai'))
                ),
            ],
            'rtn_cliente' => ['nullable', 'string', 'size:14'],
            'nombre_cliente' => ['nullable', 'string', 'max:160'],
            'rtn_comercio' => ['required', 'string', 'size:14'],
            'importe_comida' => ['required', 'numeric', 'min:0'],
            'importe_envio' => ['required', 'numeric', 'min:0'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'importe_gravado_15' => ['required', 'numeric', 'min:0'],
            'importe_exento' => ['nullable', 'numeric', 'min:0'],
            'importe_exonerado' => ['nullable', 'numeric', 'min:0'],
            'isv_15' => ['required', 'numeric', 'min:0'],
            'propina' => ['nullable', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'estado' => ['nullable', 'string', Rule::in(['emitida', 'anulada'])],
            'fecha_emision' => ['nullable', 'date'],
        ]);

        $validated['nombre_cliente'] = $validated['nombre_cliente'] ?? 'Consumidor Final';
        $validated['descuento'] = $validated['descuento'] ?? 0;
        $validated['importe_exento'] = $validated['importe_exento'] ?? 0;
        $validated['importe_exonerado'] = $validated['importe_exonerado'] ?? 0;
        $validated['propina'] = $validated['propina'] ?? 0;
        $validated['estado'] = $validated['estado'] ?? 'emitida';
        $validated['fecha_emision'] = $validated['fecha_emision'] ?? now();

        $factura = Factura::create($validated);

        return redirect()
            ->route('facturas.edit', $factura)
            ->with('success', 'Factura registrada correctamente.');
    }

    public function show(Factura $factura)
    {
        return redirect()->route('facturas.edit', $factura);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('facturas.edit', compact('factura'));
    }

    public function edit(Factura $factura)
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $cais = Cai::orderByDesc('id_cai')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('facturas.edit', compact('factura', 'pedidos', 'cais'));
    }

    public function update(Request $request, Factura $factura)
    {
        $idCai = $request->input('id_cai', $factura->id_cai);

        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_cai' => ['required', 'integer', 'exists:cai,id_cai'],
            'numero_cai' => ['required', 'string', 'max:40'],
            'correlativo' => [
                'required',
                'string',
                'size:16',
                Rule::unique('facturas', 'correlativo')
                    ->where(fn ($query) => $query->where('id_cai', $idCai))
                    ->ignore($factura->id_factura, 'id_factura'),
            ],
            'rtn_cliente' => ['nullable', 'string', 'size:14'],
            'nombre_cliente' => ['nullable', 'string', 'max:160'],
            'rtn_comercio' => ['required', 'string', 'size:14'],
            'importe_comida' => ['required', 'numeric', 'min:0'],
            'importe_envio' => ['required', 'numeric', 'min:0'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'importe_gravado_15' => ['required', 'numeric', 'min:0'],
            'importe_exento' => ['nullable', 'numeric', 'min:0'],
            'importe_exonerado' => ['nullable', 'numeric', 'min:0'],
            'isv_15' => ['required', 'numeric', 'min:0'],
            'propina' => ['nullable', 'numeric', 'min:0'],
            'total' => ['required', 'numeric', 'min:0'],
            'estado' => ['required', 'string', Rule::in(['emitida', 'anulada'])],
            'fecha_emision' => ['nullable', 'date'],
        ]);

        $validated['nombre_cliente'] = $validated['nombre_cliente'] ?? 'Consumidor Final';
        $validated['descuento'] = $validated['descuento'] ?? 0;
        $validated['importe_exento'] = $validated['importe_exento'] ?? 0;
        $validated['importe_exonerado'] = $validated['importe_exonerado'] ?? 0;
        $validated['propina'] = $validated['propina'] ?? 0;
        $validated['fecha_emision'] = $validated['fecha_emision'] ?? $factura->fecha_emision;

        $factura->update($validated);

        return redirect()
            ->route('facturas.edit', $factura)
            ->with('success', 'Factura actualizada correctamente.');
    }

    public function destroy(Factura $factura)
    {
        $factura->delete();

        return redirect()
            ->route('facturas.index')
            ->with('success', 'Factura eliminada correctamente.');
    }
}