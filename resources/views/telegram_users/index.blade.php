@extends('layouts.app')

@section('title', 'Manajemen Username Telegram')
@section('page_title', 'Manajemen Username Telegram')

@section('content')
    <div class="card p-20">
        <div class="flex justify-between items-center mb-20">
            <div>
                <h2 class="card-title">Daftar Username Telegram</h2>
                <p>Kelola username Telegram yang akan digunakan untuk mapping dengan wilayah.</p>
            </div>
            <a href="{{ route('telegram_users.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Username
            </a>
        </div>

        <div class="flex justify-between items-center mb-20">
            <form action="{{ route('telegram_users.index') }}" method="GET" class="flex items-center gap-3">
                <input type="text" name="search" class="form-control" style="width: 250px;" 
                       placeholder="Cari username, nama tampilan..." value="{{ request('search') }}">
                
                <select name="status" class="dropdown-select">
                    <option value="">Status: Semua</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="{{ route('telegram_users.index') }}" class="btn btn-outline">
                    <i class="fas fa-sync-alt"></i> Reset
                </a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table w-full">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Tampilan</th>
                        <th>Nama Lengkap</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($telegramUsers as $user)
                        <tr>
                            <td>
                                <code>{{ $user->formatted_username }}</code>
                            </td>
                            <td>{{ $user->display_name ?? '-' }}</td>
                            <td>{{ $user->full_name ?? '-' }}</td>
                            <td>
                                <div class="status-toggle-container">
                                    <span class="status-badge {{ $user->is_active ? 'online' : 'offline' }}" id="status-badge-{{ $user->id }}">
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <button type="button" 
                                            id="toggle-btn-{{ $user->id }}"
                                            class="btn-toggle {{ $user->is_active ? 'btn-deactivate' : 'btn-activate' }}"
                                            data-user-id="{{ $user->id }}"
                                            data-current-status="{{ $user->is_active ? '1' : '0' }}"
                                            onclick="toggleUserStatus(this)"
                                            title="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="fas {{ $user->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </div>
                            </td>
                            <td>{{ Str::limit($user->description, 50) ?? '-' }}</td>
                            <td>{{ $user->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('telegram_users.edit', $user) }}" 
                                       class="btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('telegram_users.destroy', $user) }}" 
                                          method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus username ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-delete" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada username Telegram ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $telegramUsers->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('styles')
<style>
.status-toggle-container {
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-toggle {
    background: none;
    border: none;
    cursor: pointer;
    font-size: 18px;
    transition: all 0.2s ease;
}

.btn-toggle:hover {
    transform: scale(1.1);
}

.btn-activate {
    color: #22c55e;
}

.btn-deactivate {
    color: #ef4444;
}

.btn-toggle:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}
</style>
@endpush

@push('scripts')
<script>
async function toggleUserStatus(button) {
    const userId = button.getAttribute('data-user-id');
    const newStatus = button.getAttribute('data-current-status') === '1' ? 'false' : 'true';
    const statusBadge = document.getElementById(`status-badge-${userId}`);
    
    // Store original button content
    const originalButtonContent = button.innerHTML;
    
    // Disable button during request
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        const response = await fetch(`/api/telegram-users/${userId}/toggle-status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_active: newStatus === 'true'
            })
        });

        const result = await response.json();

        if (result.success) {
            // Update UI based on the actual response
            const isActive = result.data.is_active;
            
            // Update status badge
            statusBadge.className = `status-badge ${isActive ? 'online' : 'offline'}`;
            statusBadge.textContent = isActive ? 'Aktif' : 'Nonaktif';
            
            // Update button appearance and functionality
            button.className = `btn-toggle ${isActive ? 'btn-deactivate' : 'btn-activate'}`;
            button.innerHTML = `<i class="fas ${isActive ? 'fa-toggle-on' : 'fa-toggle-off'}"></i>`;
            button.title = isActive ? 'Nonaktifkan' : 'Aktifkan';
            
            // Update the data-current-status attribute with the new toggle state
            button.setAttribute('data-current-status', isActive ? '1' : '0');
            
            // Show success message
            showAlert('success', `Status berhasil diubah menjadi ${isActive ? 'aktif' : 'nonaktif'}`);
            
            console.log(`User ${userId} status updated to: ${isActive ? 'active' : 'inactive'}`);
        } else {
            // Restore original button if failed
            button.innerHTML = originalButtonContent;
            throw new Error(result.message || 'Gagal mengubah status');
        }
    } catch (error) {
        console.error('Error toggling status:', error);
        // Restore original button content on error
        button.innerHTML = originalButtonContent;
        showAlert('error', 'Gagal mengubah status: ' + error.message);
    } finally {
        button.disabled = false;
    }
}

function showAlert(type, message) {
    // Remove any existing alerts first
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'error'} mb-20`;
    alertDiv.innerHTML = `
        <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'}"></i>
        ${message}
    `;
    
    // Insert at the top of the card
    const card = document.querySelector('.card');
    card.insertBefore(alertDiv, card.firstChild);
    
    // Remove after 3 seconds
    setTimeout(() => {
        alertDiv.remove();
    }, 3000);
}
</script>
@endpush