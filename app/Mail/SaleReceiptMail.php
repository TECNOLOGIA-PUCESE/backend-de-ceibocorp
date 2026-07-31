<?php

namespace App\Mail;

use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SaleReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Sale $sale
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Recibo de Venta #{$this->sale->id} — Ceibo Corp",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sale-receipt-cover',
            with: [
                'sale' => $this->sale,
                'headquarter' => $this->sale->headquarter,
            ],
        );
    }

    public function attachments(): array
    {
        $details = $this->sale->saleDetails->load('plantSize.plant');
        $pdf = Pdf::loadView('pdf.sale-receipt', [
            'sale' => $this->sale,
            'details' => $details,
            'seller' => $this->sale->user,
            'headquarter' => $this->sale->headquarter,
        ]);

        return [
            Attachment::fromData(
                fn () => $pdf->output(),
                "recibo-ceibocorp-{$this->sale->id}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
