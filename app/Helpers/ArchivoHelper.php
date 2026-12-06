<?php

namespace App\Helpers;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Los 4 candados de seguridad para subir imágenes
class ArchivoHelper
{
    public const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp'];

    public const TIPOS_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    public const MAX_KB = 2048;

    // Candados 1, 2 y 3 en la validación del FormRequest
    public static function reglasImagen(bool $obligatoria = true): array
    {
        return [
            $obligatoria ? 'required' : 'nullable',
            'file',
            'mimes:' . implode(',', self::EXTENSIONES),        // candado 1: lista blanca de extensiones
            'mimetypes:' . implode(',', self::TIPOS_MIME),     // candado 2: tipo MIME real
            'max:' . self::MAX_KB,                             // candado 3: máximo 2 MB
        ];
    }

    public static function guardar(UploadedFile $archivo, string $carpeta, string $disco = 'local'): string
    {
        // Candado 2 otra vez en el servidor: getMimeType() lee el contenido, no la extensión
        if (!in_array($archivo->getMimeType(), self::TIPOS_MIME, true)) {
            throw ValidationException::withMessages(['archivo' => 'El archivo no es una imagen JPG, PNG o WEBP válida.']);
        }

        // Candado 4: nombre UUID irrepetible en una carpeta controlada (disco privado por defecto)
        $nombre = Str::uuid() . '.' . $archivo->guessExtension();

        return $archivo->storeAs($carpeta, $nombre, $disco);
    }
}
