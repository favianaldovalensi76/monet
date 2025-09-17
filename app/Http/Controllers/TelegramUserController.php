<?php

namespace App\Http\Controllers;

use App\Models\TelegramUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TelegramUserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TelegramUser::query();

        // Filter pencarian
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('username', 'like', $searchTerm)
                  ->orWhere('display_name', 'like', $searchTerm)
                  ->orWhere('full_name', 'like', $searchTerm);
            });
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $telegramUsers = $query->latest()->paginate(15);

        return view('telegram_users.index', compact('telegramUsers'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('telegram_users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255', 'unique:telegram_users,username'],
            'display_name' => ['nullable', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        TelegramUser::create([
            'username' => $request->username,
            'display_name' => $request->display_name,
            'full_name' => $request->full_name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('telegram_users.index')
            ->with('success', 'Username Telegram berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TelegramUser $telegramUser)
    {
        return view('telegram_users.show', compact('telegramUser'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TelegramUser $telegramUser)
    {
        return view('telegram_users.edit', compact('telegramUser'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TelegramUser $telegramUser)
    {
        $request->validate([
            'username' => ['required', 'string', 'max:255', Rule::unique('telegram_users')->ignore($telegramUser->id)],
            'display_name' => ['nullable', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $telegramUser->update([
            'username' => $request->username,
            'display_name' => $request->display_name,
            'full_name' => $request->full_name,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('telegram_users.index')
            ->with('success', 'Username Telegram berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TelegramUser $telegramUser)
    {
        $telegramUser->delete();

        return redirect()->route('telegram_users.index')
            ->with('success', 'Username Telegram berhasil dihapus!');
    }

    /**
     * API untuk mendapatkan list username telegram aktif (untuk select option)
     */
    public function getActiveUsernamesApi()
    {
        $users = TelegramUser::active()
            ->select('id', 'username', 'display_name', 'full_name')
            ->orderBy('username')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $users
        ]);
    }

    /**
     * API untuk toggle status aktif/nonaktif
     */
    public function toggleStatusApi(Request $request, TelegramUser $telegramUser)
    {
        $request->validate([
            'is_active' => 'required|boolean'
        ]);

        $telegramUser->update([
            'is_active' => $request->is_active
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diubah',
            'data' => [
                'id' => $telegramUser->id,
                'is_active' => $telegramUser->is_active
            ]
        ]);
    }
}
