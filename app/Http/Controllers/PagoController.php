<?php

namespace App\Http\Controllers;

use App\Models\Cupon;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PagoController extends Controller
{
    public function index()
    {
        $pagos = Pago::with(['pedido', 'cupon'])
            ->orderByDesc('id_pago')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('pagos.index', compact('pagos'));
    }

    public function create()
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $cupones = Cupon::orderByDesc('id_cupon')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('pagos.create', compact('pedidos', 'cupones'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_cupon' => ['nullable', 'integer', 'exists:cupones,id_cupon'],
            'metodo' => ['required', 'string', Rule::in(['tarjeta', 'simulado'])],
            'monto' => ['required', 'numeric', 'min:0'],
            'transaccion_id' => ['nullable', 'string', 'max:80'],
            'estado' => ['nullable', 'string', Rule::in(['pendiente', 'pagado', 'fallido', 'reembolsado'])],
            'fecha_pago' => ['nullable', 'date'],
        ]);

        $validated['estado'] = $validated['estado'] ?? 'pendiente';

        $pago = Pago::create($validated);

        return redirect()
            ->route('pagos.edit', $pago)
            ->with('success', 'Pago registrado correctamente.');
    }

    public function show(Pago $pago)
    {
        return redirect()->route('pagos.edit', $pago);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('pagos.edit', compact('pago'));
    }

    public function edit(Pago $pago)
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $cupones = Cupon::orderByDesc('id_cupon')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('pagos.edit', compact('pago', 'pedidos', 'cupones'));
    }

    public function update(Request $request, Pago $pago)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_cupon' => ['nullable', 'integer', 'exists:cupones,id_cupon'],
            'metodo' => ['required', 'string', Rule::in(['tarjeta', 'simulado'])],
            'monto' => ['required', 'numeric', 'min:0'],
            'transaccion_id' => ['nullable', 'string', 'max:80'],
            'estado' => ['required', 'string', Rule::in(['pendiente', 'pagado', 'fallido', 'reembolsado'])],
            'fecha_pago' => ['nullable', 'date'],
        ]);

        $pago->update($validated);

        return redirect()
            ->route('pagos.edit', $pago)
            ->with('success', 'Pago actualizado correctamente.');
    }

    public function destroy(Pago $pago)
    {
        $pago->delete();

        return redirect()
            ->route('pagos.index')
            ->with('success', 'Pago eliminado correctamente.');
    }
}