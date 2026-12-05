<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class ArchivoHelper
{
    // candados 1 y 2: tipo real del archivo y max 2 MB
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

    // candado 3: nombre aleatorio
    // candado 4: disco privado por defecto
    public static function guardar(UploadedFile $archivo, string $carpeta, string $disco = 'local'): string
    {
        $nombre = Str::uuid() . '.' . $archivo->guessExtension();

        return $archivo->storeAs($carpeta, $nombre, $disco);
    }
}
