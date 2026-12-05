<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ComercioProductosSeeder extends Seeder
{
    // comercio => [producto => precio]
    private const MENUS = [
        'Restaurante Demo'    => ['Hamburguesa de res' => 145, 'Hamburguesa doble queso' => 210, 'Pollo frito 8 piezas' => 320, 'Papas fritas' => 55, 'Refresco 600 ml' => 35],
        'Sabor Catracho'      => ['Baleada sencilla' => 25, 'Baleada con todo' => 45, 'Plato típico' => 160, 'Huevo ranchero con frijoles y plátano' => 110, 'Sopa de res' => 140, 'Refresco 600 ml' => 30],
        'Master Chicken'      => ['Pollo frito 8 piezas' => 299, 'Alitas BBQ 10 piezas' => 215, 'Chicken strips con papas fritas' => 165, 'Papas fritas' => 50, 'Combo familiar' => 520],
        'Furiwa'              => ['Arroz frito especial' => 185, 'Chop suey de pollo' => 175, 'Refresco 600 ml' => 35],
        'Little Caesars'      => ['Pizza de pepperoni' => 199, 'Pizza suprema' => 259, 'Pizza hawaiana' => 229, 'Refresco 600 ml' => 35],
        'El Morito'           => ['Parrillada de res con chimichurri' => 320, 'Costillas de cerdo BBQ' => 290, 'Plato típico' => 175, 'Camarones al ajillo' => 280],
        'El Pinche'           => ['Hamburguesa de res' => 150, 'Hamburguesa doble queso' => 215, 'Costillas de cerdo BBQ' => 275, 'Papas fritas' => 55],
        'Nichas Burger'       => ['Hamburguesa de res' => 135, 'Hamburguesa doble queso' => 199, 'Hamburguesa de pollo crispy' => 145, 'Papas fritas' => 45, 'Refresco 600 ml' => 30],
        'So Sushi'            => ['Philadelphia roll' => 230, 'California roll' => 210],
        'Espresso Americano'  => ['Latte' => 65, 'Capuchino' => 60, 'Mocha frappé' => 85, 'Cheesecake de fresa' => 95, 'Croissant de mantequilla' => 45],
        'La Vie en France'    => ['Croissant de mantequilla' => 40, 'Capuchino' => 58, 'Waffles con miel' => 120, 'Cheesecake de fresa' => 99, 'Smoothie de fresa y banano' => 80],
        'Panaderia Panymas'   => ['Pan integral' => 55, 'Croissant de mantequilla' => 35, 'Churros con nutella y fresas' => 90, 'Latte' => 55],
        'Grano de Oro'        => ['Latte' => 60, 'Capuchino' => 55],
        'Farmacia El Ahorro'  => ['Acetaminofén 500 mg' => 45, 'Ibuprofeno 400 mg' => 60, 'Alcohol en gel 250 ml' => 70, 'Vitamina C 1000 mg' => 180, 'Pañales etapa 3' => 420],
        'Farmacia Siman'      => ['Acetaminofén 500 mg' => 48, 'Protector solar FPS 50' => 350, 'Alcohol en gel 250 ml' => 75, 'Vitamina C 1000 mg' => 190],
        'Farmacia Kielsa'     => ['Acetaminofén 500 mg' => 46, 'Ibuprofeno 400 mg' => 58],
        'La Colonia'          => ['Arroz 5 lb' => 95, 'Frijoles rojos 2 lb' => 48, 'Leche entera 1 litro' => 32, 'Queso semiseco 1 lb' => 85, 'Pechuga de pollo 1 lb' => 72, 'Bananos (docena)' => 30, 'Detergente en polvo 1 kg' => 110],
        'Super coop'          => ['Arroz 5 lb' => 92, 'Leche entera 1 litro' => 30, 'Pechuga de pollo 1 lb' => 70, 'Cerveza Imperial' => 28, 'Pan integral' => 58],
        'Super Express 24'    => ['Refresco 600 ml' => 30, 'Agua mineral 1.5 litros' => 35],
        'Licoreria vinosymas' => ['Cerveza Imperial' => 27, 'Cerveza Salva Vida six pack' => 160, 'Vino tinto Cabernet' => 380, 'Ron Flor de Caña 7 años' => 520, 'Agua mineral 1.5 litros' => 35],
        'LicorstoreLuna'      => ['Cerveza Salva Vida six pack' => 155, 'Tequila José Cuervo' => 690, 'Ron Flor de Caña 7 años' => 540],
    ];

    // Las tiendas manejan inventario; los restaurantes no
    private const CON_STOCK = ['Farmacias', 'Supermercados', 'Bebidas'];

    public function run(): void
    {
        $now = now();
        $productos = DB::table('productos')->pluck('id_producto', 'nombre');
        $comercios = DB::table('comercios')
            ->join('tipos_comercio', 'tipos_comercio.id_tipo_comercio', '=', 'comercios.id_tipo_comercio')
            ->get(['comercios.id_comercio', 'comercios.nombre', 'tipos_comercio.nombre as tipo']);

        $filas = [];

        foreach ($comercios as $comercio) {
            foreach (self::MENUS[$comercio->nombre] ?? [] as $producto => $precio) {
                $agotado = rand(1, 12) === 1;
                $conStock = in_array($comercio->tipo, self::CON_STOCK, true);
                $filas[] = [
                    'id_comercio'     => $comercio->id_comercio,
                    'id_producto'     => $productos[$producto],
                    'precio'          => $precio,
                    'foto'            => $this->copiarImagen('productos', $producto),
                    // algunos agotados
                    'esta_disponible' => $agotado ? 0 : 1,
                    'stock'           => $conStock ? ($agotado ? 0 : rand(10, 100)) : null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }
        }

        DB::table('comercio_productos')->insert($filas);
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
}
