<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ArchivoHelper
{
    // Reglas de validación para imágenes (candados 1 y 2):
    // solo jpg/png/webp revisando el contenido real del archivo, y máximo 2 MB
    public static function reglasImagen(bool $obligatoria = true): array
    {
        return [
            $obligatoria ? 'required' : 'nullable',
            'file',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:2048',
        ];
    }

    // Guarda el archivo con un nombre aleatorio (candado 3).
    // Por defecto va al disco privado, fuera de public (candado 4);
    // las fotos que deben verse en la tienda (productos, logos) usan 'public'.
    public static function guardar(UploadedFile $archivo, string $carpeta, string $disco = 'local'): string
    {
        // La extensión sale del contenido, no del nombre que puso el usuario
        $nombre = Str::uuid() . '.' . $archivo->guessExtension();

        return $archivo->storeAs($carpeta, $nombre, $disco);
    }
}
