<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LoginLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $verifyUrl)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'ยืนยันการเข้าสู่ระบบ - ระบบสืบค้นเอกสารรับรองหลักสูตร',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'layouts.email_template.login-link',
        );
    }
}