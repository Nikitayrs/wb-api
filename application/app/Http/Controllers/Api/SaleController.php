<?php

namespace App\Http\Controllers\Api;

use App\Filters\SaleFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaleRequest;
use App\Http\Resources\SalesCollection;

class SaleController extends Controller
{
    public function list(SaleRequest $request) : SalesCollection
    {
        return new SalesCollection(SaleFilter::searchByRequest($request)
            ->paginate($request->limit ?? 500));
    }

    public function index(Request $request)
    {
        /* $query = Sale::query();

        if ($request->has('dateFrom')) {
            $query->where('date', '>=', $request->dateFrom);
        }

        if ($request->has('dateTo')) {
            $query->where('date', '<=', $request->dateTo);
        }

        $limit = min($request->input('limit', 500), 500);
        return $query->paginate($limit); */
    }
}
