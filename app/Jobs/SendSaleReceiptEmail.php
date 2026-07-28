<?php

namespace App\Jobs;

use App\Mail\SaleReceiptMail;
use App\Models\Sale;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendSaleReceiptEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        public Sale $sale
    ) {
        $this->queue = 'emails';
    }

    public function handle(): void
    {
        if (empty($this->sale->customer_email)) {
            return;
        }

        $this->sale->loadMissing('user', 'headquarter', 'saleDetails.plantSize.plant');

        Mail::to($this->sale->customer_email)
            ->send(new SaleReceiptMail($this->sale));

        Log::info("Recibo enviado a {$this->sale->customer_email} para la venta #{$this->sale->id}");
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Error enviando recibo de venta #{$this->sale->id}: {$exception->getMessage()}");
    }
}
