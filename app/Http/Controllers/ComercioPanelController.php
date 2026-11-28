<?php

namespace App\Http\Controllers;

use App\Helpers\ArchivoHelper;
use App\Http\Requests\ConfiguracionComercioRequest;
use App\Http\Requests\DocumentosComercioRequest;
use App\Http\Requests\HorarioSucursalRequest;
use App\Models\Comercio;
use App\Models\Especialidad;
use App\Models\HorarioSucursal;
use App\Models\Pedido;
use App\Models\TipoComercio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Pantallas que usa el comercio para completar y administrar su cuenta
class ComercioPanelController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        return $request->user()->comercio
            ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');
    }

    public function tablero(Request $request)
    {
        $comercio = $this->comercioDe($request);
        $comercio->load(['tipo', 'especialidades', 'sucursales.horarios', 'sucursales.zona']);

        $pasos = $comercio->pasos();
        $hechos = collect($pasos)->where('hecho', true)->count();

        $pedidosHoy = Pedido::where('id_comercio', $comercio->id_comercio)
            ->whereDate('fecha_creacion', today());

        $resumen = [
            'pedidosHoy' => (clone $pedidosHoy)->count(),
            'ventasHoy'  => (float) (clone $pedidosHoy)->sum('subtotal'),
            'sucursales' => $comercio->sucursales->count(),
            'abiertas'   => $comercio->sucursales->filter->estaAbierta()->count(),
        ];

        return view('comercio.tablero', compact('comercio', 'pasos', 'hechos', 'resumen'));
    }

    public function configuracion(Request $request)
    {
        return view('comercio.configuracion', [
            'comercio'       => $this->comercioDe($request)->load(['tipo', 'especialidades']),
            'tipos'          => TipoComercio::orderBy('nombre')->get(),
            'especialidades' => Especialidad::orderBy('nombre')->get(),
        ]);
    }

    public function documentos(Request $request)
    {
        return view('comercio.documentos', ['comercio' => $this->comercioDe($request)]);
    }

    public function guardarConfiguracion(ConfiguracionComercioRequest $request)
    {
        $comercio = $this->comercioDe($request);
        $datos = $request->safe()->except(['logo', 'banner', 'grupo', 'especialidades']);

        // El logo y la portada se ven en la tienda, por eso van al disco público
        foreach (['logo', 'banner'] as $campo) {
            if ($request->hasFile($campo)) {
                if ($comercio->$campo) {
                    Storage::disk('public')->delete($comercio->$campo);
                }
                $datos[$campo] = ArchivoHelper::guardar($request->file($campo), 'comercios', 'public');
            }
        }

        DB::transaction(function () use ($comercio, $datos, $request) {
            $comercio->update($datos);

            // Solo los restaurantes tienen categorías de comida
            $comercio->especialidades()->sync(
                $request->input('grupo') === 'restaurante' ? $request->validated('especialidades', []) : []
            );
        });

        return response()->json([
            'mensaje'   => 'Datos del negocio guardados correctamente.',
            'redirigir' => $comercio->fresh()->siguientePaso(),
        ]);
    }

    public function guardarDocumentos(DocumentosComercioRequest $request)
    {
        $comercio = $this->comercioDe($request);

        if ($comercio->estado_aprobacion === 'aprobado') {
            return response()->json(['message' => 'Tu comercio ya fue aprobado; para cambiar documentos contacta a soporte.'], 422);
        }

        $datos = [];

        // Los documentos son privados: solo los ven el comercio y el administrador
        foreach (['documento_rtn', 'documento_identidad'] as $campo) {
            if ($request->hasFile($campo)) {
                if ($comercio->$campo) {
                    Storage::disk('local')->delete($comercio->$campo);
                }
                $datos[$campo] = ArchivoHelper::guardar($request->file($campo), 'comercios');
            }
        }

        if (!$comercio->terminos_aceptados_at) {
            $datos['terminos_aceptados_at'] = now();
        }

        $comercio->update($datos);

        return response()->json([
            'mensaje'   => 'Documentos enviados. PideYa los revisará para aprobar tu comercio.',
            'redirigir' => $comercio->fresh()->siguientePaso(),
        ]);
    }

    public function documento(Request $request, string $tipo)
    {
        $ruta = $this->comercioDe($request)->{'documento_' . $tipo};

        if (!$ruta || !Storage::disk('local')->exists($ruta)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($ruta));
    }

    public function horarios(Request $request)
    {
        $sucursales = $this->comercioDe($request)
            ->sucursales()
            ->with(['horarios', 'zona'])
            ->orderBy('nombre')
            ->get();

        return view('comercio.horarios', [
            'sucursales' => $sucursales,
            'dias'       => HorarioSucursal::DIAS,
        ]);
    }

    public function guardarHorarios(HorarioSucursalRequest $request, int $id)
    {
        $sucursal = $this->comercioDe($request)->sucursales()->findOrFail($id);
        $dias = $request->validated('dias') ?? [];

        // Se reemplaza la semana completa: los días sin marcar quedan cerrados
        DB::transaction(function () use ($sucursal, $dias) {
            $sucursal->horarios()->delete();

            foreach (array_keys(HorarioSucursal::DIAS) as $dia) {
                if (!empty($dias[$dia]['abierto'])) {
                    $sucursal->horarios()->create([
                        'dia_semana'    => $dia,
                        'hora_apertura' => $dias[$dia]['apertura'],
                        'hora_cierre'   => $dias[$dia]['cierre'],
                    ]);
                }
            }
        });

        $comercio = $this->comercioDe($request);

        // Si todavía está completando su cuenta, lo lleva al siguiente paso; si no, se queda aquí
        $completo = collect($comercio->pasos())->every(fn ($paso) => $paso['hecho'] || !$paso['ruta']);

        return response()->json([
            'mensaje'   => 'Horario de ' . $sucursal->nombre . ' guardado correctamente.',
            'redirigir' => $completo ? null : $comercio->siguientePaso(),
        ]);
    }
}
