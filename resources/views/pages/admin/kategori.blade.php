@extends('layouts.admin')

@section('title', 'Master Kategori - Admin Funfull')
@section('page_title', 'Master Kategori')
@section('page_subtitle', 'Kelola master kategori kuliner yang digunakan di halaman Beranda dan Katalog User')

@section('content')
    {{-- $masters & $unmapped dari Admin\AdminPageController@categories --}}
    <div class="ds-toolbar">
        <p style="color:var(--ds-mut);font-weight:500;">Master kategori mengatur nama, ikon, urutan, dan tampil/tidaknya
            kategori di katalog. Kategori toko dipetakan lewat slug yang sama.</p>
        <button type="button" class="ds-btn ds-btn-primary" onclick="openMasterForm()">+ Tambah Master Kategori</button>
    </div>

    <section class="ds-grid-equal">
        @forelse ($masters as $cat)
            <div class="ds-card" style="display:grid;gap:12px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
                    <div style="display:flex;align-items:center;gap:12px;">
                        <div class="ds-stat-ico is-{{ $cat->tone }}" style="width:46px;height:46px;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round">
                                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                                <rect x="14" y="14" width="7" height="7" rx="1.5" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="ds-card-title">{{ $cat->name }}</h3>
                            <p class="ds-cell-sub">Slug: /{{ $cat->slug }} · urutan {{ $cat->sort }} · ikon
                                {{ \App\Models\CatalogCategory::ICONS[$cat->icon] ?? $cat->icon }}</p>
                        </div>
                    </div>
                    <span
                        class="ds-pill {{ $cat->is_active ? 'is-green' : 'is-red' }}">{{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>

                <p style="font-size:13.5px;color:var(--ds-mut);">{{ $cat->tagline ?: 'Belum ada deskripsi.' }}</p>

                <div
                    style="display:flex;align-items:center;justify-content:space-between;padding-top:10px;border-top:1px solid var(--ds-line);flex-wrap:wrap;gap:8px">
                    <div style="display:flex;gap:14px;font-size:12.5px;font-weight:700;">
                        <span>{{ $cat->menu_count }} Menu</span>
                        <span style="color:var(--ds-mut);">·</span>
                        <span>{{ $cat->store_count }} Toko</span>
                    </div>

                    <div class="ds-actions">
                        <button type="button" class="ds-btn ds-btn-outline ds-btn-sm"
                            onclick="openMasterForm({{ json_encode(['url' => route('admin.categories.update', $cat), 'name' => $cat->name, 'slug' => $cat->slug, 'tagline' => $cat->tagline, 'icon' => $cat->icon, 'tone' => $cat->tone, 'sort' => $cat->sort]) }})">Edit</button>
                        <form method="POST" action="{{ route('admin.categories.toggle', $cat) }}">
                            @csrf @method('PATCH')
                            <button type="submit"
                                class="ds-btn {{ $cat->is_active ? 'ds-btn-danger-soft' : 'ds-btn-green' }} ds-btn-sm">{{ $cat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                        </form>
                        <form method="POST" action="{{ route('admin.categories.destroy', $cat) }}"
                            data-msg="Hapus master {{ $cat->name }}? Kategori di toko tidak ikut terhapus."
                            onsubmit="return confirm(this.dataset.msg)">
                            @csrf @method('DELETE')
                            <button type="submit" class="ds-btn ds-btn-outline ds-btn-sm">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="ds-card">
                <p class="ds-card-sub">Belum ada master kategori.</p>
            </div>
        @endforelse
    </section>

    @if ($unmapped->isNotEmpty())
        <section class="ds-card">
            <div class="ds-card-head">
                <div>
                    <h3 class="ds-card-title">Kategori Buatan Seller (belum ada master)</h3>
                    <p class="ds-card-sub">Tetap tampil di katalog dengan ikon label. Jadikan master untuk mengatur nama,
                        ikon, dan urutannya.</p>
                </div>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Slug</th>
                            <th>Menu</th>
                            <th>Toko</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unmapped as $u)
                            <tr>
                                <td>{{ $u['name'] }}</td>
                                <td>/{{ $u['slug'] }}</td>
                                <td>{{ $u['menu'] }}</td>
                                <td>{{ $u['toko'] }}</td>
                                <td><button type="button" class="ds-btn ds-btn-outline ds-btn-sm"
                                        onclick="openMasterForm(null, {{ json_encode(['name' => $u['name'], 'slug' => $u['slug']]) }})">Jadikan
                                        Master</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="ds-modal" id="admCatModal" hidden>
        <div class="ds-modal-dialog">
            <div class="ds-modal-head">
                <h3 id="admCatTitle">Tambah Master Kategori</h3>
                <button type="button" class="ds-btn ds-btn-outline ds-btn-icon"
                    onclick="funfullCloseModal('admCatModal')">✕</button>
            </div>
            <form class="ds-form-grid" id="admCatForm" method="POST" action="{{ route('admin.categories.store') }}">
                @csrf
                <input type="hidden" name="_method" value="POST" id="admCatMethod">
                <div class="ds-field">
                    <label class="ds-label" for="acName">Nama Kategori</label>
                    <input class="ds-input" id="acName" name="name" type="text"
                        placeholder="Contoh: Sweet & Dessert" required maxlength="80">
                </div>
                <div class="ds-field">
                    <label class="ds-label" for="acSlug">Slug URL</label>
                    <input class="ds-input" id="acSlug" name="slug" type="text" placeholder="sweet-dessert">
                </div>
                <div class="ds-field">
                    <label class="ds-label" for="acIcon">Ikon</label>
                    <select class="ds-select" id="acIcon" name="icon">
                        @foreach (\App\Models\CatalogCategory::ICONS as $k => $v)
                            <option value="{{ $k }}">{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ds-field">
                    <label class="ds-label" for="acTone">Warna</label>
                    <select class="ds-select" id="acTone" name="tone">
                        @foreach (\App\Models\CatalogCategory::TONES as $t)
                            <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="ds-field">
                    <label class="ds-label" for="acSort">Urutan</label>
                    <input class="ds-input" id="acSort" name="sort" type="number" min="0"
                        value="0">
                </div>
                <div class="ds-field is-full">
                    <label class="ds-label" for="acDesc">Deskripsi</label>
                    <textarea class="ds-textarea" id="acDesc" name="tagline" maxlength="255"
                        placeholder="Deskripsi kategori yang tampil di halaman user..."></textarea>
                </div>
                <div class="ds-modal-foot" style="grid-column:1/-1;margin-top:4px;">
                    <button type="button" class="ds-btn ds-btn-outline"
                        onclick="funfullCloseModal('admCatModal')">Batal</button>
                    <button type="submit" class="ds-btn ds-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function openMasterForm(cat, prefill) {
            const f = document.getElementById('admCatForm');
            f.reset();
            f.action = cat ? cat.url : @json(route('admin.categories.store'));
            document.getElementById('admCatMethod').value = cat ? 'PUT' : 'POST';
            document.getElementById('admCatTitle').textContent = cat ? 'Edit Master Kategori' : 'Tambah Master Kategori';
            const d = cat || prefill || {};
            ['name', 'slug', 'tagline', 'icon', 'tone', 'sort'].forEach(k => {
                const el = f.querySelector('[name="' + k + '"]');
                if (el && d[k] !== undefined && d[k] !== null) el.value = d[k];
            });
            funfullOpenModal('admCatModal');
        }
    </script>
@endpush
