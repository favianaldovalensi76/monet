@extends('layouts.app')

@section('title', 'Pengaturan Bot')
@section('page_title', 'Pengaturan Bot Telegram')

@section('content')
    {{-- Success/Error Messages --}}
    @if(session('success'))
        <div class="alert alert-success mb-20">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-20">
            <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
        </div>
    @endif

    {{-- Bot Token Configuration --}}
    <div class="card mb-20">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fab fa-telegram-plane" style="color: var(--telkom-red); margin-right: 10px;"></i>
                Konfigurasi Bot Telegram
            </h2>
            <button type="button" class="btn btn-outline" id="testConnectionBtn">
                <i class="fas fa-wifi"></i> Test Koneksi
            </button>
        </div>

        <form action="{{ route('pengaturan_bot.update_token') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="botToken" class="form-label">
                    <i class="fas fa-key"></i> Token Bot Telegram:
                </label>
                <input type="text" 
                       id="botToken" 
                       name="bot_token" 
                       class="form-control @error('bot_token') error @enderror" 
                       placeholder="Contoh: 123456789:ABCdefGhiJklMnoPqrsTuvWxyZ"
                       value="{{ old('bot_token', $botToken) }}"
                       required>
                @error('bot_token')
                    <div class="error-message">{{ $message }}</div>
                @enderror
                <small class="text-light">
                    <i class="fas fa-info-circle"></i>
                    Dapatkan token dari @BotFather di Telegram. Ketik /newbot untuk membuat bot baru.
                </small>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Token Bot
                </button>
            </div>
        </form>
    </div>

    {{-- Telegram Groups Management --}}
    <div class="card mb-20">
        <div class="card-header">
            <h2 class="card-title">
                <i class="fas fa-users" style="color: var(--telkom-red); margin-right: 10px;"></i>
                Manajemen Grup Telegram
            </h2>
            <button type="button" class="btn btn-primary" onclick="openGroupModal()">
                <i class="fas fa-plus"></i> Tambah Grup
            </button>
        </div>

        {{-- Groups Table --}}
        <div class="table-responsive">
            <table class="data-table w-full">
                <thead>
                    <tr>
                        <th>Nama Grup</th>
                        <th>Chat ID</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($telegramGroups as $group)
                        <tr>
                            <td>
                                <strong>{{ $group->name }}</strong>
                                @if($group->is_default)
                                    <span class="status-badge default">Default</span>
                                @endif
                            </td>
                            <td>
                                <code>{{ $group->chat_id }}</code>
                            </td>
                            <td>{{ $group->description ?? '-' }}</td>
                            <td>
                                <span class="status-badge {{ $group->is_active ? 'online' : 'offline' }}">
                                    {{ $group->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" 
                                            class="btn-edit"
                                            onclick="editGroup({{ $group->id }}, '{{ $group->name }}', '{{ $group->chat_id }}', '{{ $group->description }}', {{ $group->is_default ? 'true' : 'false' }})"
                                            title="Edit Grup">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    @if(!$group->is_default || $telegramGroups->where('is_default', true)->count() > 1)
                                        <form action="{{ route('pengaturan_bot.destroy_group', $group) }}" 
                                              method="POST" 
                                              style="display: inline;"
                                              onsubmit="return confirm('Yakin ingin menghapus grup ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-delete" title="Hapus Grup">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">
                                Belum ada grup telegram yang terdaftar.
                                <br><br>
                                <button type="button" class="btn btn-primary" onclick="openGroupModal()">
                                    <i class="fas fa-plus"></i> Tambah Grup Pertama
                                </button>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Help Section --}}
        <div class="bg-light p-15 rounded mt-20">
            <h4 class="text-dark mb-10">
                <i class="fas fa-question-circle text-blue"></i> Cara Mendapatkan Chat ID:
            </h4>
            <ol class="text-light" style="margin-left: 20px;">
                <li>Tambahkan bot Anda ke grup Telegram yang diinginkan</li>
                <li>Kirim pesan apa saja di grup tersebut</li>
                <li>Buka URL berikut di browser: 
                    <code>https://api.telegram.org/bot[TOKEN_BOT]/getUpdates</code>
                </li>
                <li>Ganti <code>[TOKEN_BOT]</code> dengan token bot Anda</li>
                <li>Cari nilai <code>"id"</code> di dalam objek <code>"chat"</code></li>
                <li>Chat ID biasanya berupa angka negatif untuk grup (contoh: -1234567890)</li>
            </ol>
        </div>
    </div>

    {{-- Group Modal --}}
    <div id="groupModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Tambah Grup Telegram</h3>
                <button type="button" class="modal-close" onclick="closeGroupModal()">&times;</button>
            </div>
            
            <form id="groupForm" method="POST">
                @csrf
                <input type="hidden" id="methodField" name="_method" value="">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="groupName" class="form-label">
                            <i class="fas fa-tag"></i> Nama Grup:
                        </label>
                        <input type="text" 
                               id="groupName" 
                               name="name" 
                               class="form-control" 
                               placeholder="Contoh: Grup TL Wilayah 1"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="groupChatId" class="form-label">
                            <i class="fas fa-hashtag"></i> Chat ID:
                        </label>
                        <input type="text" 
                               id="groupChatId" 
                               name="chat_id" 
                               class="form-control" 
                               placeholder="Contoh: -1234567890"
                               required>
                    </div>

                    <div class="form-group">
                        <label for="groupDescription" class="form-label">
                            <i class="fas fa-comment"></i> Deskripsi (Opsional):
                        </label>
                        <textarea id="groupDescription" 
                                  name="description" 
                                  class="form-control" 
                                  rows="3"
                                  placeholder="Deskripsi grup telegram ini..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="isDefault" name="is_default" value="1">
                            <span class="checkmark"></span>
                            Jadikan grup default
                            <small class="text-light">Grup default akan dipilih secara otomatis saat mengirim laporan</small>
                        </label>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="closeGroupModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Grup
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('styles')
<style>
    .alert {
        padding: 15px;
        margin-bottom: 20px;
        border: 1px solid transparent;
        border-radius: 8px;
    }
    
    .alert-success {
        color: #155724;
        background-color: #d4edda;
        border-color: #c3e6cb;
    }
    
    .alert-danger {
        color: #721c24;
        background-color: #f8d7da;
        border-color: #f5c6cb;
    }
    
    .status-badge.default {
        background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);
        color: white;
    }
    
    code {
        background-color: #f8f9fa;
        color: #e83e8c;
        padding: 2px 4px;
        border-radius: 4px;
        font-family: 'Courier New', monospace;
    }
    
    .bg-light {
        background-color: #f8f9fa;
        border: 1px solid #e9ecef;
    }
    
    .text-blue {
        color: #007bff;
    }
    
    /* Modal Styles */
    .modal {
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .modal-content {
        background-color: white;
        border-radius: 8px;
        width: 90%;
        max-width: 500px;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .modal-header {
        padding: 20px;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h3 {
        margin: 0;
        color: var(--text-dark);
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #999;
    }
    
    .modal-close:hover {
        color: #333;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-footer {
        padding: 20px;
        border-top: 1px solid #e9ecef;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    
    .checkbox-label {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        cursor: pointer;
        margin-bottom: 0;
    }
    
    .checkbox-label input[type="checkbox"] {
        margin: 0;
    }
    
    .checkbox-label small {
        display: block;
        margin-top: 5px;
    }
</style>
@endpush

@push('scripts')
<script>
    // Test connection functionality
    document.getElementById('testConnectionBtn').addEventListener('click', async function() {
        const btn = this;
        const originalText = btn.innerHTML;
        
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
        
        try {
            const response = await fetch('{{ route("pengaturan_bot.test_connection") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert(`✅ ${result.message}\n\nInfo Bot:\n- Username: @${result.bot_info.username}\n- Nama: ${result.bot_info.first_name}`);
            } else {
                alert(`❌ ${result.message}`);
            }
        } catch (error) {
            alert('❌ Terjadi kesalahan saat testing koneksi: ' + error.message);
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    });
    
    // Modal functions
    function openGroupModal(isEdit = false) {
        const modal = document.getElementById('groupModal');
        const form = document.getElementById('groupForm');
        const title = document.getElementById('modalTitle');
        
        if (!isEdit) {
            title.textContent = 'Tambah Grup Telegram';
            form.action = '{{ route("pengaturan_bot.store_group") }}';
            document.getElementById('methodField').value = '';
            form.reset();
        }
        
        modal.style.display = 'flex';
    }
    
    function closeGroupModal() {
        document.getElementById('groupModal').style.display = 'none';
    }
    
    function editGroup(id, name, chatId, description, isDefault) {
        openGroupModal(true);
        
        const form = document.getElementById('groupForm');
        const title = document.getElementById('modalTitle');
        
        title.textContent = 'Edit Grup Telegram';
        form.action = `/pengaturan-bot/telegram-groups/${id}`;
        document.getElementById('methodField').value = 'PUT';
        
        document.getElementById('groupName').value = name;
        document.getElementById('groupChatId').value = chatId;
        document.getElementById('groupDescription').value = description || '';
        document.getElementById('isDefault').checked = isDefault;
    }
    
    // Close modal when clicking outside
    document.getElementById('groupModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeGroupModal();
        }
    });
    
    // Handle form validation
    document.getElementById('groupForm').addEventListener('submit', function(e) {
        const chatId = document.getElementById('groupChatId').value;
        
        // Basic validation for chat ID format
        if (!chatId.match(/^-?\d+$/)) {
            e.preventDefault();
            alert('❌ Chat ID harus berupa angka (positif atau negatif).\nContoh: -1234567890 atau 1234567890');
            return;
        }
    });
</script>
@endpush