@extends('layouts.app', ['title' => 'Modul Semester Kedokteran'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Modul Semester</span>
@endsection

@section('content')
<div class="space-y-6" x-data="{ viewMode: (new URLSearchParams(window.location.search).get('view') || localStorage.getItem('modul_view_mode') || 'grid'), isCopyModalOpen: false, isKatalogModalOpen: {{ (request()->has('open_katalog') || request()->has('master_id')) ? 'true' : 'false' }} }">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Modul Perkuliahan Semester</h1>
            <p class="text-sm text-slate-500 mt-0.5">Daftar blok modul kedokteran yang dibuka & berjalan pada semester terpilih. Master modul dikelola di menu <strong>Katalog Modul</strong>.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('admin.master-moduls.index') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs transition">
                <i class="bi bi-journal-bookmark text-brand-600"></i>
                <span>Katalog Modul</span>
            </a>

            <button type="button" @click="isCopyModalOpen = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold shadow-2xs transition">
                <i class="bi bi-copy text-indigo-600"></i>
                <span>Salin dari T.A. Lain</span>
            </button>

            <!-- Tombol Tambah Modul dari Katalog -->
            <button type="button" @click="isKatalogModalOpen = true" 
               class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-xs sm:text-sm font-semibold shadow-sm transition">
                <i class="bi bi-journal-plus"></i>
                <span>Tambah Modul dari Katalog</span>
            </button>
        </div>
    </div>

    <!-- Panel Kontrol Aktivasi Semester Aktif -->
    <div class="p-5 rounded-2xl border shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 {{ $activeSemester === 'Ganjil' ? 'bg-gradient-to-r from-indigo-50/90 via-white to-indigo-50/50 border-indigo-200/80' : 'bg-gradient-to-r from-emerald-50/90 via-white to-emerald-50/50 border-emerald-200/80' }}">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-xl shadow-xs {{ $activeSemester === 'Ganjil' ? 'bg-indigo-600 text-white' : 'bg-emerald-600 text-white' }}">
                <i class="{{ $activeSemester === 'Ganjil' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill' }}"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Status Semester Akademik Aktif:</span>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider {{ $activeSemester === 'Ganjil' ? 'bg-indigo-100 text-indigo-800 border border-indigo-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300' }}">
                        Semester {{ $activeSemester }} &bull; T.A. {{ $activeTahunAjaran }}
                    </span>
                    @if($tahunAjaranFilter !== 'Semua' && $tahunAjaranFilter !== $activeTahunAjaran)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300 inline-flex items-center gap-1 shadow-2xs">
                            <i class="bi bi-clock-history"></i>
                            <span>Menampilkan Arsip T.A. {{ $tahunAjaranFilter }}</span>
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-600 mt-0.5">
                    Modul yang aktif tampil di kalender perkuliahan dan plotting jadwal adalah modul <strong>Semester {{ $activeSemester }}</strong>.
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.semesters.index') }}"
               class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 shadow-2xs transition">
                <i class="bi bi-calendar-event text-brand-600"></i>
                <span>Kelola Periode Semester</span>
            </a>
        </div>
    </div>

    <!-- Tab Filter Semester & Pencarian -->
    <div class="space-y-3">
        <!-- Tabs Pilihan -->
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar touch-scroll pb-1">
            <a href="{{ route('admin.moduls.index', ['tipe' => 'Ganjil', 'search' => $search]) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition border shrink-0 {{ $tipeFilter === 'Ganjil' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                <i class="bi bi-sun text-[11px]"></i>
                <span>Semester Ganjil</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tipeFilter === 'Ganjil' ? 'bg-white/20 text-white font-bold' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['Ganjil'] ?? 0 }}
                </span>
                @if($activeSemester === 'Ganjil')
                    <span class="w-1.5 h-1.5 rounded-full {{ $tipeFilter === 'Ganjil' ? 'bg-amber-300' : 'bg-indigo-500' }}" title="Semester Aktif"></span>
                @endif
            </a>

            <a href="{{ route('admin.moduls.index', ['tipe' => 'Genap', 'search' => $search]) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition border shrink-0 {{ $tipeFilter === 'Genap' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                <i class="bi bi-moon-stars text-[11px]"></i>
                <span>Semester Genap</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tipeFilter === 'Genap' ? 'bg-white/20 text-white font-bold' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['Genap'] ?? 0 }}
                </span>
                @if($activeSemester === 'Genap')
                    <span class="w-1.5 h-1.5 rounded-full {{ $tipeFilter === 'Genap' ? 'bg-amber-300' : 'bg-emerald-500' }}" title="Semester Aktif"></span>
                @endif
            </a>

            <a href="{{ route('admin.moduls.index', ['tipe' => 'Semua', 'search' => $search]) }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition border shrink-0 {{ $tipeFilter === 'Semua' ? 'bg-slate-800 text-white border-slate-800 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50' }}">
                <i class="bi bi-collection text-[11px]"></i>
                <span>Semua Modul</span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ $tipeFilter === 'Semua' ? 'bg-white/20 text-white font-bold' : 'bg-slate-100 text-slate-600' }}">
                    {{ $counts['Semua'] ?? 0 }}
                </span>
            </a>
        </div>

        <!-- Toolbar Pencarian & Pengalih Tampilan -->
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.moduls.index') }}" class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1">
                @if(request()->has('tipe'))
                    <input type="hidden" name="tipe" value="{{ $tipeFilter }}">
                @endif
                <input type="hidden" name="view" :value="viewMode">

                <!-- Indikator Tahun Ajaran Aktif (Diatur Global dari Header) -->
                <div class="flex items-center gap-2 shrink-0 px-3 py-2 bg-slate-50 border border-slate-200/90 rounded-xl text-xs font-bold text-slate-700 shadow-2xs"
                     title="Tahun Ajaran aktif diatur terpusat di header atas dan berlaku ke seluruh menu sistem">
                    <i class="bi bi-calendar-check text-brand-600"></i>
                    <span>T.A. {{ $activeTahunAjaran }}</span>
                    @if(App\Support\AcademicContext::isSessionFiltered())
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded bg-amber-50 text-[10px] text-amber-700 border border-amber-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                            Sesi Filter
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded bg-emerald-50 text-[10px] text-emerald-700 border border-emerald-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @endif
                </div>

                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <i class="bi bi-search"></i>
                    </div>
                    <input type="text" name="search" value="{{ $search }}"
                           placeholder="Cari berdasarkan nama modul, kode modul, atau termin..."
                           class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                </div>

                @if($search || request()->has('tipe'))
                    <a href="{{ route('admin.moduls.index') }}" 
                       class="px-3.5 py-2 text-xs text-slate-500 hover:text-slate-800 border border-slate-200 hover:bg-slate-50 rounded-xl transition flex items-center gap-1.5 whitespace-nowrap self-start sm:self-auto">
                        <i class="bi bi-arrow-counterclockwise"></i>
                        <span>Reset Filter</span>
                    </a>
                @endif
            </form>

            <!-- Pengalih Tampilan (Kartu / Tabel) -->
            <div class="flex items-center gap-1 p-1 bg-slate-100 rounded-xl border border-slate-200/80 shrink-0 self-end sm:self-auto">
                <button type="button" 
                        @click="viewMode = 'grid'; localStorage.setItem('modul_view_mode', 'grid')"
                        :class="viewMode === 'grid' ? 'bg-white text-brand-700 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5"
                        title="Tampilan Kartu (Grid)">
                    <i class="bi bi-grid-fill"></i>
                    <span>Kartu</span>
                </button>
                <button type="button" 
                        @click="viewMode = 'table'; localStorage.setItem('modul_view_mode', 'table')"
                        :class="viewMode === 'table' ? 'bg-white text-brand-700 shadow-xs font-bold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="px-3 py-1.5 rounded-lg text-xs transition flex items-center gap-1.5"
                        title="Tampilan Tabel">
                    <i class="bi bi-table"></i>
                    <span>Tabel</span>
                </button>
            </div>
        </div>
    </div>

    <!-- 1. Tampilan Grid Kartu Modul -->
    <div x-show="viewMode === 'grid'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
        @forelse($moduls as $modul)
            @php
                $usage = $usageMap[$modul->id] ?? ['is_linked' => false, 'items' => [], 'jadwal_count' => 0, 'mata_kuliah_count' => 0, 'jadwal_trash_count' => 0];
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
                    if (($usage['jadwal_count'] ?? 0) > 0) {
                        $blockedNote = '<div class="mt-2.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] text-left">'
                            . '<strong>Catatan:</strong> Modul ini masih memiliki <strong>' . (int) $usage['jadwal_count'] . '</strong> jadwal kuliah aktif. Sistem akan menolak penghapusan sampai seluruh jadwal tersebut dihapus atau dipindahkan terlebih dahulu.'
                            . '</div>';
                    }
                    $cascadeNote = '';
                    if (($usage['mata_kuliah_count'] ?? 0) > 0 || ($usage['jadwal_trash_count'] ?? 0) > 0) {
                        $cascadeNote = '<p class="text-rose-700 text-[11px] pt-0.5"><strong>Perhatian:</strong> Menghapus modul ini akan ikut <strong>menghapus permanen</strong> seluruh materi mata kuliah dan jadwal kotak sampah yang tertaut.</p>';
                    }
                    $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                        . '<p class="text-slate-600">Modul semester <strong>[' . e($modul->kode) . '] ' . e($modul->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus modul ini <strong>akan memengaruhi tabel terkait</strong>:</p>'
                        . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                        . $blockedNote
                        . $cascadeNote
                        . '<p class="text-slate-500 text-[11px] pt-0.5">Apakah Anda yakin tetap ingin melanjutkan penghapusan?</p>'
                        . '</div>';
                }
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs flex flex-col justify-between hover:shadow-md transition overflow-hidden">
                <div class="h-2 w-full" style="background-color: {{ $modul->warna }};"></div>
                
                <div class="p-5 flex-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <span class="font-mono text-xs font-bold px-2 py-0.5 rounded-md"
                                  style="background-color: {{ $modul->warna }}18; color: {{ $modul->warna }}; border: 1px solid {{ $modul->warna }}40;">
                                {{ $modul->kode }}
                            </span>
                            
                            <div class="flex items-center gap-1.5">
                                <!-- Badge Tipe Semester -->
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $modul->tipe_semester === 'Ganjil' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                    Semester {{ $modul->tipe_semester }}
                                </span>
                                
                                <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-full">
                                    {{ $modul->termin }}
                                </span>
                            </div>
                        </div>

                        <div class="flex items-start justify-between gap-1">
                            <h3 class="text-base font-bold text-slate-900 leading-snug">
                                <a href="{{ route('admin.moduls.mata-kuliahs.index', $modul->id) }}" 
                                   class="hover:text-brand-600 transition inline-flex items-center gap-1.5 group"
                                   title="Klik untuk membuka & kelola mata kuliah modul {{ $modul->nama }}">
                                    <span>{{ $modul->nama }}</span>
                                    <i class="bi bi-arrow-right text-xs text-slate-400 group-hover:text-brand-600 group-hover:translate-x-0.5 transition"></i>
                                </a>
                            </h3>
                        </div>
                        <p class="text-xs text-slate-400 mt-1">Kurikulum Modul • Semester {{ $modul->tipe_semester }}</p>

                        <!-- Indikator Status Keaktifan pada Kalender -->
                        @if($modul->tipe_semester === $activeSemester)
                            <div class="mt-2.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Tampil di Kalender (Aktif)</span>
                            </div>
                        @else
                            <div class="mt-2.5 inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-semibold">
                                <i class="bi bi-eye-slash text-[10px]"></i>
                                <span>Tersembunyi (Semester Tidak Aktif)</span>
                            </div>
                        @endif

                        <!-- PJ Modul -->
                        <div class="mt-3 pt-3 border-t border-slate-100 text-xs">
                            <span class="text-slate-400 text-[11px] block font-medium">PJ Modul:</span>
                            @if($modul->pj_modul_list->isNotEmpty())
                                <div class="space-y-1 mt-0.5">
                                    @foreach($modul->pj_modul_list as $pj)
                                        <div class="font-semibold text-slate-800 truncate text-[11px] flex items-center gap-1" title="{{ $pj->nama }}">
                                            <span class="font-mono text-[10px] text-brand-700 bg-brand-50 px-1 py-0.2 rounded border border-brand-200">[{{ $pj->kode }}]</span>
                                            <span class="truncate">{{ $pj->nama }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-slate-400 italic">Belum ditentukan</span>
                            @endif
                        </div>

                        <!-- Jumlah Mata Kuliah & Jadwal -->
                        <div class="mt-3 pt-2.5 border-t border-dashed border-slate-100 space-y-1.5">
                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 flex items-center gap-1.5">
                                    <i class="bi bi-journal-text text-brand-600"></i>
                                    <span>Mata Kuliah:</span>
                                </span>
                                <strong class="text-slate-800">{{ $modul->mata_kuliahs_count ?? 0 }} Materi</strong>
                            </div>

                            <div class="flex items-center justify-between text-xs">
                                <span class="text-slate-500 flex items-center gap-1.5">
                                    <i class="bi bi-calendar-check text-emerald-600"></i>
                                    <span>Jadwal Terplot:</span>
                                </span>
                                <strong class="text-slate-800">{{ $modul->jadwals_count }} Sesi</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Tindakan -->
                    <div class="mt-5 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a href="{{ route('admin.moduls.mata-kuliahs.index', $modul->id) }}" 
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 font-bold rounded-xl text-xs border border-brand-200 transition">
                            <i class="bi bi-card-checklist"></i>
                            <span>Kelola Mata Kuliah &rarr;</span>
                        </a>

                        <div class="flex items-center gap-1">
                            <!-- Tombol Duplikat Modul -->
                            <form action="{{ route('admin.moduls.duplicate', $modul->id) }}" method="POST"
                                  data-confirm="Duplikat modul '{{ addslashes($modul->nama) }}' beserta seluruh materi mata kuliah di dalamnya?"
                                  data-confirm-title="Duplikat Modul"
                                  class="inline">
                                @csrf
                                <button type="submit" 
                                        class="p-1.5 text-slate-400 hover:text-indigo-600 rounded-lg hover:bg-indigo-50 transition"
                                        title="Duplikat Modul (Salin Modul & Mata Kuliah)">
                                    <i class="bi bi-copy"></i>
                                </button>
                            </form>

                            <a href="{{ route('admin.moduls.edit', $modul->id) }}" 
                               class="p-1.5 text-slate-400 hover:text-brand-600 rounded-lg hover:bg-slate-100 transition"
                               title="Ubah Modul">
                                <i class="bi bi-pencil-square"></i>
                            </a>

                            <form action="{{ route('admin.moduls.destroy', $modul->id) }}" method="POST"
                                  @if($isLinked)
                                      data-confirm-title="Peringatan: Modul Semester Tertaut!"
                                      data-confirm-icon="warning"
                                      data-confirm-btn="Ya, Tetap Hapus"
                                      data-confirm-html="{{ $confirmHtml }}"
                                  @else
                                      data-confirm-title="Hapus Modul Semester?"
                                      data-confirm-btn="Ya, Hapus Modul"
                                      data-confirm="Apakah Anda yakin ingin menghapus modul '{{ addslashes($modul->nama) }}'?"
                                  @endif
                                  class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" 
                                        class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition"
                                        title="{{ $isLinked ? 'Hapus Modul (Tertaut ke tabel lain)' : 'Hapus Modul' }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-200/80 p-10 text-center space-y-4">
                <div class="w-14 h-14 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center text-2xl mx-auto shadow-2xs">
                    <i class="bi bi-journal-arrow-down"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">
                        @if($tahunAjaranFilter !== 'Semua')
                            Belum Ada Data Modul di Tahun Ajaran {{ $tahunAjaranFilter }}
                        @else
                            Tidak ada modul yang sesuai dengan filter pilihan
                        @endif
                    </h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto mt-1">
                        @if($tahunAjaranFilter !== 'Semua')
                            Anda dapat langsung menyalin modul dan mata kuliah yang sudah tersimpan dari Tahun Ajaran lain (seperti 2026/2027) agar tidak perlu membuat satu per satu.
                        @else
                            Silakan sesuaikan kata kunci pencarian atau buat modul perkuliahan baru.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                    <button type="button" @click="isCopyModalOpen = true"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                        <i class="bi bi-copy"></i>
                        <span>Salin Modul dari T.A. Lain</span>
                    </button>
                    <a href="{{ route('admin.moduls.create', ['tahun_ajaran' => ($tahunAjaranFilter !== 'Semua' ? $tahunAjaranFilter : $activeTahunAjaran)]) }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tambah Modul Manual</span>
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    <!-- 2. Tampilan Tabel Modul -->
    <div x-cloak x-show="viewMode === 'table'" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/75 text-[11px] font-semibold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3.5 text-center">No.</th>
                        <th class="px-5 py-3.5">Kode</th>
                        <th class="px-5 py-3.5">Nama Modul</th>
                        <th class="px-5 py-3.5">Semester & Termin</th>
                        <th class="px-5 py-3.5">PJ Modul</th>
                        <th class="px-5 py-3.5 text-center">Mata Kuliah</th>
                        <th class="px-5 py-3.5 text-center">Jadwal Terplot</th>
                        <th class="px-5 py-3.5 text-center">Status</th>
                        <th class="px-5 py-3.5 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($moduls as $modul)
                        @php
                            $isAktif = $modul->tipe_semester === $activeSemester;
                            $usage = $usageMap[$modul->id] ?? ['is_linked' => false, 'items' => [], 'jadwal_count' => 0, 'mata_kuliah_count' => 0, 'jadwal_trash_count' => 0];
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
                                if (($usage['jadwal_count'] ?? 0) > 0) {
                                    $blockedNote = '<div class="mt-2.5 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] text-left">'
                                        . '<strong>Catatan:</strong> Modul ini masih memiliki <strong>' . (int) $usage['jadwal_count'] . '</strong> jadwal kuliah aktif. Sistem akan menolak penghapusan sampai seluruh jadwal tersebut dihapus atau dipindahkan terlebih dahulu.'
                                        . '</div>';
                                }
                                $cascadeNote = '';
                                if (($usage['mata_kuliah_count'] ?? 0) > 0 || ($usage['jadwal_trash_count'] ?? 0) > 0) {
                                    $cascadeNote = '<p class="text-rose-700 text-[11px] pt-0.5"><strong>Perhatian:</strong> Menghapus modul ini akan ikut <strong>menghapus permanen</strong> seluruh materi mata kuliah dan jadwal kotak sampah yang tertaut.</p>';
                                }
                                $confirmHtml = '<div class="text-left text-xs space-y-2.5 mt-1">'
                                    . '<p class="text-slate-600">Modul semester <strong>[' . e($modul->kode) . '] ' . e($modul->nama) . '</strong> sudah tertaut ke tabel lain. Menghapus modul ini <strong>akan memengaruhi tabel terkait</strong>:</p>'
                                    . '<ul class="p-2.5 rounded-xl bg-rose-50/80 border border-rose-200 text-[11px]">' . $listItems . '</ul>'
                                    . $blockedNote
                                    . $cascadeNote
                                    . '<p class="text-slate-500 text-[11px] pt-0.5">Apakah Anda yakin tetap ingin melanjutkan penghapusan?</p>'
                                    . '</div>';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition group {{ $isAktif ? 'bg-emerald-50/15' : '' }}">
                            <!-- No -->
                            <td class="px-5 py-4 text-center font-semibold text-slate-400">
                                {{ $moduls->firstItem() + $loop->index }}
                            </td>

                            <!-- Kode -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono text-xs font-bold px-2.5 py-1 rounded-md inline-flex items-center gap-1.5"
                                      style="background-color: {{ $modul->warna }}18; color: {{ $modul->warna }}; border: 1px solid {{ $modul->warna }}40;">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $modul->warna }};"></span>
                                    <span>{{ $modul->kode }}</span>
                                </span>
                            </td>

                            <!-- Nama Modul -->
                            <td class="px-5 py-4">
                                <a href="{{ route('admin.moduls.mata-kuliahs.index', $modul->id) }}" 
                                   class="font-bold text-slate-900 hover:text-brand-600 transition flex items-center gap-1.5 group/link text-sm">
                                    <span>{{ $modul->nama }}</span>
                                    <i class="bi bi-arrow-right text-[10px] text-slate-300 group-hover/link:text-brand-600 group-hover/link:translate-x-0.5 transition"></i>
                                </a>
                                @if($modul->keterangan)
                                    <p class="text-[11px] text-slate-400 mt-0.5 max-w-xs truncate" title="{{ $modul->keterangan }}">
                                        {{ $modul->keterangan }}
                                    </p>
                                @endif
                            </td>

                            <!-- Semester & Termin -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $modul->tipe_semester === 'Ganjil' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                        Semester {{ $modul->tipe_semester }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-slate-600">
                                        {{ $modul->termin }}
                                    </span>
                                    @if($modul->tahun_ajaran)
                                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 border border-slate-200">
                                            {{ $modul->tahun_ajaran }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- PJ Modul -->
                            <td class="px-5 py-4">
                                @if($modul->pj_modul_list->isNotEmpty())
                                    <div class="flex flex-col gap-1 max-w-[200px]">
                                        @foreach($modul->pj_modul_list as $pj)
                                            <div class="flex items-center gap-1.5 truncate">
                                                <span class="px-1.5 py-0.5 bg-brand-50 border border-brand-200 rounded text-[10px] font-mono font-bold text-brand-800 shrink-0">
                                                    [{{ $pj->kode }}]
                                                </span>
                                                <span class="text-xs text-slate-800 font-semibold truncate" title="{{ $pj->nama }}">
                                                    {{ $pj->nama }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 italic">Belum ditentukan</span>
                                @endif
                            </td>

                            <!-- Mata Kuliah Count -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <a href="{{ route('admin.moduls.mata-kuliahs.index', $modul->id) }}" 
                                   class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-brand-50 text-brand-700 hover:bg-brand-100 border border-brand-200/80 transition"
                                   title="Lihat seluruh materi di modul ini">
                                    <i class="bi bi-card-checklist"></i>
                                    <span>{{ $modul->mata_kuliahs_count }} Materi</span>
                                </a>
                            </td>

                            <!-- Jadwal Terplot Count -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                <a href="{{ route('admin.jadwals.table', ['modul_id' => $modul->id]) }}" 
                                   class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 border border-slate-200 transition"
                                   title="Lihat jadwal modul di kalender/tabel">
                                    <i class="bi bi-calendar-check text-emerald-600"></i>
                                    <span>{{ $modul->jadwals_count }} Sesi</span>
                                </a>
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-4 text-center whitespace-nowrap">
                                @if($isAktif)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>Aktif</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-100">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <!-- Tindakan -->
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.moduls.mata-kuliahs.index', $modul->id) }}" 
                                       class="px-2.5 py-1 text-xs font-bold text-brand-700 bg-brand-50 hover:bg-brand-100 border border-brand-200 rounded-lg transition inline-flex items-center gap-1"
                                       title="Kelola Mata Kuliah">
                                        <i class="bi bi-card-checklist"></i>
                                        <span class="hidden md:inline">Mata Kuliah</span>
                                    </a>

                                    <!-- Tombol Duplikat Modul -->
                                    <form action="{{ route('admin.moduls.duplicate', $modul->id) }}" method="POST"
                                          data-confirm="Duplikat modul '{{ addslashes($modul->nama) }}' beserta seluruh materi mata kuliah di dalamnya?"
                                          data-confirm-title="Duplikat Modul"
                                          class="inline">
                                        @csrf
                                        <button type="submit" 
                                                class="p-1.5 text-slate-400 hover:text-indigo-600 rounded-lg hover:bg-indigo-50 transition"
                                                title="Duplikat Modul">
                                            <i class="bi bi-copy"></i>
                                        </button>
                                    </form>

                                    <!-- Tombol Ubah Modul -->
                                    <a href="{{ route('admin.moduls.edit', $modul->id) }}" 
                                       class="p-1.5 text-slate-400 hover:text-brand-600 rounded-lg hover:bg-slate-100 transition"
                                       title="Ubah Modul">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>

                                    <!-- Tombol Hapus Modul -->
                                    <form action="{{ route('admin.moduls.destroy', $modul->id) }}" method="POST"
                                          @if($isLinked)
                                              data-confirm-title="Peringatan: Modul Semester Tertaut!"
                                              data-confirm-icon="warning"
                                              data-confirm-btn="Ya, Tetap Hapus"
                                              data-confirm-html="{{ $confirmHtml }}"
                                          @else
                                              data-confirm-title="Hapus Modul Semester?"
                                              data-confirm-btn="Ya, Hapus Modul"
                                              data-confirm="Apakah Anda yakin ingin menghapus modul '{{ addslashes($modul->nama) }}'?"
                                          @endif
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-rose-50 transition"
                                                title="Hapus Modul">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-10 text-center text-slate-400">
                                <div class="flex flex-col items-center justify-center max-w-sm mx-auto space-y-2.5">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                                        <i class="bi bi-journal-arrow-down"></i>
                                    </div>
                                    <p class="font-bold text-slate-800 text-sm">
                                        @if($tahunAjaranFilter !== 'Semua')
                                            Belum Ada Modul di T.A. {{ $tahunAjaranFilter }}
                                        @else
                                            Tidak ada modul yang sesuai filter
                                        @endif
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        Salin modul dari tahun ajaran lain agar materi dan jadwal siap digunakan.
                                    </p>
                                    <button type="button" @click="isCopyModalOpen = true"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition shadow-2xs mt-1">
                                        <i class="bi bi-copy"></i>
                                        <span>Salin Modul dari T.A. Lain</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($moduls->hasPages())
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80">
            {{ $moduls->links() }}
        </div>
    @endif

    <!-- Modal Salin Modul dari Tahun Ajaran Lain -->
    <div x-cloak x-show="isCopyModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs transition-opacity" @click="isCopyModalOpen = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-md transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all border border-slate-200"
                 @click.outside="isCopyModalOpen = false">
                
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shadow-2xs">
                            <i class="bi bi-copy text-base"></i>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-slate-800">Salin Modul dari T.A. Lain</h3>
                            <p class="text-[11px] text-slate-500">Duplikasi modul & mata kuliah ke tahun ajaran baru</p>
                        </div>
                    </div>
                    <button type="button" @click="isCopyModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                        <i class="bi bi-x-lg text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('admin.moduls.copy-from-year') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    
                    <div>
                        <label for="source_tahun_ajaran" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tahun Ajaran Sumber (Asal) <span class="text-rose-500">*</span>
                        </label>
                        <select name="source_tahun_ajaran" id="source_tahun_ajaran" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                            @foreach($daftarTahunAjaran as $th)
                                <option value="{{ $th }}" {{ ($th === $activeTahunAjaran && $tahunAjaranFilter !== $activeTahunAjaran) ? 'selected' : '' }}>
                                    T.A. {{ $th }} {{ $th === $activeTahunAjaran ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Pilih tahun ajaran yang modulnya ingin Anda salin.</p>
                    </div>

                    <div>
                        <label for="target_tahun_ajaran" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tahun Ajaran Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <select name="target_tahun_ajaran" id="target_tahun_ajaran" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                            @foreach($daftarTahunAjaran as $th)
                                <option value="{{ $th }}" {{ ($tahunAjaranFilter !== 'Semua' && $th === $tahunAjaranFilter) ? 'selected' : '' }}>
                                    T.A. {{ $th }} {{ $th === $activeTahunAjaran ? '(Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Modul akan ditambahkan ke tahun ajaran tujuan ini.</p>
                    </div>

                    <div class="pt-2 border-t border-slate-100">
                        <label class="flex items-center gap-2.5 cursor-pointer select-none">
                            <input type="checkbox" name="include_mata_kuliah" value="1" checked
                                   class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                            <span class="text-xs text-slate-700 font-semibold">
                                Salin beserta seluruh materi mata kuliah & praktikum di dalamnya
                            </span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="isCopyModalOpen = false"
                                class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-sm transition inline-flex items-center gap-1.5">
                            <i class="bi bi-copy"></i>
                            <span>Salin Modul Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Modul dari Katalog Master -->
    <div x-cloak x-show="isKatalogModalOpen" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;"
         x-data="{
             searchKatalog: '',
             targetTahunAjaran: '{{ $tahunAjaranFilter !== 'Semua' ? $tahunAjaranFilter : $activeTahunAjaran }}',
             targetSemester: '{{ $tipeFilter !== 'Semua' ? $tipeFilter : $activeSemester }}',
             targetTermin: 'Termin 4',
             selectedMasterIds: [{{ request()->query('master_id') ? request()->query('master_id') . ',' : '' }}],
             katalogList: {{ json_encode($masterModuls->map(fn($m) => [
                 'id' => $m->id,
                 'kode' => $m->kode,
                 'nama' => $m->nama,
                 'warna' => $m->warna,
                 'keterangan' => $m->keterangan,
             ])->values()) }},
             existingModuls: {{ json_encode($existingModulsInYear->map(fn($em) => [
                 'id' => $em->id,
                 'master_modul_id' => $em->master_modul_id,
                 'kode' => $em->kode,
                 'tipe_semester' => $em->tipe_semester,
                 'termin' => $em->termin,
                 'tahun_ajaran' => $em->tahun_ajaran,
             ])->values()) }},

             isAlreadyOpened(masterId, kode) {
                 return this.existingModuls.some(em => 
                     em.tipe_semester === this.targetSemester && 
                     (em.master_modul_id == masterId || em.kode === kode)
                 );
             },

             getOpenedTermin(masterId, kode) {
                 const found = this.existingModuls.find(em => 
                     em.tipe_semester === this.targetSemester && 
                     (em.master_modul_id == masterId || em.kode === kode)
                 );
                 return found ? found.termin : '';
             },

             get filteredKatalog() {
                 if (!this.searchKatalog) return this.katalogList;
                 const q = this.searchKatalog.toLowerCase().trim();
                 return this.katalogList.filter(k => 
                     k.nama.toLowerCase().includes(q) || 
                     k.kode.toLowerCase().includes(q)
                 );
             },

             toggleSelect(id, kode) {
                 if (this.isAlreadyOpened(id, kode)) return;
                 if (this.selectedMasterIds.includes(id)) {
                     this.selectedMasterIds = this.selectedMasterIds.filter(x => x !== id);
                 } else {
                     this.selectedMasterIds.push(id);
                 }
             },

             selectAllAvailable() {
                 const available = this.filteredKatalog
                     .filter(k => !this.isAlreadyOpened(k.id, k.kode))
                     .map(k => k.id);
                 this.selectedMasterIds = [...new Set([...this.selectedMasterIds, ...available])];
             },

             deselectAll() {
                 this.selectedMasterIds = [];
             }
         }">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="isKatalogModalOpen = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white p-6 shadow-2xl transition-all border border-slate-200"
                 @click.outside="isKatalogModalOpen = false">
                
                <!-- Header Modal -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shadow-2xs">
                            <i class="bi bi-journal-plus text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Tambah Modul dari Katalog</h3>
                            <p class="text-xs text-slate-500">Pilih modul kurikulum dari pustaka katalog untuk dibuka pada semester berjalan.</p>
                        </div>
                    </div>
                    <button type="button" @click="isKatalogModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-lg hover:bg-slate-100 transition">
                        <i class="bi bi-x-lg text-sm"></i>
                    </button>
                </div>

                <form action="{{ route('admin.moduls.store-from-katalog') }}" method="POST" class="mt-4 space-y-4">
                    @csrf
                    
                    <!-- Konteks Target Penempatan: Tahun Ajaran, Semester, & Termin -->
                    <div class="p-3.5 bg-slate-50 border border-slate-200/80 rounded-xl space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Tahun Ajaran Target -->
                            <div>
                                <label for="katalog_tahun_ajaran" class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Tahun Ajaran Target <span class="text-rose-500">*</span>
                                </label>
                                <select name="tahun_ajaran" id="katalog_tahun_ajaran" x-model="targetTahunAjaran" required
                                        class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-brand-500">
                                    @foreach($daftarTahunAjaran as $th)
                                        <option value="{{ $th }}">
                                            T.A. {{ $th }} {{ $th === $activeTahunAjaran ? '• Aktif' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Tipe Semester Target -->
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Tipe Semester <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2">
                                    <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border text-xs font-bold cursor-pointer transition"
                                           :class="targetSemester === 'Ganjil' ? 'bg-indigo-50 border-indigo-500 text-indigo-700 ring-1 ring-indigo-500 shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'">
                                        <input type="radio" name="tipe_semester" value="Ganjil" x-model="targetSemester" class="sr-only">
                                        <i class="bi bi-sun-fill text-[11px]"></i>
                                        <span>Ganjil</span>
                                    </label>
                                    <label class="flex items-center justify-center gap-1.5 p-2 rounded-xl border text-xs font-bold cursor-pointer transition"
                                           :class="targetSemester === 'Genap' ? 'bg-emerald-50 border-emerald-500 text-emerald-700 ring-1 ring-emerald-500 shadow-2xs' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'">
                                        <input type="radio" name="tipe_semester" value="Genap" x-model="targetSemester" class="sr-only">
                                        <i class="bi bi-moon-stars-fill text-[11px]"></i>
                                        <span>Genap</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Perkiraan Periode Termin -->
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-700">
                                    Perkiraan Termin Modul <span class="text-rose-500">*</span>
                                </label>
                                <span class="text-[10px] text-slate-400">Penanda periode pembelajaran</span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5 mb-1.5">
                                @foreach(['Termin 1', 'Termin 2', 'Termin 3', 'Termin 4'] as $t)
                                    <button type="button" @click="targetTermin = '{{ $t }}'"
                                            :class="targetTermin === '{{ $t }}' ? 'bg-brand-50 border-brand-500 text-brand-700 ring-1 ring-brand-500 font-bold' : 'bg-white border-slate-200 text-slate-600 hover:bg-slate-100'"
                                            class="py-1.5 px-2 border rounded-lg text-xs font-semibold transition text-center">
                                        {{ $t }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[10px] font-medium text-slate-400">Preset:</span>
                                <button type="button" @click="targetTermin = 'Termin 1 - 2'" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100">Termin 1 - 2</button>
                                <button type="button" @click="targetTermin = 'Termin 2 - 3'" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100">Termin 2 - 3</button>
                                <button type="button" @click="targetTermin = 'Termin 3 - 4'" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100">Termin 3 - 4</button>
                                <button type="button" @click="targetTermin = 'Termin 1 - 4 (Sepanjang Semester)'" class="px-2 py-0.5 rounded text-[10px] font-semibold bg-white border border-slate-200 text-slate-600 hover:bg-slate-100">Sepanjang Semester</button>
                            </div>
                            <input type="hidden" name="termin" x-model="targetTermin">
                        </div>
                    </div>

                    <!-- Toolbar Pencarian & Pilihan Cepat -->
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <div class="relative flex-1">
                            <i class="bi bi-search absolute left-3 top-2.5 text-xs text-slate-400"></i>
                            <input type="text" x-model="searchKatalog" placeholder="Cari modul di katalog..."
                                   class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-brand-500">
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" @click="selectAllAvailable()" class="px-2.5 py-1 text-[11px] font-bold text-brand-600 bg-brand-50 hover:bg-brand-100 rounded-lg border border-brand-200/60 transition">
                                Pilih Semua
                            </button>
                            <button type="button" @click="deselectAll()" class="px-2 py-1 text-[11px] font-semibold text-slate-500 hover:text-slate-700 transition">
                                Reset
                            </button>
                        </div>
                    </div>

                    <!-- Daftar Modul dari Katalog (Max Height Scrollable) -->
                    <div class="max-h-64 overflow-y-auto space-y-2 pr-1 border border-slate-100 rounded-xl p-2 bg-slate-50/50">
                        <template x-for="k in filteredKatalog" :key="k.id">
                            <div @click="toggleSelect(k.id, k.kode)"
                                 :class="[
                                     isAlreadyOpened(k.id, k.kode) 
                                         ? 'opacity-60 bg-slate-100 border-slate-200 cursor-not-allowed' 
                                         : (selectedMasterIds.includes(k.id) 
                                             ? 'bg-brand-50/80 border-brand-500 ring-1 ring-brand-500 shadow-2xs cursor-pointer' 
                                             : 'bg-white border-slate-200 hover:border-slate-300 hover:bg-slate-50 cursor-pointer')
                                 ]"
                                 class="p-2.5 border rounded-xl flex items-center justify-between gap-2 transition select-none">
                                
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-4 h-4 rounded-md border flex items-center justify-center shrink-0 transition"
                                         :class="selectedMasterIds.includes(k.id) ? 'bg-brand-600 border-brand-600 text-white' : 'border-slate-300 bg-white'">
                                        <i class="bi bi-check text-xs font-bold" x-show="selectedMasterIds.includes(k.id)"></i>
                                    </div>
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0" :style="'background-color: ' + k.warna"></span>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-mono text-[10px] font-bold px-1.5 py-0.2 rounded bg-slate-100 text-slate-700 border border-slate-200" x-text="k.kode"></span>
                                            <span class="text-xs font-bold text-slate-800 truncate" x-text="k.nama"></span>
                                        </div>
                                        <p class="text-[10px] text-slate-400 truncate mt-0.5" x-text="k.keterangan || 'Modul kurikulum kedokteran'"></p>
                                    </div>
                                </div>

                                <div class="shrink-0 text-right">
                                    <template x-if="isAlreadyOpened(k.id, k.kode)">
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="bi bi-check-circle-fill"></i>
                                            <span x-text="'Sudah Ada (' + getOpenedTermin(k.id, k.kode) + ')'"></span>
                                        </span>
                                    </template>
                                    <template x-if="!isAlreadyOpened(k.id, k.kode) && selectedMasterIds.includes(k.id)">
                                        <span class="text-[10px] font-bold text-brand-600 bg-brand-100/60 px-2 py-0.5 rounded-md">
                                            Siap Ditambahkan
                                        </span>
                                    </template>
                                </div>

                                <!-- Hidden inputs for selected IDs -->
                                <input type="checkbox" name="master_modul_ids[]" :value="k.id" :checked="selectedMasterIds.includes(k.id)" class="hidden">
                            </div>
                        </template>

                        <div x-show="filteredKatalog.length === 0" class="p-6 text-center text-xs text-slate-400">
                            Tidak ditemukan modul katalog dengan kata kunci tersebut.
                        </div>
                    </div>

                    <!-- Footer Modal -->
                    <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <a href="{{ route('admin.moduls.create', ['tahun_ajaran' => ($tahunAjaranFilter !== 'Semua' ? $tahunAjaranFilter : $activeTahunAjaran)]) }}"
                           class="text-xs text-brand-600 hover:text-brand-700 font-semibold inline-flex items-center gap-1">
                            <span>Atau input modul baru secara manual</span>
                            <i class="bi bi-arrow-right"></i>
                        </a>

                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="isKatalogModalOpen = false"
                                    class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 transition">
                                Batal
                            </button>
                            <button type="submit" :disabled="selectedMasterIds.length === 0"
                                    :class="selectedMasterIds.length > 0 ? 'bg-brand-600 hover:bg-brand-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                    class="px-5 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5">
                                <i class="bi bi-plus-circle-fill"></i>
                                <span x-text="'Buka ' + (selectedMasterIds.length > 0 ? '(' + selectedMasterIds.length + ')' : '') + ' Modul ke Semester'"></span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
