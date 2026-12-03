@extends('layouts.admin')

@section('title', 'Kelola Admin - Admin Funfull')
@section('page_title', 'Kelola Admin')
@section('page_subtitle', 'Atur hak akses tim administrator dan operator sistem Funfull')

@section('content')
{{-- $admins, $roles, $canManage dari Admin\AdminPageController@admins --}}
@php $access = ['Super Admin' => 'Akses Penuh Sistem', 'Admin Operasional' => 'Pengguna, Toko & Pesanan', 'Admin Keuangan' => 'Laporan, Promo & Transaksi', 'Moderator Konten' => 'Menu & Ulasan']; @endphp
<section class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">Daftar Akun Administrator</h3>
            <p class="ds-card-sub">{{ $canManage ? 'Kelola peran dan izin akses internal Funfull' : 'Hanya Super Admin yang dapat menambah atau mengubah akun admin' }}</p>
        </div>
        @if ($canManage)
            <button type="button" class="ds-btn ds-btn-primary" onclick="funfullOpenModal('addAdminModal')">+ Tambah Admin</button>
        @endif
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table">
            <thead>
                <tr>
                    <th>Administrator</th>
                    <th>Peran</th>
                    <th>Hak Akses</th>
                    <th>Aktivitas Terakhir</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($admins as $adm)
                    @php $role = $adm->admin_role ?: 'Super Admin'; @endphp
                    <tr>
                        <td>
                            <div style="display:flex;align-items:center;gap:11px;">
                                <div class="ds-ava" style="background:var(--ds-orange-soft);color:var(--ds-orange-d);">{{ strtoupper(mb_substr($adm->name, 0, 2)) }}</div>
                                <div>
                                    <p class="ds-cell-title">{{ $adm->name }}@if ($adm->id === auth()->id()) <small>(Anda)</small>@endif</p>
                                    <p class="ds-cell-sub">{{ $adm->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td><span class="ds-pill is-yellow">{{ $role }}</span></td>
                        <td>{{ $access[$role] ?? '-' }}</td>
                        <td>{{ $adm->last_login_at?->diffForHumans() ?? 'Belum pernah login' }}</td>
                        <td><span class="ds-pill is-{{ $adm->isActive() ? 'green' : 'red' }}">{{ $adm->isActive() ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            @if ($canManage)
                                <div class="ds-actions">
                                    <form method="POST" action="{{ route('admin.admins.update', $adm) }}" style="display:flex;gap:6px">
                                        @csrf @method('PUT')
                                        <select class="ds-select" name="admin_role" style="padding:6px 8px;min-width:150px" onchange="this.form.submit()" aria-label="Ubah peran {{ $adm->name }}">
                                            @foreach ($roles as $r)<option @selected($role === $r)>{{ $r }}</option>@endforeach
                                        </select>
                                    </form>
                                    @if ($adm->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.admins.toggle', $adm) }}" data-msg="{{ $adm->isActive() ? 'Nonaktifkan' : 'Aktifkan' }} akses {{ $adm->name }}?" onsubmit="return confirm(this.dataset.msg)">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="ds-btn {{ $adm->isActive() ? 'ds-btn-danger-soft' : 'ds-btn-green' }} ds-btn-sm">{{ $adm->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="ds-cell-sub">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if ($canManage)
<div class="ds-modal" id="addAdminModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3>Tambah Admin</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('addAdminModal')">✕</button>
        </div>
        <form class="ds-form-grid" method="POST" action="{{ route('admin.admins.store') }}">
            @csrf
            <div class="ds-field is-full">
                <label class="ds-label" for="aName">Nama Lengkap</label>
                <input class="ds-input" id="aName" name="name" type="text" value="{{ old('name') }}" placeholder="Nama administrator" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="aEmail">Email Kerja</label>
                <input class="ds-input" id="aEmail" name="email" type="email" value="{{ old('email') }}" placeholder="nama@funfull.com" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="aRole">Peran</label>
                <select class="ds-select" id="aRole" name="admin_role">
                    @foreach ($roles as $r)<option>{{ $r }}</option>@endforeach
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="aPass">Password Awal</label>
                <input class="ds-input" id="aPass" name="password" type="password" minlength="8" required autocomplete="new-password">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="aPass2">Konfirmasi Password</label>
                <input class="ds-input" id="aPass2" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password">
            </div>
            <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('addAdminModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Admin</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
