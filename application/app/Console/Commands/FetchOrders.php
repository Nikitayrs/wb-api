<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Http;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;

use Illuminate\Support\Facades\Log;

class FetchOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fetch:orders {dateFrom} {dateTo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch orders data from API';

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

            $this->info("Starting orders data fetch for period: $dateFrom to $dateTo");

            while ($hasMore) {
                $this->info("Fetching orders page $page...");
                
                $response = Http::timeout(60)->get("$baseUrl/api/orders", [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'page' => $page,
                    'limit' => 500,
                    'key' => $apiKey
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Логируем структуру ответа для отладки
                    $this->info("API response structure: " . json_encode(array_keys($data)));
                    
                    $orders = $data['data'] ?? [];
                    $meta = $data['meta'] ?? [];
                    
                    $currentPage = $meta['current_page'] ?? 1;
                    $lastPage = $meta['last_page'] ?? 1;
                    $totalRecords = $meta['total'] ?? 0;

                    $this->info("Page $currentPage of $lastPage, total records: $totalRecords");

                    if (empty($orders)) {
                        $this->info("No orders data found on page $page.");
                        
                        // Проверяем, есть ли еще страницы
                        if ($currentPage >= $lastPage) {
                            $hasMore = false;
                            $this->info("Reached the last page. No more data available.");
                        } else {
                            $page++;
                        }
                        
                        continue;
                    }

                    $processed = 0;
                    foreach ($orders as $orderData) {
                        try {
                            // Логируем структуру первой записи для отладки
                            if ($processed === 0) {
                                $this->info("Order record structure: " . json_encode(array_keys($orderData)));
                            }

                            // Создаем уникальный идентификатор
                            $uniqueId = md5(
                                ($orderData['g_number'] ?? '') . 
                                ($orderData['date'] ?? '') . 
                                ($orderData['nm_id'] ?? '')
                            );

                            // Обработка специальных значений даты
                            $cancelDt = $orderData['cancel_dt'] ?? null;
                            if ($cancelDt === '0001-01-01' || $cancelDt === '0001-01-01 00:00:00') {
                                $cancelDt = null;
                            }

                            Order::updateOrCreate(
                                ['id' => $uniqueId],
                                [
                                    'g_number' => $orderData['g_number'] ?? null,
                                    'date' => $orderData['date'] ?? null,
                                    'last_change_date' => $orderData['last_change_date'] ?? null,
                                    'supplier_article' => $orderData['supplier_article'] ?? null,
                                    'tech_size' => $orderData['tech_size'] ?? null,
                                    'barcode' => $orderData['barcode'] ?? null,
                                    'total_price' => $orderData['total_price'] ?? 0,
                                    'discount_percent' => $orderData['discount_percent'] ?? 0,
                                    'warehouse_name' => $orderData['warehouse_name'] ?? null,
                                    'oblast' => $orderData['oblast'] ?? null,
                                    'income_id' => $orderData['income_id'] ?? 0,
                                    'odid' => $orderData['odid'] ?? null,
                                    'nm_id' => $orderData['nm_id'] ?? null,
                                    'subject' => $orderData['subject'] ?? null,
                                    'category' => $orderData['category'] ?? null,
                                    'brand' => $orderData['brand'] ?? null,
                                    'is_cancel' => $orderData['is_cancel'] ?? false,
                                    'cancel_dt' => $cancelDt,
                                ]
                            );
                            
                            $processed++;
                        } catch (\Exception $e) {
                            $this->error("Error processing order record: " . $e->getMessage());
                            $this->error("Problematic data: " . json_encode($orderData));
                            continue;
                        }
                    }

                    $this->info("Processed $processed orders records on page $page");
                    $totalFetched += $processed;
                    
                    // Проверяем, есть ли следующая страница
                    if ($currentPage >= $lastPage) {
                        $hasMore = false;
                        $this->info("Reached the last page.");
                    } else {
                        $page++;
                    }
                    
                    // Небольшая пауза между запросами
                    sleep(1);
                } else {
                    $this->error("Failed to fetch orders data. Status: " . $response->status());
                    $this->error("Response: " . $response->body());
                    $hasMore = false;
                }
            }

            $this->info("Orders data fetching completed! Total records fetched: $totalFetched");
            
            // Если данных нет, предлагаем попробовать другой период
            if ($totalFetched === 0) {
                $this->info("No orders data found for the specified period.");
            }
        } catch (\Exception $e) {
            Log::error('Error fetching data: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
