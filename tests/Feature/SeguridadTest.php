<?php

namespace Tests\Feature;

use App\Helpers\ArchivoHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    public function test_la_raiz_lleva_a_la_tienda(): void
    {
        $this->get('/')->assertRedirect('/cliente');
    }

    public function test_los_paneles_piden_iniciar_sesion(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/comercio/menu')->assertRedirect('/login');
    }

    public function test_la_api_de_comandas_pide_token(): void
    {
        $this->getJson('/api/comandas')->assertUnauthorized();
    }

    public function test_el_login_de_la_api_valida_los_datos(): void
    {
        $this->postJson('/api/login', ['correo' => 'no-es-correo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['correo', 'password']);
    }

    public function test_la_subida_acepta_imagenes(): void
    {
        $foto = UploadedFile::fake()->image('logo.png', 200, 200);

        $this->assertTrue(Validator::make(['foto' => $foto], ['foto' => ArchivoHelper::reglasImagen()])->passes());
    }

    public function test_la_subida_rechaza_archivos_que_no_son_imagen(): void
    {
        // Un script renombrado a .png: se revisa el contenido real, no la extensión
        $ruta = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($ruta, '<?php echo "hola"; ?>');
        $script = new UploadedFile($ruta, 'logo.png', null, null, true);

        $this->assertTrue(Validator::make(['foto' => $script], ['foto' => ArchivoHelper::reglasImagen()])->fails());
        unlink($ruta);
    }

    public function test_guardar_revisa_el_tipo_real_con_getmimetype(): void
    {
        $ruta = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($ruta, '<?php echo "hola"; ?>');
        $script = new UploadedFile($ruta, 'foto.jpg', null, null, true);

        $this->expectException(ValidationException::class);
        try {
            ArchivoHelper::guardar($script, 'pruebas');
        } finally {
            unlink($ruta);
        }
    }

    public function test_la_subida_rechaza_imagenes_de_mas_de_2_mb(): void
    {
        $grande = UploadedFile::fake()->image('logo.png')->size(3000);

        $this->assertTrue(Validator::make(['foto' => $grande], ['foto' => ArchivoHelper::reglasImagen()])->fails());
    }
}
