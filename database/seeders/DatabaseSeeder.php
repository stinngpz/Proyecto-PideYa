<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{

    public function run(): void
    {
        $this->call([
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

            ComerciosSeeder::class,
            SucursalesSeeder::class,
            HorariosSucursalSeeder::class,
            ProductosSeeder::class,
            ComercioProductosSeeder::class,
            GruposOpcionesSeeder::class,
            OpcionesProductoSeeder::class,
            PersonalizacionSeeder::class, // antes de carritos y pedidos, para que sus opciones se usen
            OfertasSeeder::class,
            OfertaProductosSeeder::class,
            CaiSeeder::class,

            RepartidoresSeeder::class,
            VehiculosSeeder::class,
            DireccionesSeeder::class,
            CarritosSeeder::class,
            CarritoItemsSeeder::class,
            CarritoItemOpcionesSeeder::class,

            // Pedidos (facturacion al final)
            PedidosSeeder::class,
            PostulacionesPedidoSeeder::class,
            DetallePedidoOpcionesSeeder::class,
            OfertaAplicadaSeeder::class,
            FacturacionSeeder::class,
            SeguimientoRepartidorSeeder::class,

            // Las metas cuentan las entregas ya registradas
            MetasRepartidorSeeder::class,
        ]);
    }
}
