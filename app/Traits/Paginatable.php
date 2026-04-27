<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait Paginatable
{
    protected function getPerPage(Request $request, int $default = 10, int $max = 100): int
    {
        $perPage = (int) $request->input('per_page', $default);
        return min($perPage, $max);
    }

    protected function paginatedResponse($query, Request $request)
    {
        $perPage    = $this->getPerPage($request);
        $paginated  = $query->paginate($perPage);

        return response()->json([
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'last_page'    => $paginated->lastPage(),
            ],
        ]);
    }
}