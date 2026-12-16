<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EntornoDeDesarrollo;
use App\Support\Permisos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class DesarrolloTest extends TestCase
{
    use RefreshDatabase;

    private function comoLocal(string $url = 'http://localhost:8000'): void
    {
        $this->app['env'] = 'local';
        config(['app.url' => $url]);
    }

    public function test_las_herramientas_de_desarrollo_no_funcionan_fuera_de_un_equipo_local(): void
    {
        // Entorno de pruebas (no "local").
        $this->artisan('ark:dev-sembrar')->assertFailed();
        $this->assertSame(0, User::count());

        // "local" pero con una dirección publicada: también se niega (APP_ENV=local olvidado en un servidor).
        foreach (['https://pruebas.ejemplo.cl', 'http://pruebas.ejemplo.cl', 'https://localhost'] as $url) {
            $this->comoLocal($url);
            $this->assertFalse(EntornoDeDesarrollo::esLocal(), $url);
            $this->artisan('ark:dev-sembrar')->assertFailed();
            $this->artisan('ark:dev-codigo')->assertFailed();
        }
        $this->assertSame(0, User::count());
    }

    public function test_en_un_equipo_local_se_crea_el_super_administrador(): void
    {
        foreach (['http://localhost:8000', 'http://127.0.0.1:8000', 'http://sam.test'] as $url) {
            $this->comoLocal($url);
            $this->assertTrue(EntornoDeDesarrollo::esLocal(), $url);
        }

        $this->comoLocal();
        $this->artisan('ark:dev-sembrar')->assertSuccessful()->expectsOutputToContain('admin@colegio.example');

        $admin = User::where('email', 'admin@colegio.example')->firstOrFail();
        $this->assertTrue(Hash::check('admin', $admin->password));
        $this->assertEqualsCanonicalizing(Permisos::todos(), $admin->permisos);
        $this->assertTrue($admin->tiene2faConfirmado());
        $this->assertFalse($admin->debe_cambiar_clave);
        $this->assertSame(5, User::count());

        // Los usuarios de ejemplo no pueden ingresar (clave aleatoria desconocida).
        $this->assertFalse(Hash::check('admin', User::where('email', 'directora@colegio.example')->first()->password));
    }

    public function test_sembrar_dos_veces_no_duplica_y_permite_otra_clave(): void
    {
        $this->comoLocal();
        $this->artisan('ark:dev-sembrar')->assertSuccessful();
        $this->artisan('ark:dev-sembrar', ['--clave' => 'otra'])->assertSuccessful();

        $this->assertSame(5, User::count());
        $this->assertTrue(Hash::check('otra', User::where('email', 'admin@colegio.example')->first()->password));
    }

    public function test_el_super_administrador_ingresa_con_admin_y_el_codigo_de_desarrollo(): void
    {
        $this->comoLocal();
        $this->artisan('ark:dev-sembrar')->assertSuccessful();

        $this->artisan('ark:dev-codigo')->assertSuccessful();
        $codigo = (new Google2FA)->getCurrentOtp(
            Fortify::currentEncrypter()->decrypt(User::where('email', 'admin@colegio.example')->first()->two_factor_secret)
        );

        $this->app['env'] = 'testing'; // las peticiones HTTP de prueba se ejecutan como en el resto de las pruebas

        $this->post('/login', ['email' => 'admin@colegio.example', 'password' => 'admin'])->assertRedirect('/two-factor-challenge');
        $this->post('/two-factor-challenge', ['code' => $codigo])->assertRedirect('/panel');
        $this->get('/panel')->assertOk();
        $this->get('/usuarios')->assertOk()->assertSee('Administrador');
    }
}
