<?php

namespace App\Http\Controllers\Api;

use App\Helpers\FlujoPedido;
use App\Http\Controllers\Controller;
use App\Http\Resources\ComandaResource;
use App\Models\Comercio;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// API REST de comandas: el comercio ve sus pedidos y los avanza (aceptar, cocina, listo, rechazar)
class ComandaController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        $comercio = $request->user()->comercio;
        abort_if(!$comercio || $comercio->estado_aprobacion !== 'aprobado', 403, 'Solo comercios aprobados.');

        return $comercio;
    }

    private function consulta(Request $request)
    {
        return Pedido::where('id_comercio', $this->comercioDe($request)->id_comercio)
            ->with(['estado', 'cliente', 'sucursal', 'detalles.opciones']);
    }

    // GET /api/comandas?estado=Pendiente  (sin filtro: las que el comercio todavía tiene que atender)
    public function index(Request $request)
    {
        $nombres = $request->filled('estado') ? [$request->input('estado')] : FlujoPedido::ACTIVOS;

        $comandas = $this->consulta($request)
            ->whereIn('id_estado', EstadoPedido::whereIn('nombre', $nombres)->pluck('id_estado'))
            ->orderBy('fecha_creacion')
            ->get();

        return ComandaResource::collection($comandas);
    }

    // GET /api/comandas/{id}
    public function show(Request $request, int $id)
    {
        return new ComandaResource($this->consulta($request)->findOrFail($id));
    }

    // PATCH /api/comandas/{id}  {"estado": "Aceptado"}  o  {"estado": "Cancelado", "motivo": "..."}
    public function update(Request $request, int $id)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(['Aceptado', 'En preparación', 'Listo para recoger', 'Cancelado'])],
            'motivo' => ['required_if:estado,Cancelado', 'nullable', 'string', 'max:255'],
        ]);

        $pedido = $this->consulta($request)->findOrFail($id);

        try {
            $mensaje = FlujoPedido::avanzarPorComercio($pedido, $datos['estado'], $request->user(), $datos['motivo'] ?? null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new ComandaResource($pedido->fresh(['estado', 'cliente', 'sucursal', 'detalles.opciones'])))
            ->additional(['mensaje' => $mensaje]);
    }
}
