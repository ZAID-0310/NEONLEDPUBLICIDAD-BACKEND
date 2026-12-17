<?php

namespace Tests\Unit;

use App\Mail\MailService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MailServiceTest extends TestCase
{
    public function test_saved_whatsapp_contact_opens_a_chat_instead_of_a_phone_call(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('plantillas_email', function (Blueprint $table): void {
            $table->id('id_plantilla_email');
            $table->unsignedBigInteger('id_producto');
            $table->unsignedTinyInteger('numero_plantilla');
            $table->string('asunto');
            $table->string('encabezado');
            $table->string('imagen_url')->nullable();
            $table->text('mensaje');
        });

        DB::table('plantillas_email')->insert([
            'id_producto'      => 1,
            'numero_plantilla' => 1,
            'asunto'           => 'Cotización',
            'encabezado'       => 'Cotización',
            'mensaje'          => '<p>Escríbenos por WhatsApp<br>+51 994 078 320</p><a href="https://wa.me/+51994078320?text=Hola">Escríbenos</a>',
        ]);

        $html = (new MailService(1, ['nombre' => 'Cliente'], 1))->render();

        $this->assertStringContainsString(
            '<a href="https://wa.me/51994078320?text=Hola%2C%20quisiera%20m%C3%A1s%20informaci%C3%B3n%20de%20sus%20productos">+51 994 078 320</a>',
            $html
        );
        $this->assertStringContainsString('href="https://wa.me/51994078320?text=Hola"', $html);
        $this->assertStringNotContainsString('href="tel:', $html);

        DB::table('plantillas_email')->delete();

        $fallbackHtml = (new MailService(1, ['nombre' => 'Cliente'], 1))->render();

        $this->assertStringContainsString(
            '<a href="https://wa.me/51994078320?text=Hola%2C%20quisiera%20m%C3%A1s%20informaci%C3%B3n%20de%20sus%20productos">+51 994 078 320</a>',
            $fallbackHtml
        );
    }
}
