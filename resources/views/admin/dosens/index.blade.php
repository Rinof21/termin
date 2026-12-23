@extends('layouts.app', ['title' => 'Data Dosen Pengajar'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Data Dosen</span>
@endsection

@section('content')
<div class="space-y-6" x-data="dosenTableApp([{{ $dosens->pluck('id')->implode(',') }}], @js($usageMap))">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Dosen Prodi S1 Kedokteran</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar dokter pendidik klinis & dosen pengampu perkuliahan termin</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap">
            <!-- Tombol Ekspor Excel -->
            <a href="{{ route('admin.dosens.export-xlsx') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-xl text-xs font-semibold shadow-xs transition"
               title="Unduh data seluruh dosen ke format Excel (.xlsx)">
                <i class="bi bi-file-earmark-excel-fill text-emerald-600 text-sm"></i>
                <span>Ekspor Excel</span>
            </a>

            <!-- Tombol Impor Excel -->
            <button type="button" @click="showImportModal = true" 
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition"
                    title="Impor data dosen dari file Excel (.xlsx)">
                <i class="bi bi-file-earmark-arrow-up text-brand-600 text-sm"></i>
                <span>Impor Excel</span>
            </button>

            <!-- Tombol Toggle Mode Pilih / Select -->
            <button type="button" @click="toggleSelectMode()" 
                    :class="isSelectMode ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 border rounded-xl text-xs font-semibold shadow-xs transition">
                <i :class="isSelectMode ? 'bi bi-check-all text-base' : 'bi bi-check2-square text-brand-600 text-sm'"></i>
                <span x-text="isSelectMode ? 'Selesai Memilih' : 'Pilih / Select'"></span>
            </button>

            <a href="{{ route('admin.dosens.create') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-sm transition">
                <i class="bi bi-person-plus-fill"></i>
                <span>Tambah Dosen Baru</span>
            </a>
        </div>
    </div>

    <!-- Toolbar Pencarian -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.dosens.index') }}" class="flex items-center gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="bi bi-search"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari berdasarkan nama dosen, inisial/kode (misal: YAN, SHL), atau NIP..."
                       class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
            </div>

            @if($search)
                <a href="{{ route('admin.dosens.index') }}" 
                   class="px-3.5 py-2 text-sm text-slate-500 hover:text-slate-800 border border-slate-200 hover:bg-slate-50 rounded-xl transition flex items-center gap-1.5 whitespace-nowrap">
                    <i class="bi bi-arrow-counterclockwise"></i>
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Form Aksi Hapus Massal (Bulk Delete Form) -->
    <form id="bulkDeleteForm" action="{{ route('admin.dosens.bulk-delete') }}" method="POST" @submit="confirmBulkDelete($event)">
        @csrf
        <template x-for="id in selectedIds" :key="id">
            <input type="hidden" name="ids[]" :value="id">
        </template>
    </form>

    <!-- Toolbar Melayang Aksi Massal (Muncul ketika ada item dicentang) -->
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
            <span>Data dosen terpilih untuk tindakan massal</span>
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
            <button type="button" @click="selectedIds = []" 
                    class="px-3.5 py-2 text-xs text-slate-600 hover:text-slate-800 font-semibold rounded-xl hover:bg-white bg-slate-100/70 border border-slate-200 transition">
                Batalkan Pilihan
            </button>
            <button type="submit" form="bulkDeleteForm"
                    class="px-4 py-2 bg-rose-600 hover:bg-rose-700 active:bg-rose-800 text-white font-bold text-xs rounded-xl shadow-xs transition flex items-center gap-2">
                <i class="bi bi-trash-fill text-sm"></i>
                <span>Hapus (<span x-text="selectedIds.length"></span>) Dosen Terpilih</span>
            </button>
        </div>
    </div>

    <!-- Tabel Data Dosen -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <!-- Kolom Checklist Select All (Hanya Tampil saat Mode Pilih Aktif) -->
                        <th x-show="isSelectMode" x-cloak class="px-4 py-3.5 w-12 text-center transition">
                            <input type="checkbox" @click="toggleAll()" :checked="allSelected" 
                                   title="Pilih Semua di Halaman Ini"
                                   class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20 cursor-pointer">
                        </th>
                        <!-- Kolom Nomor Urut i++ -->
                        <th class="px-3 py-3.5 w-14 text-center">No.</th>
                        <th class="px-6 py-3.5">Kode / Inisial</th>
                        <th class="px-6 py-3.5">Nama Dosen & Gelar</th>
                        <th class="px-6 py-3.5">NIP / Kontak</th>
                        <th class="px-6 py-3.5">Beban Jadwal</th>
                        <th class="px-6 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($dosens as $dosen)
                        @php
                            $usage = $usageMap[$dosen->id] ?? ['is_linked' => false, 'items' => [], 'modul_pj_count' => 0, 'jadwal_pengampu_utama_count' => 0, 'jadwal_pengajar_count' => 0, 'jadwal_pj_count' => 0, 'mata_kuliah_count' => 0, 'jadwal_trash_count' => 0];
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
                                $blockedNote = '';
                                if (($usage['jadwal_pengampu_utama_count'] ?? 0) > 0) {
                                    $blockedNote = '<div class="mt-2.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] text-left">'
                                        . '<strong>Catatan:</strong> Dosen ini masih menjadi pengajar utama pada <strong>' . (int) $usage['jadwal_pengampu_utama_count'] . '</strong> jadwal aktif. Sistem akan menolak penghapusan sampai jadwal tersebut dialihkan atau dihapus terlebih dahulu.'
                                        . '</div>';
                                }
                                $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                                    . '<p class="text-slate-600">Data dosen <strong>[' . e($dosen->kode) . '] ' . e($dosen->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus data ini <strong>akan memengaruhi tabel terkait</strong> berikut:</p>'
                                    . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                                    . $blockedNote
                                    . '<p class="text-slate-500 text-[11px] pt-0.5">Apakah Anda yakin tetap ingin melanjutkan penghapusan?</p>'
                                    . '</div>';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition" :class="selectedIds.includes({{ $dosen->id }}) ? 'bg-brand-50/30' : ''">
                            <!-- Checkbox Item (Hanya Tampil saat Mode Pilih Aktif) -->
                            <td x-show="isSelectMode" x-cloak class="px-4 py-4 text-center transition">
                                <input type="checkbox" :value="{{ $dosen->id }}" x-model="selectedIds"
                                       class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20 cursor-pointer">
                            </td>

                            <!-- Nomor Urut i++ (Mempertimbangkan pagination) -->
                            <td class="px-3 py-4 text-center">
                                <span class="font-mono text-xs font-bold text-slate-500">
                                    {{ $dosens->firstItem() + $loop->index }}
                                </span>
                            </td>

                            <!-- Kode Inisial -->
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-mono font-bold bg-brand-50 text-brand-700 border border-brand-200 shadow-xs">
                                    {{ $dosen->kode }}
                                </span>
                            </td>

                            <!-- Nama Dosen -->
                            <td class="px-6 py-4">
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $dosen->nama }}
                                </div>
                                <div class="flex items-center flex-wrap gap-1 mt-0.5">
                                    @if(($usage['modul_pj_count'] ?? 0) > 0)
                                        <span class="inline-block text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.2 rounded-full">
                                            PJ {{ $usage['modul_pj_count'] }} Modul
                                        </span>
                                    @endif
                                    @if(($usage['mata_kuliah_count'] ?? 0) > 0)
                                        <span class="inline-block text-[10px] font-semibold bg-sky-50 text-sky-700 border border-sky-200 px-2 py-0.2 rounded-full">
                                            {{ $usage['mata_kuliah_count'] }} Materi
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- NIP & Email -->
                            <td class="px-6 py-4">
                                <div class="text-xs text-slate-600 font-mono">
                                    NIP: {{ $dosen->nip ?? '-' }}
                                </div>
                                <div class="text-xs text-slate-400 mt-0.5">
                                    {{ $dosen->email ?? '-' }}
                                </div>
                            </td>

                            <!-- Beban Jadwal -->
                            <td class="px-6 py-4">
                                <a href="{{ route('admin.jadwals.table', ['dosen_id' => $dosen->id]) }}" 
                                   class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-50 hover:bg-brand-50 hover:text-brand-700 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 transition">
                                    <i class="bi bi-calendar-event"></i>
                                    <span>{{ $dosen->jadwals_count }} Sesi Kuliah</span>
                                </a>
                            </td>

                            <!-- Tindakan -->
                            <td class="px-6 py-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('admin.dosens.edit', $dosen->id) }}" 
                                       title="Ubah Data Dosen"
                                       class="p-2 text-slate-500 hover:text-brand-600 hover:bg-brand-50 rounded-lg transition">
                                        <i class="bi bi-pencil-square text-base"></i>
                                    </a>

                                    <form action="{{ route('admin.dosens.destroy', $dosen->id) }}" method="POST"
                                          @if($isLinked)
                                              data-confirm-title="Peringatan: Data Dosen Tertaut!"
                                              data-confirm-icon="warning"
                                              data-confirm-btn="Ya, Tetap Hapus"
                                              data-confirm-html="{{ $confirmHtml }}"
                                          @else
                                              data-confirm="Apakah Anda yakin ingin menghapus data dosen '{{ addslashes($dosen->nama) }}'?"
                                          @endif
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                title="{{ $isLinked ? 'Hapus Dosen (Tertaut ke tabel lain)' : 'Hapus Dosen' }}"
                                                class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition">
                                            <i class="bi bi-trash text-base"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td :colspan="isSelectMode ? 7 : 6" class="px-6 py-12 text-center">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3 text-xl">
                                    <i class="bi bi-person-x"></i>
                                </div>
                                <p class="text-sm font-semibold text-slate-700">Data dosen tidak ditemukan</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($dosens->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $dosens->links() }}
            </div>
        @endif
    </div>
    <!-- Modal Impor Data Dosen via Excel (.xlsx) -->
    <div x-cloak x-show="showImportModal" 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="showImportModal = false">
        
        <div @click.outside="showImportModal = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="bg-white rounded-3xl border border-slate-200 shadow-2xl max-w-lg w-full p-6 sm:p-7 space-y-5">
            
            <!-- Header Modal -->
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                        <i class="bi bi-file-earmark-excel-fill"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-snug">Impor Data Dosen Excel</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Unggah data dosen prodi S1 Kedokteran dari file (.xlsx)</p>
                    </div>
                </div>
                <button type="button" @click="showImportModal = false" 
                        class="p-1.5 text-slate-400 hover:text-slate-600 rounded-xl hover:bg-slate-100 transition">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <!-- Petunjuk & Unduh Template -->
            <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-emerald-900 flex items-center gap-1.5">
                        <i class="bi bi-info-circle-fill text-emerald-600"></i>
                        Format File Excel
                    </span>
                    <a href="{{ route('admin.dosens.template-xlsx') }}" 
                       class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-white hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-semibold shadow-2xs transition">
                        <i class="bi bi-download"></i>
                        <span>Unduh Template XLSX</span>
                    </a>
                </div>
                <p class="text-[11px] text-emerald-800 leading-relaxed">
                    Kolom yang didukung: <strong>Kode (Inisial)</strong>, <strong>Nama (beserta Gelar)</strong>, <strong>NIP</strong>, <strong>Email</strong>, dan <strong>No_HP</strong>. Dosen dengan inisial yang sudah ada akan otomatis diperbarui datanya.
                </p>
            </div>

            <!-- Form Upload File -->
            <form action="{{ route('admin.dosens.import-xlsx') }}" method="POST" enctype="multipart/form-data" 
                  @submit="isImporting = true" class="space-y-4">
                @csrf

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">
                        Pilih Berkas Excel (.xlsx / .xls / .csv)
                    </label>
                    <input type="file" name="file" required accept=".xlsx,.xls,.csv"
                           class="w-full text-xs text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 file:cursor-pointer cursor-pointer border border-slate-200 rounded-2xl p-2 bg-slate-50">
                    <span class="text-[10px] text-slate-400 mt-1 block">Ukuran file maksimal: 10 MB.</span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showImportModal = false" :disabled="isImporting"
                            class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                        Batal
                    </button>
                    <button type="submit" :disabled="isImporting"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white rounded-xl text-xs font-bold shadow-xs transition flex items-center gap-2 disabled:opacity-50">
                        <span x-show="!isImporting" class="flex items-center gap-1.5">
                            <i class="bi bi-cloud-arrow-up-fill"></i>
                            <span>Mulai Impor Data</span>
                        </span>
                        <span x-show="isImporting" class="flex items-center gap-1.5">
                            <i class="bi bi-arrow-repeat animate-spin"></i>
                            <span>Sedang Mengimpor...</span>
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function dosenTableApp(pageIds, usageMap = {}) {
        return {
            showImportModal: false,
            isImporting: false,
            isSelectMode: false,
            allPageIds: pageIds,
            usageMap: usageMap || {},
            selectedIds: [],
            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },
            toggleSelectMode() {
                this.isSelectMode = !this.isSelectMode;
                if (!this.isSelectMode) {
                    this.selectedIds = [];
                }
            },
            get allSelected() {
                return this.allPageIds.length > 0 && this.allPageIds.every(id => this.selectedIds.includes(id));
            },
            toggleAll() {
                if (this.allSelected) {
                    this.selectedIds = [];
                } else {
                    this.selectedIds = [...this.allPageIds];
                }
            },
            confirmBulkDelete(event) {
                event.preventDefault();
                if (this.selectedIds.length === 0) {
                    swalAlert('Pilih Dosen', 'Silakan pilih setidaknya satu dosen untuk dihapus.', 'info');
                    return false;
                }
                const form = event.target;
                const linkedDosens = this.selectedIds
                    .map(id => this.usageMap[id])
                    .filter(u => u && u.is_linked);

                if (linkedDosens.length > 0) {
                    let rows = '';
                    linkedDosens.forEach(u => {
                        const summary = (u.items || [])
                            .map(item => `${this.escapeHtml(item.table)}: <strong>${item.count} ${this.escapeHtml(item.unit)}</strong>`)
                            .join(' &bull; ');
                        rows += `<li class="py-1.5 border-b border-rose-100 last:border-b-0">`
                            + `<div class="font-bold text-slate-800">[${this.escapeHtml(u.kode)}] ${this.escapeHtml(u.nama)}</div>`
                            + `<div class="text-[11px] text-slate-600 mt-0.5">${summary}</div>`
                            + `</li>`;
                    });

                    const html = `<div class="text-left text-xs space-y-2.5 mt-1">`
                        + `<p class="text-slate-600">Sebanyak <strong>${linkedDosens.length} dari ${this.selectedIds.length}</strong> dosen yang dipilih sudah tertaut ke tabel lain. Menghapus data ini <strong>akan memengaruhi tabel terkait</strong>:</p>`
                        + `<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 max-h-48 overflow-y-auto">${rows}</ul>`
                        + `<p class="text-slate-500 text-[11px]">Dosen yang masih memiliki jadwal aktif tidak akan dihapus oleh sistem sampai jadwalnya dialihkan.</p>`
                        + `</div>`;

                    swalConfirm(
                        'Peringatan: Data Dosen Tertaut!',
                        '',
                        () => { form.submit(); },
                        { html, confirmText: 'Ya, Tetap Hapus', icon: 'warning' }
                    );
                    return false;
                }

                swalConfirm(
                    'Konfirmasi Hapus Massal',
                    `Apakah Anda yakin ingin menghapus ${this.selectedIds.length} data dosen yang dipilih? Tindakan ini tidak dapat dibatalkan.`,
                    () => {
                        form.submit();
                    }
                );
                return false;
            }
        }
    }
</script>
@endsection
