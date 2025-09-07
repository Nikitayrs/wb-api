<?php

namespace App\Http\Controllers\Api;;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockRequest;
use App\Http\Resources\StocksCollection;
use App\Filters\StockFilter;

class StockController extends Controller
{
    public function list(StockRequest $request) : StocksCollection
    {
        return new StocksCollection(
            StockFilter::searchByRequest($request)
                ->paginate($request->limit ?? 500)
        );
    }

    public function index(Request $request)
    {
        /* $query = Stock::query()->whereDate('date', now());

        if ($request->has('dateFrom')) {
            $query->whereDate('date', '>=', $request->dateFrom);
        }

        $limit = min($request->input('limit', 500), 500);
        return $query->paginate($limit); */
    }
}
