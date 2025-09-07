<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Http;
use App\Models\Income;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchIncomes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fetch:incomes {dateFrom} {dateTo}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch incomes data from API';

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
                $this->info("Fetching incomes page $page...");
                
                $response = Http::timeout(60)->get("$baseUrl/api/incomes", [
                    'dateFrom' => $dateFrom,
                    'dateTo' => $dateTo,
                    'page' => $page,
                    'limit' => 500,
                    'key' => $apiKey
                ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $incomes = $data['data'] ?? [];

                    if (empty($incomes)) {
                        $hasMore = false;
                        $this->info("No more income data available.");
                        break;
                    }

                    $processed = 0;
                    foreach ($incomes as $incomeData) {
                        try {
                            // Создаем уникальный идентификатор на основе нескольких полей
                            $uniqueId = md5(
                                ($incomeData['income_id'] ?? '') . 
                                ($incomeData['date'] ?? '') . 
                                ($incomeData['nm_id'] ?? '') . 
                                ($incomeData['warehouse_name'] ?? '') . 
                                ($incomeData['supplier_article'] ?? '')
                            );

                            // Обработка специальных значений даты
                            $dateClose = $incomeData['date_close'] ?? '0001-01-01';
                            if ($dateClose === '0001-01-01') {
                                $dateClose = null;
                            }

                            Income::updateOrCreate(
                                ['id' => $uniqueId],
                                [
                                    'income_id' => $incomeData['income_id'] ?? null,
                                    'number' => $incomeData['number'] ?? null,
                                    'date' => $incomeData['date'] ?? null,
                                    'last_change_date' => $incomeData['last_change_date'] ?? null,
                                    'supplier_article' => $incomeData['supplier_article'] ?? null,
                                    'tech_size' => $incomeData['tech_size'] ?? null,
                                    'barcode' => $incomeData['barcode'] ?? null,
                                    'quantity' => $incomeData['quantity'] ?? 0,
                                    'total_price' => $incomeData['total_price'] ?? 0,
                                    'date_close' => $dateClose,
                                    'warehouse_name' => $incomeData['warehouse_name'] ?? null,
                                    'nm_id' => $incomeData['nm_id'] ?? null,
                                ]
                            );
                            
                            $processed++;
                        } catch (\Exception $e) {
                            $this->error("Error processing income record: " . $e->getMessage());
                            $this->error("Problematic data: " . json_encode($incomeData));
                            continue;
                        }
                    }

                    $this->info("Fetched page $page with " . count($incomes) . " incomes, processed $processed records");
                    $totalFetched += $processed;
                    
                    // Если получено меньше записей, чем лимит, значит это последняя страница
                    if (count($incomes) < 500) {
                        $hasMore = false;
                        $this->info("Reached last page.");
                    }
                    
                    $page++;
                    
                    // Небольшая пауза между запросами, чтобы не перегружать API
                    sleep(1);
                } else {
                    $this->error("Failed to fetch incomes data. Status: " . $response->status());
                    $this->error("Response: " . $response->body());
                    $hasMore = false;
                }
            }

            $this->info("Incomes data fetching completed! Total fetched: $totalFetched records");
        } catch (\Exception $e) {
            Log::error('Error fetching data: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
        }

    }
}
