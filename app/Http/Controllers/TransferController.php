<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Transfer;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AlertService;
use App\Traits\Paginatable;
use App\Traits\HasCloudinary;

class TransferController extends Controller
{
    use Paginatable, HasCloudinary;

    // ─── Helpers ─────────────────────────────────────────────────────────────

    private function loadTransfer($id)
    {
        return Transfer::with(
            'fromHeadquarter',
            'toHeadquarter',
            'user:id,name',
            'details.plantSize.plant',
            'images.user:id,name'
        )->findOrFail($id);
    }

    /**
     * Obtiene o crea un stock con lock para evitar race conditions.
     * firstOrCreate() sin lock puede crear duplicados bajo concurrencia.
     */
    private function getOrCreateStock(int $plantSizeId, int $headquarterId): Stock
    {
        // Intentar obtener con lock primero
        $stock = Stock::where('plant_size_id', $plantSizeId)
            ->where('headquarter_id', $headquarterId)
            ->lockForUpdate()
            ->first();

        if (!$stock) {
            $stock = Stock::create([
                'plant_size_id'     => $plantSizeId,
                'headquarter_id'    => $headquarterId,
                'quantity'          => 0,
                'recovery_quantity' => 0,
                'status'            => 'available',
            ]);
            // Re-lock el recién creado
            $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();
        }

        return $stock;
    }

    // ─── Index ───────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $auth = auth()->user();

        $query = Transfer::with(
            'fromHeadquarter',
            'toHeadquarter',
            'user:id,name',
            'details.plantSize.plant'
        )->orderBy('created_at', 'desc');

        $query->when($request->status,
            fn($q) => $q->where('status', $request->status)
        );

        // Non-super-admin users only see transfers related to their headquarter
        if ($auth && !$auth->isSuperAdmin()) {
            $query->where(function ($q) use ($auth) {
                $q->where('from_headquarter_id', $auth->headquarter_id)
                  ->orWhere('to_headquarter_id', $auth->headquarter_id);
            });
        } else {
            $query->when($request->headquarter_id,
                fn($q) => $q->where(function ($q) use ($request) {
                    $q->where('from_headquarter_id', $request->headquarter_id)
                      ->orWhere('to_headquarter_id', $request->headquarter_id);
                })
            );
        }

        $query->when($request->date_from,
            fn($q) => $q->whereDate('created_at', '>=', $request->date_from)
        );

        $query->when($request->date_to,
            fn($q) => $q->whereDate('created_at', '<=', $request->date_to)
        );

        return $this->paginatedResponse($query, $request);
    }

    // ─── Show ────────────────────────────────────────────────────────────────

    public function show($id)
    {
        return response()->json($this->loadTransfer($id));
    }

    // ─── Store ───────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $auth = auth()->user();

        if ($auth->isBodeguero()) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $validated = $request->validate([
            'from_headquarter_id'     => 'required|exists:headquarters,id',
            'description'             => 'nullable|string',
            'details'                 => 'required|array|min:1',
            'details.*.plant_size_id' => 'required|exists:plant_sizes,id',
            'details.*.quantity'      => 'required|integer|min:1',
            'details.*.description'   => 'nullable|string',
        ]);

        $toHeadquarterId = $auth->isSuperAdmin()
            ? $request->input('to_headquarter_id')
            : $auth->headquarter_id;

        if (!$toHeadquarterId) {
            return response()->json(['message' => 'Se requiere to_headquarter_id'], 422);
        }

        if ($validated['from_headquarter_id'] == $toHeadquarterId) {
            return response()->json(['message' => 'La sede origen y destino no pueden ser la misma'], 422);
        }

        // ── Creación y Descuento de Stock ────────────────────────────────────
        try {
            // Nota: Se omite DB::transaction debido a incompatibilidad detectada con el pooler de Neon
            // en operaciones complejas de FK y locks.
            
            // 1) Crear el encabezado
            $transfer = Transfer::create([
                'from_headquarter_id' => $validated['from_headquarter_id'],
                'to_headquarter_id'   => $toHeadquarterId,
                'user_id'             => $auth->id,
                'status'              => 'pending',
                'description'         => $validated['description'] ?? null,
            ]);

                // 2) Procesar cada detalle y descontar stock
                foreach ($validated['details'] as $detail) {
                    $transferDetail = $transfer->details()->create([
                        'plant_size_id' => $detail['plant_size_id'],
                        'quantity'      => $detail['quantity'],
                        'description'   => $detail['description'] ?? null,
                    ]);

                    // Descontar inmediatamente de la sede origen
                    $stock = Stock::where('plant_size_id', $detail['plant_size_id'])
                        ->where('headquarter_id', $validated['from_headquarter_id'])
                        ->lockForUpdate()
                        ->first();

                    if (!$stock || $stock->quantity < $detail['quantity']) {
                        $name = $transferDetail->plantSize->plant->name ?? "plant_size_id {$detail['plant_size_id']}";
                        throw new \Exception("Stock insuficiente en sede origen para: {$name}. Disponible: " . ($stock ? $stock->quantity : 0));
                    }

                    $before = $stock->quantity;
                    $stock->decrement('quantity', $detail['quantity']);
                    app(AlertService::class)->evaluate($stock->fresh());

                    StockMovement::create([
                        'stock_id'        => $stock->id,
                        'user_id'         => $auth->id,
                        'type'            => 'exit',
                        'quantity'        => $detail['quantity'],
                        'quantity_before' => $before,
                        'quantity_after'  => $before - $detail['quantity'],
                        'reason'          => "Traslado #{$transfer->id} creado (pendiente)",
                ]);
            }

            return response()->json($this->loadTransfer($transfer->id), 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al crear el traslado: ' . $e->getMessage(),
            ], 422);
        }
    }

    // ─── Update Status ───────────────────────────────────────────────────────

    public function updateStatus(Request $request, $id)
    {
        // Permitir status por query string (?status=approved) como fallback
        if (!$request->has('status') && $request->query('status')) {
            $request->merge(['status' => $request->query('status')]);
        }

        $auth     = auth()->user();
        $transfer = Transfer::with('details.plantSize.plant')->findOrFail($id);

        $incomingStatus = $request->input('status');

        $needsDetails = in_array($incomingStatus, ['damaged', 'partial']);
        $needsImages  = in_array($incomingStatus, ['damaged', 'partial']);
        $needsDesc    = in_array($incomingStatus, ['canceled', 'damaged', 'partial']);

        // ── Validación ────────────────────────────────────────────────────────
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected,in_transport,completed,canceled,damaged,partial',

            'description' => $needsDesc
                ? 'required|string|max:500'
                : 'nullable|string|max:500',

            'decision'  => 'required_if:status,damaged|nullable|in:accept,reject',

            'images'    => $needsImages ? 'required|array|min:1' : 'nullable|array',
            'images.*'  => 'image|max:10240',

            'details'      => $needsDetails ? 'required|array|min:1' : 'nullable|array',
            'details.*.id' => $needsDetails
                ? 'required|exists:transfer_details,id'
                : 'sometimes|exists:transfer_details,id',

            // received_quantity solo requerido cuando viene el array Y el status es partial
            'details.*.received_quantity' => [
                'integer', 'min:0',
                $needsDetails && $incomingStatus === 'partial' ? 'required' : 'nullable',
            ],

            // quantity_good/recovery/discarded solo requeridos si decision=accept
            'details.*.quantity_good'      => ['integer', 'min:0', 'nullable'],
            'details.*.quantity_recovery'  => ['integer', 'min:0', 'nullable'],
            'details.*.quantity_discarded' => ['integer', 'min:0', 'nullable'],
        ]);

        $newStatus     = $validated['status'];
        $currentStatus = $transfer->status;
        $decision      = $validated['decision'] ?? null;

        // Estado efectivo final
        $effectiveStatus = ($newStatus === 'damaged' && $decision === 'reject')
            ? 'canceled'
            : $newStatus;

        // ── Transiciones válidas ──────────────────────────────────────────────
        $validTransitions = [
            'pending'      => ['approved', 'rejected', 'canceled'],
            'approved'     => ['in_transport', 'canceled'],
            'in_transport' => ['completed', 'canceled', 'damaged', 'partial'],
        ];

        if (
            !isset($validTransitions[$currentStatus]) ||
            !in_array($newStatus, $validTransitions[$currentStatus])
        ) {
            return response()->json([
                'message' => "No se puede pasar de '{$currentStatus}' a '{$newStatus}'"
            ], 422);
        }

        // ── Validación extra de cantidades para damaged+accept ────────────────
        if ($newStatus === 'damaged' && $decision === 'accept') {
            foreach ($validated['details'] ?? [] as $index => $pd) {
                $transferDetail = $transfer->details->firstWhere('id', $pd['id']);
                if (!$transferDetail) continue;

                $qGood      = $pd['quantity_good']      ?? 0;
                $qRecovery  = $pd['quantity_recovery']  ?? 0;
                $qDiscarded = $pd['quantity_discarded'] ?? 0;
                $total      = $qGood + $qRecovery + $qDiscarded;

                if ($total > $transferDetail->quantity) {
                    $name = $transferDetail->plantSize->plant->name ?? "detalle #{$pd['id']}";
                    return response()->json([
                        'message' => "Las cantidades de '{$name}' superan lo enviado ({$transferDetail->quantity} unidades).",
                        'errors'  => [
                            "details.{$index}" => ["La suma good+recovery+discarded no puede superar {$transferDetail->quantity}"]
                        ]
                    ], 422);
                }

                if (!isset($pd['quantity_good']) || !isset($pd['quantity_recovery']) || !isset($pd['quantity_discarded'])) {
                    return response()->json([
                        'message' => 'Con decision=accept debes enviar quantity_good, quantity_recovery y quantity_discarded para cada detalle.',
                    ], 422);
                }
            }
        }

        // ── Permisos por rol ──────────────────────────────────────────────────
        if (!$auth->isSuperAdmin()) {
            if (
                $newStatus === 'canceled' &&
                !in_array($auth->headquarter_id, [
                    $transfer->from_headquarter_id,
                    $transfer->to_headquarter_id,
                ])
            ) {
                return response()->json(['message' => 'Solo la sede origen o destino pueden cancelar'], 403);
            }

            if (
                in_array($newStatus, ['approved', 'rejected', 'in_transport']) &&
                $auth->headquarter_id !== $transfer->from_headquarter_id
            ) {
                return response()->json([
                    'message' => 'Solo la sede origen puede aprobar, rechazar o despachar'
                ], 403);
            }

            if (
                in_array($newStatus, ['completed', 'damaged', 'partial']) &&
                $auth->headquarter_id !== $transfer->to_headquarter_id
            ) {
                return response()->json([
                    'message' => 'Solo la sede destino puede confirmar la recepción o reportar daños/faltantes'
                ], 403);
            }
        }

        // ── Actualización de Estado ──────────────────────────────────────────
        try {
            // Nota: Se omite DB::transaction debido a incompatibilidad con el pooler de Neon en esta DB.

                // (El descuento de stock ahora ocurre inmediatamente en el método store())

                // 2) Cancelación o Rechazo → devolver TODO el stock a sede origen
                // (Ya que el stock se descontó al crear el traslado en 'store')
                if (in_array($effectiveStatus, ['canceled', 'rejected', 'returned', 'failed_delivery'])) {
                    foreach ($transfer->details as $detail) {
                        $stock = Stock::where('plant_size_id', $detail->plant_size_id)
                            ->where('headquarter_id', $transfer->from_headquarter_id)
                            ->lockForUpdate()
                            ->first();

                        if ($stock) {
                            $before = $stock->quantity;
                            $stock->increment('quantity', $detail->quantity);
                            app(AlertService::class)->evaluate($stock->fresh());

                            StockMovement::create([
                                'stock_id'        => $stock->id,
                                'user_id'         => $auth->id,
                                'type'            => 'entry',
                                'quantity'        => $detail->quantity,
                                'quantity_before' => $before,
                                'quantity_after'  => $before + $detail->quantity,
                                'reason'          => "Traslado #{$transfer->id} {$effectiveStatus} — stock devuelto",
                                'description'     => $validated['description'] ?? null,
                            ]);
                        }
                    }
                }

                // 3) Recepción en sede destino (completed / partial / damaged+accept)
                if (
                    in_array($newStatus, ['completed', 'partial', 'damaged']) &&
                    $effectiveStatus !== 'canceled'
                ) {
                    foreach ($transfer->details as $detail) {
                        $qGood      = $detail->quantity; // default para 'completed'
                        $qRecovery  = 0;
                        $qDiscarded = 0;

                        $payloadDetail = collect($validated['details'] ?? [])->firstWhere('id', $detail->id);

                        if ($newStatus === 'partial') {
                            $qGood = isset($payloadDetail['received_quantity']) ? $payloadDetail['received_quantity'] : $detail->quantity;
                            $detail->update(['received_quantity' => $qGood]);

                            // ✅ FIX: devolver stock sobrante a sede origen
                            $qNoRecibido = $detail->quantity - $qGood;
                            if ($qNoRecibido > 0) {
                                $stockOrigen = Stock::where('plant_size_id', $detail->plant_size_id)
                                    ->where('headquarter_id', $transfer->from_headquarter_id)
                                    ->lockForUpdate()
                                    ->first();

                                if ($stockOrigen) {
                                    $beforeOrigen = $stockOrigen->quantity;
                                    $stockOrigen->increment('quantity', $qNoRecibido);
                                    app(AlertService::class)->evaluate($stockOrigen->fresh());

                                    StockMovement::create([
                                        'stock_id'        => $stockOrigen->id,
                                        'user_id'         => $auth->id,
                                        'type'            => 'entry',
                                        'quantity'        => $qNoRecibido,
                                        'quantity_before' => $beforeOrigen,
                                        'quantity_after'  => $beforeOrigen + $qNoRecibido,
                                        'reason'          => "Traslado #{$transfer->id} parcial — {$qNoRecibido} unidades devueltas a origen",
                                        'description'     => $validated['description'] ?? null,
                                    ]);
                                }
                            }

                        } elseif ($newStatus === 'damaged' && $decision === 'accept') {
                            $qGood      = $payloadDetail['quantity_good']      ?? 0;
                            $qRecovery  = $payloadDetail['quantity_recovery']  ?? 0;
                            $qDiscarded = $payloadDetail['quantity_discarded'] ?? 0;

                            $detail->update([
                                'quantity_good'      => $qGood,
                                'quantity_recovery'  => $qRecovery,
                                'quantity_discarded' => $qDiscarded,
                            ]);

                            // ✅ FIX: si la suma no cubre todo lo enviado, devolver diferencia a origen
                            $qNoContabilizado = $detail->quantity - ($qGood + $qRecovery + $qDiscarded);
                            if ($qNoContabilizado > 0) {
                                $stockOrigen = Stock::where('plant_size_id', $detail->plant_size_id)
                                    ->where('headquarter_id', $transfer->from_headquarter_id)
                                    ->lockForUpdate()
                                    ->first();

                                if ($stockOrigen) {
                                    $beforeOrigen = $stockOrigen->quantity;
                                    $stockOrigen->increment('quantity', $qNoContabilizado);
                                    app(AlertService::class)->evaluate($stockOrigen->fresh());

                                    StockMovement::create([
                                        'stock_id'        => $stockOrigen->id,
                                        'user_id'         => $auth->id,
                                        'type'            => 'entry',
                                        'quantity'        => $qNoContabilizado,
                                        'quantity_before' => $beforeOrigen,
                                        'quantity_after'  => $beforeOrigen + $qNoContabilizado,
                                        'reason'          => "Traslado #{$transfer->id} con daños — {$qNoContabilizado} unidades no contabilizadas devueltas a origen",
                                    ]);
                                }
                            }
                        }

                        // ── Ingresar stock bueno y/o de recuperación en destino ───
                        if ($qGood > 0 || $qRecovery > 0) {
                            $stock = $this->getOrCreateStock(
                                $detail->plant_size_id,
                                $transfer->to_headquarter_id
                            );

                            $beforeQ = $stock->quantity;

                            if ($qGood > 0) {
                                $stock->increment('quantity', $qGood);
                                app(AlertService::class)->evaluate($stock->fresh());

                                StockMovement::create([
                                    'stock_id'        => $stock->id,
                                    'user_id'         => $auth->id,
                                    'type'            => 'entry',
                                    'quantity'        => $qGood,
                                    'quantity_before' => $beforeQ,
                                    'quantity_after'  => $beforeQ + $qGood,
                                    'reason'          => "Traslado #{$transfer->id} recibido"
                                        . ($newStatus === 'damaged' ? ' (buen estado)' : ''),
                                ]);
                            }

                            if ($qRecovery > 0) {
                                $stock->increment('recovery_quantity', $qRecovery);

                                StockMovement::create([
                                    'stock_id'        => $stock->id,
                                    'user_id'         => $auth->id,
                                    'type'            => 'entry',
                                    'quantity'        => $qRecovery,
                                    'quantity_before' => $beforeQ + $qGood,
                                    'quantity_after'  => $beforeQ + $qGood + $qRecovery,
                                    'reason'          => "Traslado #{$transfer->id} recibido para recuperación",
                                    'description'     => 'Ingresado directamente a stock de recuperación',
                                ]);
                            }
                        }

                        // ── Registrar descartados como waste (sin mover quantity) ─
                        if ($qDiscarded > 0) {
                            $stock = $this->getOrCreateStock(
                                $detail->plant_size_id,
                                $transfer->to_headquarter_id
                            );

                            StockMovement::create([
                                'stock_id'        => $stock->id,
                                'user_id'         => $auth->id,
                                'type'            => 'waste',
                                'quantity'        => $qDiscarded,
                                'quantity_before' => $stock->quantity,
                                'quantity_after'  => $stock->quantity, // waste no modifica quantity
                                'reason'          => "Traslado #{$transfer->id} descartado por daños",
                            ]);
                        }
                    }
                }

                // 4) Subir imágenes
                if ($request->hasFile('images')) {
                    $this->uploadTransferImages(
                        $transfer->id,
                        $auth->id,
                        $request->file('images'),
                        $validated['description'] ?? null
                    );
                }

                // 5) Persistir estado final
                $transfer->status = $effectiveStatus;
                $transfer->description = $validated['description'] ?? $transfer->description;
            $transfer->save();
            $transfer->refresh();

            return response()->json($this->loadTransfer($transfer->id));

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al actualizar el traslado: ' . $e->getMessage(),
            ], 500);
        }
    }
}