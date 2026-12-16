<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class IngresoTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Clave-de-prueba-12345';

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('x');
    }

    public function test_la_pagina_de_ingreso_se_muestra_y_trae_cabeceras_de_seguridad(): void
    {
        $r = $this->get('/login');

        $r->assertOk()->assertSee('Ingreso al sistema');
        $csp = $r->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
    }

    public function test_hsts_solo_se_envia_por_https(): void
    {
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_no_existen_registro_ni_recuperacion_por_correo(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', [])->assertNotFound();
        $this->get('/reset-password/abc')->assertNotFound();
    }

    public function test_un_invitado_es_enviado_al_ingreso(): void
    {
        $this->get('/panel')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
        $this->get('/cuenta/seguridad')->assertRedirect('/login');
    }

    public function test_credenciales_incorrectas_dan_un_mensaje_generico_igual_exista_o_no_el_correo(): void
    {
        $u = User::factory()->create();

        $a = $this->from('/login')->post('/login', ['email' => $u->email, 'password' => 'incorrecta']);
        $b = $this->from('/login')->post('/login', ['email' => 'no-existe@colegio.example', 'password' => 'incorrecta']);

        $a->assertSessionHasErrors('email');
        $b->assertSessionHasErrors('email');
        $this->assertSame(session('errors')->first('email'), $a->getSession()->get('errors')->first('email'));
        $this->assertSame(
            $a->getSession()->get('errors')->first('email'),
            $b->getSession()->get('errors')->first('email'),
        );
        $this->assertGuest();
    }

    public function test_una_cuenta_desactivada_no_ingresa_aunque_la_clave_sea_correcta(): void
    {
        $u = User::factory()->inactivo()->create();

        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_el_correo_no_distingue_mayusculas(): void
    {
        $u = User::factory()->create(['email' => 'persona@colegio.example']);

        $this->post('/login', ['email' => 'PERSONA@Colegio.Example', 'password' => self::CLAVE]);
        $this->assertAuthenticatedAs($u);
    }

    public function test_se_bloquea_tras_demasiados_intentos(): void
    {
        $u = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'mala'.$i]);
        }

        // Aun con la clave correcta, el sexto intento queda bloqueado.
        $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE])->assertStatus(429);
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['accion' => 'bloqueo.limite']);
    }

    public function test_recordarme_no_existe(): void
    {
        $u = User::factory()->create();

        $r = $this->post('/login', ['email' => $u->email, 'password' => self::CLAVE, 'remember' => 'on']);

        $this->assertAuthenticatedAs($u);
        foreach ($r->headers->getCookies() as $cookie) {
            $this->assertStringStartsNotWith('remember_web', $cookie->getName());
        }
    }

    public function test_salir_solo_por_post_y_cierra_la_sesion(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->actingAs($u)->get('/logout')->assertStatus(405);
        $this->actingAs($u)->post('/logout');
        $this->assertGuest();
    }

    public function test_la_auditoria_registra_ingresos_y_fallos_sin_guardar_el_correo(): void
    {
        $u = User::factory()->create(['email' => 'secreto@colegio.example']);

        $this->post('/login', ['email' => 'secreto@colegio.example', 'password' => 'mala']);
        $this->post('/login', ['email' => 'secreto@colegio.example', 'password' => self::CLAVE]);

        $this->assertDatabaseHas('audit_logs', ['accion' => 'login.fallido']);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'login.ok', 'user_id' => $u->id]);

        $todo = AuditLog::all()->map(fn ($l) => json_encode($l->toArray()))->implode(' ');
        $this->assertStringNotContainsString('secreto@colegio.example', $todo);
        $this->assertStringNotContainsString(self::CLAVE, $todo);
        $this->assertNotNull($u->fresh()->ultimo_ingreso_at);
    }

    public function test_la_auditoria_no_se_puede_modificar_ni_borrar_desde_la_aplicacion(): void
    {
        $log = AuditLog::create(['accion' => 'prueba']);

        $this->expectException(\LogicException::class);
        $log->update(['accion' => 'otra']);
    }

    public function test_la_auditoria_no_se_puede_borrar(): void
    {
        $log = AuditLog::create(['accion' => 'prueba']);

        $this->expectException(\LogicException::class);
        $log->delete();
    }

    public function test_la_configuracion_de_sesion_es_estricta(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertSame('strict', config('session.same_site'));
        $this->assertTrue((bool) config('session.secure'));
        $this->assertSame(30, config('session.lifetime'));
        $this->assertLessThanOrEqual(900, config('auth.password_timeout'));
    }
}
