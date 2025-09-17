<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\BotSetting;
use App\Models\TelegramGroup;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;
use App\Http\Controllers\Controller;

class BotSettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    /**
     * Display bot settings page
     */
    public function index()
    {
        $botToken = BotSetting::getValue('telegram_bot_token', '');
        $telegramGroups = TelegramGroup::all();
        
        return view('pages.pengaturan_bot', compact('botToken', 'telegramGroups'));
    }

    /**
     * Update bot token
     */
    public function updateToken(Request $request)
    {
        $request->validate([
            'bot_token' => 'required|string|max:255',
        ]);

        BotSetting::setValue('telegram_bot_token', $request->bot_token, 'Token bot Telegram untuk mengirim pesan');

        return redirect()->route('pengaturan_bot')->with('success', 'Token bot berhasil diperbarui!');
    }

    /**
     * Test bot connection
     */
    public function testConnection(Request $request)
    {
        $telegramBotToken = BotSetting::getValue('telegram_bot_token');
        
        if (!$telegramBotToken) {
            return response()->json([
                'success' => false,
                'message' => 'Token bot Telegram belum dikonfigurasi'
            ]);
        }

        try {
            $client = new Client();
            $response = $client->get("https://api.telegram.org/bot{$telegramBotToken}/getMe");
            
            if ($response->getStatusCode() == 200) {
                $botInfo = json_decode($response->getBody()->getContents(), true);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Koneksi bot berhasil!',
                    'bot_info' => $botInfo['result']
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Telegram bot test failed', [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghubungi bot Telegram: ' . $e->getMessage()
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Koneksi gagal'
        ]);
    }

    /**
     * Store new telegram group
     */
    public function storeGroup(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'chat_id' => 'required|string|max:255|unique:telegram_groups,chat_id',
            'description' => 'nullable|string|max:500',
            'is_default' => 'boolean'
        ]);

        // If setting as default, remove default from other groups
        if ($request->has('is_default')) {
            TelegramGroup::where('is_default', true)->update(['is_default' => false]);
        }

        TelegramGroup::create([
            'name' => $request->name,
            'chat_id' => $request->chat_id,
            'description' => $request->description,
            'is_default' => $request->has('is_default'),
            'is_active' => true
        ]);

        return redirect()->route('pengaturan_bot')->with('success', 'Grup Telegram berhasil ditambahkan!');
    }

    /**
     * Update telegram group
     */
    public function updateGroup(Request $request, TelegramGroup $group)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'chat_id' => 'required|string|max:255|unique:telegram_groups,chat_id,' . $group->id,
            'description' => 'nullable|string|max:500',
            'is_default' => 'boolean'
        ]);

        // If setting as default, remove default from other groups
        if ($request->has('is_default')) {
            TelegramGroup::where('is_default', true)->where('id', '!=', $group->id)->update(['is_default' => false]);
        }

        $group->update([
            'name' => $request->name,
            'chat_id' => $request->chat_id,
            'description' => $request->description,
            'is_default' => $request->has('is_default'),
            'is_active' => true
        ]);

        return redirect()->route('pengaturan_bot')->with('success', 'Grup Telegram berhasil diperbarui!');
    }

    /**
     * Delete telegram group
     */
    public function destroyGroup(TelegramGroup $group)
    {
        if ($group->is_default && TelegramGroup::where('is_default', true)->count() <= 1) {
            return redirect()->route('pengaturan_bot')->with('error', 'Tidak dapat menghapus grup default terakhir!');
        }

        $group->delete();

        return redirect()->route('pengaturan_bot')->with('success', 'Grup Telegram berhasil dihapus!');
    }

    /**
     * Get telegram groups API (for AJAX)
     */
    public function getTelegramGroupsApi()
    {
        $groups = TelegramGroup::where('is_active', true)->get();
        return response()->json($groups);
    }
}
