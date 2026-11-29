<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Departamento;
use Illuminate\Database\Seeder;

// Departamentos y categorías del catálogo global de productos
class CatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $catalogo = [
            'Comidas'           => ['Hamburguesas', 'Pizzas', 'Pollo', 'Tacos y burritos', 'Sándwiches', 'Comida típica', 'Desayunos',
                                    'Carnes', 'Mariscos', 'Sopas', 'Ensaladas', 'Sushi', 'Comida china', 'Café', 'Postres', 'Panadería',
                                    'Bebidas', 'Combos', 'Acompañantes'],
            'Supermercado'      => ['Abarrotes', 'Lácteos', 'Carnes', 'Frutas y verduras', 'Panadería', 'Limpieza'],
            'Farmacia'          => ['Medicamentos', 'Cuidado personal', 'Vitaminas', 'Bebés'],
            'Bebidas y licores' => ['Refrescos', 'Cervezas', 'Vinos', 'Licores'],
            'Mascotas'          => ['Alimento', 'Accesorios', 'Higiene'],
            'Tienda'            => ['Electrónica', 'Regalos', 'Papelería', 'Belleza'],
        ];

        $ordenDepartamento = 1;
        foreach ($catalogo as $departamento => $categorias) {
            $dep = Departamento::firstOrCreate(['nombre' => $departamento], ['orden' => $ordenDepartamento++, 'activo' => true]);

            foreach ($categorias as $orden => $categoria) {
                Categoria::firstOrCreate(
                    ['id_departamento' => $dep->id_departamento, 'nombre' => $categoria],
                    ['orden' => $orden + 1]
                );
            }
        }
    }
}
