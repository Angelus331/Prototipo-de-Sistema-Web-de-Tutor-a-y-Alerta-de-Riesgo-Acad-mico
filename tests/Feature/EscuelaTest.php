<?php

namespace Tests\Feature;

use App\Enums\RolUsuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreaDatosTutoria;
use Tests\TestCase;

class EscuelaTest extends TestCase
{
    use CreaDatosTutoria, RefreshDatabase;

    public function test_bienestar_lista_las_escuelas(): void
    {
        $escuela = $this->escuela();
        Sanctum::actingAs($this->usuario(RolUsuario::BIENESTAR));

        $this->getJson('/api/escuelas')
            ->assertOk()
            ->assertJsonPath('data.escuelas.0.id', $escuela->id)
            ->assertJsonPath('data.escuelas.0.codigo', 'SIS');
    }

    public function test_otros_roles_no_listan_las_escuelas(): void
    {
        foreach ([RolUsuario::ESTUDIANTE, RolUsuario::TUTOR, RolUsuario::AUTORIDAD] as $rol) {
            Sanctum::actingAs($this->usuario($rol));
            $this->getJson('/api/escuelas')->assertForbidden();
        }
    }
}
