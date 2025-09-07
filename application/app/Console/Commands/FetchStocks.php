<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Http;
use App\Models\Stock;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchStocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fetch:stocks {dateFrom} {dateTo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch stocks data from API';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $apiKey = env('API_KEY');
            $baseUrl = env('API_BASE_URL');

            $dateFrom = $this->argument('dateFrom');
            $dateTo = $this->argument('dateTo');

            $page = 1;
            $hasMore = true;
            $totalFetched = 0;

            while ($hasMore) {
                $this->info("Fetching page $page...");
                
                $response = Http::timeout(60)->get("$baseUrl/api/stocks", [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'page' => $page,
                    'limit' => 500,
                    'key' => $apiKey
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $stocks = $data['data'] ?? [];

                    if (empty($stocks)) {
                        $hasMore = false;
                        $this->info("No more data available.");
                        break;
                    }

                    $processed = 0;
                    foreach ($stocks as $stockData) {
                        try {
                            // Создаем уникальный идентификатор на основе нескольких полей
                            $uniqueId = md5(
                                ($stockData['date'] ?? '') . 
                                ($stockData['nm_id'] ?? '') . 
                                ($stockData['warehouse_name'] ?? '') . 
                                ($stockData['supplier_article'] ?? '') . 
                                ($stockData['tech_size'] ?? '')
                            );

                            Stock::updateOrCreate(
                                ['id' => $uniqueId],
                                [
                                    'date' => !empty($stockData['date']) ? $stockData['date'] : null,
                                    'last_change_date' => !empty($stockData['last_change_date']) ? $stockData['last_change_date'] : null,
                                    'supplier_article' => $stockData['supplier_article'] ?? null,
                                    'tech_size' => $stockData['tech_size'] ?? null,
                                    'barcode' => $stockData['barcode'] ?? null,
                                    'quantity' => $stockData['quantity'] ?? 0,
                                    'is_supply' => $stockData['is_supply'] ?? false,
                                    'is_realization' => $stockData['is_realization'] ?? false,
                                    'quantity_full' => $stockData['quantity_full'] ?? 0,
                                    'warehouse_name' => $stockData['warehouse_name'] ?? null,
                                    'in_way_to_client' => $stockData['in_way_to_client'] ?? 0,
                                    'in_way_from_client' => $stockData['in_way_from_client'] ?? 0,
                                    'nm_id' => $stockData['nm_id'] ?? null,
                                    'subject' => $stockData['subject'] ?? null,
                                    'category' => $stockData['category'] ?? null,
                                    'brand' => $stockData['brand'] ?? null,
                                    'sc_code' => $stockData['sc_code'] ?? null,
                                    'price' => $stockData['price'] ?? 0,
                                    'discount' => $stockData['discount'] ?? 0
                                ]
                            );
                            
                            $processed++;
                        } catch (\Exception $e) {
                            $this->error("Error processing stock record: " . $e->getMessage());
                            $this->error("Problematic data: " . json_encode($stockData));
                            continue;
                        }
                    }

                    $this->info("Fetched page $page with " . count($stocks) . " stocks, processed $processed records");
                    $totalFetched += $processed;
                    
                    // Если получено меньше записей, чем лимит, значит это последняя страница
                    if (count($stocks) < 500) {
                        $hasMore = false;
                        $this->info("Reached last page.");
                    }
                    
                    $page++;
                    
                    // Небольшая пауза между запросами, чтобы не перегружать API
                    sleep(1);
                } else {
                    $this->error("Failed to fetch stocks data. Status: " . $response->status());
                    $this->error("Response: " . $response->body());
                    $hasMore = false;
                }
            }

            $this->info("Stocks data fetching completed! Total fetched: $totalFetched records");
        } catch (\Exception $e) {
            Log::error('Error fetching data: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
