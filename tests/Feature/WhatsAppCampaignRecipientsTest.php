<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\WhatsAppCampaignController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WhatsAppCampaignRecipientsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) config('database.connections.' . config('database.default') . '.database');
        if (config('database.default') !== 'sqlite' || $database !== ':memory:') { // Evita usar datos reales en esta prueba.
            $this->markTestSkipped('Ejecutar con SQLite en memoria para evitar usar datos reales.');
        }

        Schema::create('clientes', function (Blueprint $table) { // Crea solo las columnas necesarias para probar la consulta.
            $table->id();
            $table->string('nombre');
            $table->string('apellido');
            $table->string('telefono')->nullable();
        });
    }

    protected function tearDown(): void
    {
        if (Schema::hasTable('clientes')) {
            Schema::drop('clientes');
        }

        parent::tearDown();
    }

    public function test_preview_counts_registered_customers_with_unique_nonempty_phones(): void
    {
        DB::table('clientes')->insert([ // Incluye teléfonos repetidos y un cliente sin teléfono.
            [
                'nombre'   => 'Ana',
                'apellido' => 'García',
                'telefono' => '999111222',
            ],
            [
                'nombre'   => 'Ana',
                'apellido' => 'Duplicada',
                'telefono' => '999111222',
            ],
            [
                'nombre'   => 'Luis',
                'apellido' => 'Torres',
                'telefono' => '988777666',
            ],
            [
                'nombre'   => 'Sin',
                'apellido' => 'Teléfono',
                'telefono' => null,
            ],
        ]);

        $response = app(WhatsAppCampaignController::class)
            ->previewCampaign(new Request, 'p1')
            ->getData(true);

        $this->assertSame(2, $response['data']['total_destinatarios']); // Cuenta solo los teléfonos únicos y no vacíos.
    }
}
