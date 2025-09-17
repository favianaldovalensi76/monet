@extends('layouts.app')

@section('title', 'Edit Username Telegram')
@section('page_title', 'Edit Username Telegram')

@section('content')
    <div class="card p-20">
        <div class="flex justify-between items-center mb-20">
            <div>
                <h2 class="card-title">Edit Username Telegram</h2>
                <p>Edit username Telegram: <code>{{ $telegramUser->formatted_username }}</code></p>
            </div>
            <a href="{{ route('telegram_users.index') }}" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>

        <form action="{{ route('telegram_users.update', $telegramUser) }}" method="POST">
            @csrf
            @method('PUT')
            
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="username" class="form-label required">Username Telegram</label>
                    <input type="text" 
                           id="username" 
                           name="username" 
                           class="form-control @error('username') error @enderror" 
                           value="{{ old('username', $telegramUser->username) }}" 
                           placeholder="ridwan_ds (tanpa @)"
                           required>
                    @error('username')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                    <small class="form-help">Masukkan username tanpa tanda @</small>
                </div>

                <div class="form-group">
                    <label for="display_name" class="form-label">Nama Tampilan</label>
                    <input type="text" 
                           id="display_name" 
                           name="display_name" 
                           class="form-control @error('display_name') error @enderror" 
                           value="{{ old('display_name', $telegramUser->display_name) }}" 
                           placeholder="Ridwan DS">
                    @error('display_name')
                        <span class="error-message">{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="full_name" class="form-label">Nama Lengkap</label>
                <input type="text" 
                       id="full_name" 
                       name="full_name" 
                       class="form-control @error('full_name') error @enderror" 
                       value="{{ old('full_name', $telegramUser->full_name) }}" 
                       placeholder="Ridwan Dwi Septian">
                @error('full_name')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="description" class="form-label">Deskripsi</label>
                <textarea id="description" 
                          name="description" 
                          class="form-control @error('description') error @enderror" 
                          rows="3" 
                          placeholder="Keterangan tambahan tentang username ini">{{ old('description', $telegramUser->description) }}</textarea>
                @error('description')
                    <span class="error-message">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label class="checkbox-label">
                    <input type="checkbox" 
                           name="is_active" 
                           value="1" 
                           {{ old('is_active', $telegramUser->is_active) ? 'checked' : '' }}>
                    <span class="checkmark"></span>
                    Username aktif
                </label>
                <small class="form-help">Username aktif akan muncul dalam pilihan saat mapping dengan wilayah</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
                <a href="{{ route('telegram_users.index') }}" class="btn btn-outline">
                    <i class="fas fa-times"></i> Batal
                </a>
            </div>
        </form>
    </div>
@endsection