<?php

namespace App\Http\Controllers;

use App\Models\HorarioSucursal;
use App\Models\Sucursal;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HorarioSucursalController extends Controller
{
    public function index()
    {
        $horarios = HorarioSucursal::with('sucursal')
            ->orderByDesc('id_horario_sucursal')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('horarios-sucursal.index', compact('horarios'));
    }

    public function create()
    {
        $sucursales = Sucursal::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('horarios-sucursal.create', compact('sucursales'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id_sucursal'],
            'dia_semana' => [
                'required',
                'string',
                Rule::in(['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo']),
                Rule::unique('horarios_sucursal', 'dia_semana')->where(
                    fn ($query) => $query->where('id_sucursal', $request->input('id_sucursal'))
                ),
            ],
            'hora_apertura' => ['required', 'date_format:H:i'],
            'hora_cierre' => ['required', 'date_format:H:i', 'after:hora_apertura'],
        ]);

        $horario = HorarioSucursal::create($validated);

        return redirect()
            ->route('horarios-sucursal.edit', $horario)
            ->with('success', 'Horario de sucursal creado correctamente.');
    }

    public function show(HorarioSucursal $horarioSucursal)
    {
        return redirect()->route('horarios-sucursal.edit', $horarioSucursal);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('horarios-sucursal.edit', compact('horarioSucursal'));
    }

    public function edit(HorarioSucursal $horarioSucursal)
    {
        $sucursales = Sucursal::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('horarios-sucursal.edit', compact('horarioSucursal', 'sucursales'));
    }

    public function update(Request $request, HorarioSucursal $horarioSucursal)
    {
        $idSucursal = $request->input('id_sucursal', $horarioSucursal->id_sucursal);

        $validated = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id_sucursal'],
            'dia_semana' => [
                'required',
                'string',
                Rule::in(['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo']),
                Rule::unique('horarios_sucursal', 'dia_semana')
                    ->where(fn ($query) => $query->where('id_sucursal', $idSucursal))
                    ->ignore($horarioSucursal->id_horario_sucursal, 'id_horario_sucursal'),
            ],
            'hora_apertura' => ['required', 'date_format:H:i'],
            'hora_cierre' => ['required', 'date_format:H:i', 'after:hora_apertura'],
        ]);

        $horarioSucursal->update($validated);

        return redirect()
            ->route('horarios-sucursal.edit', $horarioSucursal)
            ->with('success', 'Horario de sucursal actualizado correctamente.');
    }

    public function destroy(HorarioSucursal $horarioSucursal)
    {
        $horarioSucursal->delete();

        return redirect()
            ->route('horarios-sucursal.index')
            ->with('success', 'Horario de sucursal eliminado correctamente.');
    }
}