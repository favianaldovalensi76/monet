@extends('layouts.app')

@section('title', 'Dashboard Overview')
@section('page_title', 'Dashboard Overview')

@section('content')
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 mb-20">
        <div class="card summary-card">
            <i class="fas fa-globe text-green"></i>
            <div class="value text-green">{{ number_format($totalOnline) }}</div>
            <div class="label">Total Jaringan ONLINE</div>
            <div class="change {{ $onlineChange >= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $onlineChange >= 0 ? 'up' : 'down' }}"></i>
               
            </div>
        </div>
        <div class="card summary-card">
            <i class="fas fa-exclamation-triangle text-red"></i>
            <div class="value text-red">{{ number_format($totalLoss) }}</div>
            <div class="label">Jaringan Dalam Gangguan (LOS)</div>
            <div class="change {{ $lossChange <= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $lossChange <= 0 ? 'down' : 'up' }}"></i>
               
            </div>
        </div>
        <div class="card summary-card">
            <i class="fas fa-plug text-orange"></i>
            <div class="value text-orange">{{ number_format($totalOffline) }}</div>
            <div class="label">Jaringan OFFLINE Total</div>
            <div class="change {{ $offlineChange <= 0 ? 'positive' : 'negative' }}">
                <i class="fas fa-arrow-{{ $offlineChange <= 0 ? 'down' : 'up' }}"></i>
                
            </div>
        </div>
    </div>

    <div class="text-center mb-20">
        <p class="text-light" style="font-size: 14px;">
            <i class="fas fa-database"></i>
            Total Data Monitoring: <strong>{{ number_format($totalAll) }}</strong> ND INET |
            Terakhir diperbarui: <span id="last-update-time">{{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span>
        </p>
    </div>

    <!-- Admin-only User Management Widget -->
    @if(auth()->user()->isAdmin())
        <div class="card mb-20">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-users" style="color: var(--telkom-red); margin-right: 10px;"></i>
                    Manajemen User
                </h2>
                <a href="{{ route('users.index') }}" class="btn btn-outline">
                    Lihat Semua →
                </a>
            </div>
            
            <!-- Statistics Cards for User Management -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6 mb-20">
                <div class="card summary-card" style="background: linear-gradient(135deg, #3B82F6 0%, #1E40AF 100%);">
                    <i class="fas fa-user-shield" style="color: white; font-size: 2rem;"></i>
                    <div class="value" style="color: white;">{{ \App\Models\User::where('role', 'admin')->count() }}</div>
                    <div class="label" style="color: rgba(255, 255, 255, 0.9);">Total Admin</div>
                </div>
                
                <div class="card summary-card" style="background: linear-gradient(135deg, #10B981 0%, #047857 100%);">
                    <i class="fas fa-headset" style="color: white; font-size: 2rem;"></i>
                    <div class="value" style="color: white;">{{ \App\Models\User::where('role', 'helpdesk')->count() }}</div>
                    <div class="label" style="color: rgba(255, 255, 255, 0.9);">Total Helpdesk</div>
                </div>
                
                <div class="card summary-card" style="background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);">
                    <i class="fas fa-users" style="color: white; font-size: 2rem;"></i>
                    <div class="value" style="color: white;">{{ \App\Models\User::count() }}</div>
                    <div class="label" style="color: rgba(255, 255, 255, 0.9);">Total User</div>
                </div>
            </div>

            <!-- Quick Action Button -->
            <div class="text-center mb-20">
                <a href="{{ route('users.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Tambah User Baru
                </a>
            </div>

            <!-- Recent Users Table -->
            <div class="table-responsive">
                <h3 class="card-title mb-20">User Terbaru</h3>
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(\App\Models\User::latest()->limit(3)->get() as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>
                                    <span class="status-badge {{ $user->role }}">
                                        {{ ucfirst($user->role) }}
                                    </span>
                                </td>
                                <td>{{ $user->created_at->diffForHumans() }}</td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="{{ route('users.show', $user) }}" class="btn-view">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('users.edit', $user) }}" class="btn-edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Belum ada user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card mb-20">
        <div class="card-header">
            <h2 class="card-title">Tren Jaringan</h2>
            <div class="flex gap-3">
                <select class="dropdown-select" id="timePeriodSelect" name="time_period">
                    <option value="24_jam">24 Jam</option>
                    <option value="3_hari">3 Hari</option>
                    <option value="7_hari">7 Hari</option>
                    <option value="30_hari">30 Hari</option>
                </select>
                <select class="dropdown-select" id="regionSelect" name="region">
                    <option value="all">Semua Wilayah</option>
                    @if (isset($availablewitels) && $availablewitels->count() > 0)
                        @foreach ($availablewitels as $witel)
                            <option value="{{ $witel }}">{{ $witel }}</option>
                        @endforeach
                    @else
                        <option value="Purworejo">Purworejo</option>
                        <option value="Magelang">Magelang</option>
                        <option value="Temanggung">Temanggung</option>
                        <option value="Kebumen">Kebumen</option>
                        <option value="Wonosobo">Wonosobo</option>
                    @endif
                </select>
            </div>
        </div>
        <div class="chart-container">
            <canvas id="lossTrendChart"></canvas>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Antrian Laporan LOS Terbaru</h2>
            </div>
            <div class="table-responsive">
                <table class="data-table w-full">
                    <thead>
                        <tr>
                            <th>ND INET</th>
                            <th>Wilayah</th>
                            <th>TL Bertugas</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentLosReports as $report)
                            <tr>
                                <td>{{ $report->monetData->tl_nd_inet ?? $report->nomor_internet }}</td>
                                <td>{{ $report->monetData->formatted_witel ?? 'N/A' }}</td>
                                <td>{{ $report->tl_bertugas ?? '(Belum Diisi)' }}</td>
                                <td><span class="status-badge {{ strtolower($report->monetData->status ?? 'UNKNOWN') }}">{{ $report->monetData->status ?? 'N/A' }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center">Tidak ada laporan LOS terbaru.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-20">
                <a href="{{ route('laporan_los.index') }}" class="btn btn-outline">Lihat Semua Laporan LOS</a>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Perbarui Data Monnet</h2>
            </div>
            <div class="drop-area" id="dropArea">
                <input type="file" id="fileInput" name="monnet_csv" class="file-input" accept=".csv">
                <i class="fas fa-cloud-upload-alt"></i>
                <p id="dropAreaText">Seret & Lepas file CSV di sini, atau <span
                        style="color: var(--primary-blue); font-weight: 600;">Klik untuk Memilih</span></p>
                <p id="selectedFileName" class="text-file-info" style="display:none;"></p>
            </div>
            <button class="btn btn-primary w-full mt-20" id="uploadButton" disabled>Upload Sekarang</button>
        </div>
    </div>
@endsection

@push('styles')
<style>
    /* Additional styles for User Management Widget */
    .summary-card {
        position: relative;
        overflow: hidden;
    }
    
    .summary-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(255, 255, 255, 0.1);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .summary-card:hover::before {
        opacity: 1;
    }
    
    .summary-card .value {
        font-size: 2.5rem;
        font-weight: 700;
        margin: 10px 0;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .summary-card .label {
        font-size: 0.9rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .summary-card i {
        margin-bottom: 15px;
        opacity: 0.9;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
</style>
@endpush

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Initialize Chart Using Layout Implementation ---
        if (typeof window.initializeCharts === 'function') {
            console.log('Initializing charts...');
            window.initializeCharts('all');
        } else {
            console.error('initializeCharts function not found in window object');
        }

        // --- File Upload Function (FINAL & DIPERBAIKI) ---
        const setupFileUpload = () => {
            // Get all necessary elements from the DOM
            const dropArea = document.getElementById('dropArea');
            const fileInput = document.getElementById('fileInput');
            const uploadButton = document.getElementById('uploadButton');
            const dropAreaText = document.getElementById('dropAreaText');
            const selectedFileNameDisplay = document.getElementById('selectedFileName');
            let uploadedFile = null;

            // Check if all elements exist to prevent errors
            if (!dropArea || !fileInput || !uploadButton || !dropAreaText || !selectedFileNameDisplay) {
                console.error('Satu atau lebih elemen upload file tidak ditemukan!');
                return;
            }

            // Function to handle the selected file
            const handleFile = (file) => {
                console.log('Selected file:', file.name, 'Type:', file.type);
                // Validate if the file is a CSV
                if (file && file.name.toLowerCase().endsWith('.csv')) {
                    uploadedFile = file;
                    dropAreaText.style.display = 'none';
                    selectedFileNameDisplay.innerHTML =
                        `<i class="fas fa-file-csv"></i> ${file.name} (${(file.size / 1024 / 1024).toFixed(2)} MB)`;
                    selectedFileNameDisplay.style.display = 'flex';
                    // --- THE FIX: ENABLE THE BUTTON HERE ---
                    uploadButton.disabled = false;
                    uploadButton.textContent = 'Upload CSV Sekarang';
                } else {
                    // Alert for invalid file type
                    if (file) {
                        alert('❌ Gagal: Hanya file CSV yang diizinkan! Silakan pilih file dengan ekstensi .csv');
                    }
                    resetFileSelection();
                }
            };

            // Function to reset the file selection state
            const resetFileSelection = () => {
                uploadedFile = null;
                // --- THE FIX: DISABLE THE BUTTON ON RESET ---
                uploadButton.disabled = true; 
                uploadButton.textContent = 'Upload Sekarang';
                dropAreaText.style.display = 'block';
                selectedFileNameDisplay.style.display = 'none';
                fileInput.value = '';
            };

            // Event listeners for drag and drop functionality
            ['dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropArea.addEventListener(eventName, e => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (eventName === 'dragover') dropArea.classList.add('drag-over');
                    else dropArea.classList.remove('drag-over');
                    if (eventName === 'drop') handleFile(e.dataTransfer.files[0]);
                });
            });

            // Event listener for file input change (when user clicks "Choose File")
            fileInput.addEventListener('change', (e) => handleFile(e.target.files[0]));

            // Event listener for the upload button click
            uploadButton.addEventListener('click', () => {
                // Check if a file is selected before proceeding
                if (!uploadedFile) {
                    alert('❌ Gagal: Pilih file CSV terlebih dahulu.');
                    return;
                }

                // File size validation
                if (uploadedFile.size > 10 * 1024 * 1024) {
                    alert('❌ Gagal: File terlalu besar! Maksimal ukuran file adalah 10MB.');
                    return;
                }

                // Prepare and send the file using fetch API
                const formData = new FormData();
                formData.append('monnet_csv', uploadedFile);

                // Disable button and show loading spinner during upload
                uploadButton.disabled = true;
                const originalText = 'Upload CSV Sekarang';
                uploadButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengunggah...';

                fetch('{{ route('monet.upload_csv') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(errorData => {
                            throw new Error(errorData.message || `HTTP Error ${response.status}`);
                        }).catch(() => {
                             throw new Error(`Gagal memproses respons. Status: ${response.status} ${response.statusText}`);
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert(`✅ ${data.message}`);
                        resetFileSelection();
                        if (confirm('Upload berhasil! Muat ulang halaman untuk data terbaru?')) {
                            window.location.reload();
                        }
                    } else {
                        throw new Error(data.message || 'Terjadi kesalahan tidak diketahui');
                    }
                })
                .catch(error => {
                    console.error('Upload Error:', error);
                    alert(`❌ Gagal: ${error.message}`);
                    uploadButton.disabled = false;
                    uploadButton.innerHTML = originalText;
                });
            });

            // Set the initial state of the button
            resetFileSelection();
        };

        setupFileUpload();

        const regionSelect = document.getElementById('regionSelect');
        const timePeriodSelect = document.getElementById('timePeriodSelect');

        if(regionSelect) {
            regionSelect.addEventListener('change', (event) => {
                if (typeof window.initializeCharts === 'function') {
                    window.initializeCharts(event.target.value);
                }
            });
        }
        
        if(timePeriodSelect) {
            timePeriodSelect.addEventListener('change', () => {
                const regionValue = regionSelect ? regionSelect.value : 'all';
                if (typeof window.initializeCharts === 'function') {
                    window.initializeCharts(regionValue);
                }
            });
        }
    });
</script>