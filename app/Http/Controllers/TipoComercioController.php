<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipoComercioRequest;
use App\Models\Especialidad;
use App\Models\TipoComercio;

class TipoComercioController extends Controller
{
    public function index()
    {
        $tipos = TipoComercio::withCount([
                'comercios',
                'comercios as aprobados_count'  => fn ($query) => $query->where('estado_aprobacion', 'aprobado'),
                'comercios as pendientes_count' => fn ($query) => $query->where('estado_aprobacion', 'pendiente'),
            ])
            ->orderBy('nombre')
            ->get();

        $iconos = TipoComercio::ICONOS;
        $grupos = TipoComercio::GRUPOS;
        $especialidades = Especialidad::withCount('comercios')->orderBy('nombre')->get();

        return view('admin.tipos-comercio', compact('tipos', 'iconos', 'grupos', 'especialidades'));
    }

    public function store(TipoComercioRequest $request)
    {
        TipoComercio::create($request->validated());

        return response()->json(['mensaje' => 'Tipo de comercio registrado correctamente.'], 201);
    }

    public function update(TipoComercioRequest $request, TipoComercio $tipo)
    {
        $tipo->update($request->validated());

        return response()->json(['mensaje' => 'Tipo de comercio actualizado correctamente.']);
    }

    public function destroy(TipoComercio $tipo)
    {
        if ($tipo->comercios()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: hay comercios de este tipo.'], 422);
        }

        $tipo->delete();

        return response()->json(['mensaje' => 'Tipo de comercio eliminado correctamente.']);
    }
}
