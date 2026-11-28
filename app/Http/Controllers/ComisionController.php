<?php

namespace App\Http\Controllers;

use App\Models\Comision;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ComisionController extends Controller
{
    public function index()
    {
        $comisiones = Comision::with('pedido')
            ->latest('id_comision')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('comisiones.index', compact('comisiones'));
    }

    public function create()
    {
        $pedidos = Pedido::whereDoesntHave('comision')
            ->orderByDesc('id_pedido')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('comisiones.create', compact('pedidos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido', 'unique:comisiones,id_pedido'],
            'porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'base_comision' => ['required', 'numeric', 'min:0'],
            'monto_comision' => ['nullable', 'numeric', 'min:0'],
        ]);

        $montoCalculado = round(((float) $validated['base_comision']) * ((float) $validated['porcentaje']) / 100, 2);

        if (isset($validated['monto_comision'])) {
            if (abs(((float) $validated['monto_comision']) - $montoCalculado) > 0.01) {
                return back()
                    ->withErrors(['monto_comision' => 'El monto de comisión debe coincidir con base_comision * porcentaje / 100.'])
                    ->withInput();
            }
        } else {
            $validated['monto_comision'] = $montoCalculado;
        }

        $comision = Comision::create($validated);

        return redirect()
            ->route('comisiones.show', $comision)
            ->with('success', 'Comisión registrada correctamente.');
    }

    public function show(Comision $comision)
    {
        $comision->load('pedido');

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('comisiones.edit', $comision));
    }

    public function update(Request $request, Comision $comision)
    {
        $validated = $request->validate([
            'id_pedido' => [
                'sometimes',
                'required',
                'integer',
                'exists:pedidos,id_pedido',
                Rule::unique('comisiones', 'id_pedido')->ignore($comision->id_comision, 'id_comision'),
            ],
            'porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'base_comision' => ['required', 'numeric', 'min:0'],
            'monto_comision' => ['nullable', 'numeric', 'min:0'],
        ]);

        $montoCalculado = round(((float) $validated['base_comision']) * ((float) $validated['porcentaje']) / 100, 2);

        if (isset($validated['monto_comision'])) {
            if (abs(((float) $validated['monto_comision']) - $montoCalculado) > 0.01) {
                return back()
                    ->withErrors(['monto_comision' => 'El monto de comisión debe coincidir con base_comision * porcentaje / 100.'])
                    ->withInput();
            }
        } else {
            $validated['monto_comision'] = $montoCalculado;
        }

        $comision->update($validated);

        return redirect()
            ->route('comisiones.show', $comision)
            ->with('success', 'Comisión actualizada correctamente.');
    }

    public function destroy(Comision $comision)
    {
        $comision->delete();

        return redirect()
            ->route('comisiones.index')
            ->with('success', 'Comisión eliminada correctamente.');
    }
}