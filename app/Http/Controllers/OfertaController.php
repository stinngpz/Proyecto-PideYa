<?php

namespace App\Http\Controllers;

use App\Models\Comercio;
use App\Models\Oferta;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfertaController extends Controller
{
    public function index()
    {
        $ofertas = Oferta::with('comercio')
            ->latest('id_oferta')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('ofertas.index', compact('ofertas'));
    }

    public function create()
    {
        $comercios = Comercio::orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('ofertas.create', compact('comercios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_comercio' => ['nullable', 'integer', 'exists:comercios,id_comercio'],
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'codigo_cupon' => ['nullable', 'string', 'max:50', 'unique:ofertas,codigo_cupon'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'descuento' => [
                'required',
                'numeric',
                'gt:0',
                Rule::when($request->input('tipo_descuento') === 'porcentaje', ['max:100']),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'condiciones' => ['nullable', 'string'],
            'monto_minimo' => ['nullable', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ]);

        $validated['monto_minimo'] = $validated['monto_minimo'] ?? 0;
        $validated['activa'] = $validated['activa'] ?? true;

        $oferta = Oferta::create($validated);

        return redirect()
            ->route('ofertas.edit', $oferta)
            ->with('success', 'Oferta creada correctamente.');
    }

    public function edit(Oferta $oferta)
    {
        $comercios = Comercio::orderBy('nombre')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('ofertas.edit', compact('oferta', 'comercios'));
    }

    public function update(Request $request, Oferta $oferta)
    {
        $tipoDescuento = $request->input('tipo_descuento', $oferta->tipo_descuento);

        $validated = $request->validate([
            'id_comercio' => ['nullable', 'integer', 'exists:comercios,id_comercio'],
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string'],
            'codigo_cupon' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('ofertas', 'codigo_cupon')->ignore($oferta->id_oferta, 'id_oferta'),
            ],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'descuento' => [
                'required',
                'numeric',
                'gt:0',
                Rule::when($tipoDescuento === 'porcentaje', ['max:100']),
            ],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'condiciones' => ['nullable', 'string'],
            'monto_minimo' => ['nullable', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ]);

        $validated['monto_minimo'] = $validated['monto_minimo'] ?? 0;
        $validated['activa'] = $validated['activa'] ?? $oferta->activa;

        $oferta->update($validated);

        return redirect()
            ->route('ofertas.edit', $oferta)
            ->with('success', 'Oferta actualizada correctamente.');
    }

    public function destroy(Oferta $oferta)
    {
        $oferta->delete();

        return redirect()
            ->route('ofertas.index')
            ->with('success', 'Oferta eliminada correctamente.');
    }
}
