<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UsuarioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake('es_ES');
        $now = now();
        $password = Hash::make('password');


        $roles = [
            'admin' => 2,
            'comercio' => 20,
            'repartidor' => 25,
            'cliente' => 25,
        ];

        $filas = [];
        $n = 1;


        foreach($roles as $rol => $cantidad){
            for($i = 1; $i <= $cantidad; $i++){
                $filas[] = [
                    'nombre' => $faker->firstName(),
                    'apellido' => $faker->LastName(),
                    'correo' => "{$rol}{$i}@pideya.test",
                    'email_verified_at'=> $now,
                    'password' => $password,
                    'rol'=> $rol,
                    'telefono'=> $faker->randomElement(['3','8','9']).$faker->numerify('#######'),

                    //Solo algunos clientes tendran RTN 
                    'rtn_para_sar' => ($rol === 'cliente' && $i % 3 === 0) ? $faker->numerify('0801##########'):null,
                    'activo'=> 1,
                    'fecha_registro'=> $now,
                    'created_at'=> $now,
                    'updated_at' => $now,

            ];

            }
        }
        
        DB::table('usuarios')->insert($filas);
        }
    }
