@extends('layouts.seller')

@section('title', 'Kategori Menu - Seller Funfull')
@section('page_title', 'Kategori')
@section('page_subtitle', 'Kelompokkan menu toko agar pelanggan lebih mudah memilih')

@section('content')
@php
    // $store & $categories dari Seller\CategoryController@index
    $tones = ['orange', 'yellow', 'green', 'blue', 'red'];
@endphp

<div class="ds-toolbar">
    <div>
        <p style="color:var(--ds-mut);font-weight:500;">Menampilkan {{ $categories->where('is_active', true)->count() }} kategori aktif dari {{ $categories->count() }} kategori di {{ $store->name }}</p>
    </div>
    <button type="button" class="ds-btn ds-btn-primary" onclick="openCatForm()">+ Tambah Kategori</button>
</div>

<section class="ds-grid-equal">
    @forelse ($categories as $cat)
        <div class="ds-card" style="display:flex;flex-direction:column;gap:14px;">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div class="ds-stat-ico is-{{ $tones[$loop->index % count($tones)] }}" style="width:44px;height:44px;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                            <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="ds-card-title">{{ $cat->name }}</h3>
                        <p class="ds-card-sub">{{ $cat->products_count }} menu terdaftar</p>
                    </div>
                </div>
                <span class="ds-pill {{ $cat->is_active ? 'is-green' : 'is-red' }}" data-cat-pill>{{ $cat->is_active ? 'Aktif' : 'Disembunyikan' }}</span>
            </div>

            <p style="color:var(--ds-mut);font-size:13.5px;">{{ $cat->description ?: 'Belum ada deskripsi.' }}</p>

            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--ds-line);">
                <label class="ds-switch">
                    <input type="checkbox" {{ $cat->is_active ? 'checked' : '' }} data-toggle-url="{{ route('seller.categories.toggle', $cat) }}">
                    <span class="ds-switch-track"></span>
                    <span class="ds-switch-text">Tampilkan di Toko</span>
                </label>

                <div class="ds-actions">
                    <button type="button" class="ds-btn ds-btn-outline ds-btn-sm"
                            onclick="openCatForm({{ json_encode(["url" => route("seller.categories.update", $cat), "name" => $cat->name, "description" => $cat->description]) }})">Edit</button>
                    <form method="POST" action="{{ route('seller.categories.destroy', $cat) }}" data-msg="Hapus kategori {{ $cat->name }}?" onsubmit="return confirm(this.dataset.msg)">
                        @csrf @method('DELETE')
                        <button type="submit" class="ds-btn ds-btn-danger-soft ds-btn-sm">Hapus</button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="ds-card"><p class="ds-card-sub">Belum ada kategori.</p></div>
    @endforelse
</section>

<div class="ds-modal" id="addCatModal" hidden>
    <div class="ds-modal-dialog">
        <div class="ds-modal-head">
            <h3 id="catFormTitle">Tambah Kategori</h3>
            <button type="button" class="ds-btn ds-btn-outline ds-btn-icon" onclick="funfullCloseModal('addCatModal')">✕</button>
        </div>

        <form class="ds-form-grid" id="catForm" method="POST" action="{{ route('seller.categories.store') }}">
            @csrf
            <input type="hidden" name="_method" value="POST" id="catFormMethod">
            <div class="ds-field is-full">
                <label class="ds-label" for="catName">Nama Kategori</label>
                <input class="ds-input" id="catName" name="name" type="text" placeholder="Contoh: Dessert Spesial" required maxlength="80" list="masterCats">
                <datalist id="masterCats">
                    @foreach (\App\Models\CatalogCategory::map()->where('is_active', true) as $m)<option value="{{ $m->name }}">@endforeach
                </datalist>
                <small class="ds-cell-sub">Gunakan nama dari master kategori Funfull agar menu masuk ke filter katalog yang sama.</small>
            </div>
            <div class="ds-field is-full">
                <label class="ds-label" for="catDesc">Deskripsi</label>
                <textarea class="ds-textarea" id="catDesc" name="description" maxlength="255" placeholder="Deskripsi singkat kategori..."></textarea>
            </div>
            <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                <button type="button" class="ds-btn ds-btn-outline" onclick="funfullCloseModal('addCatModal')">Batal</button>
                <button type="submit" class="ds-btn ds-btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openCatForm(cat) {
        const form = document.getElementById('catForm');
        form.reset();
        form.action = cat ? cat.url : @json(route('seller.categories.store'));
        document.getElementById('catFormMethod').value = cat ? 'PUT' : 'POST';
        document.getElementById('catFormTitle').textContent = cat ? 'Edit Kategori' : 'Tambah Kategori';
        if (cat) {
            document.getElementById('catName').value = cat.name;
            document.getElementById('catDesc').value = cat.description || '';
        }
        funfullOpenModal('addCatModal');
    }

    document.querySelectorAll('[data-toggle-url]').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const pill = cb.closest('.ds-card').querySelector('[data-cat-pill]');
            ff.request(cb.dataset.toggleUrl, { method: 'PATCH', body: { aktif: cb.checked } }).then(function (res) {
                pill.className = 'ds-pill ' + (res.aktif ? 'is-green' : 'is-red');
                pill.textContent = res.aktif ? 'Aktif' : 'Disembunyikan';
                funfullToast(res.message);
            }).catch(function (err) { cb.checked = !cb.checked; funfullToast(err.message); });
        });
    });
</script>
@endpush
