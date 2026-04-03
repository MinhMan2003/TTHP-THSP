<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class FeeNoticeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $studentData,
        public ?string $pdfContent,
        public ?string $filename,
        public float $totalAmount,
        public float $remainingAmount,
        public array $noticeMeta = [],
        public array $copy = [],
        public array $feeItems = []
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: (string) ($this->copy['subject'] ?? ('Bảng kê học phí - ' . ($this->studentData['fullname'] ?? 'Học sinh') . ' - ' . config('app.name', 'Trường THSP'))),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.fee-notice',
            with: [
                'student' => (object) $this->studentData,
                'totalAmount' => $this->totalAmount,
                'remainingAmount' => $this->remainingAmount,
                'hasAttachment' => filled($this->pdfContent) && filled($this->filename),
                'noticeMeta' => $this->noticeMeta,
                'copy' => $this->copy,
                'feeItems' => $this->feeItems,
            ],
        );
    }

    public function attachments(): array
    {
        if (!filled($this->pdfContent) || !filled($this->filename)) {
            return [];
        }

        return [
            Attachment::fromData(
                fn () => $this->pdfContent,
                $this->filename
            )->withMime('application/pdf'),
        ];
    }
}
