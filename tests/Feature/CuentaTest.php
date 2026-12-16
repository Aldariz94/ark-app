<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CuentaTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'Clave-de-prueba-12345';

    private function usuario(): User
    {
        return User::factory()->con2fa()->debeCambiarClave()->create();
    }

    public function test_cambia_la_clave_y_ya_no_se_le_obliga(): void
    {
        $u = $this->usuario();

        $this->actingAs($u)->post('/cuenta/clave', [
            'clave_actual' => self::CLAVE,
            'clave_nueva' => 'Otra-frase-larga-segura-77',
            'clave_nueva_confirmation' => 'Otra-frase-larga-segura-77',
        ])->assertRedirect('/panel');

        $u->refresh();
        $this->assertFalse($u->debe_cambiar_clave);
        $this->assertNotNull($u->clave_cambiada_at);
        $this->assertTrue(Hash::check('Otra-frase-larga-segura-77', $u->password));
        $this->assertStringNotContainsString('Otra-frase', $u->password);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'clave.cambiada', 'user_id' => $u->id]);
    }

    public function test_rechaza_clave_actual_incorrecta(): void
    {
        $u = $this->usuario();

        $this->actingAs($u)->post('/cuenta/clave', [
            'clave_actual' => 'no-es-esta',
            'clave_nueva' => 'Otra-frase-larga-segura-77',
            'clave_nueva_confirmation' => 'Otra-frase-larga-segura-77',
        ])->assertSessionHasErrors('clave_actual');
        $this->assertTrue($u->fresh()->debe_cambiar_clave);
    }

    public function test_rechaza_claves_cortas_iguales_a_la_actual_o_sin_confirmar(): void
    {
        $u = $this->usuario();

        $this->actingAs($u)->post('/cuenta/clave', ['clave_actual' => self::CLAVE, 'clave_nueva' => 'Corta-1', 'clave_nueva_confirmation' => 'Corta-1'])
            ->assertSessionHasErrors('clave_nueva');
        $this->actingAs($u)->post('/cuenta/clave', ['clave_actual' => self::CLAVE, 'clave_nueva' => self::CLAVE, 'clave_nueva_confirmation' => self::CLAVE])
            ->assertSessionHasErrors('clave_nueva');
        $this->actingAs($u)->post('/cuenta/clave', ['clave_actual' => self::CLAVE, 'clave_nueva' => 'Otra-frase-larga-segura-77', 'clave_nueva_confirmation' => 'distinta'])
            ->assertSessionHasErrors('clave_nueva');
        $this->assertTrue($u->fresh()->debe_cambiar_clave);
    }

    public function test_rechaza_una_clave_que_contiene_el_correo(): void
    {
        $u = User::factory()->con2fa()->debeCambiarClave()->create(['email' => 'persona.demo@colegio.example']);

        $this->actingAs($u)->post('/cuenta/clave', [
            'clave_actual' => self::CLAVE,
            'clave_nueva' => 'Mi-persona.demo-2026-clave',
            'clave_nueva_confirmation' => 'Mi-persona.demo-2026-clave',
        ])->assertSessionHasErrors('clave_nueva');
    }

    public function test_la_sesion_expira_por_duracion_maxima(): void
    {
        $u = User::factory()->con2fa()->create();
        $limite = config('ark.sesion_absoluta_minutos') * 60;

        $this->actingAs($u)->withSession(['ark.inicio' => time() - $limite + 60])->get('/panel')->assertOk();
        $this->actingAs($u)->withSession(['ark.inicio' => time() - $limite - 1])->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['accion' => 'sesion.expirada_absoluta']);
    }

    public function test_una_cuenta_desactivada_pierde_la_sesion_abierta(): void
    {
        $u = User::factory()->con2fa()->create();

        $this->actingAs($u)->get('/panel')->assertOk();
        $u->update(['activo' => false]);

        $this->actingAs($u->fresh())->get('/panel')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_el_panel_muestra_los_permisos_del_usuario(): void
    {
        $u = User::factory()->con2fa()->create(['perfil' => 'Inspector / Informante', 'permisos' => ['casos.create', 'casos.view_own']]);

        $this->actingAs($u)->get('/panel')->assertOk()->assertSee($u->nombre)->assertSee('Crear casos')->assertSee('(no concedido)');
    }
}
