<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;

class ProcessQueueEmails extends Command
{
    protected $signature = 'queue:process-emails';
    protected $description = 'Process the email queue once (for cron job)';

    public function handle()
    {
        Log::info('Email queue processing started');
        $this->info('Starting email queue processing...');

        try {
            // Run Laravel queue:work ONCE (safe for Hostinger cron jobs)
            Artisan::call('queue:work', [
                '--queue' => 'default', 
                '--once'  => true,   
                '--tries' => 3,
            ]);

            $this->info('Email queue processed successfully.');
            Log::info('Email queue processed successfully.');
            return 0;
        } catch (\Exception $e) {
            Log::error('Email queue processing exception: ' . $e->getMessage());
            $this->error('Email queue processing exception: ' . $e->getMessage());
            return 1;
        }
    }

}
