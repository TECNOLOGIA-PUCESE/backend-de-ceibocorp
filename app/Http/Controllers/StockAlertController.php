<?php

namespace App\Http\Controllers;

use App\Models\StockAlert;
use Illuminate\Http\Request;
use App\Traits\Paginatable;

class StockAlertController extends Controller
{
    use Paginatable;

    public function index(Request $request)
    {
        $auth  = auth()->user();
        $query = StockAlert::with(
            'stock.plantSize.plant',
            'stock.headquarter',
            'threshold'
        )->orderBy('created_at', 'desc');

        // Filtros
        $query->when($request->status, fn($q) =>
            $q->where('status', $request->status)
        );

        // Scoping por sede: los no super-admin solo ven alertas de su propia sede,
        // sin importar el headquarter_id que envíen en el request.
        $scopedHeadquarterId = $auth->isSuperAdmin()
            ? $request->headquarter_id
            : $auth->headquarter_id;

        $query->when($scopedHeadquarterId, fn($q) =>
            $q->whereHas('stock', fn($s) =>
                $s->where('headquarter_id', $scopedHeadquarterId)
            )
        );

        // Por defecto mostrar solo las activas si no se especifica status
        if (!$request->has('status')) {
            $query->where('status', 'active');
        }

        #return response()->json($query->get());
        return $this->paginatedResponse($query, $request);
    }

    public function show($id)
    {
        return response()->json(
            StockAlert::with(
                'stock.plantSize.plant',
                'stock.headquarter',
                'threshold'
            )->findOrFail($id)
        );
    }
}