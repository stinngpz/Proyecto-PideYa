<?php

namespace App\Http\Controllers;

use App\Models\Oferta;
use App\Models\OfertaAplicada;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfertaAplicadaController extends Controller
{
    public function index()
    {
        $ofertasAplicadas = OfertaAplicada::with(['oferta', 'pedido'])
            ->latest('id_oferta_aplicada')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('oferta-aplicada.index', compact('ofertasAplicadas'));
    }

    public function create()
    {
        $ofertas = Oferta::orderByDesc('id_oferta')
            ->get();

        $pedidos = Pedido::orderByDesc('id_pedido')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('oferta-aplicada.create', compact('ofertas', 'pedidos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_oferta' => ['required', 'integer', 'exists:ofertas,id_oferta'],
            'id_pedido' => [
                'required',
                'integer',
                'exists:pedidos,id_pedido',
                Rule::unique('oferta_aplicada', 'id_pedido')->where(
                    fn ($query) => $query->where('id_oferta', $request->input('id_oferta'))
                ),
            ],
            'monto_descuento' => ['required', 'numeric', 'min:0'],
        ]);

        $ofertaAplicada = OfertaAplicada::create($validated);

        return redirect()
            ->route('oferta-aplicada.edit', $ofertaAplicada)
            ->with('success', 'Oferta aplicada registrada correctamente.');
    }

    public function edit(OfertaAplicada $ofertaAplicada)
    {
        $ofertas = Oferta::orderByDesc('id_oferta')
            ->get();

        $pedidos = Pedido::orderByDesc('id_pedido')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('oferta-aplicada.edit', compact('ofertaAplicada', 'ofertas', 'pedidos'));
    }

    public function update(Request $request, OfertaAplicada $ofertaAplicada)
    {
        $idOferta = $request->input('id_oferta', $ofertaAplicada->id_oferta);

        $validated = $request->validate([
            'id_oferta' => ['required', 'integer', 'exists:ofertas,id_oferta'],
            'id_pedido' => [
                'required',
                'integer',
                'exists:pedidos,id_pedido',
                Rule::unique('oferta_aplicada', 'id_pedido')
                    ->where(fn ($query) => $query->where('id_oferta', $idOferta))
                    ->ignore($ofertaAplicada->id_oferta_aplicada, 'id_oferta_aplicada'),
            ],
            'monto_descuento' => ['required', 'numeric', 'min:0'],
        ]);

        $ofertaAplicada->update($validated);

        return redirect()
            ->route('oferta-aplicada.edit', $ofertaAplicada)
            ->with('success', 'Oferta aplicada actualizada correctamente.');
    }

    public function destroy(OfertaAplicada $ofertaAplicada)
    {
        $ofertaAplicada->delete();

        return redirect()
            ->route('oferta-aplicada.index')
            ->with('success', 'Registro de oferta aplicada eliminado correctamente.');
    }
}
