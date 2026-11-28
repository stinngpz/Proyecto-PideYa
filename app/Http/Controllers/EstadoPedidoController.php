<?php

namespace App\Http\Controllers;

use App\Models\EstadoPedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EstadoPedidoController extends Controller
{
    public function index()
    {
        $estadosPedido = EstadoPedido::orderBy('orden')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('estados-pedido.index', compact('estadosPedido'));
    }

    public function create()
    {
        // cambiar el nombre de esta vista tambien si es necesario
        // return view('estados-pedido.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('estados_pedido', 'nombre')],
            'orden' => ['required', 'integer', 'min:0', 'max:255', Rule::unique('estados_pedido', 'orden')],
        ]);

        $estadoPedido = EstadoPedido::create($validated);

        return redirect()
            ->route('estados-pedido.edit', $estadoPedido)
            ->with('success', 'Estado de pedido creado correctamente.');
    }

    public function show(EstadoPedido $estadoPedido)
    {

    //cambiar
    //return redirect()->route('estados-pedido.edit', $estadoPedido);
    }


    public function edit(EstadoPedido $estadoPedido)
    {
        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('estados-pedido.edit', compact('estadoPedido'));
    }

    public function update(Request $request, EstadoPedido $estadoPedido)
    {
        $validated = $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:50',
                Rule::unique('estados_pedido', 'nombre')->ignore($estadoPedido->id_estado, 'id_estado'),
            ],
            'orden' => [
                'required',
                'integer',
                'min:0',
                'max:255',
                Rule::unique('estados_pedido', 'orden')->ignore($estadoPedido->id_estado, 'id_estado'),
            ],
        ]);

        $estadoPedido->update($validated);

        return redirect()
            ->route('estados-pedido.edit', $estadoPedido)
            ->with('success', 'Estado de pedido actualizado correctamente.');
    }

    public function destroy(EstadoPedido $estadoPedido)
    {
        $estadoPedido->delete();

        return redirect()
            ->route('estados-pedido.index')
            ->with('success', 'Estado de pedido eliminado correctamente.');
    }
}