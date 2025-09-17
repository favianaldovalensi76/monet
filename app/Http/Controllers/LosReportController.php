<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LosReport;
use App\Models\MonetData; // Pastikan model ini diimpor
use App\Models\BotSetting;
use App\Models\TelegramGroup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client; // Untuk Telegram Bot
use PhpOffice\PhpSpreadsheet\Spreadsheet; // Untuk Excel
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse; // Untuk streaming file Excel

class LosReportController extends Controller
{
    /**
     * Kirim laporan loss ke Telegram untuk 1 report.
     * @param \App\Models\LosReport $report
     * @return bool
     */
    public function sendToTelegram($report)
    {
        $telegramBotToken = BotSetting::getTelegramBotToken();
        $defaultGroup = TelegramGroup::getDefault();
        
        if (!$telegramBotToken || !$defaultGroup) {
            Log::error('Token bot atau Grup Telegram default tidak dikonfigurasi.');
            return false;
        }
        
        $client = new \GuzzleHttp\Client();
        $message = "*Laporan LOS Terbaru:*\n"
            . "ND INET: " . $report->nomor_internet . "\n"
            . "Wilayah: " . ($report->monetData && $report->monetData->location ? $report->monetData->location : '-') . "\n"
            . "Status: " . ($report->monetData && $report->monetData->status ? $report->monetData->status : '-') . "\n"
            . "Alasan TL: " . ($report->keterangan_LOS ? $report->keterangan_LOS: '(Belum ada)') . "\n"
            . "Waktu Terdeteksi: " . ($report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i') : '-') . "\n";
        try {
            $response = $client->post("https://api.telegram.org/bot{$telegramBotToken}/sendMessage", [
                'json' => [
                    'chat_id' => $defaultGroup->chat_id,
                    'text' => $message,
                    'parse_mode' => 'Markdown',
                ]
            ]);
            if ($response->getStatusCode() == 200) {
                $report->is_reported = true;
                $report->waktu_dilaporkan = now();
                $report->save();
                return true;
            }
        } catch (\Exception $e) {
            Log::error('Gagal kirim Telegram: ' . $e->getMessage());
        }
        return false;
    }
    public function index(Request $request)
    {
        $query = LosReport::query();

        // Filter berdasarkan Status Laporan
        if ($request->filled('status_laporan') && $request->status_laporan !== 'Semua') {
            if ($request->status_laporan == 'Belum Dilaporkan') {
                $query->where('is_reported', false);
            } elseif ($request->status_laporan == 'Sudah Dilaporkan') {
                $query->where('is_reported', true);
            }
        }

        // Join monet_data to get id_customer as nd_inet_number

        // Filter berdasarkan Waktu Pelaporan
        if ($request->filled('waktu_pelaporan')) {
            try {
                $date = Carbon::parse($request->waktu_pelaporan)->toDateString();
                $query->whereDate('waktu_dilaporkan', $date);
            } catch (\Exception $e) {
                Log::warning("Invalid date format for waktu_pelaporan: " . $request->waktu_pelaporan);
            }
        }

        // PENTING: Hanya tampilkan LOS reports yang device-nya masih dalam status LOS
        $query->whereHas('monetData', function($q) {
            $q->where('status', 'LOS');
        });

        // Join monet_data to get id_customer as nd_inet_number
        $query->leftJoin('monet_data', 'los_reports.nomor_internet', '=', 'monet_data.id_customer')
              ->addSelect('los_reports.*', 'monet_data.id_customer as nd_inet_number');

        $losReports = $query->orderBy('waktu_terdeteksi', 'desc')->paginate(10);

        // Debug logging
        Log::info("LOS Reports pagination info - Total: " . $losReports->total() . 
                  ", Current page: " . $losReports->currentPage() . 
                  ", Per page: " . $losReports->perPage() .
                  ", Last page: " . $losReports->lastPage());
        Log::info("Applied filters - status_laporan: " . ($request->status_laporan ?? 'none') . 
                  ", search_ndinet: " . ($request->search_ndinet ?? 'none') . 
                  ", waktu_pelaporan: " . ($request->waktu_pelaporan ?? 'none'));

        // Fallback TL Bertugas dan waktu_terdeteksi jika kosong
        $tlMapping = [
            'KEBUMEN' => ['ridwan_ds DS', 'deniuwouwooo', 'Mufti135'],
            'GOMBONG' => ['ridwan_ds', 'deniuwouwooo', 'Mufti135'],
            'KAK' => ['ridwan_ds', 'deniuwouwooo', 'Mufti135'],
            'KBM' =>['ridwan_ds', 'deniuwouwooo', 'Mufti135'],
            'KTW' =>['ridwan_ds', 'deniuwouwooo', 'Mufti135'],
            'MAGELANG' => ['tegarhuda', 'Hamba_Alloh_Yang_Dhoif', 'mas_sondol'],
            'MGE' => ['tegarhuda', 'Hamba_Alloh_Yang_Dhoif', 'mas_sondol'],
            'MTY' => ['tegarhuda', 'Hamba_Alloh_Yang_Dhoif', 'mas_sondol'],
            'MUNTILAN' => ['Candranaresh', 'ratno135', 'milkasekaralea'],
            'SWT' => ['Candranaresh', 'ratno135', 'Milkasekaralea'],
            'MUN' => ['Candranaresh', 'ratno135', 'Milkasekaralea'],
            'MNK' => ['Candranaresh', 'ratno135', 'Milkasekaralea'],
            'PURWOREJO' => ['Candranaresh', 'Cilapop', 'ilhamjatisatria'],
            'PWJ' => ['Candranaresh', 'Cilapop', 'ilhamjatisatria'],
            'KTA' => ['Candranaresh', 'Cilapop', 'ilhamjatisatria'],
            'TEMANGGUNG' => ['ian_90', 'andiwk', 'PERTAMINA_DEX'],
            'TEM' => ['ian_90', 'andiwk', 'PERTAMINA_DEX'],
            'PRN' =>  ['ian_90', 'andiwk', 'PERTAMINA_DEX'],
            'WONOSOBO' =>  ['ian_90', 'andiwk', 'PERTAMINA_DEX'],
            'WOS' =>  ['ian_90', 'andiwk', '@PERTAMINA_DEX'],
        ];

        foreach ($losReports as $report) {
            if (empty($report->tl_bertugas)) {
                $wilayahRaw = strtoupper(trim($report->monetData->witel ?? $report->monetData->location ?? ''));
                $mapping = [
                    'KAK' => 'KEBUMEN',
                    'KBM' => 'KEBUMEN', 
                    'KTW' => 'GOMBONG',
                    'MGE' => 'MAGELANG',
                    'MTY' => 'MAGELANG',
                    'SWT' => 'MUNTILAN',
                    'MUN' => 'MUNTILAN',
                    'MNK' => 'MUNTILAN',
                    'PWJ' => 'PURWOREJO',
                    'KTA' => 'PURWOREJO',
                    'TEM' => 'TEMANGGUNG',
                    'PRN' => 'TEMANGGUNG',
                    'WOS' => 'WONOSOBO',
                ];
                $wilayah = $mapping[$wilayahRaw] ?? $wilayahRaw;
                if (isset($tlMapping[$wilayah])) {
                    $tList = $tlMapping[$wilayah];
                    // Join all TL names in order, separated by comma
                    // Add '@' prefix to each TL name and join
                    $report->tl_bertugas = implode(', ', array_map(fn($name) => '@' . $name, $tList));
                } else {
                    $report->tl_bertugas = 'TL Tidak Diketahui';
                }
            }
            // Fallback waktu_terdeteksi dari MonetData jika null
            if (empty($report->waktu_terdeteksi) && $report->monetData && $report->monetData->acct_start_time) {
                $report->waktu_terdeteksi = Carbon::parse($report->monetData->acct_start_time);
            }
        }

        return view('laporan_los', compact('losReports'));
    }

    public function updateAlasanApi(Request $request, $id)
    {
        $request->validate([
            'keterangan_los' => 'nullable|string|max:255',
        ]);

        $losReport = LosReport::find($id);

        if (!$losReport) {
            return response()->json(['success' => false, 'message' => 'Laporan tidak ditemukan.'], 404);
        }

        $losReport->keterangan_los = $request->keterangan_los;
        $losReport->save();

        return response()->json(['success' => true, 'message' => 'Alasan berhasil diperbarui.', 'report' => $losReport]);
    }

    public function getUnreportedReportsApi()
    {
        // Mengambil laporan yang statusnya 'LOS' di monet_data DAN belum dilaporkan
        $unreportedLos = LosReport::where('is_reported', false)
                            ->join('monet_data', 'los_reports.nomor_internet', '=', 'monet_data.calling_station_id')
                            ->where('monet_data.status', 'LOS')
                            ->select('los_reports.*', 'monet_data.location', 'monet_data.status', 'monet_data.last_seen')
                            ->get();

        // Simulasi data TL Bertugas, karena tidak ada di database saat ini
        $tlNames = ['Budi Santoso', 'Citra Dewi', 'Fina Lestari', 'Bayu Samudra', 'Santi Dewi', 'Gita Saraswati'];

        $unreportedLos = $unreportedLos->map(function ($report) use ($tlNames) {
            $report->tl_bertugas = $tlNames[array_rand($tlNames)]; // Random TL for simulation
            $report->waktu_terdeteksi = Carbon::parse($report->last_seen)->format('d/m/Y H:i'); // Format waktu
            return $report;
        });

        return response()->json($unreportedLos);
    }

    public function kirimBotApi(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer|exists:telegram_groups,id',
            'message' => 'required|string',
            'report_ids' => 'required|array', // Array of LosReport IDs
            'report_ids.*' => 'integer|exists:los_reports,id',
        ]);

        $telegramBotToken = BotSetting::getTelegramBotToken();
        $telegramGroup = TelegramGroup::find($request->group_id);

        if (!$telegramBotToken || !$telegramGroup || !$telegramGroup->is_active) {
            return response()->json(['success' => false, 'message' => 'Token bot atau grup Telegram tidak dikonfigurasi dengan benar.'], 500);
        }

        $client = new Client();
        try {
            $response = $client->post("https://api.telegram.org/bot{$telegramBotToken}/sendMessage", [
                'json' => [
                    'chat_id' => $telegramGroup->chat_id,
                    'text' => $request->message,
                    'parse_mode' => 'Markdown', // Atau HTML
                ]
            ]);

            if ($response->getStatusCode() == 200) {
                // Tandai laporan sebagai sudah dilaporkan
                LosReport::whereIn('id', $request->report_ids)->update([
                    'is_reported' => true,
                    'waktu_dilaporkan' => now(),
                ]);
                return response()->json(['success' => true, 'message' => 'Laporan berhasil dikirim ke grup Telegram!']);
            } else {
                $body = json_decode($response->getBody()->getContents(), true);
                return response()->json(['success' => false, 'message' => 'Gagal mengirim laporan ke Telegram: ' . ($body['description'] ?? 'Unknown error')], 500);
            }
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat mengirim laporan ke Telegram: ' . $e->getMessage()], 500);
        }
    }

    public function exportExcel()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan Loss');

        // Header Kolom
        $headers = [
            'ND INET', 'Wilayah', 'TL Bertugas', 'Status Monnet', 'Alasan TL',
            'Waktu Terdeteksi', 'Waktu Dilaporkan (via Bot)'
        ];
        $sheet->fromArray($headers, null, 'A1');

        // Ambil data laporan loss (filter sesuai kebutuhan, misal yang belum dilaporkan atau semua)
        $losReports = LosReport::with('monetData')
                            ->where('is_reported', false) // Contoh: hanya yang belum dilaporkan
                            ->get();

        $rowData = [];
        foreach ($losReports as $report) {
            $rowData[] = [
                $report->nomor_internet,
                $report->monetData->location ?? 'N/A', // Ambil dari relasi
                $report->tl_bertugas ?? 'N/A', // Data TL perlu dari sumber lain/manual
                $report->monetData->status ?? 'N/A',
                $report->keterangan_los ?? '(Belum ada)',
                $report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i') : 'N/A',
                $report->waktu_dilaporkan ? $report->waktu_dilaporkan->format('d/m/Y H:i') : '(Belum Dilaporkan)',
            ];
        }

        $sheet->fromArray($rowData, null, 'A2');

        // Style header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E4002B']], // Telkom Red
            'borders' => ['allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray($headerStyle);

        // Auto size columns
        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = 'laporan_loss_' . Carbon::now()->format('Ymd_His') . '.xlsx';

        $response = new StreamedResponse(function () use ($writer) {
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment;filename="' . $fileName . '"');
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * API untuk mendapatkan data laporan LOS yang akan dikirim ke Telegram
     */
    public function getDataForTelegramApi(Request $request)
    {
        // Ambil data yang belum dilaporkan (otomatis)
        $unreportedQuery = LosReport::with('monetData')
            ->where('is_reported', false)
            ->whereHas('monetData', function($q) {
                $q->where('status', 'LOS');
            });

        // Ambil data yang sudah dilaporkan tapi masih LOS (manual/tambahan)
        $reportedStillLosQuery = LosReport::with('monetData')
            ->where('is_reported', true)
            ->whereHas('monetData', function($q) {
                $q->where('status', 'LOS');
            });

        $unreported = $unreportedQuery->get();
        $reportedStillLos = $reportedStillLosQuery->get();

        // Generate preview message
        $previewMessage = $this->generateTelegramMessage($unreported, $reportedStillLos);

        return response()->json([
            'success' => true,
            'data' => [
                'unreported' => $unreported,
                'reported_still_los' => $reportedStillLos,
                'preview_message' => $previewMessage
            ]
        ]);
    }

    /**
     * API untuk mengirim batch laporan ke Telegram
     */
    public function sendBatchToTelegramApi(Request $request)
    {
        $request->validate([
            'group_id' => 'required|integer|exists:telegram_groups,id',
            'unreported_ids' => 'array',
            'unreported_ids.*' => 'integer|exists:los_reports,id',
            'reported_still_los_ids' => 'array',
            'reported_still_los_ids.*' => 'integer|exists:los_reports,id',
            'custom_message' => 'nullable|string'
        ]);

        // Gunakan method yang sudah diperbaiki
        $telegramBotToken = BotSetting::getTelegramBotToken();
        $telegramGroup = TelegramGroup::find($request->group_id);

        // Debug logging
        Log::info('Telegram Bot Debug', [
            'token_exists' => !empty($telegramBotToken),
            'token_clean' => $telegramBotToken ? substr($telegramBotToken, 0, 10) . '...' : 'null',
            'group_id' => $request->group_id,
            'group_name' => $telegramGroup ? $telegramGroup->name : 'Not found',
            'chat_id' => $telegramGroup ? $telegramGroup->chat_id : null
        ]);

        if (!$telegramBotToken || !$telegramGroup || !$telegramGroup->is_active) {
            Log::error('Telegram config missing', [
                'token_exists' => !empty($telegramBotToken),
                'group_exists' => !empty($telegramGroup),
                'group_active' => $telegramGroup ? $telegramGroup->is_active : false,
                'group_id' => $request->group_id
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Token bot atau grup Telegram tidak dikonfigurasi atau tidak aktif. Group ID: ' . $request->group_id
            ], 500);
        }

        // Ambil data laporan
        $unreportedIds = $request->unreported_ids ?? [];
        $reportedStillLosIds = $request->reported_still_los_ids ?? [];

        $unreported = LosReport::with('monetData')->whereIn('id', $unreportedIds)->get();
        $reportedStillLos = LosReport::with('monetData')->whereIn('id', $reportedStillLosIds)->get();

        // Generate message
        $message = $request->custom_message ?: $this->generateTelegramMessage($unreported, $reportedStillLos);

        // Debug message content
        Log::info('Telegram message to send', [
            'chat_id' => $telegramGroup->chat_id,
            'group_name' => $telegramGroup->name,
            'message_length' => strlen($message),
            'unreported_count' => count($unreportedIds),
            'reported_still_los_count' => count($reportedStillLosIds)
        ]);

        $client = new Client();
        try {
            // Pastikan URL dibuat dengan benar tanpa karakter tambahan
            $url = "https://api.telegram.org/bot{$telegramBotToken}/sendMessage";
            
            Log::info('Telegram API URL', [
                'url' => $url,
                'chat_id' => $telegramGroup->chat_id
            ]);

            $response = $client->post($url, [
                'json' => [
                    'chat_id' => $telegramGroup->chat_id,
                    'text' => $message,
                    'parse_mode' => 'Markdown',
                ],
                'timeout' => 30, // 30 second timeout
                'connect_timeout' => 10 // 10 second connect timeout
            ]);

            $responseBody = $response->getBody()->getContents();
            Log::info('Telegram API Response', [
                'status_code' => $response->getStatusCode(),
                'response_body' => $responseBody
            ]);

            if ($response->getStatusCode() == 200) {
                // Update status laporan yang belum dilaporkan menjadi sudah dilaporkan
                if (!empty($unreportedIds)) {
                    LosReport::whereIn('id', $unreportedIds)->update([
                        'is_reported' => true,
                        'waktu_dilaporkan' => now(),
                    ]);
                }

                // Update waktu_dilaporkan untuk laporan yang dikirim ulang (reported_still_los)
                if (!empty($reportedStillLosIds)) {
                    LosReport::whereIn('id', $reportedStillLosIds)->update([
                        'waktu_dilaporkan' => now(),
                    ]);
                    Log::info('Updated waktu_dilaporkan for reported_still_los reports', [
                        'ids' => $reportedStillLosIds,
                        'new_waktu_dilaporkan' => now()
                    ]);
                }

                // Log activity untuk semua laporan yang dikirim
                $allIds = array_merge($unreportedIds, $reportedStillLosIds);
                
                return response()->json([
                    'success' => true, 
                    'message' => 'Laporan berhasil dikirim ke grup Telegram!',
                    'sent_count' => count($allIds)
                ]);
            } else {
                $body = json_decode($responseBody, true);
                Log::error('Telegram API Error', [
                    'status_code' => $response->getStatusCode(),
                    'response_body' => $body
                ]);
                
                return response()->json([
                    'success' => false, 
                    'message' => 'Gagal mengirim ke Telegram: ' . ($body['description'] ?? 'Unknown error')
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('Telegram send exception', [
                'error' => $e->getMessage(),
                'chat_id' => $telegramGroup->chat_id,
                'token_prefix' => substr($telegramBotToken, 0, 10) . '...',
                'exception_type' => get_class($e)
            ]);
            
            return response()->json([
                'success' => false, 
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API untuk mengirim batch laporan ke MULTIPLE grup Telegram secara bersamaan
     */
    public function sendToMultipleTelegramApi(Request $request)
    {
        $request->validate([
            'group_ids' => 'required|array|min:1',
            'group_ids.*' => 'integer|exists:telegram_groups,id',
            'unreported_ids' => 'array',
            'unreported_ids.*' => 'integer|exists:los_reports,id',
            'reported_still_los_ids' => 'array',
            'reported_still_los_ids.*' => 'integer|exists:los_reports,id',
            'custom_message' => 'nullable|string'
        ]);

        $telegramBotToken = BotSetting::getTelegramBotToken();
        $groupIds = $request->group_ids;
        $telegramGroups = TelegramGroup::whereIn('id', $groupIds)->where('is_active', true)->get();

        // Debug logging
        Log::info('Multiple Telegram Groups Send Debug', [
            'token_exists' => !empty($telegramBotToken),
            'requested_group_ids' => $groupIds,
            'found_groups_count' => $telegramGroups->count(),
            'groups_names' => $telegramGroups->pluck('name')->toArray()
        ]);

        if (!$telegramBotToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token bot Telegram tidak dikonfigurasi.'
            ], 500);
        }

        if ($telegramGroups->count() !== count($groupIds)) {
            $missingIds = array_diff($groupIds, $telegramGroups->pluck('id')->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Beberapa grup tidak ditemukan atau tidak aktif. ID: ' . implode(', ', $missingIds)
            ], 400);
        }

        // Ambil data laporan
        $unreportedIds = $request->unreported_ids ?? [];
        $reportedStillLosIds = $request->reported_still_los_ids ?? [];

        $unreported = LosReport::with('monetData')->whereIn('id', $unreportedIds)->get();
        $reportedStillLos = LosReport::with('monetData')->whereIn('id', $reportedStillLosIds)->get();

        // Generate message
        $message = $request->custom_message ?: $this->generateTelegramMessage($unreported, $reportedStillLos);

        // Hasil pengiriman
        $results = [];
        $successCount = 0;
        $failedGroups = [];

        $client = new Client();
        
        // Kirim ke setiap grup secara bersamaan (parallel processing)
        foreach ($telegramGroups as $group) {
            try {
                $url = "https://api.telegram.org/bot{$telegramBotToken}/sendMessage";
                
                Log::info('Sending to group', [
                    'group_id' => $group->id,
                    'group_name' => $group->name,
                    'chat_id' => $group->chat_id,
                    'message_length' => strlen($message)
                ]);

                $response = $client->post($url, [
                    'json' => [
                        'chat_id' => $group->chat_id,
                        'text' => $message,
                        'parse_mode' => 'Markdown',
                    ],
                    'timeout' => 30,
                    'connect_timeout' => 10
                ]);

                if ($response->getStatusCode() == 200) {
                    $successCount++;
                    $results[] = [
                        'group_id' => $group->id,
                        'group_name' => $group->name,
                        'status' => 'success',
                        'message' => 'Berhasil terkirim'
                    ];
                    
                    Log::info('Successfully sent to group', [
                        'group_id' => $group->id,
                        'group_name' => $group->name
                    ]);
                } else {
                    $failedGroups[] = $group->name;
                    $results[] = [
                        'group_id' => $group->id,
                        'group_name' => $group->name,
                        'status' => 'failed',
                        'message' => 'HTTP ' . $response->getStatusCode()
                    ];
                }
            } catch (\Exception $e) {
                $failedGroups[] = $group->name;
                $results[] = [
                    'group_id' => $group->id,
                    'group_name' => $group->name,
                    'status' => 'failed',
                    'message' => $e->getMessage()
                ];
                
                Log::error('Failed to send to group', [
                    'group_id' => $group->id,
                    'group_name' => $group->name,
                    'error' => $e->getMessage()
                ]);
            }
        }

        // Update status laporan hanya jika minimal 1 grup berhasil
        if ($successCount > 0) {
            // Update status laporan yang belum dilaporkan menjadi sudah dilaporkan
            if (!empty($unreportedIds)) {
                LosReport::whereIn('id', $unreportedIds)->update([
                    'is_reported' => true,
                    'waktu_dilaporkan' => now(),
                ]);
            }

            // Update waktu_dilaporkan untuk laporan yang dikirim ulang
            if (!empty($reportedStillLosIds)) {
                LosReport::whereIn('id', $reportedStillLosIds)->update([
                    'waktu_dilaporkan' => now(),
                ]);
            }
        }

        // Generate response message
        $totalReports = count($unreportedIds) + count($reportedStillLosIds);
        
        if ($successCount === count($groupIds)) {
            // Semua grup berhasil
            return response()->json([
                'success' => true,
                'message' => "Laporan berhasil dikirim ke semua grup Telegram!",
                'sent_count' => $totalReports,
                'groups_count' => $successCount,
                'details' => $results
            ]);
        } else if ($successCount > 0) {
            // Sebagian grup berhasil
            $failedGroupsList = implode(', ', $failedGroups);
            return response()->json([
                'success' => true,
                'message' => "Laporan berhasil dikirim ke {$successCount} dari " . count($groupIds) . " grup. Gagal: {$failedGroupsList}",
                'sent_count' => $totalReports,
                'groups_count' => $successCount,
                'details' => $results
            ]);
        } else {
            // Semua grup gagal
            return response()->json([
                'success' => false,
                'message' => "Gagal mengirim ke semua grup Telegram. Periksa konfigurasi bot dan grup.",
                'details' => $results
            ], 500);
        }
    }

    /**
     * Generate formatted message for Telegram
     */
    private function generateTelegramMessage($unreported, $reportedStillLos)
    {
        // Gunakan waktu WIB saat pesan dibuat (waktu sekarang)
        $currentTime = now()->timezone('Asia/Jakarta');
        $message = "🚨 *LAPORAN JARINGAN LOS*\n";
        $message .= "📅 Waktu Laporan: " . $currentTime->format('d/m/Y H:i') . " WIB\n\n";

        if ($unreported->count() > 0) {
            $message .= "⚠️ *BARU TERDETEKSI LOS:*\n";
            foreach ($unreported as $index => $report) {
                $ndInet = $report->monetData->tl_nd_inet ?? $report->nomor_internet ?? 'N/A';
                $wilayah = $this->getFormattedWitel($report->monetData->witel ?? $report->monetData->location ?? 'N/A');
                $tlBertugas = $report->tl_bertugas ?? $this->getTlBertugas($wilayah);
                // Escape underscores for Markdown
                $tlBertugas = str_replace('_', '\_', $tlBertugas);
                $alasan = $report->keterangan_los ?? '(Belum diisi TL)';
                $waktuDeteksi = $report->waktu_terdeteksi ? 
                    $report->waktu_terdeteksi->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 
                    ($report->monetData->acct_start_time ? Carbon::parse($report->monetData->acct_start_time)->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'N/A');

                $message .= ($index + 1) . ". *ND INET:* {$ndInet}\n";
                $message .= "   *Wilayah:* {$wilayah}\n";
                $message .= "   *TL Bertugas:* {$tlBertugas}\n";
                $message .= "   *Alasan:* {$alasan}\n";
                $message .= "   *Terdeteksi:* {$waktuDeteksi} WIB\n\n";
            }
        }

        if ($reportedStillLos->count() > 0) {
            $message .= "🔄 *MASIH LOS (Update Status):*\n";
            foreach ($reportedStillLos as $index => $report) {
                $ndInet = $report->monetData->tl_nd_inet ?? $report->nomor_internet ?? 'N/A';
                $wilayah = $this->getFormattedWitel($report->monetData->witel ?? $report->monetData->location ?? 'N/A');
                $tlBertugas = $report->tl_bertugas ?? $this->getTlBertugas($wilayah);
                // Escape underscores for Markdown
                $tlBertugas = str_replace('_', '\_', $tlBertugas);
                $alasan = $report->keterangan_los ?? '(Belum diisi TL)';
                $waktuPertamaDilaporkan = $report->waktu_dilaporkan ? 
                    $report->waktu_dilaporkan->timezone('Asia/Jakarta')->format('d/m/Y H:i') : 'N/A';

                $message .= ($index + 1) . ". *ND INET:* {$ndInet}\n";
                $message .= "   *Wilayah:* {$wilayah}\n";
                $message .= "   *TL Bertugas:* {$tlBertugas}\n";
                $message .= "   *Alasan:* {$alasan}\n";
                $message .= "   *Pertama Dilaporkan:* {$waktuPertamaDilaporkan} WIB\n\n";
            }
        }

        if ($unreported->count() == 0 && $reportedStillLos->count() == 0) {
            $message .= "✅ *Tidak ada laporan LOS saat ini.*\n\n";
        }

        $message .= "---\n";
        $message .= "💡 _Dikirim otomatis pada " . $currentTime->format('d/m/Y H:i:s') . " WIB_\n";
        $message .= "🤖 _Bot Laporan LOS - Real Time Monitoring_";

        return $message;
    }

    /**
     * Helper untuk mendapatkan TL bertugas berdasarkan wilayah
     */
    private function getTlBertugas($wilayah)
    {
        $tlMapping = [
            'KEBUMEN' => ['@ridwan_ds DS', '@deniuwouwooo', '@Mufti135'],
            'GOMBONG' => ['@ridwan_ds', '@deniuwouwooo', '@Mufti135'],
            'KAK' => ['@ridwan_ds', '@deniuwouwooo', '@Mufti135'],
            'KBM' => ['@ridwan_ds', '@deniuwouwooo', '@Mufti135'],
            'KTW' => ['@ridwan_ds', '@deniuwouwooo', '@Mufti135'],
            'MAGELANG' => ['@tegarhuda', '@Hamba_Alloh_Yang_Dhoif', '@mas_sondol'],
            'MGE' => ['@tegarhuda', '@Hamba_Alloh_Yang_Dhoif', '@mas_sondol'],
            'MTY' => ['@tegarhuda', '@Hamba_Alloh_Yang_Dhoif', '@mas_sondol'],
            'MUNTILAN' => ['@Candranaresh', '@ratno135', '@milkasekaralea'],
            'SWT' => ['@Candranaresh', '@ratno135', '@milkasekaralea'],
            'MUN' => ['@Candranaresh', '@ratno135', '@milkasekaralea'],
            'MNK' => ['@Candranaresh', '@ratno135', '@milkasekaralea'],
            'PURWOREJO' => ['@Candranaresh', '@Cilapop', '@ilhamjatisatria'],
            'PWJ' => ['@Candranaresh', '@Cilapop', '@ilhamjatisatria'],
            'KTA' => ['@Candranaresh', '@Cilapop', '@ilhamjatisatria'],
            'TEMANGGUNG' => ['@ian_90', '@andiwk', '@PERTAMINA_DEX'],
            'TEM' => ['@ian_90', '@andiwk', '@PERTAMINA_DEX'],
            'PRN' => ['@ian_90', '@andiwk', '@PERTAMINA_DEX'],
            'WONOSOBO' => ['@ian_90', '@andiwk', '@PERTAMINA_DEX'],
            'WOS' => ['@ian_90', '@andiwk', '@PERTAMINA_DEX'],
        ];

        if (isset($tlMapping[$wilayah])) {
            return implode(', ', $tlMapping[$wilayah]);
        }
        
        return '@TL_Tidak_Diketahui';
    }

    /**
     * Helper untuk format wilayah
     */
    private function getFormattedWitel($witel)
    {
        $mapping = [
            'KAK' => 'KEBUMEN',
            'KBM' => 'KEBUMEN', 
            'KTW' => 'GOMBONG',
            'MGE' => 'MAGELANG',
            'MTY' => 'MAGELANG',
            'SWT' => 'MUNTILAN',
            'MUN' => 'MUNTILAN',
            'MNK' => 'MUNTILAN',
            'PWJ' => 'PURWOREJO',
            'KTA' => 'PURWOREJO',
            'TEM' => 'TEMANGGUNG',
            'PRN' => 'TEMANGGUNG',
            'WOS' => 'WONOSOBO',
        ];

        $witelUpper = strtoupper(trim($witel));
        return $mapping[$witelUpper] ?? $witelUpper;
    }
}

