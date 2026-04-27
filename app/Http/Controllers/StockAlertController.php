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
        $query->when($request->headquarter_id, fn($q) =>
            $q->whereHas('stock', fn($s) =>
                $s->where('headquarter_id', $request->headquarter_id)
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