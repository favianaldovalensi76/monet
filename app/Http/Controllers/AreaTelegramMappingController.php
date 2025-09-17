<?php

namespace App\Http\Controllers;

use App\Models\AreaTelegramMapping;
use App\Models\TelegramUser;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AreaTelegramMappingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = AreaTelegramMapping::query();

        // Filter pencarian
        if ($request->filled('search')) {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('wilayah', 'like', $searchTerm)
                  ->orWhere('kecamatan', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Filter wilayah
        if ($request->filled('wilayah')) {
            $query->where('wilayah', $request->wilayah);
        }

        // Filter status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $areaMappings = $query->latest()->paginate(15);

        // Mendapatkan daftar wilayah untuk filter dropdown
        $wilayahList = AreaTelegramMapping::distinct()->orderBy('wilayah')->pluck('wilayah');

        return view('area_telegram_mapping.index', compact('areaMappings', 'wilayahList'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $telegramUsers = TelegramUser::active()->orderBy('username')->get();
        return view('area_telegram_mapping.create', compact('telegramUsers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'wilayah' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'telegram_usernames' => ['required', 'array', 'min:1'],
            'telegram_usernames.*' => ['required', 'string', 'exists:telegram_users,username'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ], [
            'wilayah.required' => 'Wilayah harus diisi',
            'kecamatan.required' => 'Kecamatan harus diisi',
            'telegram_usernames.required' => 'Minimal harus ada satu username Telegram',
            'telegram_usernames.*.exists' => 'Username Telegram tidak valid',
        ]);

        // Validasi unique combination wilayah + kecamatan
        $exists = AreaTelegramMapping::where('wilayah', $request->wilayah)
            ->where('kecamatan', $request->kecamatan)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'kecamatan' => 'Kombinasi wilayah dan kecamatan sudah ada.'
            ])->withInput();
        }

        AreaTelegramMapping::create([
            'wilayah' => $request->wilayah,
            'kecamatan' => $request->kecamatan,
            'telegram_usernames' => $request->telegram_usernames,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('area_telegram_mapping.index')
            ->with('success', 'Mapping area telegram berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(AreaTelegramMapping $areaTelegramMapping)
    {
        return view('area_telegram_mapping.show', compact('areaTelegramMapping'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(AreaTelegramMapping $areaTelegramMapping)
    {
        $telegramUsers = TelegramUser::active()->orderBy('username')->get();
        return view('area_telegram_mapping.edit', compact('areaTelegramMapping', 'telegramUsers'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AreaTelegramMapping $areaTelegramMapping)
    {
        $request->validate([
            'wilayah' => ['required', 'string', 'max:255'],
            'kecamatan' => ['required', 'string', 'max:255'],
            'telegram_usernames' => ['required', 'array', 'min:1'],
            'telegram_usernames.*' => ['required', 'string', 'exists:telegram_users,username'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ], [
            'wilayah.required' => 'Wilayah harus diisi',
            'kecamatan.required' => 'Kecamatan harus diisi',
            'telegram_usernames.required' => 'Minimal harus ada satu username Telegram',
            'telegram_usernames.*.exists' => 'Username Telegram tidak valid',
        ]);

        // Validasi unique combination wilayah + kecamatan (except current record)
        $exists = AreaTelegramMapping::where('wilayah', $request->wilayah)
            ->where('kecamatan', $request->kecamatan)
            ->where('id', '!=', $areaTelegramMapping->id)
            ->exists();

        if ($exists) {
            return back()->withErrors([
                'kecamatan' => 'Kombinasi wilayah dan kecamatan sudah ada.'
            ])->withInput();
        }

        $areaTelegramMapping->update([
            'wilayah' => $request->wilayah,
            'kecamatan' => $request->kecamatan,
            'telegram_usernames' => $request->telegram_usernames,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('area_telegram_mapping.index')
            ->with('success', 'Mapping area telegram berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AreaTelegramMapping $areaTelegramMapping)
    {
        $areaTelegramMapping->delete();

        return redirect()->route('area_telegram_mapping.index')
            ->with('success', 'Mapping area telegram berhasil dihapus!');
    }

    /**
     * API untuk mendapatkan mapping berdasarkan wilayah dan kecamatan
     */
    public function getMappingByAreaApi(Request $request)
    {
        $request->validate([
            'wilayah' => 'required|string',
            'kecamatan' => 'nullable|string',
        ]);

        $query = AreaTelegramMapping::active()
            ->where('wilayah', $request->wilayah);

        if ($request->filled('kecamatan')) {
            $query->where('kecamatan', $request->kecamatan);
        }

        $mappings = $query->get();

        return response()->json([
            'success' => true,
            'data' => $mappings
        ]);
    }

    /**
     * API untuk toggle status aktif/nonaktif
     */
    public function toggleStatusApi(Request $request, AreaTelegramMapping $areaTelegramMapping)
    {
        $request->validate([
            'is_active' => 'required|boolean'
        ]);

        $areaTelegramMapping->update([
            'is_active' => $request->is_active
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status mapping berhasil diubah',
            'data' => [
                'id' => $areaTelegramMapping->id,
                'is_active' => $areaTelegramMapping->is_active
            ]
        ]);
    }
}
