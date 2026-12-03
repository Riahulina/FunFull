@extends('layouts.seller')

@section('title', 'Manajemen Menu - Seller Funfull')
@section('page_title', 'Manajemen Menu')
@section('page_subtitle', 'Atur daftar makanan, harga, stok, dan ketersediaan menu toko')

@section('content')
@php
    // $menus & $categories dari Seller\ProductController@index
    $menuJson = $menus->map(fn ($m) => [
        'id' => $m->id, 'name' => $m->name, 'category_id' => $m->category_id, 'price' => $m->price,
        'compare_price' => $m->compare_price, 'stock' => $m->stock, 'is_available' => $m->is_available ? 1 : 0,
        'description' => $m->description, 'badge' => $m->badge,
        'image_url' => str_starts_with((string) $m->image, 'http') ? $m->image : '',
        'url' => route('seller.menu.update', $m),
    ])->keyBy('id');
@endphp

<section class="ds-card">
    <div class="ds-toolbar" style="margin-bottom: 18px;">
        <div class="ds-toolbar-left">
            <div class="ds-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
                </svg>
                <input type="search" id="menuSearch" placeholder="Cari nama menu...">
            </div>

            <select class="ds-select ds-filter-select" id="menuCatFilter" aria-label="Filter kategori">
                <option value="semua">Semua Kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
        </div>

        <button type="button" class="ds-btn ds-btn-primary" onclick="openMenuForm()">
            + Tambah Menu
        </button>
    </div>

    <div class="ds-table-wrap">
        <table class="ds-table" id="sellerMenuTable">
            <thead>
                <tr>
                    <th>Menu</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Terjual</th>
                    <th>Ketersediaan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr data-cat="{{ $menu->category_id }}" data-name="{{ strtolower($menu->name) }}">
                        <td>
                            <div class="ds-item-cell">
                                <img class="ds-thumb" src="{{ $menu->imageUrl() }}" alt="{{ $menu->name }}" loading="lazy">
                                <div>
                                    <p class="ds-cell-title">{{ $menu->name }}</p>
                                    <p class="ds-cell-sub">★ {{ number_format($menu->rating_avg, 1) }} rating · {{ $menu->rating_count }} ulasan</p>
                                    @if ($menu->moderation_status !== 'tayang')
                                        <span class="ds-pill is-red" title="{{ $menu->moderation_reason }}">{{ $menu->moderationLabel() }} Admin</span>
                                    @endif
                                    @if ($w = $menu->warnings->sortByDesc('id')->first())
                                        <p class="ds-cell-sub" style="color:#D91E2A">⚠ {{ $w->reason }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><span class="ds-pill is-yellow">{{ $menu->category?->name ?? 'Tanpa kategori' }}</span></td>
                        <td class="ds-price">
                            Rp{{ number_format($menu->price, 0, ',', '.') }}
                            @if ($menu->compare_price)<br><del class="ds-cell-sub">Rp{{ number_format($menu->compare_price, 0, ',', '.') }}</del>@endif
                        </td>
                        <td>{{ $menu->stock > 0 ? $menu->stock . ' porsi' : 'Habis' }}</td>
                        <td>{{ $menu->sold_count }}x</td>
                        <td>
                            <label class="ds-switch">
                                <input type="checkbox" {{ $menu->is_available ? 'checked' : '' }} data-toggle-url="{{ route('seller.menu.toggle', $menu) }}">
                                <span class="ds-switch-track"></span>
                                <span class="ds-switch-text">{{ $menu->is_available ? 'Tersedia' : 'Habis' }}</span>
                            </label>
                        </td>
                        <td>
                            <div class="ds-actions">
                                <button type="button" class="ds-btn ds-btn-outline ds-btn-sm" onclick="openMenuForm({{ $menu->id }})">Edit</button>
                                <form method="POST" action="{{ route('seller.menu.destroy', $menu) }}" data-msg="Hapus menu {{ $menu->name }}? Riwayat pesanan tetap tersimpan." onsubmit="return confirm(this.dataset.msg)">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Belum ada menu. Klik "+ Tambah Menu" untuk mulai berjualan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

{{-- MODAL TAMBAH / EDIT MENU --}}
<div class="ds-modal" id="addMenuModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="menuFormTitle">Tambah Menu</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('addMenuModal')">✕</button>
        </div>

        <form class="ds-form-grid" id="menuForm" method="POST" action="{{ route('seller.menu.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" value="POST" id="menuFormMethod">
            <div class="ds-field is-full">
                <label class="ds-label" for="mName">Nama Menu</label>
                <input class="ds-input" id="mName" name="name" type="text" placeholder="Contoh: Chicken Burger Crispy" required maxlength="120">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mCat">Kategori</label>
                <select class="ds-select" id="mCat" name="category_id">
                    <option value="">Tanpa kategori</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mPrice">Harga Jual (Rp)</label>
                <input class="ds-input" id="mPrice" name="price" type="number" min="500" placeholder="25000" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mCompare">Harga Coret (opsional)</label>
                <input class="ds-input" id="mCompare" name="compare_price" type="number" min="0" placeholder="30000">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mStock">Stok</label>
                <input class="ds-input" id="mStock" name="stock" type="number" min="0" value="30" required>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mStatus">Status</label>
                <select class="ds-select" id="mStatus" name="is_available">
                    <option value="1">Tersedia</option>
                    <option value="0">Habis</option>
                </select>
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mBadge">Label (opsional)</label>
                <input class="ds-input" id="mBadge" name="badge" type="text" maxlength="40" placeholder="Best Seller">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mImage">Foto (JPG/PNG/WebP, maks 2 MB)</label>
                <input class="ds-input" id="mImage" name="image_file" type="file" accept="image/png,image/jpeg,image/webp">
            </div>
            <div class="ds-field">
                <label class="ds-label" for="mImageUrl">atau URL Foto</label>
                <input class="ds-input" id="mImageUrl" name="image_url" type="url" placeholder="https://...">
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="mDesc">Deskripsi Singkat</label>
                <textarea class="ds-textarea" id="mDesc" name="description" maxlength="1000" placeholder="Deskripsikan cita rasa dan bahan menu..."></textarea>
            </div>
            <div class="ds-modal-foot is-full" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('addMenuModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Menu</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const MENUS = @json($menuJson);
    const STORE_URL = @json(route('seller.menu.store'));

    function openMenuForm(id) {
        const form = document.getElementById('menuForm');
        const m = id ? MENUS[id] : null;
        form.reset();
        form.action = m ? m.url : STORE_URL;
        document.getElementById('menuFormMethod').value = m ? 'PUT' : 'POST';
        document.getElementById('menuFormTitle').textContent = m ? 'Edit Menu' : 'Tambah Menu';
        if (m) {
            document.getElementById('mName').value = m.name;
            document.getElementById('mCat').value = m.category_id || '';
            document.getElementById('mPrice').value = m.price;
            document.getElementById('mCompare').value = m.compare_price || '';
            document.getElementById('mStock').value = m.stock;
            document.getElementById('mStatus').value = m.is_available;
            document.getElementById('mBadge').value = m.badge || '';
            document.getElementById('mImageUrl').value = m.image_url || '';
            document.getElementById('mDesc').value = m.description || '';
        }
        funfullOpenModal('addMenuModal');
    }

    (function () {
        const search = document.getElementById('menuSearch');
        const cat = document.getElementById('menuCatFilter');
        const rows = document.querySelectorAll('#sellerMenuTable tbody tr[data-name]');

        function filter() {
            const q = (search.value || '').trim().toLowerCase();
            const c = cat.value;
            rows.forEach(function (r) {
                const okName = !q || (r.dataset.name || '').includes(q);
                const okCat = c === 'semua' || r.dataset.cat === c;
                r.hidden = !(okName && okCat);
            });
        }
        if (search) search.addEventListener('input', filter);
        if (cat) cat.addEventListener('change', filter);

        document.querySelectorAll('#sellerMenuTable [data-toggle-url]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                const label = cb.closest('.ds-switch').querySelector('.ds-switch-text');
                ff.request(cb.dataset.toggleUrl, { method: 'PATCH', body: { aktif: cb.checked } }).then(function (res) {
                    if (label) label.textContent = res.aktif ? 'Tersedia' : 'Habis';
                    funfullToast(res.message);
                }).catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
            });
        });
    })();
</script>
@endpush
