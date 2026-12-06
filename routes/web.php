<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\PerfilController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DireccionController;
use App\Http\Controllers\SucursalController;
use App\Http\Controllers\VehiculoController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SolicitudController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\CiudadController;
use App\Http\Controllers\DepartamentoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ZonaController;
use App\Http\Controllers\ConfiguracionTarifaController;
use App\Http\Controllers\TipoComercioController;
use App\Http\Controllers\CaiController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ComercioPanelController;
use App\Http\Controllers\EspecialidadController;
use App\Http\Controllers\ComercioPedidoController;
use App\Http\Controllers\ComercioReporteController;
use App\Http\Controllers\ComercioMenuController;
use App\Http\Controllers\AdminOfertaController;
use App\Http\Controllers\AdminCuponController;
use App\Http\Controllers\AdminSeguimientoController;
use App\Http\Controllers\AdminMetaController;
use App\Http\Controllers\ComercioExtraController;
use App\Http\Controllers\ComercioOpcionController;
use App\Http\Controllers\ComercioPromocionController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\OfertaController;
use App\Http\Controllers\CarritoController;
use App\Http\Controllers\RepartidorPanelController;
use App\Http\Controllers\ClientePedidoController;
use App\Http\Controllers\CheckoutController;

Route::get('/', fn () => redirect('/cliente'));

Route::get('/cliente', [ClienteController::class, 'inicio'])->middleware('sincache')->name('cliente.inicio');
Route::get('/cliente/comercios/{id}', [ClienteController::class, 'comercio'])->whereNumber('id')->middleware('sincache')->name('cliente.comercio');

    Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'formulario'])->name('login');
    Route::post('/login', [AuthController::class, 'ingresar'])->name('login.post');
    // Máximo 5 registros por minuto desde la misma IP
    Route::post('/registro', [AuthController::class, 'registrar'])->middleware('throttle:5,1')->name('registro.post');
});

    Route::middleware(['auth', 'sincache'])->group(function () {
    Route::get('/panel', [AuthController::class, 'panel'])->name('panel');
    Route::post('/logout', [AuthController::class, 'salir'])->name('logout');

    Route::view('/cuenta', 'cliente.cuenta')->name('cuenta');
    Route::get('/perfil', [PerfilController::class, 'editar'])->name('perfil');
    Route::put('/perfil', [PerfilController::class, 'actualizar'])->name('perfil.actualizar');
    Route::put('/perfil/password', [PerfilController::class, 'cambiarPassword'])->name('perfil.password');
    Route::post('/perfil/tercera-edad', [PerfilController::class, 'solicitarTerceraEdad'])->name('perfil.tercera_edad');
    Route::view('/soporte', 'cliente.soporte')->name('soporte');
});

    // Carrito (JSON): también para invitados; la cuenta se pide hasta el checkout
    Route::middleware(['sincache', 'throttle:60,1'])->prefix('carrito')->name('carrito.')->group(function () {
    Route::get('/', [CarritoController::class, 'show'])->name('show');
    Route::post('/items', [CarritoController::class, 'agregar'])->name('agregar');
    Route::patch('/items/{id}', [CarritoController::class, 'cantidad'])->name('cantidad');
    Route::delete('/items/{id}', [CarritoController::class, 'quitar'])->name('quitar');
    Route::delete('/', [CarritoController::class, 'vaciar'])->name('vaciar');
});

    Route::middleware(['auth', 'sincache', 'rol:cliente'])->prefix('mis-pedidos')->name('cliente.pedidos.')->group(function () {
    Route::get('/', [ClientePedidoController::class, 'index'])->name('index');
    Route::get('/{id}', [ClientePedidoController::class, 'show'])->name('show');
    Route::get('/{id}/seguimiento', [ClientePedidoController::class, 'seguimiento'])->name('seguimiento');
    Route::get('/{id}/factura', [ClientePedidoController::class, 'factura'])->name('factura');
});

Route::get('/mi-carrito', [CheckoutController::class, 'carrito'])->middleware('sincache')->name('carrito.pagina');

    Route::middleware(['auth', 'sincache', 'rol:cliente'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'checkout'])->name('checkout');
    Route::post('/checkout/cotizar', [CheckoutController::class, 'cotizar'])->name('checkout.cotizar');
    Route::post('/checkout', [CheckoutController::class, 'confirmar'])->name('checkout.confirmar');
});

    Route::middleware(['auth', 'sincache', 'rol:cliente'])->prefix('direcciones')->name('direcciones.')->group(function () {
    Route::get('/', [DireccionController::class, 'index'])->name('index');
    Route::get('/lista', [DireccionController::class, 'lista'])->name('lista');
    Route::post('/', [DireccionController::class, 'store'])->name('store');
    Route::patch('/{id}/predeterminar', [DireccionController::class, 'predeterminar'])->name('predeterminar');
    Route::delete('/{id}', [DireccionController::class, 'destroy'])->name('destroy');
});

    Route::middleware(['auth', 'sincache', 'rol:admin'])->group(function () {
    Route::get('/admin', [AdminController::class, 'tablero'])->name('admin.tablero');
});

Route::middleware(['auth', 'sincache', 'rol:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/usuarios', [AdminController::class, 'usuarios'])->name('usuarios');
    Route::patch('/usuarios/{id}/activo', [AdminController::class, 'alternarUsuario'])->name('usuarios.activo');

    Route::get('/comercios', [AdminController::class, 'comercios'])->name('comercios');
    Route::get('/comercios/{id}/documento/{tipo}', [AdminController::class, 'documentoComercio'])
        ->whereIn('tipo', ['rtn', 'identidad'])->name('comercios.documento');
    Route::patch('/comercios/{id}/estado', [AdminController::class, 'estadoComercio'])->name('comercios.estado');

    Route::get('/repartidores', [AdminController::class, 'repartidores'])->name('repartidores');
    Route::resource('metas', AdminMetaController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('/repartidores/{id}/estado', [AdminController::class, 'estadoRepartidor'])->name('repartidores.estado');
    Route::get('/repartidores/{id}/documento/{tipo}', [AdminController::class, 'documentoRepartidor'])
        ->whereIn('tipo', ['dni', 'licencia'])->name('repartidores.documento');

    Route::get('/tercera-edad', [AdminController::class, 'terceraEdad'])->name('tercera_edad');
    Route::get('/tercera-edad/{id}/identidad', [AdminController::class, 'identidadTerceraEdad'])->name('tercera_edad.identidad');
    Route::patch('/tercera-edad/{id}', [AdminController::class, 'resolverTerceraEdad'])->name('tercera_edad.resolver');

    Route::get('/comisiones', [AdminController::class, 'comisiones'])->name('comisiones');
    Route::patch('/comisiones/{id}', [AdminController::class, 'actualizarComision'])->name('comisiones.actualizar');

    // Configuración: zonas, tarifas de envío y tipos de comercio
    Route::get('/zonas', [ZonaController::class, 'index'])->name('zonas.index');
    Route::post('/zonas', [ZonaController::class, 'store'])->name('zonas.store');
    Route::put('/zonas/{zona}', [ZonaController::class, 'update'])->name('zonas.update');
    Route::delete('/zonas/{zona}', [ZonaController::class, 'destroy'])->name('zonas.destroy');

    Route::get('/tarifas', [ConfiguracionTarifaController::class, 'index'])->name('tarifas.index');
    Route::post('/tarifas', [ConfiguracionTarifaController::class, 'store'])->name('tarifas.store');
    Route::put('/tarifas/{tarifa}', [ConfiguracionTarifaController::class, 'update'])->name('tarifas.update');
    Route::delete('/tarifas/{tarifa}', [ConfiguracionTarifaController::class, 'destroy'])->name('tarifas.destroy');

    Route::get('/tipos-comercio', [TipoComercioController::class, 'index'])->name('tipos.index');
    Route::post('/tipos-comercio', [TipoComercioController::class, 'store'])->name('tipos.store');
    Route::put('/tipos-comercio/{tipo}', [TipoComercioController::class, 'update'])->name('tipos.update');
    Route::delete('/tipos-comercio/{tipo}', [TipoComercioController::class, 'destroy'])->name('tipos.destroy');
    Route::get('/productos', [ProductoController::class, 'index'])->name('productos.index');
    Route::post('/productos', [ProductoController::class, 'store'])->name('productos.store');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])->name('productos.update');
    Route::patch('/productos/{producto}/activo', [ProductoController::class, 'alternar'])->name('productos.alternar');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])->name('productos.destroy');
    Route::get('/promociones', [OfertaController::class, 'index'])->name('promociones.index');
    Route::patch('/promociones/{oferta}/activa', [OfertaController::class, 'alternar'])->name('promociones.alternar');

    // Seguimiento de repartidores y locales
    Route::get('/asignaciones', [AdminSeguimientoController::class, 'asignaciones'])->name('asignaciones');
    Route::get('/sucursales', [AdminSeguimientoController::class, 'sucursales'])->name('sucursales');

    // Ofertas de PideYa y cupones del checkout
    Route::resource('ofertas', AdminOfertaController::class)->only(['index', 'store', 'destroy']);
    Route::patch('/ofertas/{oferta}/activa', [AdminOfertaController::class, 'alternar'])->name('ofertas.alternar');
    Route::resource('cupones', AdminCuponController::class)->only(['store', 'destroy'])->parameters(['cupones' => 'cupon']);
    Route::patch('/cupones/{cupon}/activo', [AdminCuponController::class, 'alternar'])->name('cupones.alternar');
    Route::post('/especialidades', [EspecialidadController::class, 'store'])->name('especialidades.store');
    Route::put('/especialidades/{especialidad}', [EspecialidadController::class, 'update'])->name('especialidades.update');
    Route::delete('/especialidades/{especialidad}', [EspecialidadController::class, 'destroy'])->name('especialidades.destroy');

    Route::get('/facturacion', [CaiController::class, 'index'])->name('facturacion');
    Route::post('/cai', [CaiController::class, 'store'])->name('cai.store');
    Route::patch('/cai/{cai}/activo', [CaiController::class, 'alternar'])->name('cai.alternar');
    Route::delete('/cai/{cai}', [CaiController::class, 'destroy'])->name('cai.destroy');
    Route::post('/pedidos/{pedido}/factura', [FacturaController::class, 'store'])->name('facturas.store');
    Route::get('/facturas/{factura}', [FacturaController::class, 'show'])->name('facturas.show');
    Route::patch('/facturas/{factura}/anular', [FacturaController::class, 'anular'])->name('facturas.anular');
});

Route::middleware(['auth', 'sincache', 'rol:comercio'])->group(function () {
    Route::get('/comercio', [ComercioPanelController::class, 'tablero'])->name('comercio.tablero');

    // Completar cuenta (aunque este pendiente)
    Route::prefix('comercio')->name('comercio.')->group(function () {
        Route::get('/configuracion', [ComercioPanelController::class, 'configuracion'])->name('configuracion');
        Route::post('/configuracion', [ComercioPanelController::class, 'guardarConfiguracion'])->name('configuracion.guardar');
        Route::get('/documentos', [ComercioPanelController::class, 'documentos'])->name('documentos');
        Route::post('/documentos', [ComercioPanelController::class, 'guardarDocumentos'])->name('documentos.guardar');
        Route::get('/documentos/{tipo}', [ComercioPanelController::class, 'documento'])
            ->whereIn('tipo', ['rtn', 'identidad'])->name('documento');
        Route::get('/horarios', [ComercioPanelController::class, 'horarios'])->name('horarios');
        Route::put('/horarios/{id}', [ComercioPanelController::class, 'guardarHorarios'])->name('horarios.guardar');

        Route::get('/menu', [ComercioMenuController::class, 'index'])->name('menu');
        Route::post('/menu', [ComercioMenuController::class, 'store'])->name('menu.store');
        Route::put('/menu/{id}', [ComercioMenuController::class, 'update'])->name('menu.update');
        Route::patch('/menu/{id}/disponible', [ComercioMenuController::class, 'disponible'])->name('menu.disponible');
        Route::delete('/menu/{id}', [ComercioMenuController::class, 'destroy'])->name('menu.destroy');

        // Extras de cada producto: grupos (menu/{menu}/extras) y sus opciones (extras/{extra}/opciones)
        Route::resource('menu.extras', ComercioExtraController::class)->only(['index', 'store', 'update', 'destroy'])->shallow();
        Route::resource('extras.opciones', ComercioOpcionController::class)->only(['store', 'update', 'destroy'])
            ->parameters(['opciones' => 'opcion'])->shallow();
    });

    // Solo comercios aprobados
    Route::middleware('comercio.aprobado')->prefix('comercio')->name('comercio.')->group(function () {
        Route::get('/pedidos', [ComercioPedidoController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/novedades', [ComercioPedidoController::class, 'novedades'])->name('pedidos.novedades');
        Route::get('/pedidos/{id}', [ComercioPedidoController::class, 'show'])->name('pedidos.show');
        Route::patch('/pedidos/{id}/estado', [ComercioPedidoController::class, 'cambiarEstado'])->name('pedidos.estado');
        Route::patch('/pedidos/{id}/listo', [ComercioPedidoController::class, 'listo'])->name('pedidos.listo');

        Route::get('/reportes', [ComercioReporteController::class, 'reportes'])->name('reportes');
        Route::get('/finanzas', [ComercioReporteController::class, 'finanzas'])->name('finanzas');

        Route::get('/promociones', [ComercioPromocionController::class, 'index'])->name('promociones');
        Route::post('/promociones', [ComercioPromocionController::class, 'store'])->name('promociones.store');
        Route::patch('/promociones/{id}/activa', [ComercioPromocionController::class, 'alternar'])->name('promociones.alternar');
        Route::delete('/promociones/{id}', [ComercioPromocionController::class, 'destroy'])->name('promociones.destroy');
    });

    Route::prefix('comercio/sucursales')->name('sucursales.')->group(function () {
        Route::get('/', [SucursalController::class, 'index'])->name('index');
        Route::get('/lista', [SucursalController::class, 'lista'])->name('lista');
        Route::post('/', [SucursalController::class, 'store'])->name('store');
        Route::patch('/{id}/estado', [SucursalController::class, 'cambiarEstado'])->name('estado');
        Route::delete('/{id}', [SucursalController::class, 'destroy'])->name('destroy');
    });
});

Route::middleware(['auth', 'sincache', 'rol:repartidor'])->group(function () {
    Route::get('/repartidor/solicitud', [SolicitudController::class, 'editar'])->name('solicitud');
    Route::post('/repartidor/solicitud', [SolicitudController::class, 'guardar'])->name('solicitud.guardar');
});

Route::middleware(['auth', 'sincache', 'rol:repartidor', 'aprobado'])->group(function () {
    Route::get('/repartidor', [RepartidorPanelController::class, 'tablero'])->name('repartidor.tablero');

        Route::prefix('repartidor')->name('repartidor.')->group(function () {
        Route::patch('/conexion', [RepartidorPanelController::class, 'conexion'])->name('conexion');
        Route::post('/ubicacion', [RepartidorPanelController::class, 'ubicacion'])->name('ubicacion');
        Route::post('/simulacion', [RepartidorPanelController::class, 'simular'])->name('simular');
        Route::get('/novedades', [RepartidorPanelController::class, 'novedades'])->name('novedades');
        Route::post('/pedidos/{id}/postular', [RepartidorPanelController::class, 'postular'])->name('postular');
        Route::get('/pedidos/{id}/resultado', [RepartidorPanelController::class, 'resultado'])->name('resultado');
        Route::patch('/asignaciones/{id}/aceptar', [RepartidorPanelController::class, 'aceptar'])->name('aceptar');
        Route::patch('/asignaciones/{id}/rechazar', [RepartidorPanelController::class, 'rechazar'])->name('rechazar');
        Route::patch('/asignaciones/{id}/recoger', [RepartidorPanelController::class, 'recoger'])->name('recoger');
        Route::patch('/asignaciones/{id}/entregar', [RepartidorPanelController::class, 'entregar'])->name('entregar');
    });

    Route::get('/repartidor/vehiculo', [VehiculoController::class, 'editar'])->name('vehiculo');
    Route::put('/repartidor/vehiculo', [VehiculoController::class, 'actualizar'])->name('vehiculo.actualizar');
});

Route::middleware(['auth', 'sincache', 'rol:admin'])->group(function () {
    Route::prefix('pedidos')->name('pedidos.')->group(function () {
        Route::get('/', [PedidoController::class, 'index'])->name('index');
        Route::get('/{pedido}', [PedidoController::class, 'show'])->name('show');
        Route::patch('/{pedido}/estado', [PedidoController::class, 'cambiarEstado'])->name('estado');
    });

    // Catalogo y ciudades
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/catalogo', [DepartamentoController::class, 'index'])->name('catalogo');
        Route::post('/departamentos', [DepartamentoController::class, 'store'])->name('departamentos.store');
        Route::put('/departamentos/{departamento}', [DepartamentoController::class, 'update'])->name('departamentos.update');
        Route::delete('/departamentos/{departamento}', [DepartamentoController::class, 'destroy'])->name('departamentos.destroy');

        Route::post('/categorias', [CategoriaController::class, 'store'])->name('categorias.store');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->name('categorias.update');
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])->name('categorias.destroy');

        Route::post('/ciudades', [CiudadController::class, 'store'])->name('ciudades.store');
        Route::put('/ciudades/{ciudad}', [CiudadController::class, 'update'])->name('ciudades.update');
        Route::patch('/ciudades/{ciudad}/activo', [CiudadController::class, 'alternar'])->name('ciudades.alternar');
        Route::delete('/ciudades/{ciudad}', [CiudadController::class, 'destroy'])->name('ciudades.destroy');
    });
});
