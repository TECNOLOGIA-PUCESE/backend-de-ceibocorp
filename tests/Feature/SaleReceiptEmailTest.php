<?php

use App\Jobs\SendSaleReceiptEmail;
use App\Mail\SaleReceiptMail;
use App\Models\Headquarter;
use App\Models\Plant;
use App\Models\PlantSize;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('el recibo de venta se envía con el PDF adjunto', function () {
    Mail::fake();

    $headquarter = new Headquarter();
    $headquarter->name = 'Esmeraldas';

    $seller = new User();
    $seller->name = 'Leandro';
    $seller->last_name = 'Batioja';

    $plant = new Plant();
    $plant->name = 'Orquídea';

    $plantSize = new PlantSize();
    $plantSize->size_name = 'M';
    $plantSize->setRelation('plant', $plant);

    $detail = new SaleDetail([
        'quantity' => 2,
        'price' => 5.50,
        'subtotal' => 11.00,
    ]);
    $detail->setRelation('plantSize', $plantSize);

    $sale = new Sale();
    $sale->id = 42;
    $sale->total = 11.00;
    $sale->customer_name = 'María Pérez';
    $sale->customer_email = 'maria@example.com';
    $sale->created_at = now();
    $sale->setRelation('headquarter', $headquarter);
    $sale->setRelation('user', $seller);
    $sale->setRelation('saleDetails', new \Illuminate\Database\Eloquent\Collection([$detail]));

    Mail::to($sale->customer_email)->send(new SaleReceiptMail($sale));

    Mail::assertSent(SaleReceiptMail::class, function (SaleReceiptMail $mail) {
        $attachments = $mail->attachments();

        expect($attachments)->toHaveCount(1);
        expect($attachments[0]->as)->toBe('recibo-ceibocorp-42.pdf');

        return true;
    });
});

test('no se envía el recibo si la venta no tiene correo', function () {
    Mail::fake();

    $sale = new Sale();
    $sale->id = 43;
    $sale->total = 15.00;
    $sale->customer_name = 'Cliente';
    $sale->customer_email = '';
    $sale->created_at = now();
    $sale->setRelation('saleDetails', collect());

    (new SendSaleReceiptEmail($sale))->handle();

    Mail::assertNothingSent();
});
