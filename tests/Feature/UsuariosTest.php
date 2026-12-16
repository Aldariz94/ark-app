<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Permisos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    /** Un usuario con 2FA configurado y la contraseña confirmada hace poco. */
    private function entrar(User $u): User
    {
        $this->actingAs($u)->withSession(['auth.password_confirmed_at' => time()]);

        return $u;
    }

    private function admin(array $extra = []): User
    {
        return User::factory()->con2fa()->create(array_merge(['perfil' => 'Personalizado', 'permisos' => Permisos::todos()], $extra));
    }

    private function conPermisos(array $permisos): User
    {
        return User::factory()->con2fa()->create(['perfil' => 'Personalizado', 'permisos' => $permisos]);
    }

    private function datos(array $extra = []): array
    {
        return array_merge(['nombres' => 'María José', 'apellido1' => 'Pérez', 'apellido2' => "O'Higgins", 'email' => 'maria@colegio.example', 'cargo' => 'Inspectora'], $extra);
    }

    public function test_acceso_a_la_lista_segun_permiso(): void
    {
        $this->get('/usuarios')->assertRedirect('/login');

        $this->entrar($this->conPermisos(['casos.create']));
        $this->get('/usuarios')->assertForbidden();
    }

    public function test_quien_solo_puede_ver_no_ve_acciones_ni_puede_entrar_a_los_formularios(): void
    {
        $otro = User::factory()->create(['nombres' => 'Visible']);
        $this->entrar($this->conPermisos(['users.view']));

        $this->get('/usuarios')->assertOk()->assertSee('Visible')
            ->assertDontSee('Nuevo usuario')->assertDontSee('Editar datos')->assertDontSee('Reiniciar contraseña')->assertDontSee('Desactivar');
        $this->get('/usuarios/crear')->assertForbidden();
        $this->get("/usuarios/{$otro->id}/editar")->assertForbidden();
        $this->get("/usuarios/{$otro->id}/permisos")->assertForbidden();
        $this->post('/usuarios', $this->datos())->assertForbidden();
        $this->post("/usuarios/{$otro->id}/accion/desactivar")->assertForbidden();
    }

    public function test_las_pantallas_que_cambian_cuentas_exigen_confirmar_la_contrasena(): void
    {
        $this->actingAs($this->admin());
        $otro = User::factory()->create();

        $this->get('/usuarios')->assertOk(); // ver no lo exige
        $this->get('/usuarios/crear')->assertRedirect('/user/confirm-password');
        $this->post('/usuarios', $this->datos())->assertRedirect('/user/confirm-password');
        $this->get("/usuarios/{$otro->id}/permisos")->assertRedirect('/user/confirm-password');
        $this->post("/usuarios/{$otro->id}/accion/desactivar")->assertRedirect('/user/confirm-password');
        $this->assertDatabaseMissing('users', ['email' => 'maria@colegio.example']);
    }

    public function test_crear_un_usuario_entrega_la_clave_temporal_una_sola_vez(): void
    {
        $admin = $this->entrar($this->admin());

        $r = $this->post('/usuarios', $this->datos(['perfil' => 'Inspector General']));
        $r->assertRedirect('/usuarios');

        $u = User::where('email', 'maria@colegio.example')->firstOrFail();
        $this->assertSame('Inspector General', $u->perfil);
        $this->assertSame(Permisos::plantilla('Inspector General'), $u->permisos);
        $this->assertTrue($u->debe_cambiar_clave);
        $this->assertFalse($u->tiene2faConfirmado());
        $this->assertTrue($u->activo);

        $pagina = $this->get('/usuarios');
        $pagina->assertSee('Contraseña temporal')->assertSee('maria@colegio.example');
        preg_match('/<dt>Contraseña temporal<\/dt><dd><code>([^<]+)<\/code>/u', $pagina->getContent(), $m);
        $temporal = $m[1] ?? '';
        $this->assertSame(20, strlen($temporal));
        $this->assertTrue(Hash::check($temporal, $u->password));
        $this->assertStringNotContainsString($temporal, $u->password);

        // Se ve una sola vez.
        $this->get('/usuarios')->assertDontSee('Contraseña temporal')->assertDontSee($temporal);

        $log = AuditLog::where('accion', 'usuario.creado')->firstOrFail();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($u->id, $log->meta['objetivo']);
        $this->assertStringNotContainsString($temporal, json_encode(AuditLog::all()->toArray()));
        $this->assertStringNotContainsString('maria@colegio.example', json_encode(AuditLog::all()->toArray()));
    }

    public function test_el_nuevo_usuario_puede_ingresar_con_su_clave_temporal_y_debe_cambiarla(): void
    {
        $this->entrar($this->admin());
        $this->post('/usuarios', $this->datos());
        preg_match('/<dt>Contraseña temporal<\/dt><dd><code>([^<]+)<\/code>/u', $this->get('/usuarios')->getContent(), $m);

        $this->post('/logout');
        $this->post('/login', ['email' => 'maria@colegio.example', 'password' => $m[1]])->assertRedirect('/panel');
        $this->get('/panel')->assertRedirect('/cuenta/clave');
    }

    public function test_validacion_del_formulario(): void
    {
        $this->entrar($this->admin());
        User::factory()->create(['email' => 'repetido@colegio.example']);

        $this->post('/usuarios', $this->datos(['nombres' => '', 'perfil' => 'Directora']))->assertSessionHasErrors('nombres');
        $this->post('/usuarios', $this->datos(['email' => 'no-es-correo']))->assertSessionHasErrors('email');
        $this->post('/usuarios', $this->datos(['email' => 'REPETIDO@colegio.example']))->assertSessionHasErrors('email');
        $this->post('/usuarios', $this->datos(['nombres' => '<script>alert(1)</script>']))->assertSessionHasErrors('nombres');
        $this->post('/usuarios', $this->datos(['apellido1' => str_repeat('a', 81)]))->assertSessionHasErrors('apellido1');
        $this->post('/usuarios', $this->datos(['perfil' => 'Dios']))->assertSessionHasErrors('perfil');
        $this->assertDatabaseMissing('users', ['email' => 'maria@colegio.example']);
    }

    public function test_el_correo_se_guarda_en_minusculas(): void
    {
        $this->entrar($this->admin());

        $this->post('/usuarios', $this->datos(['email' => 'Maria.Perez@Colegio.EXAMPLE']));

        $this->assertDatabaseHas('users', ['email' => 'maria.perez@colegio.example']);
    }

    public function test_sin_cambiar_permisos_la_cuenta_nueva_parte_con_el_perfil_mas_bajo(): void
    {
        $this->entrar($this->conPermisos(['users.view', 'users.manage']));

        $this->post('/usuarios', $this->datos(['perfil' => 'Directora', 'permisos' => Permisos::todos()]));

        $u = User::where('email', 'maria@colegio.example')->firstOrFail();
        $this->assertSame('Inspector / Informante', $u->perfil);
        $this->assertSame(['casos.create', 'casos.view_own'], $u->permisos);
    }

    public function test_perfil_personalizado_y_perfiles_base(): void
    {
        $this->entrar($this->admin());

        $this->post('/usuarios', $this->datos(['perfil' => 'Personalizado', 'permisos' => ['casos.create', 'students.view']]));
        $this->assertEqualsCanonicalizing(['casos.create', 'students.view'], User::where('email', 'maria@colegio.example')->first()->permisos);

        // Con un perfil base se ignoran las casillas enviadas.
        $this->post('/usuarios', $this->datos(['email' => 'b@colegio.example', 'perfil' => 'Inspector / Informante', 'permisos' => Permisos::todos()]));
        $this->assertSame(['casos.create', 'casos.view_own'], User::where('email', 'b@colegio.example')->first()->permisos);

        // Permisos inventados se rechazan.
        $this->post('/usuarios', $this->datos(['email' => 'c@colegio.example', 'perfil' => 'Personalizado', 'permisos' => ['casos.create', 'hackear']]))
            ->assertSessionHasErrors('perfil');
        $this->assertDatabaseMissing('users', ['email' => 'c@colegio.example']);
    }

    public function test_editar_datos_y_cierre_de_sesiones_al_cambiar_el_correo(): void
    {
        $this->entrar($this->admin());
        $u = User::factory()->create(['email' => 'antes@colegio.example']);
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $u->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->put("/usuarios/{$u->id}", $this->datos(['email' => 'despues@colegio.example']))->assertRedirect('/usuarios');

        $u->refresh();
        $this->assertSame('despues@colegio.example', $u->email);
        $this->assertSame('María José', $u->nombres);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());

        $otro = User::factory()->create(['email' => 'otro@colegio.example']);
        $this->put("/usuarios/{$u->id}", $this->datos(['email' => 'otro@colegio.example']))->assertSessionHasErrors('email');

        // Guardar con su propio correo no es un duplicado.
        $this->put("/usuarios/{$u->id}", $this->datos(['email' => 'despues@colegio.example', 'cargo' => 'Nuevo cargo']))->assertSessionHasNoErrors();
        $this->assertSame('Nuevo cargo', $u->fresh()->cargo);
    }

    public function test_cambiar_permisos_requiere_el_permiso_y_cierra_sesiones(): void
    {
        $objetivo = User::factory()->create(['perfil' => 'Directora', 'permisos' => Permisos::plantilla('Directora')]);
        DB::table('sessions')->insert(['id' => 's2', 'user_id' => $objetivo->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->entrar($this->conPermisos(['users.view', 'users.manage']));
        $this->get("/usuarios/{$objetivo->id}/permisos")->assertForbidden();
        $this->put("/usuarios/{$objetivo->id}/permisos", ['perfil' => 'Inspector / Informante'])->assertForbidden();

        $this->entrar($this->admin());
        $this->get("/usuarios/{$objetivo->id}/permisos")->assertOk()->assertSee('Perfil');
        $this->put("/usuarios/{$objetivo->id}/permisos", ['perfil' => 'Inspector / Informante'])->assertRedirect('/usuarios');

        $this->assertSame(['casos.create', 'casos.view_own'], $objetivo->fresh()->permisos);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $objetivo->id)->count());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'usuario.permisos']);
    }

    public function test_nadie_puede_quitarse_a_si_mismo_la_administracion(): void
    {
        $yo = $this->entrar($this->admin());
        $otroAdmin = $this->admin();

        $this->put("/usuarios/{$yo->id}/permisos", ['perfil' => 'Personalizado', 'permisos' => ['casos.create']])
            ->assertSessionHasErrors('perfil');
        $this->assertCount(15, $yo->fresh()->permisos);

        // Sí puede conservar la administración y cambiar otros permisos.
        $this->put("/usuarios/{$yo->id}/permisos", ['perfil' => 'Personalizado', 'permisos' => ['users.manage', 'permissions.manage', 'casos.create']])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($otroAdmin);
    }

    public function test_siempre_debe_quedar_un_administrador_activo(): void
    {
        $unico = $this->admin();
        // Quien actúa gestiona permisos pero no usuarios: no cuenta como administrador.
        $actor = $this->entrar($this->conPermisos(['users.view', 'permissions.manage', 'users.manage']));
        $actor->update(['permisos' => ['users.view', 'permissions.manage']]);
        $actor = $this->entrar($actor->fresh());

        $this->put("/usuarios/{$unico->id}/permisos", ['perfil' => 'Inspector / Informante'])->assertSessionHasErrors('perfil');
        $this->assertCount(15, $unico->fresh()->permisos);

        $actor->update(['permisos' => ['users.view', 'users.manage', 'permissions.manage']]);
        $this->entrar($actor->fresh());
        $this->put("/usuarios/{$unico->id}/permisos", ['perfil' => 'Inspector / Informante'])->assertSessionHasNoErrors();
    }

    public function test_desactivar_y_reactivar(): void
    {
        $yo = $this->entrar($this->admin());
        $u = User::factory()->create();
        DB::table('sessions')->insert(['id' => 's3', 'user_id' => $u->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->get("/usuarios/{$u->id}/accion/desactivar")->assertOk()->assertSee('Desactivar acceso');
        $this->post("/usuarios/{$u->id}/accion/desactivar")->assertRedirect('/usuarios');
        $this->assertFalse($u->fresh()->activo);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());

        $this->post("/usuarios/{$u->id}/accion/activar")->assertRedirect('/usuarios');
        $this->assertTrue($u->fresh()->activo);

        // No se puede desactivar a sí mismo.
        $this->post("/usuarios/{$yo->id}/accion/desactivar")->assertSessionHasErrors('usuarios');
        $this->assertTrue($yo->fresh()->activo);
    }

    public function test_reiniciar_clave_y_segundo_factor(): void
    {
        $this->entrar($this->admin());
        $u = User::factory()->con2fa()->create();
        DB::table('sessions')->insert(['id' => 's4', 'user_id' => $u->id, 'payload' => 'x', 'last_activity' => time()]);
        $antes = $u->password;

        $this->post("/usuarios/{$u->id}/accion/reiniciar-clave")->assertRedirect('/usuarios');
        $this->get('/usuarios')->assertSee('Contraseña reiniciada');
        $u->refresh();
        $this->assertNotSame($antes, $u->password);
        $this->assertTrue($u->debe_cambiar_clave);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $u->id)->count());

        $this->post("/usuarios/{$u->id}/accion/reiniciar-2fa")->assertRedirect('/usuarios');
        $this->assertFalse($u->fresh()->tiene2faConfirmado());
        $this->assertDatabaseHas('audit_logs', ['accion' => 'usuario.clave_reiniciada']);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'usuario.2fa_reiniciado']);
    }

    public function test_eliminar_solo_cuentas_creadas_por_error(): void
    {
        $this->entrar($this->admin());
        $nunca = User::factory()->create(['ultimo_ingreso_at' => null]);
        $usada = User::factory()->create(['ultimo_ingreso_at' => now()]);

        $this->post("/usuarios/{$usada->id}/accion/eliminar")->assertSessionHasErrors('usuarios');
        $this->assertDatabaseHas('users', ['id' => $usada->id]);

        $this->post("/usuarios/{$nunca->id}/accion/eliminar")->assertRedirect('/usuarios');
        $this->assertDatabaseMissing('users', ['id' => $nunca->id]);
        $this->assertDatabaseHas('audit_logs', ['accion' => 'usuario.eliminado']);
    }

    public function test_eliminar_exige_su_propio_permiso_y_no_a_si_mismo(): void
    {
        $sinEliminar = $this->entrar($this->conPermisos(['users.view', 'users.manage', 'permissions.manage']));
        $u = User::factory()->create(['ultimo_ingreso_at' => null]);

        $this->get("/usuarios/{$u->id}/accion/eliminar")->assertForbidden();
        $this->post("/usuarios/{$u->id}/accion/eliminar")->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $u->id]);

        $con = $this->entrar($this->admin(['ultimo_ingreso_at' => null]));
        $this->post("/usuarios/{$con->id}/accion/eliminar")->assertSessionHasErrors('usuarios');
        $this->assertNotNull($sinEliminar);
    }

    public function test_accion_desconocida(): void
    {
        $this->entrar($this->admin());
        $u = User::factory()->create();

        $this->get("/usuarios/{$u->id}/accion/borrar-todo")->assertNotFound();
        $this->post("/usuarios/{$u->id}/accion/borrar-todo")->assertNotFound();
    }

    public function test_los_datos_se_escapan_en_pantalla(): void
    {
        $this->entrar($this->admin());
        User::factory()->create(['nombres' => 'Ana', 'cargo' => '<script>alert(1)</script>']);

        $this->get('/usuarios')->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_el_resumen_de_permisos_lista_a_todos(): void
    {
        $this->entrar($this->admin());
        User::factory()->create(['nombres' => 'Luisa']);

        $this->get('/usuarios')->assertSee('Resumen de permisos de todos los usuarios')->assertSee('Luisa')->assertSee('Emitir dictamen de convivencia');
    }

    public function test_el_menu_muestra_usuarios_solo_a_quien_puede_verlos(): void
    {
        $this->entrar($this->conPermisos(['casos.create']));
        $this->get('/panel')->assertDontSee('href="'.url('/usuarios').'"', false);

        $this->entrar($this->conPermisos(['users.view']));
        $this->get('/panel')->assertSee('href="'.url('/usuarios').'"', false);
    }

    public function test_el_script_de_permisos_es_un_archivo_propio_sin_codigo_en_linea(): void
    {
        $this->entrar($this->admin());

        $html = $this->get('/usuarios/crear')->getContent();
        $this->assertStringContainsString('src="'.asset('js/permisos.js').'"', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html);
        $this->assertDoesNotMatchRegularExpression('/\sstyle=/i', $html);
        $this->assertFileExists(public_path('js/permisos.js'));
    }
}
