<?php

use App\Models\Sale;
use App\Models\Stock;
use App\Models\User;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

// Mock login
$user = User::first();
auth()->login($user);

echo "--- Testing Sale Creation ---\n";

$stock = Stock::where('quantity', '>', 10)->first();
if (!$stock) {
    echo "No stock found with > 10 quantity.\n";
    exit;
}

$initialQuantity = $stock->quantity;
echo "Initial stock quantity: $initialQuantity (Stock ID: {$stock->id})\n";

$controller = app(\App\Http\Controllers\SaleController::class);
$request = new \Illuminate\Http\Request([
    'description' => 'Test sale',
    'details' => [
        [
            'plant_size_id' => $stock->plant_size_id,
            'quantity' => 2,
            'price' => 15.00
        ]
    ],
    'headquarter_id' => $stock->headquarter_id
]);

$response = $controller->store($request);
$saleData = json_decode($response->getContent(), true);

$saleId = $saleData['id'];
echo "Sale created ID: $saleId\n";

$movement = StockMovement::where('sale_id', $saleId)->first();
if ($movement) {
    echo "Movement found: Type={$movement->type}, Quantity={$movement->quantity}, Reason='{$movement->reason}'\n";
    echo "Kardex: Before={$movement->quantity_before}, After={$movement->quantity_after}\n";
} else {
    echo "ERROR: Stock movement not found for sale $saleId\n";
}

$stock->refresh();
echo "New stock quantity: {$stock->quantity}\n";

echo "\n--- Testing Sale Deletion ---\n";

$deleteRequest = new \Illuminate\Http\Request([
    'deleted_reason' => 'Verification test deletion'
]);

$controller->destroy($deleteRequest, $saleId);
echo "Sale deleted.\n";

$sale = Sale::onlyTrashed()->find($saleId);
if ($sale && $sale->deleted_reason == 'Verification test deletion') {
    echo "Sale soft deleted successfully with reason.\n";
} else {
    echo "ERROR: Sale not soft deleted or reason missing.\n";
}

$restorationMovement = StockMovement::where('reason', 'like', "%Anulación Venta #$saleId%")->first();
if ($restorationMovement) {
    echo "Restoration movement found: Type={$restorationMovement->type}, Quantity={$restorationMovement->quantity}\n";
} else {
    echo "ERROR: Restoration movement not found.\n";
}

$stock->refresh();
echo "Final stock quantity (should be $initialQuantity): {$stock->quantity}\n";
