<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Models\Comercio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarritoController extends Controller
{
    public function index()
    {
        $carritos = Carrito::with(['cliente', 'comercio', 'items'])
            ->latest('id_carrito')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('carritos.index', compact('carritos'));
    }

    public function create()
    {
        $clientes = User::whereDoesntHave('carrito')
            ->orderBy('nombre')
            ->get();

        $comercios = Comercio::orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('carritos.create', compact('clientes', 'comercios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_cliente' => ['required', 'integer', 'exists:usuarios,id_usuario', 'unique:carritos,id_cliente'],
            'id_comercio' => ['required', 'integer', 'exists:comercios,id_comercio'],
            'expira_en' => ['required', 'date'],
        ]);

        $carrito = Carrito::create($validated);

        return redirect()
            ->route('carritos.edit', $carrito)
            ->with('success', 'Carrito creado correctamente.');
    }

    public function show(Carrito $carrito)
    {
        return redirect()->route('carritos.edit', $carrito);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('carritos.edit', compact('carrito'));
    }

    public function edit(Carrito $carrito)
    {
        $carrito->load(['cliente', 'comercio', 'items']);
        $clientes = User::orderBy('nombre')->get();
        $comercios = Comercio::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('carritos.edit', compact('carrito', 'clientes', 'comercios'));
    }

    public function update(Request $request, Carrito $carrito)
    {
        $validated = $request->validate([
            'id_cliente' => [
                'required',
                'integer',
                'exists:usuarios,id_usuario',
                Rule::unique('carritos', 'id_cliente')->ignore($carrito->id_carrito, 'id_carrito'),
            ],
            'id_comercio' => ['required', 'integer', 'exists:comercios,id_comercio'],
            'expira_en' => ['required', 'date'],
        ]);

        $carrito->update($validated);

        return redirect()
            ->route('carritos.edit', $carrito)
            ->with('success', 'Carrito actualizado correctamente.');
    }

    public function destroy(Carrito $carrito)
    {
        $carrito->delete();

        return redirect()
            ->route('carritos.index')
            ->with('success', 'Carrito eliminado correctamente.');
    }
}