<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductosSeeder extends Seeder
{
    // nombre => ['Departamento|Categoría', descripción]
    public const PRODUCTOS = [
        // Comidas
        'Hamburguesa de res'                       => ['Comidas|Hamburguesas', 'Carne de res, queso, lechuga, tomate y salsa de la casa.'],
        'Hamburguesa doble queso'                  => ['Comidas|Hamburguesas', 'Doble carne, doble queso, tocino y cebolla caramelizada.'],
        'Hamburguesa de pollo crispy'              => ['Comidas|Hamburguesas', 'Pechuga empanizada, lechuga y mayonesa de chipotle.'],
        'Pizza de pepperoni'                       => ['Comidas|Pizzas', 'Pizza mediana con queso mozzarella y pepperoni.'],
        'Pizza suprema'                            => ['Comidas|Pizzas', 'Pizza mediana con carne, vegetales y extra queso.'],
        'Pizza hawaiana'                           => ['Comidas|Pizzas', 'Jamón, piña y queso mozzarella.'],
        'Pollo frito 8 piezas'                     => ['Comidas|Pollo', 'Ocho piezas de pollo frito con tajadas y ensalada.'],
        'Pollo asado 1/4'                          => ['Comidas|Pollo', 'Cuarto de pollo asado con arroz y ensalada.'],
        'Alitas BBQ 10 piezas'                     => ['Comidas|Pollo', 'Alitas bañadas en salsa BBQ con aderezo ranch.'],
        'Chicken strips con papas fritas'          => ['Comidas|Pollo', 'Chicken fingers crujientes con papas fritas.'],
        'Tacos de res suaves'                      => ['Comidas|Tacos y burritos', 'Tres tacos de res en tortilla suave con cebolla y cilantro.'],
        'Tacos de pollo fritos'                    => ['Comidas|Tacos y burritos', 'Tres tacos fritos de pollo con repollo y crema.'],
        'Sandwich italiano'                        => ['Comidas|Sándwiches', 'Pan fresco con jamón, salami, queso y vegetales.'],
        'Baleada sencilla'                         => ['Comidas|Comida típica', 'Tortilla de harina con frijoles, queso y mantequilla.'],
        'Baleada con todo'                         => ['Comidas|Comida típica', 'Con frijoles, queso, mantequilla, huevo y aguacate.'],
        'Plato típico'                             => ['Comidas|Comida típica', 'Carne asada, frijoles, plátano frito, queso y chimol.'],
        'Huevo ranchero con frijoles y plátano'    => ['Comidas|Desayunos', 'Huevos rancheros con frijoles fritos, plátano frito y tortilla.'],
        'Waffles con miel'                         => ['Comidas|Desayunos', 'Waffles dorados con miel de maple y mantequilla.'],
        'Parrillada de res con chimichurri'        => ['Comidas|Carnes', 'Cortes de res a la parrilla con chimichurri y guarnición.'],
        'Costillas de cerdo BBQ'                   => ['Comidas|Carnes', 'Costillas bañadas en salsa BBQ con papas.'],
        'Camarones al ajillo'                      => ['Comidas|Mariscos', 'Camarones salteados en mantequilla y ajo.'],
        'Sopa de res'                              => ['Comidas|Sopas', 'Sopa de res con verduras y yuca, al estilo casero.'],
        'Ensalada césar con pollo'                 => ['Comidas|Ensaladas', 'Lechuga, pollo a la plancha, crutones y aderezo césar.'],
        'Philadelphia roll'                        => ['Comidas|Sushi', 'Ocho piezas con salmón, queso crema y pepino.'],
        'California roll'                          => ['Comidas|Sushi', 'Ocho piezas con cangrejo, aguacate y pepino.'],
        'Arroz frito especial'                     => ['Comidas|Comida china', 'Arroz frito con pollo, cerdo, camarón y vegetales.'],
        'Chop suey de pollo'                       => ['Comidas|Comida china', 'Vegetales salteados con pollo en salsa oriental.'],
        'Latte'                                    => ['Comidas|Café', 'Café con leche vaporizada, tamaño mediano.'],
        'Capuchino'                                => ['Comidas|Café', 'Espresso con leche y espuma, tamaño mediano.'],
        'Mocha frappé'                             => ['Comidas|Café', 'Café frío batido con chocolate y crema.'],
        'Cheesecake de fresa'                      => ['Comidas|Postres', 'Rebanada de cheesecake con salsa de fresa.'],
        'Churros con nutella y fresas'             => ['Comidas|Postres', 'Churros crujientes con nutella y fresas frescas.'],
        'Croissant de mantequilla'                 => ['Comidas|Panadería', 'Croissant hojaldrado recién horneado.'],
        'Pan integral'                             => ['Comidas|Panadería', 'Pan integral recién horneado, bolsa de 12 rebanadas.'],
        'Refresco'                                 => ['Comidas|Bebidas', 'Refresco de cola, naranja o uva en 600 ml, 1 litro o 2 litros.'],
        'Smoothie de fresa y banano'               => ['Comidas|Bebidas', 'Smoothie con fresa, banano y arándanos.'],
        'Papas fritas'                             => ['Comidas|Acompañantes', 'Porción mediana de papas fritas.'],
        'Combo familiar'                           => ['Comidas|Combos', 'Cuatro platos fuertes, papas y refresco de 2 litros.'],

        // Supermercado
        'Arroz 5 lb'                               => ['Supermercado|Abarrotes', 'Arroz blanco de grano largo.'],
        'Frijoles rojos 2 lb'                      => ['Supermercado|Abarrotes', 'Frijoles rojos seleccionados.'],
        'Leche entera 1 litro'                     => ['Supermercado|Lácteos', 'Leche entera pasteurizada.'],
        'Queso semiseco 1 lb'                      => ['Supermercado|Lácteos', 'Queso semiseco hondureño.'],
        'Pechuga de pollo 1 lb'                    => ['Supermercado|Carnes', 'Pechuga de pollo fresca sin hueso.'],
        'Bananos (docena)'                         => ['Supermercado|Frutas y verduras', 'Bananos maduros.'],
        'Detergente en polvo 1 kg'                 => ['Supermercado|Limpieza', 'Detergente para ropa blanca y de color.'],

        // Farmacia
        'Acetaminofén 500 mg'                      => ['Farmacia|Medicamentos', 'Caja de 20 tabletas para dolor y fiebre.'],
        'Ibuprofeno 400 mg'                        => ['Farmacia|Medicamentos', 'Caja de 10 tabletas antiinflamatorias.'],
        'Alcohol en gel 250 ml'                    => ['Farmacia|Cuidado personal', 'Desinfectante de manos en botella de 250 ml.'],
        'Protector solar FPS 50'                   => ['Farmacia|Cuidado personal', 'Protector solar resistente al agua.'],
        'Vitamina C 1000 mg'                       => ['Farmacia|Vitaminas', 'Frasco de 60 tabletas.'],
        'Pañales etapa 3'                          => ['Farmacia|Bebés', 'Paquete de 40 pañales.'],

        // Bebidas y licores
        'Cerveza Imperial'                         => ['Bebidas y licores|Cervezas', 'Cerveza nacional en lata de 355 ml.'],
        'Cerveza Salva Vida six pack'              => ['Bebidas y licores|Cervezas', 'Seis latas de 355 ml.'],
        'Vino tinto Cabernet'                      => ['Bebidas y licores|Vinos', 'Botella de 750 ml.'],
        'Tequila José Cuervo'                      => ['Bebidas y licores|Licores', 'Tequila, botella de 750 ml.'],
        'Ron Flor de Caña 7 años'                  => ['Bebidas y licores|Licores', 'Ron añejo, botella de 750 ml.'],
        'Agua mineral 1.5 litros'                  => ['Bebidas y licores|Refrescos', 'Agua mineral con gas.'],
    ];

    public function run(): void
    {
        $now = now();
        // hay categorias repetidas en distintos departamentos
        $categorias = DB::table('categorias')
            ->join('departamentos', 'departamentos.id_departamento', '=', 'categorias.id_departamento')
            ->selectRaw("categorias.id_categoria, concat(departamentos.nombre, '|', categorias.nombre) as clave")
            ->pluck('id_categoria', 'clave');
        $filas = [];

        foreach (self::PRODUCTOS as $nombre => [$categoria, $descripcion]) {
            $filas[] = [
                'id_categoria' => $categorias[$categoria],
                'nombre'       => $nombre,
                'descripcion'  => $descripcion,
                'foto'         => $this->copiarImagen('productos', $nombre),
                'activo'       => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        DB::table('productos')->insert($filas);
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
