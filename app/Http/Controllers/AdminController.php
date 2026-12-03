<?php

namespace App\Http\Controllers;

use App\Models\Comercio;
use App\Models\Pedido;
use App\Models\EstadoPedido;
use App\Models\Comision;
use App\Models\Repartidor;
use App\Models\TipoComercio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function tablero(Request $request)
    {
        $dias = in_array($request->input('dias'), ['7', '30', '90'], true) ? (int) $request->input('dias') : 30;
        $desde = now()->subDays($dias - 1)->startOfDay();

        $estados = EstadoPedido::pluck('id_estado', 'nombre');
        $entregado = $estados['Entregado'] ?? 0;
        $cancelado = $estados['Cancelado'] ?? 0;
        $periodo = Pedido::where('fecha_creacion', '>=', $desde);

        // Top 5 comercios con más ventas (pedidos entregados del periodo)
        $porComercio = (clone $periodo)
            ->where('id_estado', $entregado)
            ->join('comercios', 'comercios.id_comercio', '=', 'pedidos.id_comercio')
            ->selectRaw('comercios.nombre, count(*) as pedidos, sum(pedidos.total) as ventas')
            ->groupBy('comercios.id_comercio', 'comercios.nombre')
            ->orderByDesc('ventas')
            ->get();

        // Ingresos por día: lo cobrado a clientes y la comisión de PideYa
        $porDia = (clone $periodo)
            ->where('id_estado', $entregado)
            ->selectRaw('date(pedidos.fecha_creacion) as dia, sum(pedidos.total) as ventas')
            ->groupBy('dia')
            ->pluck('ventas', 'dia');
        $comisionPorDia = (clone $periodo)
            ->where('id_estado', $entregado)
            ->join('comisiones', 'comisiones.id_pedido', '=', 'pedidos.id_pedido')
            ->selectRaw('date(pedidos.fecha_creacion) as dia, sum(comisiones.monto_comision) as comision')
            ->groupBy('dia')
            ->pluck('comision', 'dia');

        $etiquetas = collect(range($dias - 1, 0))->map(fn ($i) => now()->subDays($i)->toDateString());

        $completados = (clone $periodo)->where('id_estado', $entregado)->count();
        $cancelados = (clone $periodo)->where('id_estado', $cancelado)->count();
        $enCurso = (clone $periodo)->whereNotIn('id_estado', [$entregado, $cancelado])->count();

        return view('admin.tablero', [
            'dias'                   => $dias,
            'comerciosAprobados'     => Comercio::where('estado_aprobacion', 'aprobado')->count(),
            'comerciosPendientes'    => Comercio::where('estado_aprobacion', 'pendiente')->count(),
            'repartidoresAprobados'  => Repartidor::where('estado_aprobacion', 'aprobado')->count(),
            'repartidoresConectados' => Repartidor::where('estado_aprobacion', 'aprobado')
                ->whereIn('estado', ['disponible', 'ocupado'])->count(),
            'usuariosTotal'          => User::count(),
            'usuariosInactivos'      => User::where('activo', false)->count(),
            'ventasPeriodo'          => (float) $porComercio->sum('ventas'),
            'comisionPeriodo'        => (float) $comisionPorDia->sum(),
            'completados'            => $completados,
            'cancelados'             => $cancelados,
            'enCurso'                => $enCurso,
            'top5'                   => $porComercio->take(5),
            'grafica'                => [
                'comercios' => [
                    'nombres' => $porComercio->take(10)->pluck('nombre'),
                    'ventas'  => $porComercio->take(10)->pluck('ventas')->map(fn ($v) => round((float) $v, 2)),
                ],
                'estados' => [$completados, $cancelados, $enCurso],
                'dias'    => [
                    'etiquetas' => $etiquetas->map(fn ($d) => Carbon::parse($d)->format('d/m')),
                    'ventas'    => $etiquetas->map(fn ($d) => round((float) ($porDia[$d] ?? 0), 2)),
                    'comision'  => $etiquetas->map(fn ($d) => round((float) ($comisionPorDia[$d] ?? 0), 2)),
                ],
            ],
        ]);
    }

    public function usuarios(Request $request)
    {
        $usuarios = User::query()
            ->when($request->filled('rol'), fn ($q) => $q->where('rol', $request->rol))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('nombre', 'like', '%' . $request->q . '%')
                        ->orWhere('apellido', 'like', '%' . $request->q . '%')
                        ->orWhere('correo', 'like', '%' . $request->q . '%');
                });
            })
            ->orderBy('activo')
            ->orderByDesc('id_usuario')
            ->paginate(10)
            ->withQueryString();

        return view('admin.usuarios', ['usuarios' => $usuarios]);
    }

    public function alternarUsuario(Request $request, int $id)
    {
        $usuario = User::findOrFail($id);

        if ((int) $usuario->id_usuario === (int) $request->user()->id_usuario) {
            return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 422);
        }

        $usuario->update(['activo' => !$usuario->activo]);

        return response()->json(['campos' => [
            'activo' => $usuario->activo ? 'Activo' : 'Inactivo',
            'accion' => $usuario->activo ? 'Desactivar' : 'Activar',
        ]]);
    }

    public function comercios(Request $request)
    {
        $comercios = Comercio::with(['usuario', 'tipo', 'especialidades'])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado_aprobacion', $request->estado))
            ->when($request->filled('tipo'), fn ($q) => $q->where('id_tipo_comercio', $request->tipo))
            ->orderByRaw("estado_aprobacion = 'pendiente' desc")
            ->orderByDesc('id_comercio')
            ->paginate(10)
            ->withQueryString();

        return view('admin.comercios', [
            'comercios' => $comercios,
            'tipos'     => TipoComercio::orderBy('nombre')->get(),
        ]);
    }

    public function estadoComercio(Request $request, int $id)
    {
        $request->validate([
            'estado' => ['required', Rule::in(['aprobado', 'rechazado', 'suspendido'])],
        ]);

        $comercio = Comercio::with('usuario')->findOrFail($id);
        $aprobado = $request->estado === 'aprobado';

        // Un comercio nuevo solo se aprueba si ya subió sus documentos
        if ($aprobado && $comercio->estado_aprobacion === 'pendiente' && !$comercio->tieneDocumentos()) {
            return response()->json(['message' => 'No se puede aprobar: el comercio todavía no sube sus documentos.'], 422);
        }

        DB::transaction(function () use ($comercio, $request, $aprobado) {
            $comercio->update(['estado_aprobacion' => $request->estado]);
            $comercio->usuario->update(['activo' => $aprobado]);
        });

        return response()->json(['mensaje' => 'Comercio ' . $request->estado,
            'campos' => [
            'estado' => ucfirst($request->estado),
            'cuenta' => $aprobado ? 'Activa' : 'Inactiva',
        ]]);
    }

    public function documentoComercio(int $id, string $tipo)
    {
        $ruta = Comercio::findOrFail($id)->{'documento_' . $tipo};

        if (!$ruta || !Storage::disk('local')->exists($ruta)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($ruta));
    }

    public function documentoRepartidor(int $id, string $tipo)
    {
        $repartidor = Repartidor::findOrFail($id);
        $ruta = $tipo === 'dni' ? $repartidor->foto_dni : $repartidor->foto_licencia;

        if (!$ruta || !Storage::disk('local')->exists($ruta)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($ruta));
    }

    public function repartidores(Request $request)
    {
        $repartidores = Repartidor::with(['usuario', 'zona', 'vehiculos'])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado_aprobacion', $request->estado))
            ->orderByRaw("estado_aprobacion = 'pendiente' desc")
            ->orderByDesc('id_repartidor')
            ->paginate(10)
            ->withQueryString();

        return view('admin.repartidores', ['repartidores' => $repartidores]);
    }

    public function estadoRepartidor(Request $request, int $id)
    {
        $request->validate([
            'estado' => ['required', Rule::in(['aprobado', 'rechazado', 'suspendido'])],
        ]);

        $repartidor = Repartidor::with('usuario')->findOrFail($id);
        $aprobado = $request->estado === 'aprobado';

        DB::transaction(function () use ($repartidor, $request, $aprobado) {
            $repartidor->update(['estado_aprobacion' => $request->estado]);
            $repartidor->usuario->update(['activo' => $aprobado]);
        });

        return response()->json(['mensaje' => 'Repartidor ' . $request->estado,
            'campos' => [
            'estado' => ucfirst($request->estado),
            'cuenta' => $aprobado ? 'Activa' : 'Inactiva',
        ]]);
    }

    public function comisiones()
    {
        $comercios = Comercio::query()
            ->withCount('comisiones')
            ->withSum('comisiones', 'monto_comision')
            ->orderBy('nombre')
            ->get();

        return view('admin.comisiones', [
            'comercios'     => $comercios,
            'totalGenerado' => (float) Comision::sum('monto_comision'),
            'totalPedidos'  => Comision::count(),
            'promedio'      => (float) Comision::avg('porcentaje'),
        ]);
    }

    public function actualizarComision(Request $request, int $id)
    {
        $datos = $request->validate([
            'porcentaje' => ['required', 'numeric', 'between:0,100'],
        ]);

        $comercio = Comercio::findOrFail($id);
        $comercio->update(['porcentaje_comision' => $datos['porcentaje']]);

        return response()->json([
            'porcentaje' => number_format((float) $comercio->porcentaje_comision, 2, '.', ''),
        ]);
    }

    // Solicitudes de descuento de tercera edad: primero las pendientes
    public function terceraEdad(Request $request)
    {
        $clientes = User::where('rol', 'cliente')
            ->where('tercera_edad_estado', $request->input('estado', 'pendiente'))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.tercera-edad', ['clientes' => $clientes]);
    }

    // La foto de la identidad está en el disco privado: solo se ve por esta ruta del admin
    public function identidadTerceraEdad(int $id)
    {
        $ruta = User::where('rol', 'cliente')->findOrFail($id)->foto_dni;

        if (!$ruta || !Storage::disk('local')->exists($ruta)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($ruta));
    }

    public function resolverTerceraEdad(Request $request, int $id)
    {
        $datos = $request->validate([
            'estado' => ['required', Rule::in(['aprobado', 'rechazado'])],
            'motivo' => ['required_if:estado,rechazado', 'nullable', 'string', 'max:255'],
        ], ['motivo.required_if' => 'Escribe el motivo del rechazo para que el cliente sepa qué corregir.']);

        $cliente = User::where('rol', 'cliente')->where('tercera_edad_estado', 'pendiente')->findOrFail($id);
        $cliente->update([
            'tercera_edad_estado' => $datos['estado'],
            'tercera_edad_motivo' => $datos['estado'] === 'rechazado' ? $datos['motivo'] : null,
        ]);

        return response()->json(['mensaje' => $datos['estado'] === 'aprobado'
            ? $cliente->nombre . ' ya tiene el descuento de ' . $cliente->porcentajeTerceraEdad() . ' %.'
            : 'Solicitud rechazada.']);
    }
}
