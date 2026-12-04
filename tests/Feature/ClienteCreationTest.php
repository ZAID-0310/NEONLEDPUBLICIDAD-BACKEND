<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! str_ends_with((string) config('database.connections.' . config('database.default') . '.database'), '_test')) {
            $this->markTestSkipped('Ejecutar con una base de datos de pruebas.');
        }

        $this->seed(\Database\Seeders\PermisosSeeder::class);
    }

    public function test_cliente_se_crea_aunque_falle_el_envio_del_correo(): void//Encontré y corregí una causa concreta: el alta del cliente y el envío del correo estaban dentro de la misma transacción. Si el servidor de correo fallaba, se revertía también la creación del cliente.

                                                                            //Ahora el cliente se guarda aunque el correo no salga; la respuesta indica email_enviado: false y el fallo queda registrado en el log.
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['ventas']);

        $payload = [
            'nombre' => 'Cliente',
            'apellido' => 'Prueba',
            'email' => 'cliente.prueba@example.com',
            'telefono' => '999999999',
            'distrito' => 'Centro',
        ];

        Mail::shouldReceive('to')
            ->once()
            ->with($payload['email'])
            ->andThrow(new \RuntimeException('SMTP unavailable'));

        $response = $this->postJson('/api/cliente', $payload);

        $response
            ->assertCreated()
            ->assertJsonPath('email_enviado', false)
            ->assertJsonPath('message', 'Cliente creado, pero no se pudo enviar el correo de credenciales');

        $this->assertDatabaseHas('users', ['email' => $payload['email']]);
        $this->assertDatabaseHas('clientes', [
            'email' => $payload['email'],
            'nombre' => $payload['nombre'],
        ]);
    }
}
