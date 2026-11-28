<?php

namespace App\Http\Controllers;

use App\Models\Cai;
use App\Models\Comercio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CaiController extends Controller
{
    public function index()
    {
        $cais = Cai::with('comercio')
            ->orderByDesc('id_cai')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('cai.index', compact('cais'));
    }

    public function create()
    {
        $comercios = Comercio::orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('cai.create', compact('comercios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_comercio' => ['nullable', 'integer', 'exists:comercios,id_comercio'],
            'numero_cai' => ['required', 'string', 'max:40', 'unique:cai,numero_cai'],
            'establecimiento' => ['nullable', 'string', 'size:3'],
            'punto_emision' => ['nullable', 'string', 'size:3'],
            'tipo_documento' => ['nullable', 'string', 'size:2'],
            'rango_inicial' => ['required', 'integer', 'min:0'],
            'rango_final' => ['required', 'integer', 'gte:rango_inicial'],
            'correlativo_actual' => ['nullable', 'integer', 'min:0'],
            'fecha_limite_emision' => ['required', 'date'],
            'activo' => ['nullable', 'boolean'],
            'fecha_registro' => ['nullable', 'date'],
        ]);

        $validated['establecimiento'] = $validated['establecimiento'] ?? '000';
        $validated['punto_emision'] = $validated['punto_emision'] ?? '001';
        $validated['tipo_documento'] = $validated['tipo_documento'] ?? '01';
        $validated['correlativo_actual'] = $validated['correlativo_actual'] ?? 0;
        $validated['activo'] = $validated['activo'] ?? true;
        $validated['fecha_registro'] = $validated['fecha_registro'] ?? now();

        $cai = Cai::create($validated);

        return redirect()
            ->route('cai.show', $cai)
            ->with('success', 'CAI registrado correctamente.');
    }

    public function show(Cai $cai)
    {
        $cai->load(['comercio', 'facturas']);

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('cai.edit', $cai);
    }

    public function edit(Cai $cai)
    {
        $comercios = Comercio::orderBy('nombre')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('cai.edit', compact('cai', 'comercios'));
    }

    public function update(Request $request, Cai $cai)
    {
        $validated = $request->validate([
            'id_comercio' => ['nullable', 'integer', 'exists:comercios,id_comercio'],
            'numero_cai' => [
                'required',
                'string',
                'max:40',
                Rule::unique('cai', 'numero_cai')->ignore($cai->id_cai, 'id_cai'),
            ],
            'establecimiento' => ['nullable', 'string', 'size:3'],
            'punto_emision' => ['nullable', 'string', 'size:3'],
            'tipo_documento' => ['nullable', 'string', 'size:2'],
            'rango_inicial' => ['required', 'integer', 'min:0'],
            'rango_final' => ['required', 'integer', 'gte:rango_inicial'],
            'correlativo_actual' => ['nullable', 'integer', 'min:0'],
            'fecha_limite_emision' => ['required', 'date'],
            'activo' => ['nullable', 'boolean'],
            'fecha_registro' => ['nullable', 'date'],
        ]);

        $validated['establecimiento'] = $validated['establecimiento'] ?? '000';
        $validated['punto_emision'] = $validated['punto_emision'] ?? '001';
        $validated['tipo_documento'] = $validated['tipo_documento'] ?? '01';
        $validated['correlativo_actual'] = $validated['correlativo_actual'] ?? 0;
        $validated['activo'] = $validated['activo'] ?? $cai->activo;
        $validated['fecha_registro'] = $validated['fecha_registro'] ?? $cai->fecha_registro;

        $cai->update($validated);

        return redirect()
            ->route('cai.show', $cai)
            ->with('success', 'CAI actualizado correctamente.');
    }

    public function destroy(Cai $cai)
    {
        $cai->delete();

        return redirect()
            ->route('cai.index')
            ->with('success', 'CAI eliminado correctamente.');
    }
}