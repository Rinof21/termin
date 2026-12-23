@extends('layouts.app', ['title' => 'Master Data Ruangan'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Data Ruangan</span>
@endsection

@section('content')
<div class="space-y-6" x-data="ruanganTableApp([{{ $ruangans->pluck('id')->implode(',') }}], @js($usageMap))">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Master Data Ruangan Perkuliahan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar ruang kuliah, laboratorium mikroskopik, non-mikroskopik, dan ruang diskusi Fakultas Kedokteran</p>
        </div>
        <div class="flex items-center gap-2.5">
            <!-- Tombol Toggle Mode Pilih / Select -->
            <button type="button" @click="toggleSelectMode()" 
                    :class="isSelectMode ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 border rounded-xl text-xs font-semibold shadow-xs transition">
                <i :class="isSelectMode ? 'bi bi-check-all text-base' : 'bi bi-check2-square text-brand-600 text-sm'"></i>
                <span x-text="isSelectMode ? 'Selesai Memilih' : 'Pilih / Select'"></span>
            </button>

            <a href="{{ route('admin.ruangans.create') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-sm transition">
                <i class="bi bi-door-open-fill"></i>
                <span>Tambah Ruangan Baru</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Ruangan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl shrink-0">
                <i class="bi bi-building"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Total Ruangan</span>
                <span class="text-xl font-extrabold text-slate-900">{{ $counts['total'] }}</span>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                <i class="bi bi-easel"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Ruang Kuliah</span>
                <span class="text-xl font-extrabold text-indigo-700">{{ $counts['ruang_kuliah'] }}</span>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                <i class="bi bi-radioactive"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Laboratorium</span>
                <span class="text-xl font-extrabold text-emerald-700">{{ $counts['laboratorium'] }}</span>
            </div>
        </div>

        <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shrink-0">
                <i class="bi bi-chat-square-dots"></i>
            </div>
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400 block">Ruang Diskusi</span>
                <span class="text-xl font-extrabold text-purple-700">{{ $counts['ruang_diskusi'] }}</span>
            </div>
        </div>
    </div>

    <!-- Filter & Toolbar Pencarian -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.ruangans.index') }}" class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="bi bi-search"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nama ruangan, kode (misal: RK-A112), atau gedung..."
                       class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
            </div>

            <div class="w-full sm:w-48">
                <select name="tipe" onchange="this.form.submit()"
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    <option value="">Semua Tipe Ruangan</option>
                    @foreach($tipes as $t)
                        <option value="{{ $t }}" {{ $tipeFilter === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            @if($search || $tipeFilter)
                <a href="{{ route('admin.ruangans.index') }}" 
                   class="px-3.5 py-2 text-sm text-slate-500 hover:text-slate-800 border border-slate-200 hover:bg-slate-50 rounded-xl transition flex items-center justify-center gap-1.5 whitespace-nowrap">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Form Aksi Hapus Massal (Bulk Delete Form) -->
    <form id="bulkDeleteForm" action="{{ route('admin.ruangans.bulk-delete') }}" method="POST" @submit="confirmBulkDelete($event)">
        @csrf
        <template x-for="id in selectedIds" :key="id">
            <input type="hidden" name="ids[]" :value="id">
        </template>
    </form>

    <!-- Toolbar Melayang Aksi Massal -->
    <div x-cloak x-show="selectedIds.length > 0" 
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="flex flex-col sm:flex-row items-center justify-between gap-3 p-4 bg-brand-50 border border-brand-200 rounded-2xl shadow-sm">
        <div class="flex items-center gap-3 text-xs text-brand-900 font-semibold">
            <div class="w-8 h-8 rounded-xl bg-brand-600 text-white flex items-center justify-center font-bold text-sm shadow-xs">
                <span x-text="selectedIds.length"></span>
            </div>
            <span>Ruangan terpilih untuk tindakan massal</span>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
            <button type="button" @click="selectedIds = []" 
                    class="px-3.5 py-2 text-xs text-slate-600 hover:text-slate-800 font-semibold rounded-xl hover:bg-white bg-slate-100/70 border border-slate-200 transition">
                Batalkan Pilihan
            </button>
            <button type="submit" form="bulkDeleteForm"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                <i class="bi bi-trash-fill text-sm"></i>
                <span>Hapus (<span x-text="selectedIds.length"></span>) Ruangan Terpilih</span>
            </button>
        </div>
    </div>

    <!-- Tabel Data Ruangan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <!-- Kolom Checklist Select All -->
                        <th x-show="isSelectMode" x-cloak class="px-4 py-3.5 w-12 text-center transition">
                            <input type="checkbox" @click="toggleAll()" :checked="allSelected" 
                                   title="Pilih Semua di Halaman Ini"
                                   class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20 cursor-pointer">
                        </th>
                        <th class="px-3 py-3.5 w-14 text-center">No.</th>
                        <th class="px-4 py-3.5">Kode</th>
                        <th class="px-6 py-3.5">Nama Ruangan</th>
                        <th class="px-4 py-3.5">Tipe Ruangan</th>
                        <th class="px-4 py-3.5">Kapasitas</th>
                        <th class="px-4 py-3.5">Lokasi / Gedung</th>
                        <th class="px-4 py-3.5 text-center">Status</th>
                        <th class="px-6 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($ruangans as $ruangan)
                        @php
                            $usage = $usageMap[$ruangan->id] ?? ['is_linked' => false, 'items' => [], 'jadwal_count' => 0, 'mata_kuliah_count' => 0, 'jadwal_trash_count' => 0];
                            $isLinked = !empty($usage['is_linked']);
                            $confirmHtml = null;
                            if ($isLinked) {
                                $listItems = '';
                                foreach ($usage['items'] as $item) {
                                    $listItems .= '<li class="flex items-center justify-between gap-2 py-1 border-b border-rose-100 last:border-b-0">'
                                        . '<span class="text-slate-700 font-medium">' . e($item['table']) . '</span>'
                                        . '<span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 font-bold text-[11px] shrink-0">' . (int) $item['count'] . ' ' . e($item['unit']) . '</span>'
                                        . '</li>';
                                }
                                $kodeLabel = $ruangan->kode ? '[' . e($ruangan->kode) . '] ' : '';
                                $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                                    . '<p class="text-slate-600">Data ruangan <strong>' . $kodeLabel . e($ruangan->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus ruangan ini <strong>akan memengaruhi tabel terkait</strong> (pilihan ruangan & deteksi bentrok):</p>'
                                    . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                                    . '<p class="text-slate-500 text-[11px] pt-0.5">Alternatif aman: Anda dapat mengubah status ruangan menjadi <strong>Nonaktif</strong>. Tetap ingin menghapus permanen?</p>'
                                    . '</div>';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition" :class="selectedIds.includes({{ $ruangan->id }}) ? 'bg-brand-50/30' : ''">
                            <!-- Checkbox Item -->
                            <td x-show="isSelectMode" x-cloak class="px-4 py-4 text-center transition">
                                <input type="checkbox" :value="{{ $ruangan->id }}" x-model="selectedIds"
                                       class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20 cursor-pointer">
                            </td>

                            <!-- Nomor Urut -->
                            <td class="px-3 py-4 text-center font-mono text-xs text-slate-400">
                                {{ $loop->iteration + ($ruangans->currentPage() - 1) * $ruangans->perPage() }}.
                            </td>

                            <!-- Kode Ruangan -->
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $ruangan->kode ?: '-' }}
                                </span>
                            </td>

                            <!-- Nama Ruangan -->
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900 leading-snug">
                                    {{ $ruangan->nama }}
                                </div>
                                @if($ruangan->keterangan)
                                    <div class="text-xs text-slate-400 line-clamp-1 mt-0.5">
                                        {{ $ruangan->keterangan }}
                                    </div>
                                @endif
                                @if(($usage['jadwal_count'] ?? 0) > 0 || ($usage['mata_kuliah_count'] ?? 0) > 0)
                                    <div class="flex items-center flex-wrap gap-1 mt-1">
                                        @if(($usage['jadwal_count'] ?? 0) > 0)
                                            <span class="inline-block text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 px-2 py-0.2 rounded-full">
                                                {{ $usage['jadwal_count'] }} Jadwal
                                            </span>
                                        @endif
                                        @if(($usage['mata_kuliah_count'] ?? 0) > 0)
                                            <span class="inline-block text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 px-2 py-0.2 rounded-full">
                                                {{ $usage['mata_kuliah_count'] }} Materi
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <!-- Tipe Ruangan -->
                            <td class="px-4 py-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $ruangan->badge_class }}">
                                    @if($ruangan->tipe === 'Laboratorium')
                                        <i class="bi bi-radioactive text-[11px]"></i>
                                    @elseif($ruangan->tipe === 'Ruang Diskusi')
                                        <i class="bi bi-chat-square-dots text-[11px]"></i>
                                    @else
                                        <i class="bi bi-easel text-[11px]"></i>
                                    @endif
                                    <span>{{ $ruangan->tipe }}</span>
                                </span>
                            </td>

                            <!-- Kapasitas -->
                            <td class="px-4 py-4 whitespace-nowrap text-slate-600 text-xs font-medium">
                                @if($ruangan->kapasitas)
                                    <span class="inline-flex items-center gap-1 font-semibold text-slate-800">
                                        <i class="bi bi-people text-slate-400"></i>
                                        {{ $ruangan->kapasitas }} Mahasiswa
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Lokasi / Gedung -->
                            <td class="px-4 py-4 whitespace-nowrap text-slate-600 text-xs">
                                <span class="inline-flex items-center gap-1">
                                    <i class="bi bi-geo-alt text-slate-400 text-xs"></i>
                                    <span>{{ $ruangan->lokasi ?: '-' }}</span>
                                </span>
                            </td>

                            <!-- Status Aktif -->
                            <td class="px-4 py-4 text-center whitespace-nowrap">
                                @if($ruangan->is_aktif)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                        Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <!-- Tombol Tindakan -->
                            <td class="px-6 py-4 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.ruangans.edit', $ruangan) }}" 
                                       class="p-2 text-slate-400 hover:text-brand-600 hover:bg-brand-50 rounded-xl transition"
                                       title="Ubah Data Ruangan">
                                        <i class="bi bi-pencil-square text-base"></i>
                                    </a>

                                    <form action="{{ route('admin.ruangans.destroy', $ruangan) }}" method="POST"
                                          @if($isLinked)
                                              data-confirm-title="Peringatan: Data Ruangan Tertaut!"
                                              data-confirm-icon="warning"
                                              data-confirm-btn="Ya, Tetap Hapus"
                                              data-confirm-html="{{ $confirmHtml }}"
                                          @else
                                              data-confirm-title="Hapus Ruangan?"
                                              data-confirm-btn="Ya, Hapus Ruangan"
                                              data-confirm="Ruangan '{{ addslashes($ruangan->nama) }}' akan dihapus permanen dari sistem."
                                          @endif
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-xl transition"
                                                title="{{ $isLinked ? 'Hapus Ruangan (Tertaut ke tabel lain)' : 'Hapus Ruangan' }}">
                                            <i class="bi bi-trash text-base"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-14 h-14 rounded-2xl bg-slate-50 border border-slate-100 text-slate-300 flex items-center justify-center mx-auto mb-3 text-2xl">
                                    <i class="bi bi-door-closed"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-600">Belum ada data ruangan ditemukan</p>
                                <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Tambah Ruangan Baru" untuk menambahkan ruangan perkuliahan.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($ruangans->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $ruangans->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    function ruanganTableApp(currentPageIds, usageMap = {}) {
        return {
            isSelectMode: false,
            selectedIds: [],
            pageIds: currentPageIds || [],
            usageMap: usageMap || {},

            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },

            get allSelected() {
                return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
            },

            toggleSelectMode() {
                this.isSelectMode = !this.isSelectMode;
                if (!this.isSelectMode) {
                    this.selectedIds = [];
                }
            },

            toggleAll() {
                if (this.allSelected) {
                    this.selectedIds = this.selectedIds.filter(id => !this.pageIds.includes(id));
                } else {
                    const toAdd = this.pageIds.filter(id => !this.selectedIds.includes(id));
                    this.selectedIds = [...this.selectedIds, ...toAdd];
                }
            },

            confirmBulkDelete(e) {
                e.preventDefault();
                const form = e.target;
                const count = this.selectedIds.length;
                if (count === 0) {
                    swalAlert('Pilih Ruangan', 'Silakan pilih setidaknya satu ruangan untuk dihapus.', 'info');
                    return false;
                }

                const linkedRuangans = this.selectedIds
                    .map(id => this.usageMap[id])
                    .filter(u => u && u.is_linked);

                if (linkedRuangans.length > 0) {
                    let rows = '';
                    linkedRuangans.forEach(u => {
                        const kodeLabel = u.kode ? `[${this.escapeHtml(u.kode)}] ` : '';
                        const summary = (u.items || [])
                            .map(item => `${this.escapeHtml(item.table)}: <strong>${item.count} ${this.escapeHtml(item.unit)}</strong>`)
                            .join(' &bull; ');
                        rows += `<li class="py-1.5 border-b border-rose-100 last:border-b-0">`
                            + `<div class="font-bold text-slate-800">${kodeLabel}${this.escapeHtml(u.nama)}</div>`
                            + `<div class="text-[11px] text-slate-600 mt-0.5">${summary}</div>`
                            + `</li>`;
                    });

                    const html = `<div class="text-left text-xs space-y-2.5 mt-1">`
                        + `<p class="text-slate-600">Sebanyak <strong>${linkedRuangans.length} dari ${count}</strong> ruangan yang dipilih sudah tertaut ke tabel lain. Menghapus data ini <strong>akan memengaruhi tabel terkait</strong>:</p>`
                        + `<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 max-h-48 overflow-y-auto">${rows}</ul>`
                        + `<p class="text-slate-500 text-[11px]">Alternatif aman: nonaktifkan ruangan jika hanya tidak dipakai sementara. Tindakan hapus bersifat permanen.</p>`
                        + `</div>`;

                    swalConfirm(
                        'Peringatan: Data Ruangan Tertaut!',
                        '',
                        () => { form.submit(); },
                        { html, confirmText: 'Ya, Tetap Hapus', icon: 'warning' }
                    );
                    return false;
                }

                swalConfirm(
                    'Hapus ' + count + ' Ruangan Terpilih?',
                    'Semua ruangan yang dipilih akan dihapus permanen. Tindakan ini tidak dapat dibatalkan.',
                    () => { form.submit(); },
                    { confirmText: 'Ya, Hapus Massal', icon: 'warning' }
                );
                return false;
            }
        };
    }
</script>
@endsection

