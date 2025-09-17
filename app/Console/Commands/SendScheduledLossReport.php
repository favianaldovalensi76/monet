<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\LosReport;
use App\Models\MonetData;
use App\Models\BotSetting;
use App\Models\TelegramGroup;
use App\Http\Controllers\LosReportController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class SendScheduledLossReport extends Command
{
    protected $signature = 'loss:send-scheduled-report';
    protected $description = 'Kirim laporan loss ke Telegram sesuai jadwal (09, 11, 13, 15, 17)';

    public function handle()
    {
        // $now = Carbon::now();
        // $allowedHours = [9, 11, 13, 15, 17];
        // if (!in_array($now->hour, $allowedHours)) {
        //     $this->info('Bukan jam kirim laporan.');
        //     return 0;
        // }

        // Check if bot settings are configured
        $telegramBotToken = BotSetting::getTelegramBotToken();
        $defaultGroup = TelegramGroup::getDefault();
        
        if (!$telegramBotToken || !$defaultGroup) {
            $this->error('Bot token atau grup Telegram default tidak dikonfigurasi.');
            Log::error('Scheduled loss report failed: Bot token or default telegram group not configured');
            return 1;
        }

        // Ambil ND yang masih loss dan belum online
        $lossReports = LosReport::where('is_reported', false)
            ->join('monet_data', 'los_reports.nomor_internet', '=', 'monet_data.calling_station_id')
            ->where('monet_data.status', 'LOS')
            ->select('los_reports.*')
            ->get();

        if ($lossReports->isEmpty()) {
            $this->info('Tidak ada loss yang perlu dilaporkan.');
            return 0;
        }

        // Kirim ke Telegram via controller
        $controller = new LosReportController();
        $successCount = 0;
        foreach ($lossReports as $report) {
            if ($controller->sendToTelegram($report)) {
                $successCount++;
            }
        }
        
        $this->info("Laporan loss berhasil dikirim ke Telegram. Total: {$successCount}/{$lossReports->count()}");
        Log::info("Scheduled loss report sent", [
            'success_count' => $successCount,
            'total_reports' => $lossReports->count(),
            'group_name' => $defaultGroup->name
        ]);
        
        return 0;
    }
}
