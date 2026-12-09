<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// Email berisi kode OTP untuk mengatur ulang kata sandi owner
class KodeOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $kode,   // kode 6 angka
        public string $nama,   // nama owner, untuk sapaan di email
    ) {
    }

    // Judul email
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kode atur ulang kata sandi Cafe Saga',
        );
    }

    // Isi email diambil dari resources/views/email/kode-otp.blade.php
    public function content(): Content
    {
        return new Content(
            view: 'email.kode-otp',
        );
    }
}