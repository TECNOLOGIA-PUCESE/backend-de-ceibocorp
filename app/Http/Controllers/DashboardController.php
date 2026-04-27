<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // 🔹 INVENTARIO TOTAL
        $inventario = DB::table('stocks')->count();

        // 🔹 ALERTAS (stock bajo)
        $alertas = DB::table('stock_alerts')
            ->join('stocks', 'stocks.id', '=', 'stock_alerts.stock_id')
            ->select('stock_alerts.*')
            ->count();

        // 🔹 INGRESOS (entry)
        $ingresos = DB::table('stock_movements')
            ->where('type', 'entry')
            ->sum('quantity');

        // 🔹 EGRESOS (exit)
        $egresos = DB::table('stock_movements')
            ->where('type', 'exit')
            ->sum('quantity');

        // 🔹 TOTAL MOVIMIENTOS
        $movimientos = DB::table('stock_movements')->count();

        // 🔹 VENTAS
        $ventasCount = DB::table('sales')->count();
        $ventasTotal = DB::table('sales')->sum('total');

        // 🔹 TOP PLANTAS (agrupado)
        $topPlantas = DB::table('stock_movements as sm')
            ->join('stocks as s', 's.id', '=', 'sm.stock_id')
            ->join('plant_sizes as ps', 'ps.id', '=', 's.plant_size_id')
            ->join('plants as p', 'p.id', '=', 'ps.plant_id')
            ->join('headquarters as h', 'h.id', '=', 's.headquarter_id')
            ->whereIn('sm.type', ['entry', 'exit'])
            ->select(
                'sm.stock_id',
                'p.name as plant_name',
                'ps.size_name',
                'h.name as sede',
                DB::raw('SUM(sm.quantity) as total_movimientos'),
                DB::raw("SUM(CASE WHEN sm.type = 'entry' THEN sm.quantity ELSE 0 END) as entradas"),
                DB::raw("SUM(CASE WHEN sm.type = 'exit' THEN sm.quantity ELSE 0 END) as salidas")
            )
            ->groupBy('sm.stock_id', 'p.name', 'ps.size_name', 'h.name')
            ->orderByDesc('total_movimientos')
            ->limit(10)
            ->get();

        return response()->json([
            'inventario' => $inventario,
            'alertas' => $alertas,
            'ingresos' => (int) $ingresos,
            'egresos' => (int) $egresos,
            'movimientos' => $movimientos,
            'ventas' => [
                'count' => $ventasCount,
                'total' => (float) $ventasTotal,
            ],
            'top_plantas' => $topPlantas,
        ]);
    }
}