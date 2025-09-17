@extends('layouts.app')

@section('title', 'Detail User')
@section('page_title', 'Detail User')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Detail User: {{ $user->name }}</h2>
        <div class="flex gap-3">
            @if(auth()->user()->isAdmin())
                <a href="{{ route('users.edit', $user) }}" class="btn btn-secondary">
                    <i class="fas fa-edit"></i> Edit
                </a>
            @endif
            <a href="{{ route('users.index') }}" class="btn btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <div class="grid grid-2-cols">
        <div>
            <div class="form-group">
                <label><strong>ID:</strong></label>
                <p class="text-dark">{{ $user->id }}</p>
            </div>

            <div class="form-group">
                <label><strong>Nama:</strong></label>
                <p class="text-dark font-bold">{{ $user->name }}</p>
            </div>

            <div class="form-group">
                <label><strong>Email:</strong></label>
                <p class="text-dark">{{ $user->email }}</p>
            </div>

            <div class="form-group">
                <label><strong>Role:</strong></label>
                <span class="status-badge {{ $user->role }}">
                    {{ ucfirst($user->role) }}
                </span>
            </div>
        </div>

        <div>
            <div class="form-group">
                <label><strong>Tanggal Dibuat:</strong></label>
                <p class="text-dark">{{ $user->created_at->format('d F Y, H:i') }}</p>
            </div>

            <div class="form-group">
                <label><strong>Terakhir Diupdate:</strong></label>
                <p class="text-dark">{{ $user->updated_at->format('d F Y, H:i') }}</p>
            </div>

            @if($user->email_verified_at)
                <div class="form-group">
                    <label><strong>Email Terverifikasi:</strong></label>
                    <span class="status-badge online">
                        Ya - {{ $user->email_verified_at->format('d F Y, H:i') }}
                    </span>
                </div>
            @else
                <div class="form-group">
                    <label><strong>Email Terverifikasi:</strong></label>
                    <span class="status-badge offline">
                        Belum Terverifikasi
                    </span>
                </div>
            @endif

            <div class="form-group">
                <label><strong>Status Akun:</strong></label>
                <span class="status-badge {{ $user->created_at->diffInDays() < 7 ? 'reported' : 'online' }}">
                    {{ $user->created_at->diffInDays() < 7 ? 'User Baru' : 'Aktif' }}
                </span>
            </div>
        </div>
    </div>
</div>
@endsection