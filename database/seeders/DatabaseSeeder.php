<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Llena la base con datos de prueba. Se corre con: php artisan migrate:fresh --seed
     * El orden importa: cada seeder usa datos de los anteriores.
     */
    public function run(): void
    {
        $this->call([
            // Catálogos base
            CiudadesSeeder::class,
            ZonasSeeder::class,
            TipoComercioSeeder::class,
            EspecialidadSeeder::class,
            EstadoPedidoSeeder::class,
            CatalogoSeeder::class,
            ConfiguracionTarifasSeeder::class,
            CuponSeeder::class,

            // Usuarios: primero los generados y luego las 4 cuentas demo
            UsuarioSeeder::class,
            CuentasDemoSeeder::class,

            // Comercios y lo que venden
            ComerciosSeeder::class,
            SucursalesSeeder::class,
            HorariosSucursalSeeder::class,
            ProductosSeeder::class,
            ComercioProductosSeeder::class,
            GruposOpcionesSeeder::class,
            OpcionesProductoSeeder::class,
            OfertasSeeder::class,
            OfertaProductosSeeder::class,
            CaiSeeder::class,

            // Repartidores y clientes
            RepartidoresSeeder::class,
            VehiculosSeeder::class,
            MetasRepartidorSeeder::class,
            DireccionesSeeder::class,
            CarritosSeeder::class,
            CarritoItemsSeeder::class,
            CarritoItemOpcionesSeeder::class,

            // Pedidos: primero el pedido con su historial, pago y repartidor;
            // luego opciones y descuentos (cambian los totales) y al final comisión y factura
            PedidosSeeder::class,
            DetallePedidoOpcionesSeeder::class,
            OfertaAplicadaSeeder::class,
            FacturacionSeeder::class,
            SeguimientoRepartidorSeeder::class,
        ]);
    }
}
