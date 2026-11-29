<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DireccionController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\DetallePedidoController;
use App\Http\Controllers\DetallePedidoOpcionController;
use App\Http\Controllers\ComercioController;
use App\Http\Controllers\ComercioProductoController;
use App\Http\Controllers\CiudadController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ComisionController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\CarritoItemController;
use App\Http\Controllers\CarritoItemOpcionController;
use App\Http\Controllers\CaiController;
use App\Http\Controllers\OfertaController;
use App\Http\Controllers\OfertaProductoController;
use App\Http\Controllers\OfertaAplicadaController;
use App\Http\Controllers\EstadoPedidoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\AsignacionPedidoController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\RepartidorController;
use App\Http\Controllers\GrupoOpcionController;
use App\Http\Controllers\OpcionProductoController;
use App\Http\Controllers\TipoComercioController;
use App\Http\Controllers\ZonaController;
use App\Http\Controllers\SeguimientoRepartidorController;
use App\Http\Controllers\ConfiguracionTarifaController;
use App\Http\Controllers\HistorialEstadoController;
use App\Http\Controllers\HorarioSucursalController;
use App\Http\Controllers\MetaRepartidorController;
use App\Http\Controllers\CuponController;

Route::get('/', fn () => redirect('/cliente'));

Route::view('/cliente', 'cliente.inicio');
Route::view('/prueba', 'prueba');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formulario'])->name('login');
    Route::post('/login', [AuthController::class, 'ingresar'])->name('login.post');
    Route::post('/registro', [AuthController::class, 'registrar'])->name('registro.post');
});

Route::middleware('auth')->group(function () {
    Route::get('/panel', [AuthController::class, 'panel'])->name('panel');
    Route::post('/logout', [AuthController::class, 'salir'])->name('logout');

    Route::get('/perfil', [PerfilController::class, 'editar'])->name('perfil');
    Route::put('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::get('/cuenta', [PerfilController::class, 'cuenta'])->name('cuenta');
    Route::put('/perfil/password', [PerfilController::class, 'cambiarPassword'])->name('perfil.password');
    Route::view('/soporte', 'cliente.soporte')->name('soporte');
});

Route::middleware(['auth', 'rol:cliente'])->prefix('direcciones')->name('direcciones.')->group(function () {
    Route::get('/', [DireccionController::class, 'index'])->name('index');
    Route::get('/lista', [DireccionController::class, 'lista'])->name('lista');
    Route::post('/', [DireccionController::class, 'store'])->name('store');
    Route::patch('/{id}/predeterminar', [DireccionController::class, 'predeterminar'])->name('predeterminar');
    Route::delete('/{id}', [DireccionController::class, 'destroy'])->name('destroy');
});

Route::middleware(['auth', 'rol:admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'tablero'])->name('admin.tablero');
});

Route::middleware(['auth', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [AdminController::class, 'usuarios'])->name('usuarios');
    Route::patch('/usuarios/{id}/activo', [AdminController::class, 'alternarUsuario'])->name('usuarios.activo');

    Route::get('/comercios', [AdminController::class, 'comercios'])->name('comercios');
    Route::patch('/comercios/{id}/estado', [AdminController::class, 'estadoComercio'])->name('comercios.estado');

    Route::get('/repartidores', [AdminController::class, 'repartidores'])->name('repartidores');
    Route::patch('/repartidores/{id}/estado', [AdminController::class, 'estadoRepartidor'])->name('repartidores.estado');

    Route::get('/comisiones', [AdminController::class, 'comisiones'])->name('comisiones');
    Route::patch('/comisiones/{id}', [AdminController::class, 'actualizarComision'])->name('comisiones.actualizar');
});

Route::middleware(['auth', 'rol:comercio'])->group(function () {
    Route::view('/comercio', 'comercio.tablero', ['rol' => 'comercio']);

    Route::prefix('comercio/sucursales')->name('sucursales.')->group(function () {
        Route::get('/', [SucursalController::class, 'index'])->name('index');
        Route::get('/lista', [SucursalController::class, 'lista'])->name('lista');
        Route::post('/', [SucursalController::class, 'store'])->name('store');
        Route::patch('/{id}/estado', [SucursalController::class, 'cambiarEstado'])->name('estado');
        Route::delete('/{id}', [SucursalController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware(['auth', 'rol:repartidor'])->group(function () {
    Route::view('/repartidor', 'repartidor.tablero', ['rol' => 'repartidor']);

    Route::get('/repartidor/vehiculo', [VehiculoController::class, 'editar'])->name('vehiculo');
    Route::put('/repartidor/vehiculo', [VehiculoController::class, 'actualizar'])->name('vehiculo.actualizar');
});

Route::prefix('pedidos')->name('pedidos.')->group(function () {
    Route::get('/', [PedidoController::class, 'index'])->name('index');
    Route::get('/crear', [PedidoController::class, 'create'])->name('create');
    Route::post('/', [PedidoController::class, 'store'])->name('store');
    Route::get('/{pedido}', [PedidoController::class, 'show'])->name('show');
    Route::get('/{pedido}/editar', [PedidoController::class, 'edit'])->name('edit');
    Route::put('/{pedido}', [PedidoController::class, 'update'])->name('update');
    Route::delete('/{pedido}', [PedidoController::class, 'destroy'])->name('destroy');
});

Route::prefix('detalle-pedido')->name('detalle-pedido.')->group(function () {
    Route::get('/', [DetallePedidoController::class, 'index'])->name('index');
    Route::get('/crear', [DetallePedidoController::class, 'create'])->name('create');
    Route::post('/', [DetallePedidoController::class, 'store'])->name('store');
    Route::get('/{detallePedido}', [DetallePedidoController::class, 'show'])->name('show');
    Route::get('/{detallePedido}/editar', [DetallePedidoController::class, 'edit'])->name('edit');
    Route::put('/{detallePedido}', [DetallePedidoController::class, 'update'])->name('update');
    Route::delete('/{detallePedido}', [DetallePedidoController::class, 'destroy'])->name('destroy');
});

Route::prefix('detalle-pedido-opciones')->name('detalle-pedido-opciones.')->group(function () {
    Route::get('/', [DetallePedidoOpcionController::class, 'index'])->name('index');
    Route::get('/crear', [DetallePedidoOpcionController::class, 'create'])->name('create');
    Route::post('/', [DetallePedidoOpcionController::class, 'store'])->name('store');
    Route::get('/{id_detalle}/{id_opcion}', [DetallePedidoOpcionController::class, 'show'])->name('show');
    Route::get('/{id_detalle}/{id_opcion}/editar', [DetallePedidoOpcionController::class, 'edit'])->name('edit');
    Route::put('/{id_detalle}/{id_opcion}', [DetallePedidoOpcionController::class, 'update'])->name('update');
    Route::delete('/{id_detalle}/{id_opcion}', [DetallePedidoOpcionController::class, 'destroy'])->name('destroy');
});

Route::prefix('gestion-comercios')->name('comercios.')->group(function () {
    Route::get('/', [ComercioController::class, 'index'])->name('index');
    Route::get('/crear', [ComercioController::class, 'create'])->name('create');
    Route::post('/', [ComercioController::class, 'store'])->name('store');
    Route::get('/{comercio}', [ComercioController::class, 'show'])->name('show');
    Route::get('/{comercio}/editar', [ComercioController::class, 'edit'])->name('edit');
    Route::put('/{comercio}', [ComercioController::class, 'update'])->name('update');
    Route::delete('/{comercio}', [ComercioController::class, 'destroy'])->name('destroy');
});

Route::prefix('comercio-productos')->name('comercio-productos.')->group(function () {
    Route::get('/', [ComercioProductoController::class, 'index'])->name('index');
    Route::get('/crear', [ComercioProductoController::class, 'create'])->name('create');
    Route::post('/', [ComercioProductoController::class, 'store'])->name('store');
    Route::get('/{comercioProducto}', [ComercioProductoController::class, 'show'])->name('show');
    Route::get('/{comercioProducto}/editar', [ComercioProductoController::class, 'edit'])->name('edit');
    Route::put('/{comercioProducto}', [ComercioProductoController::class, 'update'])->name('update');
    Route::delete('/{comercioProducto}', [ComercioProductoController::class, 'destroy'])->name('destroy');
});

Route::prefix('ciudades')->name('ciudades.')->group(function () {
    Route::get('/', [CiudadController::class, 'index'])->name('index');
    Route::get('/crear', [CiudadController::class, 'create'])->name('create');
    Route::post('/', [CiudadController::class, 'store'])->name('store');
    Route::get('/{ciudad}', [CiudadController::class, 'show'])->name('show');
    Route::get('/{ciudad}/editar', [CiudadController::class, 'edit'])->name('edit');
    Route::put('/{ciudad}', [CiudadController::class, 'update'])->name('update');
    Route::delete('/{ciudad}', [CiudadController::class, 'destroy'])->name('destroy');
});

Route::prefix('departamentos')->name('departamentos.')->group(function () {
    Route::get('/', [DepartamentoController::class, 'index'])->name('index');
    Route::get('/crear', [DepartamentoController::class, 'create'])->name('create');
    Route::post('/', [DepartamentoController::class, 'store'])->name('store');
    Route::get('/{departamento}', [DepartamentoController::class, 'show'])->name('show');
    Route::get('/{departamento}/editar', [DepartamentoController::class, 'edit'])->name('edit');
    Route::put('/{departamento}', [DepartamentoController::class, 'update'])->name('update');
    Route::delete('/{departamento}', [DepartamentoController::class, 'destroy'])->name('destroy');
});

Route::prefix('categorias')->name('categorias.')->group(function () {
    Route::get('/', [CategoriaController::class, 'index'])->name('index');
    Route::get('/crear', [CategoriaController::class, 'create'])->name('create');
    Route::post('/', [CategoriaController::class, 'store'])->name('store');
    Route::get('/{categoria}/editar', [CategoriaController::class, 'edit'])->name('edit');
    Route::put('/{categoria}', [CategoriaController::class, 'update'])->name('update');
    Route::delete('/{categoria}', [CategoriaController::class, 'destroy'])->name('destroy');
});

Route::prefix('comisiones')->name('comisiones.')->group(function () {
    Route::get('/', [ComisionController::class, 'index'])->name('index');
    Route::get('/crear', [ComisionController::class, 'create'])->name('create');
    Route::post('/', [ComisionController::class, 'store'])->name('store');
    Route::get('/{comision}', [ComisionController::class, 'show'])->name('show');
    Route::put('/{comision}', [ComisionController::class, 'update'])->name('update');
    Route::delete('/{comision}', [ComisionController::class, 'destroy'])->name('destroy');
});

Route::prefix('carritos')->name('carritos.')->group(function () {
    Route::get('/', [CarritoController::class, 'index'])->name('index');
    Route::get('/crear', [CarritoController::class, 'create'])->name('create');
    Route::post('/', [CarritoController::class, 'store'])->name('store');
    Route::get('/{carrito}', [CarritoController::class, 'show'])->name('show');
    Route::get('/{carrito}/editar', [CarritoController::class, 'edit'])->name('edit');
    Route::put('/{carrito}', [CarritoController::class, 'update'])->name('update');
    Route::delete('/{carrito}', [CarritoController::class, 'destroy'])->name('destroy');
});

Route::prefix('carrito-items')->name('carrito-items.')->group(function () {
    Route::get('/', [CarritoItemController::class, 'index'])->name('index');
    Route::get('/crear', [CarritoItemController::class, 'create'])->name('create');
    Route::post('/', [CarritoItemController::class, 'store'])->name('store');
    Route::get('/{carritoItem}/editar', [CarritoItemController::class, 'edit'])->name('edit');
    Route::put('/{carritoItem}', [CarritoItemController::class, 'update'])->name('update');
    Route::delete('/{carritoItem}', [CarritoItemController::class, 'destroy'])->name('destroy');
});

Route::prefix('carrito-item-opciones')->name('carrito-item-opciones.')->group(function () {
    Route::get('/', [CarritoItemOpcionController::class, 'index'])->name('index');
    Route::get('/crear', [CarritoItemOpcionController::class, 'create'])->name('create');
    Route::post('/', [CarritoItemOpcionController::class, 'store'])->name('store');
    Route::delete('/{idCarritoItem}/{idOpcion}', [CarritoItemOpcionController::class, 'destroy'])->name('destroy');
});

Route::prefix('cai')->name('cai.')->group(function () {
    Route::get('/', [CaiController::class, 'index'])->name('index');
    Route::get('/crear', [CaiController::class, 'create'])->name('create');
    Route::post('/', [CaiController::class, 'store'])->name('store');
    Route::get('/{cai}', [CaiController::class, 'show'])->name('show');
    Route::get('/{cai}/editar', [CaiController::class, 'edit'])->name('edit');
    Route::put('/{cai}', [CaiController::class, 'update'])->name('update');
    Route::delete('/{cai}', [CaiController::class, 'destroy'])->name('destroy');
});

Route::prefix('ofertas')->name('ofertas.')->group(function () {
    Route::get('/', [OfertaController::class, 'index'])->name('index');
    Route::get('/crear', [OfertaController::class, 'create'])->name('create');
    Route::post('/', [OfertaController::class, 'store'])->name('store');
    Route::get('/{oferta}/editar', [OfertaController::class, 'edit'])->name('edit');
    Route::put('/{oferta}', [OfertaController::class, 'update'])->name('update');
    Route::delete('/{oferta}', [OfertaController::class, 'destroy'])->name('destroy');
});

Route::prefix('oferta-productos')->name('oferta-productos.')->group(function () {
    Route::get('/', [OfertaProductoController::class, 'index'])->name('index');
    Route::get('/crear', [OfertaProductoController::class, 'create'])->name('create');
    Route::post('/', [OfertaProductoController::class, 'store'])->name('store');
    Route::delete('/{idOferta}/{idComercioProducto}', [OfertaProductoController::class, 'destroy'])->name('destroy');
});

Route::prefix('oferta-aplicada')->name('oferta-aplicada.')->group(function () {
    Route::get('/', [OfertaAplicadaController::class, 'index'])->name('index');
    Route::get('/crear', [OfertaAplicadaController::class, 'create'])->name('create');
    Route::post('/', [OfertaAplicadaController::class, 'store'])->name('store');
    Route::get('/{ofertaAplicada}/editar', [OfertaAplicadaController::class, 'edit'])->name('edit');
    Route::put('/{ofertaAplicada}', [OfertaAplicadaController::class, 'update'])->name('update');
    Route::delete('/{ofertaAplicada}', [OfertaAplicadaController::class, 'destroy'])->name('destroy');
});

Route::prefix('estados-pedido')->name('estados-pedido.')->group(function () {
    Route::get('/', [EstadoPedidoController::class, 'index'])->name('index');
    Route::get('/{estadoPedido}', [EstadoPedidoController::class, 'show'])->name('show');
    Route::get('/crear', [EstadoPedidoController::class, 'create'])->name('create');
    Route::post('/', [EstadoPedidoController::class, 'store'])->name('store');
    Route::get('/{estadoPedido}/editar', [EstadoPedidoController::class, 'edit'])->name('edit');
    Route::put('/{estadoPedido}', [EstadoPedidoController::class, 'update'])->name('update');
    Route::delete('/{estadoPedido}', [EstadoPedidoController::class, 'destroy'])->name('destroy');
});

Route::prefix('productos')->name('productos.')->group(function () {
    Route::get('/', [ProductoController::class, 'index'])->name('index');
    Route::get('/crear', [ProductoController::class, 'create'])->name('create');
    Route::post('/', [ProductoController::class, 'store'])->name('store');
    Route::get('/{producto}', [ProductoController::class, 'show'])->name('show');
    Route::get('/{producto}/editar', [ProductoController::class, 'edit'])->name('edit');
    Route::put('/{producto}', [ProductoController::class, 'update'])->name('update');
    Route::delete('/{producto}', [ProductoController::class, 'destroy'])->name('destroy');
});

Route::prefix('pagos')->name('pagos.')->group(function () {
    Route::get('/', [PagoController::class, 'index'])->name('index');
    Route::get('/crear', [PagoController::class, 'create'])->name('create');
    Route::post('/', [PagoController::class, 'store'])->name('store');
    Route::get('/{pago}', [PagoController::class, 'show'])->name('show');
    Route::get('/{pago}/editar', [PagoController::class, 'edit'])->name('edit');
    Route::put('/{pago}', [PagoController::class, 'update'])->name('update');
    Route::delete('/{pago}', [PagoController::class, 'destroy'])->name('destroy');
});

Route::prefix('asignaciones-pedido')->name('asignaciones-pedido.')->group(function () {
    Route::get('/', [AsignacionPedidoController::class, 'index'])->name('index');
    Route::get('/crear', [AsignacionPedidoController::class, 'create'])->name('create');
    Route::post('/', [AsignacionPedidoController::class, 'store'])->name('store');
    Route::get('/{asignacionPedido}', [AsignacionPedidoController::class, 'show'])->name('show');
    Route::get('/{asignacionPedido}/editar', [AsignacionPedidoController::class, 'edit'])->name('edit');
    Route::put('/{asignacionPedido}', [AsignacionPedidoController::class, 'update'])->name('update');
    Route::delete('/{asignacionPedido}', [AsignacionPedidoController::class, 'destroy'])->name('destroy');
});

Route::prefix('facturas')->name('facturas.')->group(function () {
    Route::get('/', [FacturaController::class, 'index'])->name('index');
    Route::get('/crear', [FacturaController::class, 'create'])->name('create');
    Route::post('/', [FacturaController::class, 'store'])->name('store');
    Route::get('/{factura}', [FacturaController::class, 'show'])->name('show');
    Route::get('/{factura}/editar', [FacturaController::class, 'edit'])->name('edit');
    Route::put('/{factura}', [FacturaController::class, 'update'])->name('update');
    Route::delete('/{factura}', [FacturaController::class, 'destroy'])->name('destroy');
});

Route::prefix('repartidores')->name('repartidores.')->group(function () {
    Route::get('/', [RepartidorController::class, 'index'])->name('index');
    Route::get('/crear', [RepartidorController::class, 'create'])->name('create');
    Route::post('/', [RepartidorController::class, 'store'])->name('store');
    Route::get('/{repartidor}', [RepartidorController::class, 'show'])->name('show');
    Route::get('/{repartidor}/editar', [RepartidorController::class, 'edit'])->name('edit');
    Route::put('/{repartidor}', [RepartidorController::class, 'update'])->name('update');
    Route::delete('/{repartidor}', [RepartidorController::class, 'destroy'])->name('destroy');
});

Route::prefix('grupos-opciones')->name('grupos-opciones.')->group(function () {
    Route::get('/', [GrupoOpcionController::class, 'index'])->name('index');
    Route::get('/crear', [GrupoOpcionController::class, 'create'])->name('create');
    Route::post('/', [GrupoOpcionController::class, 'store'])->name('store');
    Route::get('/{grupoOpcion}', [GrupoOpcionController::class, 'show'])->name('show');
    Route::get('/{grupoOpcion}/editar', [GrupoOpcionController::class, 'edit'])->name('edit');
    Route::put('/{grupoOpcion}', [GrupoOpcionController::class, 'update'])->name('update');
    Route::delete('/{grupoOpcion}', [GrupoOpcionController::class, 'destroy'])->name('destroy');
});

Route::prefix('opciones-producto')->name('opciones-producto.')->group(function () {
    Route::get('/', [OpcionProductoController::class, 'index'])->name('index');
    Route::get('/crear', [OpcionProductoController::class, 'create'])->name('create');
    Route::post('/', [OpcionProductoController::class, 'store'])->name('store');
    Route::get('/{opcionProducto}', [OpcionProductoController::class, 'show'])->name('show');
    Route::get('/{opcionProducto}/editar', [OpcionProductoController::class, 'edit'])->name('edit');
    Route::put('/{opcionProducto}', [OpcionProductoController::class, 'update'])->name('update');
    Route::delete('/{opcionProducto}', [OpcionProductoController::class, 'destroy'])->name('destroy');
});

Route::prefix('tipos-comercio')->name('tipos-comercio.')->group(function () {
    Route::get('/', [TipoComercioController::class, 'index'])->name('index');
    Route::get('/crear', [TipoComercioController::class, 'create'])->name('create');
    Route::post('/', [TipoComercioController::class, 'store'])->name('store');
    Route::get('/{tipoComercio}', [TipoComercioController::class, 'show'])->name('show');
    Route::get('/{tipoComercio}/editar', [TipoComercioController::class, 'edit'])->name('edit');
    Route::put('/{tipoComercio}', [TipoComercioController::class, 'update'])->name('update');
    Route::delete('/{tipoComercio}', [TipoComercioController::class, 'destroy'])->name('destroy');
});

Route::prefix('zonas')->name('zonas.')->group(function () {
    Route::get('/', [ZonaController::class, 'index'])->name('index');
    Route::get('/crear', [ZonaController::class, 'create'])->name('create');
    Route::post('/', [ZonaController::class, 'store'])->name('store');
    Route::get('/{zona}', [ZonaController::class, 'show'])->name('show');
    Route::get('/{zona}/editar', [ZonaController::class, 'edit'])->name('edit');
    Route::put('/{zona}', [ZonaController::class, 'update'])->name('update');
    Route::delete('/{zona}', [ZonaController::class, 'destroy'])->name('destroy');
});

Route::prefix('seguimiento-repartidor')->name('seguimiento-repartidor.')->group(function () {
    Route::get('/', [SeguimientoRepartidorController::class, 'index'])->name('index');
    Route::get('/crear', [SeguimientoRepartidorController::class, 'create'])->name('create');
    Route::post('/', [SeguimientoRepartidorController::class, 'store'])->name('store');
    Route::get('/{seguimientoRepartidor}', [SeguimientoRepartidorController::class, 'show'])->name('show');
    Route::get('/{seguimientoRepartidor}/editar', [SeguimientoRepartidorController::class, 'edit'])->name('edit');
    Route::put('/{seguimientoRepartidor}', [SeguimientoRepartidorController::class, 'update'])->name('update');
    Route::delete('/{seguimientoRepartidor}', [SeguimientoRepartidorController::class, 'destroy'])->name('destroy');
});

Route::prefix('configuracion-tarifas')->name('configuracion-tarifas.')->group(function () {
    Route::get('/', [ConfiguracionTarifaController::class, 'index'])->name('index');
    Route::get('/crear', [ConfiguracionTarifaController::class, 'create'])->name('create');
    Route::post('/', [ConfiguracionTarifaController::class, 'store'])->name('store');
    Route::get('/{configuracionTarifa}', [ConfiguracionTarifaController::class, 'show'])->name('show');
    Route::get('/{configuracionTarifa}/editar', [ConfiguracionTarifaController::class, 'edit'])->name('edit');
    Route::put('/{configuracionTarifa}', [ConfiguracionTarifaController::class, 'update'])->name('update');
    Route::delete('/{configuracionTarifa}', [ConfiguracionTarifaController::class, 'destroy'])->name('destroy');
});

Route::prefix('historial-estado')->name('historial-estado.')->group(function () {
    Route::get('/', [HistorialEstadoController::class, 'index'])->name('index');
    Route::get('/crear', [HistorialEstadoController::class, 'create'])->name('create');
    Route::post('/', [HistorialEstadoController::class, 'store'])->name('store');
    Route::get('/{historialEstado}', [HistorialEstadoController::class, 'show'])->name('show');
    Route::get('/{historialEstado}/editar', [HistorialEstadoController::class, 'edit'])->name('edit');
    Route::put('/{historialEstado}', [HistorialEstadoController::class, 'update'])->name('update');
    Route::delete('/{historialEstado}', [HistorialEstadoController::class, 'destroy'])->name('destroy');
});

Route::prefix('horarios-sucursal')->name('horarios-sucursal.')->group(function () {
    Route::get('/', [HorarioSucursalController::class, 'index'])->name('index');
    Route::get('/crear', [HorarioSucursalController::class, 'create'])->name('create');
    Route::post('/', [HorarioSucursalController::class, 'store'])->name('store');
    Route::get('/{horarioSucursal}', [HorarioSucursalController::class, 'show'])->name('show');
    Route::get('/{horarioSucursal}/editar', [HorarioSucursalController::class, 'edit'])->name('edit');
    Route::put('/{horarioSucursal}', [HorarioSucursalController::class, 'update'])->name('update');
    Route::delete('/{horarioSucursal}', [HorarioSucursalController::class, 'destroy'])->name('destroy');
});

Route::prefix('metas-repartidor')->name('metas-repartidor.')->group(function () {
    Route::get('/', [MetaRepartidorController::class, 'index'])->name('index');
    Route::get('/crear', [MetaRepartidorController::class, 'create'])->name('create');
    Route::post('/', [MetaRepartidorController::class, 'store'])->name('store');
    Route::get('/{metaRepartidor}', [MetaRepartidorController::class, 'show'])->name('show');
    Route::get('/{metaRepartidor}/editar', [MetaRepartidorController::class, 'edit'])->name('edit');
    Route::put('/{metaRepartidor}', [MetaRepartidorController::class, 'update'])->name('update');
    Route::delete('/{metaRepartidor}', [MetaRepartidorController::class, 'destroy'])->name('destroy');
});

Route::prefix('cupones')->name('cupones.')->group(function () {
    Route::get('/', [CuponController::class, 'index'])->name('index');
    Route::get('/crear', [CuponController::class, 'create'])->name('create');
    Route::post('/', [CuponController::class, 'store'])->name('store');
    Route::get('/{cupon}', [CuponController::class, 'show'])->name('show');
    Route::get('/{cupon}/editar', [CuponController::class, 'edit'])->name('edit');
    Route::put('/{cupon}', [CuponController::class, 'update'])->name('update');
    Route::delete('/{cupon}', [CuponController::class, 'destroy'])->name('destroy');
});
