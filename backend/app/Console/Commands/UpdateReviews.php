<?php

namespace App\Console\Commands;

use Advensys\Corecar\Services\ReviewsService;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Console\Command;

class UpdateReviews extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-reviews';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     * @throws GuzzleException
     */
    public function handle(): void
    {
	    $reviewsService = new ReviewsService();
	    
	    $reviewsService->update();
    }
}
