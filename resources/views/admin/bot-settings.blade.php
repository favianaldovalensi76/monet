@extends('layouts.app')

@section('title', 'Pengaturan Bot Telegram')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">🤖 Pengaturan Bot Telegram</h3>
                </div>
                <div class="card-body">
                    <!-- Bot Token Settings -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0">Token Bot Telegram</h5>
                                </div>
                                <div class="card-body">
                                    <form id="botTokenForm">
                                        @csrf
                                        <div class="mb-3">
                                            <label for="telegram_bot_token" class="form-label">Bot Token</label>
                                            <input type="password" class="form-control" id="telegram_bot_token" name="value" 
                                                   value="{{ $botSettings->where('key', 'telegram_bot_token')->first()->value ?? '' }}"
                                                   placeholder="123456789:ABCDEFghijklmnopqrstuvwxyz">
                                            <input type="hidden" name="key" value="telegram_bot_token">
                                            <div class="form-text">Token bot yang didapat dari @BotFather</div>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-save"></i> Simpan Token
                                            </button>
                                            <button type="button" class="btn btn-outline-info" id="testBotBtn">
                                                <i class="fas fa-test-tube"></i> Test Koneksi
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card border-info">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0">Status Bot</h5>
                                </div>
                                <div class="card-body">
                                    <div id="botStatus">
                                        <div class="alert alert-secondary">
                                            <i class="fas fa-info-circle"></i> Klik "Test Koneksi" untuk memeriksa status bot
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Telegram Groups -->
                    <div class="card border-success">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Grup Telegram</h5>
                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#groupModal">
                                <i class="fas fa-plus"></i> Tambah Grup
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped" id="groupsTable">
                                    <thead>
                                        <tr>
                                            <th>Nama Grup</th>
                                            <th>Chat ID</th>
                                            <th>Deskripsi</th>
                                            <th>Status</th>
                                            <th>Default</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($telegramGroups as $group)
                                        <tr data-group-id="{{ $group->id }}">
                                            <td>{{ $group->name }}</td>
                                            <td><code>{{ $group->chat_id }}</code></td>
                                            <td>{{ $group->description ?? '-' }}</td>
                                            <td>
                                                @if($group->is_active)
                                                    <span class="badge bg-success">Aktif</span>
                                                @else
                                                    <span class="badge bg-secondary">Nonaktif</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($group->is_default)
                                                    <span class="badge bg-primary">Default</span>
                                                @else
                                                    <span class="badge bg-light text-dark">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-info test-group-btn" 
                                                            data-group-id="{{ $group->id }}">
                                                        <i class="fas fa-paper-plane"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-primary edit-group-btn" 
                                                            data-group-id="{{ $group->id }}">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    @if(!$group->is_default)
                                                    <button type="button" class="btn btn-outline-danger delete-group-btn" 
                                                            data-group-id="{{ $group->id }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Group Modal -->
<div class="modal fade" id="groupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="groupModalTitle">Tambah Grup Telegram</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="groupForm">
                <div class="modal-body">
                    @csrf
                    <input type="hidden" id="groupId" name="id">
                    
                    <div class="mb-3">
                        <label for="groupName" class="form-label">Nama Grup *</label>
                        <input type="text" class="form-control" id="groupName" name="name" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="chatId" class="form-label">Chat ID *</label>
                        <input type="text" class="form-control" id="chatId" name="chat_id" required 
                               placeholder="-1001234567890">
                        <div class="form-text">ID grup Telegram (dimulai dengan -100 untuk supergroup)</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="groupDescription" class="form-label">Deskripsi</label>
                        <textarea class="form-control" id="groupDescription" name="description" rows="2"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="isActive" name="is_active" checked>
                            <label class="form-check-label" for="isActive">
                                Aktif
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="isDefault" name="is_default">
                            <label class="form-check-label" for="isDefault">
                                Jadikan sebagai grup default
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
$(document).ready(function() {
    // Save bot token
    $('#botTokenForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: '{{ route("bot_settings.update_setting") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('success', response.message);
            },
            error: function(xhr) {
                showAlert('danger', 'Gagal menyimpan token bot');
            }
        });
    });

    // Test bot connection
    $('#testBotBtn').on('click', function() {
        const btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Testing...');
        
        $.ajax({
            url: '{{ route("bot_settings.test_bot") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}'
            },
            success: function(response) {
                if (response.success) {
                    $('#botStatus').html(`
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle"></i> Bot berhasil terhubung!
                            <br><strong>Bot Info:</strong>
                            <br>Nama: ${response.bot_info.first_name}
                            <br>Username: @${response.bot_info.username}
                        </div>
                    `);
                } else {
                    $('#botStatus').html(`
                        <div class="alert alert-danger">
                            <i class="fas fa-times-circle"></i> ${response.message}
                        </div>
                    `);
                }
            },
            error: function() {
                $('#botStatus').html(`
                    <div class="alert alert-danger">
                        <i class="fas fa-times-circle"></i> Gagal melakukan test koneksi
                    </div>
                `);
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-test-tube"></i> Test Koneksi');
            }
        });
    });

    // Add/Edit group
    $('#groupForm').on('submit', function(e) {
        e.preventDefault();
        
        $.ajax({
            url: '{{ route("bot_settings.save_group") }}',
            method: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                showAlert('success', response.message);
                $('#groupModal').modal('hide');
                location.reload(); // Reload to show updated data
            },
            error: function(xhr) {
                showAlert('danger', 'Gagal menyimpan grup');
            }
        });
    });

    // Edit group button
    $('.edit-group-btn').on('click', function() {
        const groupId = $(this).data('group-id');
        const row = $(this).closest('tr');
        
        // Fill form with existing data
        $('#groupId').val(groupId);
        $('#groupName').val(row.find('td:eq(0)').text());
        $('#chatId').val(row.find('code').text());
        $('#groupDescription').val(row.find('td:eq(2)').text() === '-' ? '' : row.find('td:eq(2)').text());
        $('#isActive').prop('checked', row.find('.badge:contains("Aktif")').length > 0);
        $('#isDefault').prop('checked', row.find('.badge:contains("Default")').length > 0);
        
        $('#groupModalTitle').text('Edit Grup Telegram');
        $('#groupModal').modal('show');
    });

    // Test group message
    $('.test-group-btn').on('click', function() {
        const btn = $(this);
        const groupId = $(this).data('group-id');
        
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
        
        $.ajax({
            url: '{{ route("bot_settings.test_group") }}',
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                group_id: groupId
            },
            success: function(response) {
                showAlert(response.success ? 'success' : 'danger', response.message);
            },
            error: function() {
                showAlert('danger', 'Gagal mengirim pesan test');
            },
            complete: function() {
                btn.prop('disabled', false).html('<i class="fas fa-paper-plane"></i>');
            }
        });
    });

    // Delete group
    $('.delete-group-btn').on('click', function() {
        const groupId = $(this).data('group-id');
        const groupName = $(this).closest('tr').find('td:eq(0)').text();
        
        if (confirm(`Yakin ingin menghapus grup "${groupName}"?`)) {
            $.ajax({
                url: '{{ route("bot_settings.delete_group") }}',
                method: 'DELETE',
                data: {
                    _token: '{{ csrf_token() }}',
                    group_id: groupId
                },
                success: function(response) {
                    showAlert('success', response.message);
                    location.reload();
                },
                error: function(xhr) {
                    const response = xhr.responseJSON;
                    showAlert('danger', response.message || 'Gagal menghapus grup');
                }
            });
        }
    });

    // Reset modal when closed
    $('#groupModal').on('hidden.bs.modal', function() {
        $('#groupForm')[0].reset();
        $('#groupId').val('');
        $('#groupModalTitle').text('Tambah Grup Telegram');
    });

    function showAlert(type, message) {
        const alertHtml = `
            <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
        
        // Remove existing alerts
        $('.alert').remove();
        
        // Add new alert at the top
        $('.container-fluid').prepend(alertHtml);
        
        // Auto dismiss after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut();
        }, 5000);
    }
});
</script>
@endsection