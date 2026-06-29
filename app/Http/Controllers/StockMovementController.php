<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AlertService;
use App\Traits\Paginatable;

class StockMovementController extends Controller
{
    use Paginatable;

    // Todos los roles pueden ver el historial de cualquier sede
    public function index(Request $request)
    {
        $query = StockMovement::with('user:id,name', 'stock.plantSize.plant', 'stock.headquarter')
            ->orderBy('created_at', 'desc');

        // Filtros opcionales
        $query->when(
            $request->headquarter_id,
            fn($q) =>
            $q->whereHas(
                'stock',
                fn($s) =>
                $s->where('headquarter_id', $request->headquarter_id)
            )
        );
        $query->when(
            $request->type,
            fn($q) =>
            $q->where('type', $request->type)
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
        $query->when(
            $request->supplier,
            fn($q) =>
            $q->where('supplier', 'like', "%{$request->supplier}%")
        );

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    // Todos pueden ver movimientos de cualquier stock
    public function indexByStock(Request $request, $stockId)
    {
        Stock::findOrFail($stockId);

        $query = StockMovement::with('user:id,name,role_id')
            ->where('stock_id', $stockId)
            ->orderBy('created_at', 'desc');

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    // Solo puede crear movimientos en stock de su propia sede
    public function store(Request $request)
    {
        $auth = auth()->user();

        $validated = $request->validate([
            'stock_id'    => 'required|exists:stocks,id',
            'type'        => 'required|in:entry,exit,in_stock,waste',
            'quantity'    => 'required|integer|min:1',
            'supplier'    => 'nullable|string|max:255',
            'reason'      => 'nullable|string|max:255',
            'description' => 'nullable|string|max:255',
        ]);

        $stock = Stock::findOrFail($validated['stock_id']);

        // Verificar que el stock pertenece a su sede
        if (!$auth->isSuperAdmin() && $stock->headquarter_id !== $auth->headquarter_id) {
            return response()->json(['message' => 'No autorizado — solo puedes registrar movimientos de tu sede'], 403);
        }

        $movement = DB::transaction(function () use ($validated, $auth, $stock) {
            $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

            $quantityBefore = $stock->quantity;

            if ($validated['type'] === 'entry') {
                $quantityAfter = $quantityBefore + $validated['quantity'];
            } elseif (in_array($validated['type'], ['exit', 'waste'])) {
                if ($validated['quantity'] > $quantityBefore) {
                    abort(422, 'Stock insuficiente. available: ' . $quantityBefore);
                }
                $quantityAfter = $quantityBefore - $validated['quantity'];
            } else {
                $quantityAfter = $validated['quantity'];
            }

            $stock->update(['quantity' => $quantityAfter]);

            $movement = StockMovement::create([
                'stock_id'        => $stock->id,
                'user_id'         => $auth->id,
                'type'            => $validated['type'],
                'quantity'        => $validated['quantity'],
                'quantity_before' => $quantityBefore,
                'quantity_after'  => $quantityAfter,
                'supplier'        => $validated['supplier'] ?? null,
                'reason'          => $validated['reason'] ?? null,
                'description'     => $validated['description'] ?? null,
            ]);

            app(AlertService::class)->evaluate($stock->fresh());

            return $movement;
        });

        return response()->json($movement->load('user:id,name'), 201);
    }

    // Todos pueden ver cualquier movimiento
    public function show(Request $request, $id)
    {
        return response()->json(
            StockMovement::with('user:id,name', 'stock.plantSize.plant', 'stock.headquarter')
                ->findOrFail($id)
        );
    }
}
