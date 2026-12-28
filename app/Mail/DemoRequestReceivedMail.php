<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DemoRequestReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $schoolName,
        public readonly string $contactName,
        public readonly string $contactRole,
        public readonly string $contactInfo,
        public readonly ?int $studentsCount = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Nueva solicitud de demo Mi Lonchera — {$this->schoolName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: sprintf(
                '<h2>Nueva solicitud de demo en Mi Lonchera</h2>'
                .'<p><strong>Colegio o bar:</strong> %s</p>'
                .'<p><strong>Contacto:</strong> %s (%s)</p>'
                .'<p><strong>Correo / WhatsApp:</strong> %s</p>'
                .'<p><strong>Estudiantes aprox.:</strong> %s</p>',
                e($this->schoolName),
                e($this->contactName),
                e($this->contactRole),
                e($this->contactInfo),
                e($this->studentsCount ? (string) $this->studentsCount : 'No especificado')
            ),
        );
    }
}
