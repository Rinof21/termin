@extends('layouts.app')

@section('title', 'Katalog Master Modul')

@section('breadcrumbs')
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-400">
        <a href="{{ route('dashboard') }}" class="hover:text-brand-600 transition">Beranda</a>
        <i class="bi bi-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Katalog Master Modul</span>
    </div>
@endsection

@section('content')
<div class="space-y-6" x-data="masterModulApp(@js($usageMap))">
    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900">Katalog Master Modul</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Pustaka induk seluruh modul kurikulum kedokteran (independen, dapat dimasukkan ke semester ganjil/genap & tahun ajaran berjalan).
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.moduls.index') }}" 
               class="inline-flex items-center gap-2 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-2xs transition">
                <i class="bi bi-calendar-range text-brand-600"></i>
                <span>Ke Modul Semester &rarr;</span>
            </a>

            <button type="button" 
                    @click="isSelectMode = !isSelectMode; selectedIds = []" 
                    :class="isSelectMode ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 border rounded-xl text-xs font-semibold shadow-xs transition">
                <i :class="isSelectMode ? 'bi bi-check-all text-base' : 'bi bi-check2-square text-brand-600 text-sm'"></i>
                <span x-text="isSelectMode ? 'Selesai Memilih' : 'Pilih / Select'"></span>
            </button>

            <a href="{{ route('admin.master-moduls.create') }}" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-sm transition">
                <i class="bi bi-plus-circle-fill"></i>
                <span>Tambah Modul Katalog</span>
            </a>
        </div>
    </div>

    <!-- Toolbar Pencarian & Toggle Tampilan -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('admin.master-moduls.index') }}" class="flex-1 flex items-center gap-2">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="bi bi-search"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari berdasarkan kode modul, nama modul, atau keterangan..."
                       class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">
            </div>

            @if($search)
                <a href="{{ route('admin.master-moduls.index') }}" 
                   class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition shrink-0"
                   title="Hapus pencarian">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif

            <button type="submit" 
                    class="px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-semibold shadow-xs transition shrink-0">
                Cari
            </button>
        </form>

        <div class="flex items-center gap-2 shrink-0">
            <!-- View Mode Switcher -->
            <div class="inline-flex p-1 bg-slate-100 rounded-xl border border-slate-200/80">
                <button type="button" @click="viewMode = 'grid'" 
                        :class="viewMode === 'grid' ? 'bg-white text-brand-600 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'"
                        class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                    <i class="bi bi-grid-fill"></i>
                    <span class="hidden sm:inline">Kartu</span>
                </button>
                <button type="button" @click="viewMode = 'table'" 
                        :class="viewMode === 'table' ? 'bg-white text-brand-600 shadow-2xs font-bold' : 'text-slate-500 hover:text-slate-800'"
                        class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5">
                    <i class="bi bi-table"></i>
                    <span class="hidden sm:inline">Tabel</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Bulk Action Toolbar -->
    <div x-show="isSelectMode && selectedIds.length > 0" x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         class="bg-indigo-50 border border-indigo-200 rounded-2xl p-3.5 flex items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-indigo-600 text-white text-xs font-bold flex items-center justify-center" x-text="selectedIds.length"></span>
            <span class="text-xs font-bold text-indigo-900">modul katalog dipilih</span>
        </div>
        <form action="{{ route('admin.master-moduls.bulk-delete') }}" method="POST" @submit="confirmBulkDelete($event)">
            @csrf
            <template x-for="id in selectedIds" :key="id">
                <input type="hidden" name="ids[]" :value="id">
            </template>
            <button type="submit" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5">
                <i class="bi bi-trash"></i>
                <span>Hapus Terpilih</span>
            </button>
        </form>
    </div>

    <!-- Tampilan 1: Grid Card Mode -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse($masterModuls as $mm)
            @php
                $usage = $usageMap[$mm->id] ?? ['is_linked' => false, 'items' => [], 'modul_count' => 0];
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
                    $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                        . '<p class="text-slate-600">Modul katalog <strong>[' . e($mm->kode) . '] ' . e($mm->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus modul katalog ini <strong>akan memengaruhi tautan data terkait</strong>:</p>'
                        . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                        . '<p class="text-slate-500 text-[11px] pt-0.5">Tautan <em>master_modul_id</em> pada plotting semester terkait akan dilepas (data jadwal & materi tidak ikut terhapus, namun tidak lagi terhubung ke katalog ini). Tetap lanjutkan?</p>'
                        . '</div>';
                }
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 hover:border-brand-300 shadow-xs hover:shadow-md transition flex flex-col justify-between overflow-hidden relative group">
                <!-- Top Color Strip -->
                <div class="h-1.5 w-full" style="background-color: {{ $mm->warna ?: '#0284c7' }};"></div>

                <div class="p-4 space-y-3 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <span class="font-mono font-extrabold text-xs px-2.5 py-1 rounded-lg border shadow-2xs"
                                  style="color: {{ $mm->warna ?: '#0284c7' }}; background-color: {{ ($mm->warna ?: '#0284c7') }}15; border-color: {{ ($mm->warna ?: '#0284c7') }}40;">
                                {{ $mm->kode }}
                            </span>

                            <div class="flex items-center gap-1">
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200"
                                      title="Jumlah semester modul ini pernah dibuka / di-plotting">
                                    {{ $mm->moduls_count }} Plotting
                                </span>

                                <input type="checkbox" x-show="isSelectMode" :value="{{ $mm->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 h-4 w-4 ml-1">
                            </div>
                        </div>

                        <h3 class="font-bold text-sm text-slate-900 group-hover:text-brand-600 transition leading-snug">
                            {{ $mm->nama }}
                        </h3>

                        @if($mm->keterangan)
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                {{ $mm->keterangan }}
                            </p>
                        @else
                            <p class="text-xs text-slate-400 italic mt-1">Tidak ada keterangan.</p>
                        @endif
                    </div>

                    <!-- Footer Kartu -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                        <a href="{{ route('admin.moduls.index', ['open_katalog' => 1, 'master_id' => $mm->id]) }}" 
                           class="inline-flex items-center gap-1 font-bold text-brand-600 hover:text-brand-700 hover:underline"
                           title="Buka modul ini pada semester & tahun ajaran aktif">
                            <i class="bi bi-box-arrow-in-right"></i>
                            <span>Buka di Semester</span>
                        </a>

                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.master-moduls.edit', $mm) }}" 
                               class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-slate-100 rounded-lg transition"
                               title="Edit Modul">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('admin.master-moduls.destroy', $mm) }}" method="POST"
                                  @if($isLinked)
                                      data-confirm-title="Peringatan: Modul Katalog Tertaut!"
                                      data-confirm-icon="warning"
                                      data-confirm-btn="Ya, Tetap Hapus"
                                      data-confirm-html="{{ $confirmHtml }}"
                                  @else
                                      data-confirm-title="Hapus Modul Katalog?"
                                      data-confirm-btn="Ya, Hapus Modul"
                                      data-confirm="Hapus modul '{{ addslashes($mm->nama) }}' ({{ addslashes($mm->kode) }}) dari katalog master?"
                                  @endif
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" 
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                        title="{{ $isLinked ? 'Hapus Modul (Tertaut ke tabel lain)' : 'Hapus Modul' }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-3">
                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                    <i class="bi bi-journal-x"></i>
                </div>
                <h4 class="text-sm font-bold text-slate-700">Belum ada modul di Katalog Master</h4>
                <p class="text-xs text-slate-400">Tambahkan modul induk kurikulum agar bisa di-plotting ke semester berjalan.</p>
                <a href="{{ route('admin.master-moduls.create') }}" 
                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-600 text-white rounded-xl text-xs font-semibold shadow-xs">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Modul Sekarang</span>
                </a>
            </div>
        @endforelse
    </div>

    <!-- Tampilan 2: Tabel Mode -->
    <div x-show="viewMode === 'table'" x-cloak class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4 w-10">
                            <input type="checkbox" x-show="isSelectMode"
                                   @change="selectedIds = $event.target.checked ? {{ json_encode($masterModuls->pluck('id')) }} : []"
                                   class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 h-4 w-4">
                            <span x-show="!isSelectMode">No</span>
                        </th>
                        <th class="py-3 px-4">Kode</th>
                        <th class="py-3 px-4">Nama Modul Kurikulum</th>
                        <th class="py-3 px-4">Warna Blok</th>
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 text-center">Plotting Semester</th>
                        <th class="py-3 px-4 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($masterModuls as $index => $mm)
                        @php
                            $usage = $usageMap[$mm->id] ?? ['is_linked' => false, 'items' => [], 'modul_count' => 0];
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
                                $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                                    . '<p class="text-slate-600">Modul katalog <strong>[' . e($mm->kode) . '] ' . e($mm->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus modul katalog ini <strong>akan memengaruhi tautan data terkait</strong>:</p>'
                                    . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                                    . '<p class="text-slate-500 text-[11px] pt-0.5">Tautan <em>master_modul_id</em> pada plotting semester terkait akan dilepas (data jadwal & materi tidak ikut terhapus, namun tidak lagi terhubung ke katalog ini). Tetap lanjutkan?</p>'
                                    . '</div>';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4">
                                <input type="checkbox" x-show="isSelectMode" :value="{{ $mm->id }}" x-model="selectedIds"
                                       class="rounded border-slate-300 text-brand-600 focus:ring-brand-500 h-4 w-4">
                                <span x-show="!isSelectMode" class="text-slate-400 font-medium">
                                    {{ $masterModuls->firstItem() + $index }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-extrabold text-xs px-2 py-0.5 rounded border shadow-2xs"
                                      style="color: {{ $mm->warna ?: '#0284c7' }}; background-color: {{ ($mm->warna ?: '#0284c7') }}15; border-color: {{ ($mm->warna ?: '#0284c7') }}40;">
                                    {{ $mm->kode }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-slate-900 text-xs">{{ $mm->nama }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-3.5 h-3.5 rounded-md border shadow-2xs" style="background-color: {{ $mm->warna ?: '#0284c7' }};"></span>
                                    <span class="font-mono text-[11px] text-slate-500">{{ $mm->warna ?: '#0284c7' }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">
                                {{ $mm->keterangan ?: '-' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $mm->moduls_count }} Semester
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.moduls.index', ['open_katalog' => 1, 'master_id' => $mm->id]) }}"
                                       class="px-2 py-1 text-[11px] font-bold text-brand-600 hover:text-brand-700 hover:bg-brand-50 rounded-lg transition"
                                       title="Buka modul ini pada semester & tahun ajaran aktif">
                                        Buka di Semester
                                    </a>
                                    <a href="{{ route('admin.master-moduls.edit', $mm) }}"
                                       class="p-1.5 text-slate-400 hover:text-brand-600 hover:bg-slate-100 rounded-lg transition"
                                       title="Edit Modul">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form action="{{ route('admin.master-moduls.destroy', $mm) }}" method="POST"
                                          @if($isLinked)
                                              data-confirm-title="Peringatan: Modul Katalog Tertaut!"
                                              data-confirm-icon="warning"
                                              data-confirm-btn="Ya, Tetap Hapus"
                                              data-confirm-html="{{ $confirmHtml }}"
                                          @else
                                              data-confirm-title="Hapus Modul Katalog?"
                                              data-confirm-btn="Ya, Hapus Modul"
                                              data-confirm="Hapus modul '{{ addslashes($mm->nama) }}' ({{ addslashes($mm->kode) }}) dari katalog master?"
                                          @endif
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                                title="{{ $isLinked ? 'Hapus Modul (Tertaut ke tabel lain)' : 'Hapus Modul' }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Belum ada data modul katalog.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination -->
    @if($masterModuls->hasPages())
        <div class="mt-4">
            {{ $masterModuls->links() }}
        </div>
    @endif
</div>

<script>
    function masterModulApp(usageMap = {}) {
        return {
            viewMode: 'grid',
            isSelectMode: false,
            selectedIds: [],
            usageMap: usageMap || {},

            escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            },

            confirmBulkDelete(e) {
                e.preventDefault();
                const form = e.target;
                const count = this.selectedIds.length;
                if (count === 0) {
                    swalAlert('Pilih Modul Katalog', 'Silakan pilih setidaknya satu modul katalog untuk dihapus.', 'info');
                    return false;
                }

                const linkedModuls = this.selectedIds
                    .map(id => this.usageMap[id])
                    .filter(u => u && u.is_linked);

                if (linkedModuls.length > 0) {
                    let rows = '';
                    linkedModuls.forEach(u => {
                        const summary = (u.items || [])
                            .map(item => `${this.escapeHtml(item.table)}: <strong>${item.count} ${this.escapeHtml(item.unit)}</strong>`)
                            .join(' &bull; ');
                        rows += `<li class="py-1.5 border-b border-rose-100 last:border-b-0">`
                            + `<div class="font-bold text-slate-800">[${this.escapeHtml(u.kode)}] ${this.escapeHtml(u.nama)}</div>`
                            + `<div class="text-[11px] text-slate-600 mt-0.5">${summary}</div>`
                            + `</li>`;
                    });

                    const html = `<div class="text-left text-xs space-y-2.5 mt-1">`
                        + `<p class="text-slate-600">Sebanyak <strong>${linkedModuls.length} dari ${count}</strong> modul katalog yang dipilih sudah tertaut ke tabel lain. Menghapus data ini <strong>akan melepas tautan data terkait</strong>:</p>`
                        + `<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 max-h-48 overflow-y-auto">${rows}</ul>`
                        + `<p class="text-slate-500 text-[11px]">Data jadwal dan materi tidak ikut terhapus, namun tidak lagi terhubung ke katalog induknya.</p>`
                        + `</div>`;

                    swalConfirm(
                        'Peringatan: Modul Katalog Tertaut!',
                        '',
                        () => { form.submit(); },
                        { html, confirmText: 'Ya, Tetap Hapus', icon: 'warning' }
                    );
                    return false;
                }

                swalConfirm(
                    'Hapus ' + count + ' Modul Katalog?',
                    'Semua modul katalog yang dipilih akan dihapus permanen dari sistem.',
                    () => { form.submit(); },
                    { confirmText: 'Ya, Hapus Massal', icon: 'warning' }
                );
                return false;
            }
        };
    }
</script>
@endsection

