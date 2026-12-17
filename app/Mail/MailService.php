<?php

namespace App\Mail;

use App\Models\PlantillaEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class MailService extends Mailable
{
    use Queueable, SerializesModels;

    private const WHATSAPP_LINK = 'https://wa.me/51994078320?text=Hola%2C%20quisiera%20m%C3%A1s%20informaci%C3%B3n%20de%20sus%20productos';

    public int $number_message;

    public $data;

    public $id_producto;

    public function __construct($number_message, $data, $id_producto)
    {
        $this->number_message = $number_message;
        $this->data           = $data;
        $this->id_producto    = $id_producto;
    }

    public function build()
    {
        $mail_content = $this->resolveMailContent();
        $configPath   = "email_content.services.{$this->id_producto}.messages.{$this->number_message}";

        if (empty($mail_content) || ! is_array($mail_content) || ! isset($mail_content['subject']) || ! isset($mail_content['message'])) {
            Log::error('ERROR DE CONFIGURACIÓN DE CORREO: Contenido no encontrado o incompleto.', [
                'config_path_intentada' => $configPath,
                'data_recibida'         => $this->data,
            ]);

            throw new \Exception('Fallo al construir MailService. Contenido no encontrado en: ' . $configPath);
        }

        $message = $this->prepareWhatsappLinks($mail_content['message']);
        $extraMessage = $mail_content['extra'] ?? null;
        if (is_string($extraMessage)) {
            $extraMessage = $this->prepareWhatsappLinks($extraMessage);
        }

        $image = null;
        if (! empty($mail_content['image'])) {
            $image = config('app.url') . $mail_content['image'];
        }

        return $this->subject($mail_content['subject'])
            ->view('mails.modal')
            ->with([
                'data'          => $this->data,
                'send_message'  => $message,
                'title'         => $mail_content['title'] ?? $mail_content['subject'],
                'image'         => $image,
                'extra_message' => $extraMessage,
            ]);
    }

    private function prepareWhatsappLinks(string $message): string
    {
        // Evita que el cliente de correo convierta el número en un enlace de llamada.
        $message = str_replace('https://wa.me/+51994078320', 'https://wa.me/51994078320', $message);

        if (stripos($message, 'WhatsApp') === false) {
            return $message;
        }

        $linkedMessage = preg_replace_callback(
            '/(\+51\s+994\s+078\s+320|994\s+078\s+320)(?![^<]*<\/a>)/i', // Enlaza los numeros visibles en los mensajes de WhatsApp.
            fn (array $matches): string => '<a href="' . self::WHATSAPP_LINK . '">' . $matches[1] . '</a>',
            $message
        );

        if ($linkedMessage === null) {
            throw new \RuntimeException('No se pudieron preparar los enlaces de WhatsApp del correo.');
        }

        return $linkedMessage;
    }

    private function resolveMailContent(): ?array
    {
        $plantilla = PlantillaEmail::where('id_producto', $this->id_producto)
            ->where('numero_plantilla', $this->number_message)
            ->first();

        if ($plantilla) {
            return [
                'subject' => $plantilla->asunto,
                'title'   => $plantilla->encabezado,
                'message' => $plantilla->mensaje,
                'image'   => $plantilla->imagen_url,
                'extra'   => null,
            ];
        }

        $configPath = "email_content.services.{$this->id_producto}.messages.{$this->number_message}";

        return Config::get($configPath);
    }
}
