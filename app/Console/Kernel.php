<?php

namespace App\Console;

use App\Models\Campaign;
use App\Services\CampaignService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        $schedule->call(function () {
            $service = app(CampaignService::class);

            $scheduledCampaigns = Campaign::where('status', 'draft')
                ->where('scheduled_at', '<=', now())
                ->get();

            Log::info("Scheduler running: dispatching {$scheduledCampaigns->count()} draft campaigns.");

            foreach ($scheduledCampaigns as $campaign) {
                $service->dispatch($campaign);
            }

            $sendingCampaigns = Campaign::where('status', 'sending')->get();

            foreach ($sendingCampaigns as $campaign) {
                $pendingCount = $campaign->sends()->where('status', 'pending')->count();
                if ($pendingCount === 0) {
                    $campaign->update(['status' => 'sent']);
                }
            }
        })->everyMinute();
    }

    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
