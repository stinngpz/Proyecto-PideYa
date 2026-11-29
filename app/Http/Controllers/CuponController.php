<?php

namespace App\Http\Controllers;

use App\Models\Cupon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CuponController extends Controller
{
    public function index()
    {
        $cupones = Cupon::orderByDesc('id_cupon')->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('cupones.index', compact('cupones'));
    }

    public function create()
    {
        // cambiar el nombre de esta vista tambien si es necesario
        // return view('cupones.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:50', 'unique:cupones,codigo'],
            'descripcion' => ['nullable', 'string'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'monto_minimo' => ['nullable', 'numeric', 'min:0'],
            'limite_usos' => ['nullable', 'integer', 'min:1'],
            'usos_actuales' => ['nullable', 'integer', 'min:0'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $validated['codigo'] = strtoupper(trim($validated['codigo']));
        $validated['monto_minimo'] = $validated['monto_minimo'] ?? 0;
        $validated['usos_actuales'] = $validated['usos_actuales'] ?? 0;
        $validated['activo'] = $request->boolean('activo', true);

        $cupon = Cupon::create($validated);

        return redirect()
            ->route('cupones.edit', $cupon)
            ->with('success', 'Cupón creado correctamente.');
    }

    public function show(Cupon $cupon)
    {
        return redirect()->route('cupones.edit', $cupon);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('cupones.edit', compact('cupon'));
    }

    public function edit(Cupon $cupon)
    {
        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('cupones.edit', compact('cupon'));
    }

    public function update(Request $request, Cupon $cupon)
    {
        $validated = $request->validate([
            'codigo' => [
                'required',
                'string',
                'max:50',
                Rule::unique('cupones', 'codigo')->ignore($cupon->id_cupon, 'id_cupon'),
            ],
            'descripcion' => ['nullable', 'string'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'valor' => ['required', 'numeric', 'min:0.01'],
            'monto_minimo' => ['required', 'numeric', 'min:0'],
            'limite_usos' => ['nullable', 'integer', 'min:1'],
            'usos_actuales' => ['required', 'integer', 'min:0'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $validated['codigo'] = strtoupper(trim($validated['codigo']));
        $validated['activo'] = $request->boolean('activo');

        $cupon->update($validated);

        return redirect()
            ->route('cupones.edit', $cupon)
            ->with('success', 'Cupón actualizado correctamente.');
    }

    public function destroy(Cupon $cupon)
    {
        $cupon->delete();

        return redirect()
            ->route('cupones.index')
            ->with('success', 'Cupón eliminado correctamente.');
    }
}