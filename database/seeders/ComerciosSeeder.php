<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ComerciosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake('es_ES');
        $now = now();

        // usuarios distintos por comercio (los 20 generados por UsuarioSeeder)
        $usuarios = DB::table('usuarios')
            ->where('rol', 'comercio')
            ->where('correo', 'like', '%@pideya.test')
            ->orderBy('id_usuario')
            ->pluck('id_usuario')
            ->values();

        $tipos = DB::table('tipos_comercio')->pluck('id_tipo_comercio', 'nombre');
        $especialidades = DB::table('especialidades')->pluck('id_especialidad', 'nombre');

        $descripciones = [
            'Restaurantes'  => 'Comida preparada al momento con ingredientes frescos y entrega rápida.',
            'Cafeteria'     => 'Café de la región, bebidas calientes y frías, y repostería del día.',
            'Panaderia'     => 'Pan fresco, repostería y productos horneados todos los días.',
            'Farmacias'     => 'Medicamentos, productos de cuidado personal y artículos de salud.',
            'Supermercados' => 'Frutas, verduras, carnes y productos para el hogar.',
            'Bebidas'       => 'Cervezas, vinos y licores nacionales e importados.',
        ];

        // [nombre, tipo, especialidades (solo restaurantes), estado]
        // Cafeterías y panaderías van en el grupo de restaurante
        $comercios = [
            ['Sabor Catracho', 'Restaurantes', ['Comida típica', 'Desayunos']],
            ['Master Chicken', 'Restaurantes', ['Pollo frito', 'Alitas']],
            ['Furiwa', 'Restaurantes', ['Comida china']],
            ['Little Caesars', 'Restaurantes', ['Pizza']],
            ['El Morito', 'Restaurantes', ['Carnes', 'Comida típica']],
            ['El Pinche', 'Restaurantes', ['Hamburguesas', 'Carnes']],
            ['Nichas Burger', 'Restaurantes', ['Hamburguesas']],
            ['So Sushi', 'Restaurantes', ['Sushi'], 'suspendido'],
            ['Espresso Americano', 'Restaurantes', ['Café', 'Postres'], 'aprobado', 'Cafeteria'],
            ['La Vie en France', 'Restaurantes', ['Café', 'Postres', 'Desayunos'], 'aprobado', 'Cafeteria'],
            ['Farmacia El Ahorro', 'Farmacias', []],
            ['Farmacia Siman', 'Farmacias', []],
            ['Farmacia Kielsa', 'Farmacias', [], 'pendiente'],
            ['La Colonia', 'Supermercados', []],
            ['Super coop', 'Supermercados', []],
            ['Super Express 24', 'Supermercados', [], 'rechazado'],
            ['Panaderia Panymas', 'Restaurantes', ['Panadería', 'Postres', 'Desayunos'], 'aprobado', 'Panaderia'],
            ['Licoreria vinosymas', 'Bebidas', []],
            ['LicorstoreLuna', 'Bebidas', []],
            ['Grano de Oro', 'Restaurantes', ['Café'], 'pendiente', 'Cafeteria'],
        ];

        // documento de prueba para los ya revisados
        $documento = 'comercios/documento-ejemplo.png';
        Storage::disk('local')->put($documento, $this->imagenDocumento());

        foreach ($comercios as $i => $c) {
            [$nombre, $tipo, $suyas] = $c;
            $estado = $c[3] ?? 'aprobado';
            $descripcion = $descripciones[$c[4] ?? $tipo];
            $revisado = $estado !== 'pendiente';

            $idComercio = DB::table('comercios')->insertGetId([
                'id_usuario'            => $usuarios[$i],
                'id_tipo_comercio'      => $tipos[$tipo],
                'nombre'                => $nombre,
                'rtn'                   => $faker->unique()->numerify('0801##########'),
                'descripcion'           => $descripcion,
                'logo'                  => $this->copiarImagen('comercios', $nombre . '-logo'),
                'banner'                => $this->copiarImagen('comercios', $nombre . '-banner'),
                'documento_rtn'         => $revisado ? $documento : null,
                'documento_identidad'   => $revisado ? $documento : null,
                'terminos_aceptados_at' => $now,
                'tiempo_promedio_min'   => $faker->randomElement([15, 20, 25, 30, 40, 45, 60]),
                'costo_delivery_base'   => $faker->randomElement([0, 20, 25, 30, 35]),
                'porcentaje_comision'   => $faker->randomElement([10, 12, 15, 15, 18]),
                'estado_aprobacion'     => $estado,
                'esta_activado'         => $estado === 'aprobado' ? 1 : 0,
                'calificacion'          => $estado === 'aprobado' ? $faker->randomFloat(2, 3.5, 5) : 0,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);

            DB::table('usuarios')->where('id_usuario', $usuarios[$i])->update([
                'correo'     => Str::slug($nombre, '.') . '@pideya.com',
                // contraseña: nombre del comercio sin espacios + 123 (ej. SaborCatracho123)
                'password'   => Hash::make(Str::studly($nombre) . '123'),
                'updated_at' => $now,
            ]);

            foreach ($suyas as $especialidad) {
                DB::table('comercio_especialidad')->insert([
                    'id_comercio'     => $idComercio,
                    'id_especialidad' => $especialidades[$especialidad],
                ]);
            }
        }
    }

    // Copia database/seeders/imagenes/{carpeta}/{nombre}.(jpg|jpeg|png|webp) al disco public
    // y devuelve la ruta guardada; si no existe la imagen devuelve null (queda sin foto).
    private function copiarImagen(string $carpeta, string $nombre): ?string
    {
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
            $archivo = database_path("seeders/imagenes/{$carpeta}/") . Str::slug($nombre) . '.' . $extension;

            if (is_file($archivo)) {
                $ruta = "{$carpeta}/" . basename($archivo);
                Storage::disk('public')->put($ruta, file_get_contents($archivo));

                return $ruta;
            }
        }

        return null;
    }

    private function imagenDocumento(): string
    {
        $imagen = imagecreatetruecolor(600, 380);
        imagefill($imagen, 0, 0, imagecolorallocate($imagen, 240, 231, 226));
        imagestring($imagen, 5, 190, 180, 'Documento de ejemplo', imagecolorallocate($imagen, 2, 44, 34));

        ob_start();
        imagepng($imagen);

        return ob_get_clean();
    }
}