<?php

namespace App\Http\Controllers;

use App\Jobs\SendSaleReceiptEmail;
use App\Models\Sale;
use App\Models\Stock;
use App\Models\SaleDetail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AlertService;
use App\Traits\Paginatable;

class SaleController extends Controller
{
    use Paginatable;

    public function index(Request $request)
    {
        // Todos pueden ver ventas de todas las sedes
        $query = Sale::with('user', 'headquarter', 'saleDetails.plantSize.plant');

        $query->when(
            $request->headquarter_id,
            fn($q) =>
            $q->where('headquarter_id', $request->headquarter_id)
        );
        $query->when(
            $request->date_from,
            fn($q) =>
            $q->whereDate('created_at', '>=', $request->date_from)
        );
        $query->when(
            $request->date_to,
            fn($q) =>
            $q->whereDate('created_at', '<=', $request->date_to)
        );
        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    public function show(Request $request, $id)
    {
        // Todos pueden ver el detalle de cualquier venta
        return response()->json(
            Sale::with('user', 'headquarter', 'saleDetails.plantSize.plant')->findOrFail($id)
        );
    }

    public function receiptPdf(Request $request, $id)
    {
        $sale = Sale::with('user', 'headquarter', 'saleDetails.plantSize.plant')->findOrFail($id);

        $pdf = Pdf::loadView('pdf.sale-receipt', [
            'sale'       => $sale,
            'details'    => $sale->saleDetails->load('plantSize.plant'),
            'seller'     => $sale->user,
            'headquarter' => $sale->headquarter,
        ]);

        return $pdf->stream("recibo-ceibocorp-{$sale->id}.pdf");
    }

    public function store(Request $request)
    {
        $auth = auth()->user();

        $validated = $request->validate([
            'description'             => 'nullable|string',
            'sale_type'               => 'required|in:retail,wholesale',
            'customer_name'           => 'nullable|string',
            'customer_phone'          => 'nullable|string',
            'customer_id_card'        => 'nullable|string',
            'customer_email'          => 'nullable|email',
            'customer_address'        => 'nullable|string',
            'details'                 => 'required|array|min:1',
            'details.*.plant_size_id' => 'required|exists:plant_sizes,id',
            'details.*.quantity'      => 'required|integer|min:1',
            'details.*.price'         => 'required|numeric|min:0',
        ]);

        // Validación condicional para ventas al por mayor
        if ($validated['sale_type'] === 'wholesale') {
            $request->validate([
                'customer_name'    => 'required|string',
                'customer_id_card' => 'required|string',
                'customer_phone'   => 'required|string',
                'customer_address' => 'required|string',
            ]);
        } else {
            // Valores por defecto para Consumidor Final en Retail
            $validated['customer_name'] = $validated['customer_name'] ?? 'Consumidor Final';
            $validated['customer_id_card'] = $validated['customer_id_card'] ?? '9999999999';
        }

        $headquarterId = $auth->isSuperAdmin()
            ? $request->input('headquarter_id')
            : $auth->headquarter_id;

        if (!$headquarterId) {
            return response()->json(['message' => 'Se requiere headquarter_id'], 422);
        }

        $sale = DB::transaction(function () use ($validated, $auth, $headquarterId) {
            $total = 0;
            // Calculate total first
            foreach ($validated['details'] as $detail) {
                $total += $detail['quantity'] * $detail['price'];
            }

            $sale = Sale::create([
                'user_id'          => $auth->id,
                'headquarter_id'   => $headquarterId,
                'total'            => $total,
                'description'      => $validated['description'] ?? null,
                'sale_type'        => $validated['sale_type'],
                'customer_name'    => $validated['customer_name'] ?? null,
                'customer_phone'   => $validated['customer_phone'] ?? null,
                'customer_id_card' => $validated['customer_id_card'] ?? null,
                'customer_email'   => $validated['customer_email'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
            ]);

            foreach ($validated['details'] as $detail) {
                $subtotal = $detail['quantity'] * $detail['price'];

                $stock = Stock::where('plant_size_id', $detail['plant_size_id'])
                    ->where('headquarter_id', $headquarterId)
                    ->lockForUpdate()
                    ->first();

                if (!$stock || $stock->sellable_quantity < $detail['quantity']) {
                    if (!$stock) {
                        $other = Stock::with('plantSize.plant')->where('plant_size_id', $detail['plant_size_id'])->first();
                        $ps = $other?->plantSize;
                        $label = trim("{$ps?->plant?->name} {$ps?->size_name}") ?: "plant_size {$detail['plant_size_id']}";
                        $hq = \App\Models\Headquarter::find($headquarterId);
                        $hqName = $hq?->name ?? "sede {$headquarterId}";
                        abort(422, "No hay stock de {$label} en {$hqName}");
                    }
                    $ps = $stock->plantSize;
                    $label = trim("{$ps?->plant?->name} {$ps?->size_name}") ?: "plant_size {$detail['plant_size_id']}";
                    $hqName = $stock->headquarter?->name ?? 'la sede';
                    abort(422, "Stock insuficiente de {$label} en {$hqName} (vendibles: {$stock->sellable_quantity})");
                }

                $quantityBefore = $stock->quantity;
                $stock->decrement('quantity', $detail['quantity']);
                $quantityAfter = $stock->fresh()->quantity;

                // Registrar el movimiento en el Kardex
                $sale->stockMovements()->create([
                    'stock_id'        => $stock->id,
                    'user_id'         => $auth->id,
                    'type'            => 'exit',
                    'quantity'        => $detail['quantity'],
                    'quantity_before' => $quantityBefore,
                    'quantity_after'  => $quantityAfter,
                    'reason'          => "Venta #{$sale->id}",
                    'description'     => "Salida por venta registrada",
                ]);

                app(\App\Services\AlertService::class)->evaluate($stock->fresh());

                $sale->saleDetails()->create([
                    'plant_size_id' => $detail['plant_size_id'],
                    'quantity'      => $detail['quantity'],
                    'price'         => $detail['price'],
                    'subtotal'      => $subtotal,
                ]);
            }

            return $sale;
        });

        if (!empty($validated['customer_email'])) {
            try {
                SendSaleReceiptEmail::dispatchAfterResponse(
                    $sale->load('user', 'headquarter', 'saleDetails.plantSize.plant')
                );
            } catch (\Throwable $e) {
                Log::error("Error enviando recibo de venta #{$sale->id}: {$e->getMessage()}");
            }
        }

        return response()->json(
            $sale->load('user', 'headquarter', 'saleDetails.plantSize.plant'),
            201
        );
    }

    public function destroy(Request $request, $id)
    {
        $auth = auth()->user();

        if (!$auth->isSuperAdmin()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'deleted_reason' => 'required|string|max:255',
        ]);

        $sale = Sale::with('saleDetails')->findOrFail($id);

        DB::transaction(function () use ($sale, $auth, $validated) {
            foreach ($sale->saleDetails as $detail) {
                $stock = Stock::where('plant_size_id', $detail->plant_size_id)
                    ->where('headquarter_id', $sale->headquarter_id)
                    ->lockForUpdate()
                    ->first();

                if ($stock) {
                    $quantityBefore = $stock->quantity;
                    $stock->increment('quantity', $detail->quantity);
                    $quantityAfter = $stock->fresh()->quantity;

                    // Registrar devolución en el Kardex
                    \App\Models\StockMovement::create([
                        'stock_id'        => $stock->id,
                        'user_id'         => $auth->id,
                        'sale_id'         => $sale->id,
                        'type'            => 'entry',
                        'quantity'        => $detail->quantity,
                        'quantity_before' => $quantityBefore,
                        'quantity_after'  => $quantityAfter,
                        'reason'          => "Anulación Venta #{$sale->id}",
                        'description'     => "Reposición de stock por venta anulada. Razón: {$validated['deleted_reason']}",
                    ]);

                    app(\App\Services\AlertService::class)->evaluate($stock->fresh());
                }
            }

            $sale->update(['deleted_reason' => $validated['deleted_reason']]);
            $sale->delete();
        });

        return response()->noContent();
    }

    public function indexByHeadquarter(Request $request, $headquarterId)
    {
        $query = Sale::with('user', 'saleDetails.plantSize.plant')
            ->where('headquarter_id', $headquarterId);

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }
}
