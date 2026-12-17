<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class GuiMaOtpMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public readonly string $tieuDeEmail,
        public readonly string $maOtp,
        public readonly string $mucDichNhan,
        public readonly int $thoiHanPhut,
        public readonly string $tenNguoiNhan = 'Quý khách',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->tieuDeEmail,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.ma_otp',
        );
    }
}
