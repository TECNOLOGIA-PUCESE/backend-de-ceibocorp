<?php

namespace App\Mail;

use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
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
            view: 'emails.sale-receipt',
            with: [
                'sale' => $this->sale,
                'details' => $this->sale->saleDetails->load('plantSize.plant'),
                'seller' => $this->sale->user,
                'headquarter' => $this->sale->headquarter,
            ],
        );
    }
}
