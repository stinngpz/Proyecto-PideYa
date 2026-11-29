<?php

namespace App\Http\Controllers;

use App\Models\Repartidor;
use App\Models\User;
use App\Models\Zona;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RepartidorController extends Controller
{
    public function index()
    {
        $repartidores = Repartidor::with(['usuario', 'zona'])
            ->orderByDesc('id_repartidor')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('repartidores.index', compact('repartidores'));
    }

    public function create()
    {
        $usuarios = User::whereDoesntHave('repartidor')
            ->orderBy('nombre')
            ->get();

        $zonas = Zona::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('repartidores.create', compact('usuarios', 'zonas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_usuario' => ['required', 'integer', 'exists:usuarios,id_usuario', 'unique:repartidores,id_usuario'],
            'id_zona' => ['nullable', 'integer', 'exists:zonas,id_zona'],
            'estado' => ['nullable', 'string', Rule::in(['ocupado', 'desconectado', 'disponible'])],
            'latitud_actual' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud_actual' => ['nullable', 'numeric', 'between:-180,180'],
            'ultima_actualizacion' => ['nullable', 'date'],
            'estado_aprobacion' => ['nullable', 'string', Rule::in(['pendiente', 'aprobado', 'rechazado'])],
        ]);

        $validated['estado'] = $validated['estado'] ?? 'disponible';
        $validated['estado_aprobacion'] = $validated['estado_aprobacion'] ?? 'pendiente';

        $repartidor = Repartidor::create($validated);

        return redirect()
            ->route('repartidores.edit', $repartidor)
            ->with('success', 'Repartidor registrado correctamente.');
    }

    public function show(Repartidor $repartidor)
    {
        return redirect()->route('repartidores.edit', $repartidor);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('repartidores.edit', compact('repartidor'));
    }

    public function edit(Repartidor $repartidor)
    {
        $usuarios = User::orderBy('nombre')->get();
        $zonas = Zona::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('repartidores.edit', compact('repartidor', 'usuarios', 'zonas'));
    }

    public function update(Request $request, Repartidor $repartidor)
    {
        $validated = $request->validate([
            'id_usuario' => [
                'required',
                'integer',
                'exists:usuarios,id_usuario',
                Rule::unique('repartidores', 'id_usuario')->ignore($repartidor->id_repartidor, 'id_repartidor'),
            ],
            'id_zona' => ['nullable', 'integer', 'exists:zonas,id_zona'],
            'estado' => ['required', 'string', Rule::in(['ocupado', 'desconectado', 'disponible'])],
            'latitud_actual' => ['nullable', 'numeric', 'between:-90,90'],
            'longitud_actual' => ['nullable', 'numeric', 'between:-180,180'],
            'ultima_actualizacion' => ['nullable', 'date'],
            'estado_aprobacion' => ['required', 'string', Rule::in(['pendiente', 'aprobado', 'rechazado'])],
        ]);

        $repartidor->update($validated);

        return redirect()
            ->route('repartidores.edit', $repartidor)
            ->with('success', 'Repartidor actualizado correctamente.');
    }

    public function destroy(Repartidor $repartidor)
    {
        $repartidor->delete();

        return redirect()
            ->route('repartidores.index')
            ->with('success', 'Repartidor eliminado correctamente.');
    }
}