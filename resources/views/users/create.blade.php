@extends('layouts.app')

@section('title', 'Tambah User Baru')
@section('page_title', 'Tambah User Baru')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Tambah User Baru</h2>
        <a href="{{ route('users.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <form method="POST" action="{{ route('users.store') }}">
        @csrf

        <div class="form-group">
            <label for="name">Nama</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus class="form-control">
            @error('name')
                <div class="alert alert-error mt-10">
                    <i class="fas fa-exclamation-triangle"></i>
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="form-control">
            @error('email')
                <div class="alert alert-error mt-10">
                    <i class="fas fa-exclamation-triangle"></i>
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="role">Role</label>
            <select id="role" name="role" required class="dropdown-select">
                <option value="">Pilih Role</option>
                <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="helpdesk" {{ old('role') === 'helpdesk' ? 'selected' : '' }}>Helpdesk</option>
            </select>
            @error('role')
                <div class="alert alert-error mt-10">
                    <i class="fas fa-exclamation-triangle"></i>
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required class="form-control">
            @error('password')
                <div class="alert alert-error mt-10">
                    <i class="fas fa-exclamation-triangle"></i>
                    {{ $message }}
                </div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation">Konfirmasi Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="form-control">
        </div>

        <div class="form-group text-center">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Simpan User
            </button>
        </div>
    </form>
</div>
@endsection