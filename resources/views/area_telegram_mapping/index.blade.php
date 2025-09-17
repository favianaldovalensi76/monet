@extends('layouts.app')

@section('title', 'Manajemen Area Telegram')
@section('page_title', 'Manajemen Area Telegram')

@section('content')
    <div class="card p-20">
        <div class="flex justify-between items-center mb-20">
            <div>
                <h2 class="card-title">Mapping Area dengan Username Telegram</h2>
                <p>Kelola mapping antara wilayah/kecamatan dengan username Telegram TL.</p>
            </div>
            <a href="{{ route('area_telegram_mapping.create') }}" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Mapping
            </a>
        </div>

        <div class="flex justify-between items-center mb-20">
            <form action="{{ route('area_telegram_mapping.index') }}" method="GET" class="flex items-center gap-3">
                <input type="text" name="search" class="form-control" style="width: 250px;" 
                       placeholder="Cari wilayah, kecamatan..." value="{{ request('search') }}">
                
                <select name="wilayah" class="dropdown-select">
                    <option value="">Wilayah: Semua</option>
                    @foreach($wilayahList as $wilayah)
                        <option value="{{ $wilayah }}" {{ request('wilayah') == $wilayah ? 'selected' : '' }}>
                            {{ $wilayah }}
                        </option>
                    @endforeach
                </select>
                
                <select name="status" class="dropdown-select">
                    <option value="">Status: Semua</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                </select>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="{{ route('area_telegram_mapping.index') }}" class="btn btn-outline">
                    <i class="fas fa-sync-alt"></i> Reset
                </a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="data-table w-full">
                <thead>
                    <tr>
                        <th>Wilayah</th>
                        <th>Kecamatan</th>
                        <th>Username Telegram TL</th>
                        <th>Status</th>
                        <th>Deskripsi</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($areaMappings as $mapping)
                        <tr>
                            <td>
                                <strong>{{ $mapping->wilayah }}</strong>
                            </td>
                            <td>{{ $mapping->kecamatan }}</td>
                            <td>
                                <div class="telegram-usernames">
                                    @foreach($mapping->formatted_telegram_usernames as $username)
                                        <span class="telegram-badge">{{ $username }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <div class="status-toggle-container">
                                    <span class="status-badge {{ $mapping->is_active ? 'online' : 'offline' }}" id="status-badge-mapping-{{ $mapping->id }}">
                                        {{ $mapping->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <button type="button" 
                                            id="toggle-btn-mapping-{{ $mapping->id }}"
                                            class="btn-toggle {{ $mapping->is_active ? 'btn-deactivate' : 'btn-activate' }}"
                                            data-mapping-id="{{ $mapping->id }}"
                                            data-current-status="{{ $mapping->is_active ? '1' : '0' }}"
                                            onclick="toggleMappingStatus(this)"
                                            title="{{ $mapping->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                        <i class="fas {{ $mapping->is_active ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </div>
                            </td>
                            <td>{{ Str::limit($mapping->description, 50) ?? '-' }}</td>
                            <td>{{ $mapping->created_at->format('d/m/Y H:i') }}</td>
                            <td>
                                <div class="action-buttons">
                                    <a href="{{ route('area_telegram_mapping.edit', $mapping) }}" 
                                       class="btn-edit" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('area_telegram_mapping.destroy', $mapping) }}" 
                                          method="POST" style="display: inline;" 
                                          onsubmit="return confirm('Apakah Anda yakin ingin menghapus mapping ini?')">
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
                            <td colspan="7" class="text-center">Tidak ada mapping area telegram ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $areaMappings->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('styles')
<style>
.telegram-usernames {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
}

.telegram-badge {
    background: #0088cc;
    color: white;
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 12px;
    font-family: monospace;
}

.status-toggle-container {
    display: flex;
    align-items: center;
    gap: 10px;
}

.btn-toggle {
    background: none;
    border: none;
    cursor: pointer;
}

.btn-activate {
    color: green;
}

.btn-deactivate {
    color: red;
}
</style>
@endpush

@push('scripts')
<script>
async function toggleMappingStatus(button) {
    const mappingId = button.getAttribute('data-mapping-id');
    const newStatus = button.getAttribute('data-current-status') === '1' ? 'false' : 'true';
    const statusBadge = document.getElementById(`status-badge-mapping-${mappingId}`);
    
    // Store original button content
    const originalButtonContent = button.innerHTML;
    
    // Disable button during request
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    
    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        const response = await fetch(`/api/area-mapping/${mappingId}/toggle-status`, {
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
            showAlert('success', `Status mapping berhasil diubah menjadi ${isActive ? 'aktif' : 'nonaktif'}`);
            
            console.log(`Mapping ${mappingId} status updated to: ${isActive ? 'active' : 'inactive'}`);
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