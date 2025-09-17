@extends('layouts.app')

@section('title', 'Tambah Mapping Area Telegram')
@section('page_title', 'Tambah Mapping Area Telegram')

@section('content')
    <div class="card p-20">
        <div class="flex justify-between items-center mb-20">
            <div>
                <h2 class="card-title">Tambah Mapping Area Telegram</h2>
                <p>Buat mapping baru antara wilayah/kecamatan dengan username Telegram TL.</p>
            </div>
            <a href="{{ route('area_telegram_mapping.index') }}" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form action="{{ route('area_telegram_mapping.store') }}" method="POST">
            @csrf
            
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="wilayah" class="form-label required">Wilayah</label>
                    <input type="text" 
                           id="wilayah" 
                           name="wilayah" 
                           class="form-control @error('wilayah') error @enderror" 
                           value="{{ old('wilayah') }}" 
                           placeholder="Contoh: Magelang, Kebumen"
                           required>
                    @error('wilayah')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="kecamatan" class="form-label required">Kecamatan</label>
                    <input type="text" 
                           id="kecamatan" 
                           name="kecamatan" 
                           class="form-control @error('kecamatan') error @enderror" 
                           value="{{ old('kecamatan') }}" 
                           placeholder="Contoh: Banyusari"
                           required>
                    @error('kecamatan')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label class="form-label required">Username Telegram TL</label>
                <div id="telegram-usernames-container">
                    <div class="telegram-username-row">
                        <div class="flex items-center gap-2 mb-2">
                            <select name="telegram_usernames[]" 
                                    class="form-control telegram-username-select @error('telegram_usernames.0') error @enderror" 
                                    required>
                                <option value="">Pilih Username Telegram</option>
                                @forelse($telegramUsers as $user)
                                    <option value="{{ $user->username }}" 
                                            {{ collect(old('telegram_usernames'))->contains($user->username) ? 'selected' : '' }}>
                                        &#64;{{ $user->username }}@if($user->display_name) - {{ $user->display_name }}@endif
                                    </option>
                                @empty
                                    <option value="" disabled>Tidak ada username telegram tersedia</option>
                                @endforelse
                            </select>
                            <button type="button" 
                                    class="btn btn-outline btn-sm" 
                                    onclick="addTelegramUsernameRow()">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>
                </div>
                @error('telegram_usernames')
                    <span class="error-message">{{ $message }}</span>
                @enderror
                @error('telegram_usernames.*')
                    <span class="error-message">{{ $message }}</span>
                @enderror
                <small class="form-help">Pilih satu atau beberapa username Telegram TL untuk area ini</small>
                @if($telegramUsers->isEmpty())
                    <div class="alert alert-warning mt-2">
                        <i class="fas fa-exclamation-triangle"></i>
                        Belum ada username Telegram yang tersedia. 
                        <a href="{{ route('telegram_users.create') }}" class="text-blue">Tambah username Telegram</a> terlebih dahulu.
                    </div>
                @endif
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" 
                          name="description" 
                          class="form-control @error('description') error @enderror" 
                          rows="3" 
                          placeholder="Keterangan tambahan tentang mapping ini">{{ old('description') }}</textarea>
                @error('description')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" 
                           name="is_active" 
                           value="1" 
                           {{ old('is_active', true) ? 'checked' : '' }}>
                    <span class="checkmark"></span>
                    Mapping aktif
                </label>
                <small class="form-help">Mapping aktif akan digunakan dalam sistem pelaporan</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <a href="{{ route('area_telegram_mapping.index') }}" class="btn btn-outline">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
let telegramUserOptions = @json($telegramUsers->map(function($user) {
    return [
        'value' => $user->username,
        'text' => "&#64;{$user->username}" . ($user->display_name ? " - {$user->display_name}" : '')
    ];
}));

function addTelegramUsernameRow() {
    const container = document.getElementById('telegram-usernames-container');
    const rowCount = container.children.length;
    
    const newRow = document.createElement('div');
    newRow.className = 'telegram-username-row';
    newRow.innerHTML = `
        <div class="flex items-center gap-2 mb-2">
            <select name="telegram_usernames[]" class="form-control telegram-username-select" required>
                <option value="">Pilih Username Telegram</option>
                ${telegramUserOptions.map(option => 
                    `<option value="${option.value}">${option.text}</option>`
                ).join('')}
            </select>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeTelegramUsernameRow(this)">
                <i class="fas fa-minus"></i>
            </button>
        </div>
    `;
    
    container.appendChild(newRow);
}

function removeTelegramUsernameRow(button) {
    const container = document.getElementById('telegram-usernames-container');
    if (container.children.length > 1) {
        button.closest('.telegram-username-row').remove();
    }
}

// Restore old values jika ada error validation
document.addEventListener('DOMContentLoaded', function() {
    const oldValues = @json(old('telegram_usernames', []));
    if (oldValues.length > 1) {
        for (let i = 1; i < oldValues.length; i++) {
            addTelegramUsernameRow();
        }
        
        // Set values
        const selects = document.querySelectorAll('.telegram-username-select');
        oldValues.forEach((value, index) => {
            if (selects[index]) {
                selects[index].value = value;
            }
        });
    }
});
</script>
@endpush