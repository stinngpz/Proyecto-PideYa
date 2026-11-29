<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $categorias =DB::table('categorias')->pluck('id_categoria','nombre');

        $productos = [
            ['Chicken strips con papas fritas ','Chicken fingers y papas', 'Chicken fingers crujientes con papas fritas'],
            ['Chicken fingers bañados en salsa BBQ con papas estilo waffles','Chicken fingers y papas','5 chicken fingers bañados en salsa BBQ con papas estilo waffles'],
            ['Mocha bubble tea','Bubble tea','Tu bubble tea favorito con sabor mocha'],
            ['Hong Kong Bubble tea','Bubble tea','El bubble tea favorito de todos.'],
            ['Smoothie de banano,fresa y arandanos ','Smoothies','Smoothie con tu leche de elelección de fresa,banano y arandano'],
            ['Cheesecake de fresa', 'Cheesecakes y Donas', 'Rebanada de cheesecake con salsa de fresa.'],
            ['Parrillada de res con chimichurri', 'Res', 'Cortes de res a la parrilla con chimichurri y guarnición.'],
            ['Costillas de cerdo BBQ', 'Cerdo', 'Costillas bañadas en salsa BBQ con papas.'],
            ['Camarones al ajillo', 'Pescado y Camarones', 'Camarones salteados en mantequilla y ajo.'],
            ['Pizza de pepperoni', 'Pizzas clasicas', 'Pizza mediana con queso mozzarella y pepperoni.'],
            ['Pizza suprema', 'Pizzas especiales', 'Pizza mediana con carne, vegetales y extra queso.'],
            ['Huevo ranchero con frijoles y plátano frito', 'Desayunos tipicos', 'Huevos rancheros con frijoles fritos, plátano frito y tortilla.'],
            ['Waffles con miel', 'Panqueques y waffles', 'Waffles dorados con miel de maple y mantequilla.'],
            ['Ensalada césar con pollo', 'Ensaladas y bowls', 'Lechuga, pollo a la plancha, crutones y aderezo césar.'],
            ['Sopa de res', 'Sopas tradicionales', 'Sopa de res con verduras y yuca, al estilo casero.'],
            ['Sopa de brócoli', 'Sopa de entrada', 'Crema de brócoli ligera, porción individual.'],
            ['Sandwich italiano', 'Sandwiches y wraps', 'Pan fresco con jamón, salami, queso y vegetales.'],
            ['Pollo frito 8 piezas', 'Pollo frito', 'Ocho piezas de pollo frito con tajadas y ensalada.'],
            ['Pollo asado 1/4', 'Pollo asado', 'Cuarto de pollo asado con arroz y ensalada.'],
            ['Tacos de res suaves', 'Tacos de res', 'Tres tacos de res en tortilla suave con cebolla y cilantro.'],
            ['Tacos de pollo fritos', 'Tacos de pollo', 'Tres tacos fritos de pollo con repollo y crema.'],
            ['Philadelphia rolls', 'Rolls y sashimi', 'Ocho piezas con salmón, queso crema y pepino.'],
            ['Pan integral', 'Panes y reposteria', 'Pan integral recién horneado, bolsa de 12 rebanadas.'],
            ['Churros españoles con nutella y fresas', 'Churros españoles', 'Churros crujientes con nutella y fresas frescas.'],
            ['Esquite buldak ramen', 'Buldak ramen esquite', 'Esquite con fideos buldak ramen, queso y chile.'],
            ['Acetaminofén 500 mg', 'Medicamentos', 'Caja de 20 tabletas para dolor y fiebre.'],
            ['Alcohol en gel 250 ml', 'Cuidado personal', 'Desinfectante de manos en botella de 250 ml.'],
            ['Cerveza Imperial', 'Cervezas', 'Cerveza nacional en lata de 355 ml.'],
            ['Botella de José Cuervo', 'Vinos y licores', 'Tequila José Cuervo, botella de 750 ml.'],
            ['Helado de ron con pasas', 'Helados artesanales', 'Helado artesanal de ron con pasas, envase de un litro.'],
            ['Latte', 'Cafe y te', 'Café con leche vaporizada, tamaño mediano.'],
            ['Hamburguesa de res', 'Hamburguesas senciallas', 'Carne de res, queso, lechuga, tomate y salsa de la casa.'],
            ['Hamburguesa doble queso', 'Hamburguesas dobles', 'Doble carne, doble queso, tocino y cebolla caramelizada.'],
        ];

        
        $filas = [];

        foreach($productos as [$nombre,$categoria,$descripcion]){
            $filas[]=[
                'id_categoria' => $categorias[$categoria],
                'nombre' => $nombre,
                'descripcion' => $descripcion,
                'foto' => null,
                'activo' => 1,
                'created_at'=> $now,
                'updated_at' => $now
            ];
        }
        DB::table('productos')->insert($filas);
    }
}
