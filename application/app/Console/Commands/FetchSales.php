<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Http;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchSales extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fetch:sales {dateFrom} {dateTo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch sales data from API';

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

            // Выводим полный URL для отладки
            $requestUrl = "$baseUrl/api/sales?dateFrom=$dateFrom&dateTo=$dateTo&page=1&key=$apiKey&limit=100";
            $this->info("Request URL: $requestUrl");

            $page = 1;
            $hasMore = true;
            $totalFetched = 0;

            $this->info("Starting sales data fetch for period: $dateFrom to $dateTo");

            while ($hasMore) {
                $this->info("Fetching sales page $page...");
                
                $response = Http::timeout(60)->get("$baseUrl/api/sales", [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'page' => $page,
                    'limit' => 500,
                    'key' => $apiKey
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Логируем полную структуру ответа для отладки
                    $this->info("API response structure: " . json_encode(array_keys($data)));
                    
                    $sales = $data['data'] ?? [];
                    $meta = $data['meta'] ?? [];
                    
                    $currentPage = $meta['current_page'] ?? 1;
                    $lastPage = $meta['last_page'] ?? 1;
                    $totalRecords = $meta['total'] ?? 0;

                    $this->info("Page $currentPage of $lastPage, total records: $totalRecords");

                    if (empty($sales)) {
                        $this->info("No sales data found on page $page.");
                        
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
                    foreach ($sales as $saleData) {
                        try {
                            // Логируем структуру каждой записи для отладки
                            if ($processed === 0) {
                                $this->info("Sales record structure: " . json_encode(array_keys($saleData)));
                            }

                            // Создаем уникальный идентификатор на основе доступных полей
                            $uniqueId = md5(
                                ($saleData['date'] ?? '') . 
                                ($saleData['product_id'] ?? '') . 
                                ($saleData['quantity'] ?? '') . 
                                ($saleData['amount'] ?? '')
                            );

                            Sale::updateOrCreate(
                                ['id' => $uniqueId],
                                [
                                    'date' => $saleData['date'] ?? null,
                                    'product_id' => $saleData['product_id'] ?? null,
                                    'quantity' => $saleData['quantity'] ?? 0,
                                    'amount' => $saleData['amount'] ?? 0,
                                    'total' => $saleData['total'] ?? 0
                                    // Добавьте другие поля по мере необходимости
                                ]
                            );
                            
                            $processed++;
                        } catch (\Exception $e) {
                            $this->error("Error processing sale record: " . $e->getMessage());
                            $this->error("Problematic data: " . json_encode($saleData));
                            continue;
                        }
                    }

                    $this->info("Processed $processed sales records on page $page");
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
                    $this->error("Failed to fetch sales data. Status: " . $response->status());
                    $this->error("Response: " . $response->body());
                    $hasMore = false;
                }
            }

            $this->info("Sales data fetching completed! Total records fetched: $totalFetched");
            
            // Если данных нет, предлагаем попробовать другой период
            if ($totalFetched === 0) {
                $this->info("No sales data found for the specified period.");
            }
        } catch (\Exception $e) {
            Log::error('Error fetching data: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
