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

            // Usuarios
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

            // Pedidos (facturacion al final)
            PedidosSeeder::class,
            DetallePedidoOpcionesSeeder::class,
            OfertaAplicadaSeeder::class,
            FacturacionSeeder::class,
            SeguimientoRepartidorSeeder::class,
        ]);
    }
}
