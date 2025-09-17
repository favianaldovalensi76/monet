@extends('layouts.app')

@section('title', 'Daftar Laporan Jaringan LOS')
@section('page_title')
    Daftar Laporan Jaringan LOS
    @if (isset($losReports) && $losReports->total() > 0)
        <span class="text-gray-500" style="font-size: 16px; font-weight: normal;">({{ $losReports->total() }} laporan)</span>
    @endif
@endsection

@section('content')
    <div class="card mb-20">
        <div class="flex justify-between items-center mb-20">
            <form action="{{ route('laporan_los.index') }}" method="GET" class="flex items-center gap-3 w-full">
                <select name="status_laporan" class="dropdown-select">
                    <option value="Semua" {{ request('status_laporan') == 'Semua' ? 'selected' : '' }}>Status Laporan: Semua
                    </option>
                    <option value="Belum Dilaporkan"
                        {{ request('status_laporan') == 'Belum Dilaporkan' ? 'selected' : '' }}>Belum Dilaporkan</option>
                    <option value="Sudah Dilaporkan"
                        {{ request('status_laporan') == 'Sudah Dilaporkan' ? 'selected' : '' }}>Sudah Dilaporkan</option>
                    {{-- Opsi 'Sudah Online Kembali' akan lebih kompleks untuk diimplementasikan, biarkan dulu --}}
                </select>
                <input type="text" name="search_ndinet" class="form-control" style="width: 200px;"
                    placeholder="Cari ND INET..." value="{{ request('search_ndinet') }}">
                <input type="date" name="waktu_pelaporan" class="form-control" style="width: 200px;"
                    placeholder="Filter Waktu Pelaporan" value="{{ request('waktu_pelaporan') }}">
                <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="{{ route('laporan_los.index') }}" class="btn btn-outline"><i class="fas fa-sync-alt"></i> Reset</a>
            </form>

            <div class="flex items-center gap-3">
                <a href="#" id="exportExcelBtn" class="btn btn-outline">
                    <i class="fas fa-file-excel"></i> Export ke Excel
                </a>
                <a href="#" id="sendTelegramBtn" class="btn btn-primary">
                    <i class="fab fa-telegram-plane"></i> Kirim ke Grup Telegram
                </a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table w-full" id="lossReportTable">
                <thead>
                    <tr>
                        <th>ND INET</th>
                        <th>Wilayah</th>
                        <th>TL Bertugas</th>
                        <th>Status Monnet</th>
                        <th>Alasan TL</th>
                        <th>Waktu Terdeteksi</th>
                        <th>Waktu Dilaporkan (via Bot)</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($losReports as $report)
                        <tr>
                            {{-- ND INET: Mengambil dari ND INET yang benar, bukan Calling Station ID --}}
                            <td>{{ $report->monetData->tl_nd_inet ?? $report->nomor_internet }}</td>

                            {{-- Wilayah: Mengambil dari atribut `witel` yang sudah diperbaiki di controller --}}
                            <td>{{ $report->monetData->formatted_witel ?? 'N/A' }}</td>

                            {{-- TL Bertugas --}}
                            <td>{{ $report->tl_bertugas ?? '(Belum Diisi)' }}</td>

                            {{-- Status Monnet --}}
                            <td><span
                                    class="status-badge {{ strtolower($report->monetData->status ?? 'UNKNOWN') }}">{{ $report->monetData->status ?? 'N/A' }}</span>
                            </td>

                            {{-- Alasan TL: Menggunakan kolom yang benar, dan memperbaiki tombol input --}}
                            <td data-reason-tl="{{ $report->keterangan_los ?? '(Belum ada)' }}">
                                <span class="alasan-text">{{ $report->keterangan_los ?? '(Belum ada)' }}</span>
                                <button
                                    class="btn btn-sm {{ $report->keterangan_los == null || $report->keterangan_los == '(Belum ada)' ? 'btn-secondary' : 'btn-outline' }}"
                                    onclick="openModal('alasan', {
                                    id: {{ $report->id }},
                                    ndInet: '{{ addslashes($report->monetData->tl_nd_inet ?? $report->nomor_internet) }}',
                                    wilayah: '{{ addslashes($report->monetData->witel ?? 'N/A') }}',
                                    statusMonnet: '{{ addslashes($report->monetData->status ?? 'N/A') }}',
                                    currentReason: '{{ addslashes($report->keterangan_los ?? '(Belum ada)') }}',
                                    rowIndex: {{ $loop->index }}
                                })">
                                    <i class="fas fa-pen"></i>
                                    {{ $report->keterangan_los == null || $report->keterangan_los == '(Belum ada)' ? 'Input' : '' }}
                                </button>
                            </td>

                            {{-- Waktu Terdeteksi --}}
                            <td data-waktu-terdeteksi="{{ $report->waktu_terdeteksi ? $report->waktu_terdeteksi->toDateTimeString() : '' }}">
                                {{ $report->waktu_terdeteksi ? $report->waktu_terdeteksi->format('d/m/Y H:i:s') : '-' }}
                            </td>

                            {{-- Waktu Dilaporkan (via Bot) --}}
                            <td>
                                @if ($report->is_reported)
                                    {{ $report->waktu_dilaporkan ? $report->waktu_dilaporkan->timezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }} WIB
                                    <i class="fas fa-check-circle text-green" title="Sudah Dilaporkan"></i>
                                @else
                                    (Belum Dilaporkan)
                                    <i class="fas fa-times-circle text-red" title="Belum Dilaporkan"></i>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td>
                                <button class="btn btn-outline"><i class="fas fa-history"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">Tidak ada laporan LOS yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{-- Pagination Info and Navigation --}}
        <div class="flex justify-between items-center mt-20 pt-20" style="border-top: 1px solid #e0e0e0;">
            <div class="pagination-info">
                @if ($losReports->count() > 0)
                    <span class="text-gray-600">
                        Menampilkan {{ $losReports->firstItem() }} sampai {{ $losReports->lastItem() }}
                        dari {{ $losReports->total() }} laporan loss
                    </span>
                @else
                    <span class="text-gray-600">Tidak ada data untuk ditampilkan</span>
                @endif
            </div>

            @if ($losReports->hasPages())
                <div class="pagination-wrapper">
                    {{ $losReports->appends(request()->query())->links('pagination::bootstrap-5') }}

                    @if ($losReports->lastPage() > 5)
                        <div class="quick-jump ml-15">
                            <span class="text-gray-600">Ke halaman:</span>
                            <input type="number" id="pageJump" min="1" max="{{ $losReports->lastPage() }}"
                                value="{{ $losReports->currentPage() }}"
                                style="width: 60px; padding: 4px 8px; border: 1px solid #ddd; border-radius: 4px; margin-left: 5px;"
                                onkeypress="if(event.key === 'Enter') jumpToPage(this.value)">
                            <button onclick="jumpToPage(document.getElementById('pageJump').value)"
                                style="margin-left: 5px; padding: 4px 8px; border: 1px solid #E4002B; background: #E4002B; color: white; border-radius: 4px; cursor: pointer;">
                                Go
                            </button>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Pagination Custom Styling --}}
    <style>
        .pagination-wrapper .pagination {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .pagination-wrapper .page-link {
            color: #E4002B;
            border: 1px solid #dee2e6;
            padding: 8px 12px;
            text-decoration: none;
            border-radius: 4px;
            transition: all 0.2s;
        }

        .pagination-wrapper .page-link:hover {
            background-color: #E4002B;
            color: white;
            border-color: #E4002B;
        }

        .pagination-wrapper .page-item.active .page-link {
            background-color: #E4002B;
            border-color: #E4002B;
            color: white;
        }

        .pagination-wrapper .page-item.disabled .page-link {
            color: #6c757d;
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }

        .pagination-info {
            font-size: 14px;
            color: #666;
        }
    </style>
@endsection

<!-- Modal for Input Alasan TL -->
<div id="alasanTlModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50" style="display: none;">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-md p-6 relative">
        <h2 class="text-xl font-semibold mb-4">✏️ Input Alasan TL</h2>
        
        <!-- Close button -->
        <button id="closeAlasanTlModalBtn" class="absolute top-3 right-3 text-gray-600 hover:text-gray-900 text-2xl" title="Tutup">&times;</button>
        
        <!-- Report Info -->
        <div class="mb-4 p-3 bg-gray-50 rounded border">
            <div class="text-sm text-gray-600 mb-2">
                <strong>ND INET:</strong> <span id="modalNdInet">-</span>
            </div>
            <div class="text-sm text-gray-600 mb-2">
                <strong>Wilayah:</strong> <span id="modalWilayah">-</span>
            </div>
            <div class="text-sm text-gray-600">
                <strong>Status:</strong> <span id="modalStatus">-</span>
            </div>
        </div>

        <!-- Input Form -->
        <form id="alasanTlForm">
            <div class="mb-4">
                <label for="keteranganLos" class="block text-sm font-medium text-gray-700 mb-2">
                    Alasan/Keterangan LOS <span class="text-red-500">*</span>
                </label>
                <textarea 
                    id="keteranganLos" 
                    name="keterangan_los" 
                    rows="4" 
                    class="w-full p-3 border border-gray-300 rounded-lg resize-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    placeholder="Contoh: Fiber putus akibat galian, ONU rusak, gangguan listrik, dll..."
                    required
                ></textarea>
                <div class="text-xs text-gray-500 mt-1">
                    Maksimal 255 karakter. Jelaskan penyebab LOS secara singkat dan jelas.
                </div>
            </div>

            <!-- Character Counter -->
            <div class="mb-4 text-right">
                <span id="charCounter" class="text-xs text-gray-500">0/255 karakter</span>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end gap-3">
                <button type="button" id="cancelAlasanTl" class="btn btn-outline">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="submit" id="saveAlasanTl" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </div>
        </form>

        <!-- Loading indicator -->
        <div id="alasanTlLoading" class="text-center py-4" style="display: none;">
            <div class="inline-block animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600"></div>
            <p class="mt-2 text-gray-600 text-sm">Menyimpan alasan TL...</p>
        </div>
    </div>
</div>

<!-- Modal for Sending Batch Report to Telegram -->
<div id="sendReportModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50" style="display: none;">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-4xl p-6 relative max-h-[90vh] overflow-y-auto">
        <h2 class="text-xl font-semibold mb-4">📱 Kirim Laporan ke Grup Telegram</h2>
        
        <!-- Close button -->
        <button id="closeModalBtn" class="absolute top-3 right-3 text-gray-600 hover:text-gray-900 text-2xl" title="Tutup">&times;</button>
        
        <!-- Loading indicator -->
        <div id="loadingIndicator" class="text-center py-4">
            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-red-600"></div>
            <p class="mt-2 text-gray-600">Memuat data laporan...</p>
        </div>

        <!-- Main content -->
        <div id="modalContent" style="display: none;">
            <!-- Data Selection Section -->
            <div class="mb-6">
                <h3 class="text-lg font-medium mb-3">🔄 Pilih Data yang akan Dikirim</h3>
                
                <!-- Unreported Reports (Otomatis) -->
                <div class="mb-4">
                    <h4 class="text-md font-medium text-red-600 mb-2">⚠️ Belum Dilaporkan (Otomatis Dipilih)</h4>
                    <div id="unreportedSection" class="bg-red-50 p-3 rounded border-l-4 border-red-500 max-h-40 overflow-y-auto">
                        <div id="unreportedList"></div>
                    </div>
                </div>

                <!-- Reported but Still LOS (Manual selection) -->
                <div class="mb-4">
                    <h4 class="text-md font-medium text-blue-600 mb-2">🔄 Sudah Dilaporkan - Masih LOS (Pilihan Manual)</h4>
                    <div id="reportedStillLosSection" class="bg-blue-50 p-3 rounded border-l-4 border-blue-500 max-h-40 overflow-y-auto">
                        <div id="reportedStillLosList"></div>
                    </div>
                </div>
            </div>

            <!-- Message Preview -->
            <div class="mb-6">
                <label class="block text-sm font-medium mb-2">📝 Preview Pesan Telegram:</label>
                <textarea id="telegramMessagePreview" class="w-full h-48 p-3 border border-gray-300 rounded resize-none font-mono text-sm bg-gray-50" readonly></textarea>
            </div>

            <!-- Custom Message Option -->
            <div class="mb-4">
                <label class="flex items-center">
                    <input type="checkbox" id="useCustomMessage" class="mr-2">
                    <span class="font-medium">✏️ Gunakan pesan kustom</span>
                </label>
                <textarea id="customMessage" class="w-full h-32 p-3 border border-gray-300 rounded resize-none mt-2" style="display: none;" placeholder="Tulis pesan kustom Anda di sini..."></textarea>
            </div>

            <!-- Telegram Group Selection - MULTIPLE GROUPS -->
            <div class="mb-6">
                <label class="block text-sm font-medium mb-2">🎯 Pilih Grup Telegram (Multiple):</label>
                <div id="selectedGroupsContainer" class="mb-3">
                    <!-- Selected groups will be displayed here -->
                </div>
                
                <div class="flex gap-2">
                    <select id="telegramGroupSelect" class="flex-1 border border-gray-300 rounded p-2">
                        <option value="">-- Pilih Grup untuk Ditambahkan --</option>
                        <!-- Options will be populated dynamically from API -->
                    </select>
                    <button type="button" id="addGroupBtn" class="btn btn-secondary" disabled>
                        <i class="fas fa-plus"></i> Tambah
                    </button>
                </div>
                
                <div id="groupLoadingIndicator" class="text-sm text-gray-500 mt-1" style="display: none;">
                    <i class="fas fa-spinner fa-spin"></i> Memuat grup telegram...
                </div>
                
                <div class="text-sm text-gray-600 mt-2">
                    💡 <strong>Tips:</strong> Anda dapat memilih multiple grup untuk mengirim pesan ke beberapa grup sekaligus
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end gap-3">
                <button id="cancelSendReport" class="btn btn-outline">❌ Batal</button>
                <button id="confirmSendReport" class="btn btn-primary" disabled>📤 Kirim Sekarang</button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* Styling untuk Modal Alasan TL */
    #alasanTlModal {
        z-index: 1050; /* Higher than telegram modal */
    }

    #alasanTlModal .modal-content {
        animation: modalSlideIn 0.3s ease-out;
    }

    #alasanTlModal .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }

    #alasanTlModal .btn-primary {
        background: linear-gradient(135deg, #e4002b 0%, #b91c3c 100%);
        color: white;
        border-color: #e4002b;
    }

    #alasanTlModal .btn-primary:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(228, 0, 43, 0.3);
    }

    #alasanTlModal .btn-outline {
        background: transparent;
        color: #6b7280;
        border-color: #d1d5db;
    }

    #alasanTlModal .btn-outline:hover:not(:disabled) {
        background-color: #f3f4f6;
        border-color: #9ca3af;
        color: #374151;
    }

    #alasanTlModal .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none !important;
        box-shadow: none !important;
    }

    /* Character counter styling */
    #charCounter {
        transition: color 0.2s ease;
    }

    /* Textarea focus styling */
    #keteranganLos:focus {
        outline: none;
        ring: 2px;
        ring-color: #3b82f6;
        border-color: transparent;
    }

    /* Loading indicator for alasan TL modal */
    #alasanTlLoading {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 8px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
    }

    /* Report info section styling */
    #alasanTlModal .bg-gray-50 {
        background-color: #f9fafb;
        border: 1px solid #e5e7eb;
    }

    /* Modal header styling */
    #alasanTlModal h2 {
        color: #1f2937;
        margin: 0;
    }

    /* Close button styling */
    #closeAlasanTlModalBtn {
        transition: color 0.2s ease;
    }

    #closeAlasanTlModalBtn:hover {
        color: #374151;
    }

    /* Form styling improvements */
    #alasanTlModal label {
        display: block;
        font-weight: 500;
        color: #374151;
    }

    #alasanTlModal .text-red-500 {
        color: #ef4444;
    }

    #alasanTlModal .text-xs {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    #alasanTlModal .text-gray-500 {
        color: #6b7280;
    }

    #alasanTlModal .text-gray-600 {
        color: #4b5563;
    }

    #alasanTlModal .text-gray-700 {
        color: #374151;
    }

    /* Responsive adjustments */
    @media (max-width: 640px) {
        #alasanTlModal .bg-white {
            width: 95%;
            margin: 20px auto;
        }
        
        #alasanTlModal .flex {
            flex-direction: column;
            gap: 8px;
        }
        
        #alasanTlModal .justify-end {
            justify-content: stretch;
        }
        
        #alasanTlModal .btn {
            width: 100%;
            justify-content: center;
        }
    }

    /* Multiple Group Selection Styles */
    #selectedGroupsContainer {
        min-height: 50px;
        border: 1px dashed #d1d5db;
        border-radius: 8px;
        padding: 10px;
        background-color: #f9fafb;
    }

    #selectedGroupsContainer:empty::before {
        content: "Belum ada grup yang dipilih";
        color: #9ca3af;
        font-style: italic;
        font-size: 0.875rem;
    }

    .group-tag {
        display: inline-flex;
        align-items: center;
        background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 0.875rem;
        margin: 3px;
        box-shadow: 0 2px 4px rgba(59, 130, 246, 0.3);
        transition: all 0.2s ease;
    }

    .group-tag:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(59, 130, 246, 0.4);
    }

    .group-tag .remove-btn {
        margin-left: 8px;
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        font-weight: bold;
        font-size: 14px;
        transition: background-color 0.2s ease;
    }

    .group-tag .remove-btn:hover {
        background: rgba(255, 255, 255, 0.3);
    }

    .btn-secondary {
        background-color: #6b7280;
        color: white;
        border: 1px solid #6b7280;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 0.875rem;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .btn-secondary:hover:not(:disabled) {
        background-color: #4b5563;
        border-color: #4b5563;
    }

    .btn-secondary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .flex-wrap {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }

    /* Info box styling */
    .group-selection-info {
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        border: 1px solid #93c5fd;
        border-radius: 8px;
        padding: 12px;
        margin-top: 10px;
    }

    .group-selection-info .info-icon {
        color: #3b82f6;
        margin-right: 8px;
    }

    /* Loading indicator */
    #groupLoadingIndicator {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #6b7280;
        font-size: 0.875rem;
    }

    /* Confirm button enhanced styling for multiple groups */
    #confirmSendReport {
        background: linear-gradient(135deg, #e4002b 0%, #b91c3c 100%);
        border: none;
        color: white;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.875rem;
        transition: all 0.2s ease;
        box-shadow: 0 2px 4px rgba(228, 0, 43, 0.3);
    }

    #confirmSendReport:hover:not(:disabled) {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(228, 0, 43, 0.4);
    }

    #confirmSendReport:disabled {
        opacity: 0.5;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    /* Modal enhancements */
    .modal-content {
        animation: modalSlideIn 0.3s ease-out;
    }

    @keyframes modalSlideIn {
        from {
            opacity: 0;
            transform: translateY(-50px) scale(0.95);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* Group selection container when has groups */
    #selectedGroupsContainer.has-groups {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border: 1px solid #0ea5e9;
        border-style: solid;
    }

    /* Summary section styling */
    .groups-summary {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border: 1px solid #22c55e;
        border-radius: 8px;
        padding: 10px;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .groups-summary .summary-icon {
        color: #22c55e;
        font-size: 1rem;
    }

    .groups-summary .summary-text {
        color: #166534;
        font-size: 0.875rem;
        font-weight: 500;
    }
</style>
@endpush

@push('scripts')
    <script>
        // Global variables
        let telegramData = {
            unreported: [],
            reported_still_los: []
        };

        // Global variable untuk modal alasan TL
        let currentReportData = null;

        // Setup functionality after content is loaded
        document.addEventListener('DOMContentLoaded', () => {
            setupSendReportModal();
            setupExportExcel();
            setupAlasanTlModal(); // Add setup for Alasan TL modal
        });

        // Function untuk setup modal Alasan TL
        function setupAlasanTlModal() {
            const modal = document.getElementById('alasanTlModal');
            const closeBtn = document.getElementById('closeAlasanTlModalBtn');
            const cancelBtn = document.getElementById('cancelAlasanTl');
            const form = document.getElementById('alasanTlForm');
            const textarea = document.getElementById('keteranganLos');
            const charCounter = document.getElementById('charCounter');
            const saveBtn = document.getElementById('saveAlasanTl');
            const loadingIndicator = document.getElementById('alasanTlLoading');

            // Close modal handlers
            closeBtn.addEventListener('click', closeAlasanTlModal);
            cancelBtn.addEventListener('click', closeAlasanTlModal);

            // Character counter
            textarea.addEventListener('input', () => {
                const length = textarea.value.length;
                charCounter.textContent = `${length}/255 karakter`;
                
                if (length > 255) {
                    charCounter.style.color = '#dc2626'; // red
                    textarea.style.borderColor = '#dc2626';
                } else if (length > 200) {
                    charCounter.style.color = '#f59e0b'; // yellow
                    textarea.style.borderColor = '#f59e0b';
                } else {
                    charCounter.style.color = '#6b7280'; // gray
                    textarea.style.borderColor = '#d1d5db';
                }
            });

            // Form submission
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                if (!currentReportData) {
                    alert('❌ Data laporan tidak ditemukan. Silakan tutup modal dan coba lagi.');
                    return;
                }

                const keteranganLos = textarea.value.trim();
                
                if (!keteranganLos) {
                    alert('❌ Alasan TL harus diisi!');
                    textarea.focus();
                    return;
                }

                if (keteranganLos.length > 255) {
                    alert('❌ Alasan TL maksimal 255 karakter!');
                    return;
                }

                // Show loading
                form.style.display = 'none';
                loadingIndicator.style.display = 'block';
                saveBtn.disabled = true;

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                    if (!csrfToken) {
                        throw new Error('CSRF token tidak ditemukan');
                    }

                    const response = await fetch(`/api/laporan-los/${currentReportData.id}/update-alasan`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            keterangan_los: keteranganLos
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Update UI di tabel
                        updateTableRow(currentReportData.rowIndex, keteranganLos);
                        
                        // Show success message
                        alert('✅ Alasan TL berhasil disimpan!');
                        
                        // Close modal
                        closeAlasanTlModal();
                    } else {
                        throw new Error(result.message || 'Gagal menyimpan alasan TL');
                    }
                } catch (error) {
                    console.error('Error saving alasan TL:', error);
                    alert('❌ Terjadi kesalahan: ' + error.message);
                } finally {
                    // Hide loading
                    form.style.display = 'block';
                    loadingIndicator.style.display = 'none';
                    saveBtn.disabled = false;
                }
            });

            function closeAlasanTlModal() {
                modal.style.display = 'none';
                
                // Reset form
                form.reset();
                charCounter.textContent = '0/255 karakter';
                charCounter.style.color = '#6b7280';
                textarea.style.borderColor = '#d1d5db';
                
                // Reset modal data
                currentReportData = null;
                
                // Reset loading state
                form.style.display = 'block';
                loadingIndicator.style.display = 'none';
                saveBtn.disabled = false;
            }

            // Make closeAlasanTlModal accessible globally
            window.closeAlasanTlModal = closeAlasanTlModal;
        }

        // Function untuk membuka modal alasan TL (dipanggil dari button di tabel)
        function openModal(type, data) {
            if (type === 'alasan') {
                openAlasanTlModal(data);
            }
            // Jika ada modal lain di masa depan, bisa ditambahkan di sini
        }

        function openAlasanTlModal(data) {
            currentReportData = data;
            
            // Set modal content
            document.getElementById('modalNdInet').textContent = data.ndInet || 'N/A';
            document.getElementById('modalWilayah').textContent = data.wilayah || 'N/A';
            document.getElementById('modalStatus').textContent = data.statusMonnet || 'N/A';
            
            // Set current reason in textarea
            const textarea = document.getElementById('keteranganLos');
            const currentReason = data.currentReason;
            
            if (currentReason && currentReason !== '(Belum ada)') {
                textarea.value = currentReason;
                
                // Update character counter
                const length = currentReason.length;
                document.getElementById('charCounter').textContent = `${length}/255 karakter`;
            } else {
                textarea.value = '';
                document.getElementById('charCounter').textContent = '0/255 karakter';
            }
            
            // Show modal
            document.getElementById('alasanTlModal').style.display = 'flex';
            
            // Focus on textarea
            setTimeout(() => {
                textarea.focus();
                textarea.setSelectionRange(textarea.value.length, textarea.value.length);
            }, 100);
        }

        // Function untuk update baris tabel setelah berhasil menyimpan
        function updateTableRow(rowIndex, newReason) {
            const table = document.getElementById('lossReportTable');
            const tbody = table.querySelector('tbody');
            const rows = tbody.querySelectorAll('tr');
            
            if (rowIndex < rows.length) {
                const row = rows[rowIndex];
                const alasanCell = row.querySelector('td[data-reason-tl]');
                
                if (alasanCell) {
                    // Update data attribute
                    alasanCell.setAttribute('data-reason-tl', newReason);
                    
                    // Update text content
                    const alasanText = alasanCell.querySelector('.alasan-text');
                    if (alasanText) {
                        alasanText.textContent = newReason;
                    }
                    
                    // Update button style
                    const button = alasanCell.querySelector('button');
                    if (button) {
                        button.className = 'btn btn-sm btn-outline'; // Change to outline style
                        button.innerHTML = '<i class="fas fa-pen"></i>'; // Remove "Input" text
                        
                        // Update onclick attribute with new reason
                        const onclickAttr = button.getAttribute('onclick');
                        if (onclickAttr) {
                            const updatedOnclick = onclickAttr.replace(
                                /currentReason: '[^']*'/,
                                `currentReason: '${newReason.replace(/'/g, "\\'")}'`
                            );
                            button.setAttribute('onclick', updatedOnclick);
                        }
                    }
                }
            }
        }

        // Make openModal accessible globally
        window.openModal = openModal;

        // Function to setup Export Excel
        function setupExportExcel() {
            const exportBtn = document.getElementById('exportExcelBtn');
            
            exportBtn.addEventListener('click', (e) => {
                e.preventDefault();
                
                // Show loading state
                exportBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengekspor...';
                exportBtn.disabled = true;
                
                // Create a temporary link to trigger download
                window.location.href = '{{ route("laporan_los.export_excel") }}';
                
                // Reset button after a short delay
                setTimeout(() => {
                    exportBtn.innerHTML = '<i class="fas fa-file-excel"></i> Export ke Excel';
                    exportBtn.disabled = false;
                }, 2000);
            });
        }

        // Quick page jump function
        function jumpToPage(page) {
            const maxPage = {{ $losReports->lastPage() }};
            const pageNum = parseInt(page);

            if (pageNum >= 1 && pageNum <= maxPage) {
                const currentUrl = new URL(window.location.href);
                currentUrl.searchParams.set('page', pageNum);
                window.location.href = currentUrl.toString();
            } else {
                alert('Halaman harus antara 1 dan ' + maxPage);
                document.getElementById('pageJump').value = {{ $losReports->currentPage() }};
            }
        }



        // Function to setup the modal and button events
        function setupSendReportModal() {
            const modal = document.getElementById('sendReportModal');
            const openBtn = document.getElementById('sendTelegramBtn');
            const closeBtn = document.getElementById('closeModalBtn');
            const cancelBtn = document.getElementById('cancelSendReport');
            const confirmBtn = document.getElementById('confirmSendReport');
            const telegramGroupSelect = document.getElementById('telegramGroupSelect');
            const addGroupBtn = document.getElementById('addGroupBtn');
            const selectedGroupsContainer = document.getElementById('selectedGroupsContainer');
            const useCustomMessageCheckbox = document.getElementById('useCustomMessage');
            const customMessageTextarea = document.getElementById('customMessage');
            const messagePreview = document.getElementById('telegramMessagePreview');

            // Array to store selected groups
            let selectedGroups = [];

            // Open modal on clicking "Kirim ke Grup Telegram"
            openBtn.addEventListener('click', (e) => {
                e.preventDefault();
                console.log('Telegram button clicked!'); // Debug log
                openModal();
            });

            // Close modal handlers
            closeBtn.addEventListener('click', closeModal);
            cancelBtn.addEventListener('click', closeModal);

            // Enable/disable add group button based on selection
            telegramGroupSelect.addEventListener('change', () => {
                addGroupBtn.disabled = !telegramGroupSelect.value;
            });

            // Add group functionality
            addGroupBtn.addEventListener('click', () => {
                const selectedOption = telegramGroupSelect.options[telegramGroupSelect.selectedIndex];
                if (!selectedOption || !selectedOption.value) return;

                const groupId = parseInt(selectedOption.value);
                const groupName = selectedOption.textContent;

                // Check if group already selected
                if (selectedGroups.find(g => g.id === groupId)) {
                    alert('Grup ini sudah dipilih!');
                    return;
                }

                // Add to selected groups
                selectedGroups.push({ id: groupId, name: groupName });
                
                // Update UI
                updateSelectedGroupsDisplay();
                updateConfirmButtonState();
                
                // Reset dropdown
                telegramGroupSelect.value = '';
                addGroupBtn.disabled = true;
            });

            // Function to update selected groups display
            function updateSelectedGroupsDisplay() {
                selectedGroupsContainer.classList.remove('has-groups');
                
                if (selectedGroups.length === 0) {
                    selectedGroupsContainer.innerHTML = '<p class="text-gray-500 italic text-sm">Belum ada grup yang dipilih</p>';
                    return;
                }

                selectedGroupsContainer.classList.add('has-groups');
                
                const groupsHtml = selectedGroups.map(group => `
                    <div class="group-tag">
                        <i class="fab fa-telegram-plane"></i>
                        <span>${group.name}</span>
                        <button type="button" class="remove-btn" onclick="removeGroup(${group.id})" title="Hapus grup">
                            ×
                        </button>
                    </div>
                `).join('');

                selectedGroupsContainer.innerHTML = `
                    <div class="flex-wrap">
                        ${groupsHtml}
                    </div>
                    <div class="groups-summary">
                        <i class="fas fa-check-circle summary-icon"></i>
                        <span class="summary-text">Total ${selectedGroups.length} grup dipilih untuk pengiriman</span>
                    </div>
                `;
            }

            // Function to remove group (make it global)
            window.removeGroup = function(groupId) {
                selectedGroups = selectedGroups.filter(g => g.id !== groupId);
                updateSelectedGroupsDisplay();
                updateConfirmButtonState();
            };

            // Function to update confirm button state
            function updateConfirmButtonState() {
                confirmBtn.disabled = selectedGroups.length === 0;
            }

            // Toggle custom message
            useCustomMessageCheckbox.addEventListener('change', () => {
                const isCustom = useCustomMessageCheckbox.checked;
                if (isCustom) {
                    customMessageTextarea.style.display = 'block';
                    customMessageTextarea.focus();
                } else {
                    customMessageTextarea.style.display = 'none';
                }
                updateMessagePreview();
            });

            // Update preview when custom message changes
            customMessageTextarea.addEventListener('input', updateMessagePreview);

            // Confirm send button - MODIFIED for multiple groups
            confirmBtn.addEventListener('click', sendToMultipleGroups);

            function openModal() {
                console.log('Opening modal...'); // Debug log
                modal.style.display = 'flex';
                document.getElementById('loadingIndicator').style.display = 'block';
                document.getElementById('modalContent').style.display = 'none';
                
                // Reset selected groups
                selectedGroups = [];
                updateSelectedGroupsDisplay();
                updateConfirmButtonState();
                
                loadTelegramData();
            }

            function closeModal() {
                console.log('Closing modal...'); // Debug log
                modal.style.display = 'none';
                resetModal();
            }

            function resetModal() {
                telegramGroupSelect.value = '';
                addGroupBtn.disabled = true;
                selectedGroups = [];
                updateSelectedGroupsDisplay();
                updateConfirmButtonState();
                useCustomMessageCheckbox.checked = false;
                customMessageTextarea.style.display = 'none';
                customMessageTextarea.value = '';
                messagePreview.value = '';
                document.getElementById('unreportedList').innerHTML = '';
                document.getElementById('reportedStillLosList').innerHTML = '';
            }

            async function loadTelegramData() {
                console.log('Loading Telegram data...'); // Debug log
                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                    if (!csrfToken) {
                        throw new Error('CSRF token not found');
                    }

                    // Load telegram groups first
                    await loadTelegramGroups();

                    const response = await fetch('/api/laporan-los/get-data-for-telegram', {
                        method: 'GET',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    });

                    console.log('Response status:', response.status); // Debug log

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    const result = await response.json();
                    console.log('API Response:', result); // Debug log
                    
                    if (result.success) {
                        telegramData = result.data;
                        populateDataSections();
                        updateMessagePreview();
                        
                        document.getElementById('loadingIndicator').style.display = 'none';
                        document.getElementById('modalContent').style.display = 'block';
                    } else {
                        throw new Error(result.message || 'Failed to load data');
                    }
                } catch (error) {
                    console.error('Error loading telegram data:', error);
                    alert('Gagal memuat data: ' + error.message + '\nSilakan coba lagi.');
                    closeModal();
                }
            }

            async function loadTelegramGroups() {
                const groupLoadingIndicator = document.getElementById('groupLoadingIndicator');
                
                try {
                    groupLoadingIndicator.style.display = 'block';
                    
                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                    const response = await fetch('/api/telegram-groups', {
                        method: 'GET',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    const groups = await response.json();
                    console.log('Telegram groups:', groups); // Debug log

                    // Clear existing options except the first one
                    telegramGroupSelect.innerHTML = '<option value="">-- Pilih Grup untuk Ditambahkan --</option>';

                    // Populate groups
                    groups.forEach(group => {
                        const option = document.createElement('option');
                        option.value = group.id; // Use the database ID (integer)
                        option.textContent = `${group.name}${group.is_default ? ' (Default)' : ''}`;
                        telegramGroupSelect.appendChild(option);
                    });

                    // Auto-add default group if exists
                    const defaultGroup = groups.find(g => g.is_default);
                    if (defaultGroup) {
                        selectedGroups.push({ 
                            id: defaultGroup.id, 
                            name: `${defaultGroup.name} (Default)` 
                        });
                        updateSelectedGroupsDisplay();
                        updateConfirmButtonState();
                    }
                    
                } catch (error) {
                    console.error('Error loading telegram groups:', error);
                    telegramGroupSelect.innerHTML = '<option value="">Error memuat grup</option>';
                } finally {
                    groupLoadingIndicator.style.display = 'none';
                }
            }

            function populateDataSections() {
                const unreportedList = document.getElementById('unreportedList');
                const reportedStillLosList = document.getElementById('reportedStillLosList');

                // Clear existing content
                unreportedList.innerHTML = '';
                reportedStillLosList.innerHTML = '';

                console.log('Unreported data:', telegramData.unreported); // Debug log
                console.log('Reported still LOS data:', telegramData.reported_still_los); // Debug log

                // Populate unreported (auto-selected)
                if (telegramData.unreported && telegramData.unreported.length > 0) {
                    telegramData.unreported.forEach((report, index) => {
                        const item = createReportItem(report, index, 'unreported', true);
                        unreportedList.appendChild(item);
                    });
                } else {
                    unreportedList.innerHTML = '<p class="text-gray-500 italic">Tidak ada laporan baru yang belum dilaporkan.</p>';
                }

                // Populate reported but still LOS (manual selection)
                if (telegramData.reported_still_los && telegramData.reported_still_los.length > 0) {
                    telegramData.reported_still_los.forEach((report, index) => {
                        const item = createReportItem(report, index, 'reported_still_los', false);
                        reportedStillLosList.appendChild(item);
                    });
                } else {
                    reportedStillLosList.innerHTML = '<p class="text-gray-500 italic">Tidak ada laporan yang sudah dilaporkan namun masih LOS.</p>';
                }
            }

            function createReportItem(report, index, type, isChecked) {
                const div = document.createElement('div');
                div.className = 'border-b pb-2 mb-2 last:border-b-0';

                const ndInet = report.monet_data?.tl_nd_inet || report.nomor_internet || 'N/A';
                const wilayah = report.monet_data?.formatted_witel || report.monet_data?.location || 'N/A';
                const status = report.monet_data?.status || 'N/A';
                const waktuTerdeteksi = report.waktu_terdeteksi || 'N/A';

                div.innerHTML = `
                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" 
                               name="${type}[]" 
                               value="${report.id}" 
                               ${isChecked ? 'checked' : ''}
                               ${type === 'unreported' ? 'disabled' : ''}
                               class="mt-1"
                               onchange="window.updateMessagePreview && window.updateMessagePreview()">
                        <div class="flex-1 text-sm">
                            <div class="font-medium">${ndInet}</div>
                            <div class="text-gray-600">
                                Wilayah: ${wilayah} | Status: ${status}
                            </div>
                            <div class="text-gray-500 text-xs">
                                Terdeteksi: ${waktuTerdeteksi}
                            </div>
                        </div>
                    </label>
                `;

                return div;
            }

            function updateMessagePreview() {
                const useCustom = useCustomMessageCheckbox.checked;
                
                if (useCustom) {
                    messagePreview.value = customMessageTextarea.value || 'Tulis pesan kustom Anda...';
                } else {
                    messagePreview.value = telegramData.preview_message || 'Loading preview...';
                }
            }

            // Make updateMessagePreview accessible globally
            window.updateMessagePreview = updateMessagePreview;

            // NEW FUNCTION: Send to multiple groups
            async function sendToMultipleGroups() {
                if (selectedGroups.length === 0) {
                    alert('Pilih minimal satu grup telegram terlebih dahulu!');
                    return;
                }

                const useCustom = useCustomMessageCheckbox.checked;
                const customMessage = useCustom ? customMessageTextarea.value : null;

                // Get selected IDs
                const unreportedIds = Array.from(document.querySelectorAll('input[name="unreported[]"]:checked'))
                    .map(input => parseInt(input.value));
                const reportedStillLosIds = Array.from(document.querySelectorAll('input[name="reported_still_los[]"]:checked'))
                    .map(input => parseInt(input.value));

                if (unreportedIds.length === 0 && reportedStillLosIds.length === 0) {
                    alert('Tidak ada data yang dipilih untuk dikirim.');
                    return;
                }

                // Confirm sending to multiple groups
                const groupNames = selectedGroups.map(g => g.name).join(', ');
                const confirmMessage = `Kirim laporan ke ${selectedGroups.length} grup:\n${groupNames}\n\nLanjutkan?`;
                
                if (!confirm(confirmMessage)) {
                    return;
                }

                // Disable button and show loading
                confirmBtn.disabled = true;
                confirmBtn.innerHTML = '📤 Mengirim ke Multiple Grup...';

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                    const response = await fetch('/api/laporan-los/send-to-multiple-telegram', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken.getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            group_ids: selectedGroups.map(g => g.id), // Send array of group IDs
                            unreported_ids: unreportedIds,
                            reported_still_los_ids: reportedStillLosIds,
                            custom_message: customMessage
                        })
                    });

                    const result = await response.json();

                    if (result.success) {
                        alert(`✅ ${result.message}\nJumlah laporan terkirim: ${result.sent_count}\nTerkirim ke ${result.groups_count} grup`);
                        closeModal();
                        
                        // Auto-refresh halaman untuk menampilkan waktu dilaporkan yang terbaru
                        setTimeout(() => {
                            window.location.reload();
                        }, 1000); // Delay 1 detik untuk memastikan data tersimpan
                    } else {
                        alert('❌ ' + result.message);
                    }
                } catch (error) {
                    console.error('Error sending to multiple telegram groups:', error);
                    alert('❌ Terjadi kesalahan saat mengirim laporan: ' + error.message);
                } finally {
                    // Re-enable button
                    confirmBtn.disabled = false;
                    confirmBtn.innerHTML = '📤 Kirim Sekarang';
                }
            }
        }
    </script>
@endpush
