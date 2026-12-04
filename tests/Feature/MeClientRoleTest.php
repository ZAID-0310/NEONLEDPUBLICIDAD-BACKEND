<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MeClientRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        if (! str_ends_with((string) getenv('DB_DATABASE'), '_test')) {
            $this->markTestSkipped('Ejecutar con una base de datos de pruebas.');
        }

        parent::setUp();

        $this->seed(\Database\Seeders\PermisosSeeder::class);
    }

    // Evita que /api/me deje de devolver el rol y los permisos de un cliente.
    public function test_me_returns_client_role_and_permissions(): void
    {
        $user = User::factory()->create();
        $rol = Rol::where('nombre', 'cliente')->firstOrFail();

        $cliente = new Cliente([
            'nombre' => 'Cliente',
            'apellido' => 'Prueba',
            'email' => $user->email,
            'id_user' => $user->id,
            'id_rol' => $rol->id_rol,
        ]);
        $cliente->dni = '12345678';
        $cliente->save();

        Sanctum::actingAs($user, [$rol->nombre]);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('rol', 'cliente')
            ->assertJsonPath('permisos', ['ver-propuestas-cliente']);
    }
}
