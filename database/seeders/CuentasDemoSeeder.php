<?php

namespace Database\Seeders;

use App\Models\Comercio;
use App\Models\Especialidad;
use App\Models\TipoComercio;
use App\Models\User;
use Illuminate\Database\Seeder;

// Cuentas fijas para entrar a probar cada rol.
// El repartidor demo recibe su perfil en RepartidoresSeeder y el comercio demo
// su sucursal, menú y CAI en los seeders que vienen después.
class CuentasDemoSeeder extends Seeder
{
    public function run(): void
    {
        $cuentas = [
            ['admin@pideya.com', 'Admin', 'PideYa', 'Admin123', 'admin', '99999999'],
            ['comercio@pideya.com', 'Comercio', 'Demo', 'Comercio123', 'comercio', '88888888'],
            ['repartidor@pideya.com', 'Repartidor', 'Demo', 'Repartidor123', 'repartidor', '77777777'],
            ['cliente@pideya.com', 'Cliente', 'Demo', 'Cliente123', 'cliente', '66666666'],
        ];

        foreach ($cuentas as [$correo, $nombre, $apellido, $password, $rol, $telefono]) {
            User::firstOrCreate(['correo' => $correo], [
                'nombre'   => $nombre,
                'apellido' => $apellido,
                'password' => $password,
                'rol'      => $rol,
                'telefono' => $telefono,
                'activo'   => true,
            ]);
        }

        $comercio = Comercio::firstOrCreate(
            ['id_usuario' => User::where('correo', 'comercio@pideya.com')->value('id_usuario')],
            [
                'id_tipo_comercio'      => TipoComercio::where('grupo', 'restaurante')->value('id_tipo_comercio'),
                'nombre'                => 'Restaurante Demo',
                'rtn'                   => '08011990123456',
                'descripcion'           => 'Comercio de prueba para el desarrollo del proyecto.',
                'documento_rtn'         => 'comercios/documento-ejemplo.png',
                'documento_identidad'   => 'comercios/documento-ejemplo.png',
                'terminos_aceptados_at' => now(),
                'estado_aprobacion'     => 'aprobado',
                'calificacion'          => 4.5,
            ]
        );

        $comercio->especialidades()->syncWithoutDetaching(
            Especialidad::whereIn('nombre', ['Hamburguesas', 'Pollo frito'])->pluck('id_especialidad')
        );
    }
}
