<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComercioRequest;
use App\Models\Comercio;
use App\Models\TipoComercio;
use App\Models\User;
use Illuminate\Database\QueryException;

class ComercioController extends Controller
{
    public function index()
    {
        $comercios = Comercio::with(['usuario', 'tipo'])
            ->orderByDesc('id_comercio')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('comercios.index', compact('comercios'));
    }

    public function create()
    {
        // Solo usuarios con rol comercio que todavía no tienen negocio
        $usuarios = User::where('rol', 'comercio')
            ->whereDoesntHave('comercio')
            ->orderBy('nombre')
            ->get();
        $tiposComercio = TipoComercio::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('comercios.create', compact('usuarios', 'tiposComercio'));
    }

    public function store(ComercioRequest $request)
    {
        $validated = $request->validated();
        $validated['tiempo_promedio_min'] = $validated['tiempo_promedio_min'] ?? 30;
        $validated['costo_delivery_base'] = $validated['costo_delivery_base'] ?? 0;
        $validated['porcentaje_comision'] = $validated['porcentaje_comision'] ?? 15.00;
        $validated['esta_activado'] = $validated['esta_activado'] ?? true;
        // Todo comercio nuevo espera la aprobación del admin
        $validated['estado_aprobacion'] = 'pendiente';

        $comercio = Comercio::create($validated);

        return redirect()
            ->route('comercios.edit', $comercio)
            ->with('success', 'Comercio registrado correctamente.');
    }

    public function show(Comercio $comercio)
    {
        return redirect()->route('comercios.edit', $comercio);
    }

    public function edit(Comercio $comercio)
    {
        $usuarios = User::where('rol', 'comercio')->orderBy('nombre')->get();
        $tiposComercio = TipoComercio::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('comercios.edit', compact('comercio', 'usuarios', 'tiposComercio'));
    }

    public function update(ComercioRequest $request, Comercio $comercio)
    {
        $validated = $request->validated();
        $validated['tiempo_promedio_min'] = $validated['tiempo_promedio_min'] ?? 30;
        $validated['costo_delivery_base'] = $validated['costo_delivery_base'] ?? 0;
        $validated['porcentaje_comision'] = $validated['porcentaje_comision'] ?? 15.00;
        $validated['esta_activado'] = $validated['esta_activado'] ?? $comercio->esta_activado;

        $comercio->update($validated);

        return redirect()
            ->route('comercios.edit', $comercio)
            ->with('success', 'Comercio actualizado correctamente.');
    }

    public function destroy(Comercio $comercio)
    {
        // Un comercio tiene sucursales, productos, pedidos, ofertas...
        // Si la base lo impide, se avisa en vez de mostrar el error de MySQL
        try {
            $comercio->delete();
        } catch (QueryException $e) {
            return back()->with('error', 'No se puede eliminar: el comercio ya tiene datos registrados. Puedes desactivarlo.');
        }

        return redirect()
            ->route('comercios.index')
            ->with('success', 'Comercio eliminado correctamente.');
    }
}
