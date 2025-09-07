<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class FetchAllData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fetch:all {dateFrom?} {dateTo?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch all data from API';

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
            $dateFrom = $this->argument('dateFrom');
            $dateTo = $this->argument('dateTo') ?? $dateFrom;

            $this->call('fetch:sales', [
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);

            $this->call('fetch:orders', [
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);

            $this->call('fetch:stocks', [
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);

            $this->call('fetch:incomes', [
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo
            ]);

            $this->info('All data fetched successfully!');
        } catch (\Exception $e) {
            Log::error('Error fetching data: ' . $e->getMessage());
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
