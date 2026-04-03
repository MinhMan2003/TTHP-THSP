<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public array $studentData,
        public array $receipts,
        public array $attachmentsData = [],
        public array $meta = []
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->resolveSubject());

        $receiptCount = count($this->receipts);
        $studentName = $this->studentData['fullname'] ?? 'Học sinh';
        $subject = $receiptCount > 1
            ? 'Biên lai học phí - ' . $studentName . ' - ' . $receiptCount . ' khoản đã thanh toán'
            : 'Biên lai học phí - ' . ($this->receipts[0]['receipt_number'] ?? $studentName);

        return new Envelope(subject: $subject);
    }

    protected function resolveSubject(): string
    {
        $receiptCount = count($this->receipts);
        $studentEntries = collect($this->studentData['students'] ?? [])
            ->filter(fn (array $student) => filled($student['fullname'] ?? null))
            ->values();
        $studentCount = max((int) ($this->studentData['student_count'] ?? 0), $studentEntries->count(), 1);
        $studentLabel = $studentCount > 1
            ? $studentCount . ' học sinh'
            : ($this->studentData['fullname'] ?? 'Học sinh');

        if ($receiptCount > 1) {
            return 'Biên lai học phí - ' . $studentLabel . ' - ' . $receiptCount . ' khoản đã thanh toán';
        }

        return 'Biên lai học phí - ' . ($this->receipts[0]['receipt_number'] ?? $studentLabel);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-receipt',
            with: [
                'student' => (object) $this->studentData,
                'receipts' => $this->receipts,
                'meta' => $this->meta,
            ],
        );
    }

    public function attachments(): array
    {
        return collect($this->attachmentsData)
            ->filter(fn (array $attachment) => filled($attachment['filename'] ?? null) && filled($attachment['content'] ?? null))
            ->map(function (array $attachment) {
                return Attachment::fromData(
                    fn () => $attachment['content'],
                    (string) $attachment['filename']
                )->withMime('application/pdf');
            })
            ->values()
            ->all();
    }
}
