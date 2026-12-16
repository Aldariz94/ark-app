<?php

namespace Tests\Unit;

use App\Models\User;
use App\Support\Permisos;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    public function test_el_catalogo_tiene_los_15_permisos_del_demo(): void
    {
        $this->assertCount(15, Permisos::todos());
    }

    public function test_la_directora_no_dictamina_y_tiene_todo_lo_demas(): void
    {
        $directora = Permisos::plantilla('Directora');

        $this->assertNotContains('convivencia.dictamen', $directora);
        $this->assertCount(14, $directora);
        $this->assertContains('directiva.intervene', $directora);
    }

    public function test_los_perfiles_base(): void
    {
        $this->assertCount(11, Permisos::plantilla('Encargada de Convivencia'));
        $this->assertCount(9, Permisos::plantilla('Inspector General'));
        $this->assertSame(['casos.create', 'casos.view_own'], Permisos::plantilla('Inspector / Informante'));
        $this->assertSame(['users.view', 'users.manage', 'users.delete', 'permissions.manage'], Permisos::plantilla('Administrador del sistema'));
        $this->assertNull(Permisos::plantilla('Personalizado'));
        $this->assertNull(Permisos::plantilla('Inventado'));
    }

    public function test_cada_permiso_tiene_grupo_y_descripcion(): void
    {
        foreach (Permisos::todos() as $permiso) {
            $this->assertArrayHasKey($permiso, Permisos::GRUPOS);
            $this->assertNotEmpty(Permisos::DESCRIPCIONES[$permiso]);
        }
        $this->assertSame(15, collect(Permisos::agrupados())->flatten()->count());
    }

    public function test_lo_no_concedido_esta_prohibido(): void
    {
        $u = new User(['permisos' => ['casos.create'], 'activo' => true]);
        $u->activo = true;
        $u->permisos = ['casos.create'];

        $this->assertTrue(Gate::forUser($u)->allows('casos.create'));
        $this->assertFalse(Gate::forUser($u)->allows('casos.view_all'));
        $this->assertFalse(Gate::forUser($u)->allows('permiso.que.no.existe'));
    }

    public function test_un_usuario_desactivado_no_tiene_ningun_permiso(): void
    {
        $u = new User;
        $u->activo = false;
        $u->permisos = Permisos::todos();

        foreach (Permisos::todos() as $permiso) {
            $this->assertFalse(Gate::forUser($u)->allows($permiso), $permiso);
        }
    }
}
