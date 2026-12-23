@extends('layouts.app', ['title' => 'Petunjuk Penggunaan Admin'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Petunjuk Penggunaan</span>
@endsection

@section('content')
<style>
    @media print {
        aside, header, .no-print { display: none !important; }
        body, .bg-slate-50 { background: #ffffff !important; }
        main { padding: 0 !important; }
        .guide-card { break-inside: avoid; box-shadow: none !important; border-color: #cbd5e1 !important; }
    }
</style>

<div class="space-y-6" x-data="{
    activeCategory: 'all',
    searchQuery: '',
    openFaq: 1,
    cards: [
        { id: 'semester-termin', cat: 'master', keywords: 'tahun semester ganjil genap resmi aktif switcher filter sesi termin siklus 6 minggu' },
        { id: 'katalog-modul', cat: 'master', keywords: 'katalog modul semester pilihan b pj modul koordinator warna mata kuliah duplikat salin tahun' },
        { id: 'dosen-ruangan', cat: 'master', keywords: 'data dosen ruangan import export excel xlsx template inisial kode lab hapus tertaut peringatan relasi permanen' },
        { id: 'mode-tampilan', cat: 'penjadwalan', keywords: 'kalender matriks tabel jadwal multi bulan navigasi minggu tanggal klik plotting sesi bentrok conflict soft delete kotak sampah trash restore pulihkan' },
        { id: 'plotting-bentrok', cat: 'penjadwalan', keywords: 'tambah jadwal ubah reschedule audit trail riwayat deteksi bentrok conflict dosen ruangan kelompok jp sesi' },
        { id: 'laporan-termin', cat: 'laporan', keywords: 'laporan beban mengajar dosen excel xlsx cetak print dekanat pdf target beban selisih minggu 1 6' },
        { id: 'hak-akses', cat: 'akses', keywords: 'hak akses pengguna user role peran permission izin super admin administrator staf akademik dosen mahasiswa 403' },
        { id: 'faq-umum', cat: 'faq', keywords: 'faq tanya jawab kendala solusi modul tidak muncul pj modul terkunci 403 filter sesi soft delete sampah trash restore hapus dosen tertaut' },
    ],
    matchesSearch(text) {
        const q = this.searchQuery.trim().toLowerCase();
        if (!q) return true;
        return (text || '').toLowerCase().includes(q);
    },
    showCard(id) {
        const card = this.cards.find(c => c.id === id);
        if (!card) return false;
        const catMatch = this.activeCategory === 'all' || this.activeCategory === card.cat;
        return catMatch && this.matchesSearch(card.keywords);
    },
    get hasVisibleCards() {
        return this.cards.some(c => this.showCard(c.id));
    },
    toggleFaq(id) {
        this.openFaq = this.openFaq === id ? null : id;
    }
}">

    <!-- Header Halaman -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Petunjuk Penggunaan Admin SINAPS</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-brand-50 text-brand-700 border border-brand-200 inline-flex items-center gap-1">
                    <i class="bi bi-book-half"></i>
                    Panduan Operasional
                </span>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Sistem Integrasi Akademik, Perencanaan, dan Sistem Evaluasi</p>
            <p class="text-sm text-slate-500 mt-1">
                Panduan langkah demi langkah bagi admin dan staf akademik untuk mengelola periode, master data, plotting jadwal, laporan beban mengajar, hingga hak akses.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap no-print">
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition">
                <i class="bi bi-printer text-slate-500"></i>
                <span>Cetak Panduan</span>
            </button>
            <a href="{{ route('dashboard') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <i class="bi bi-calendar3"></i>
                <span>Buka Kalender</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Alur Kerja Cepat (5 Langkah) -->
    <div class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-xl bg-brand-50 text-brand-600 border border-brand-200 flex items-center justify-center text-sm">
                    <i class="bi bi-signpost-split-fill"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Alur Kerja Cepat (Urutan Penyiapan Semester Baru)</h2>
                    <p class="text-[11px] text-slate-500">Ikuti urutan berikut agar jadwal, modul, dan laporan otomatis sinkron tanpa error.</p>
                </div>
            </div>
            <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                5 Langkah Utama
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <a href="{{ route('admin.semesters.index') }}"
               class="group p-3.5 rounded-xl bg-slate-50/80 hover:bg-brand-50/60 border border-slate-200/80 hover:border-brand-200 transition space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-lg bg-brand-600 text-white text-xs font-black flex items-center justify-center">1</span>
                    <i class="bi bi-mortarboard text-slate-400 group-hover:text-brand-600 transition"></i>
                </div>
                <p class="text-xs font-bold text-slate-900">Tahun Semester</p>
                <p class="text-[11px] text-slate-500 leading-relaxed">Buat & aktifkan semester resmi (misal 2026.1 Ganjil / 2026.2 Genap).</p>
            </a>

            <a href="{{ route('admin.termins.index') }}"
               class="group p-3.5 rounded-xl bg-slate-50/80 hover:bg-brand-50/60 border border-slate-200/80 hover:border-brand-200 transition space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-lg bg-brand-600 text-white text-xs font-black flex items-center justify-center">2</span>
                    <i class="bi bi-calendar-range text-slate-400 group-hover:text-brand-600 transition"></i>
                </div>
                <p class="text-xs font-bold text-slate-900">Data Termin</p>
                <p class="text-[11px] text-slate-500 leading-relaxed">Atur rentang tanggal Termin 1–4 (siklus 6 minggu) & termin aktif.</p>
            </a>

            @can('lihat-modul')
            <a href="{{ route('admin.moduls.index') }}"
               class="group p-3.5 rounded-xl bg-slate-50/80 hover:bg-brand-50/60 border border-slate-200/80 hover:border-brand-200 transition space-y-1.5">
            @else
            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1.5">
            @endcan
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-lg bg-brand-600 text-white text-xs font-black flex items-center justify-center">3</span>
                    <i class="bi bi-journals text-slate-400 group-hover:text-brand-600 transition"></i>
                </div>
                <p class="text-xs font-bold text-slate-900">Katalog & Modul</p>
                <p class="text-[11px] text-slate-500 leading-relaxed">Buka modul ke semester berjalan, tentukan termin & PJ Modul.</p>
            @can('lihat-modul')
            </a>
            @else
            </div>
            @endcan

            @can('lihat-dosen')
            <a href="{{ route('admin.dosens.index') }}"
               class="group p-3.5 rounded-xl bg-slate-50/80 hover:bg-brand-50/60 border border-slate-200/80 hover:border-brand-200 transition space-y-1.5">
            @else
            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1.5">
            @endcan
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-lg bg-brand-600 text-white text-xs font-black flex items-center justify-center">4</span>
                    <i class="bi bi-person-lines-fill text-slate-400 group-hover:text-brand-600 transition"></i>
                </div>
                <p class="text-xs font-bold text-slate-900">Dosen & Ruangan</p>
                <p class="text-[11px] text-slate-500 leading-relaxed">Lengkapi data dosen (bisa import Excel) dan master ruangan kuliah/lab.</p>
            @can('lihat-dosen')
            </a>
            @else
            </div>
            @endcan

            <a href="{{ route('dashboard') }}"
               class="group p-3.5 rounded-xl bg-slate-50/80 hover:bg-emerald-50/60 border border-slate-200/80 hover:border-emerald-200 transition space-y-1.5">
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-lg bg-emerald-600 text-white text-xs font-black flex items-center justify-center">5</span>
                    <i class="bi bi-check2-circle text-slate-400 group-hover:text-emerald-600 transition"></i>
                </div>
                <p class="text-xs font-bold text-slate-900">Plotting & Laporan</p>
                <p class="text-[11px] text-slate-500 leading-relaxed">Plot jadwal di Kalender/Matriks, cek bentrok, lalu cetak laporan termin.</p>
            </a>
        </div>
    </div>

    <!-- Bar Pencarian & Tab Filter Kategori -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 no-print">
        <div class="flex items-center gap-2 overflow-x-auto pb-1 md:pb-0 no-scrollbar touch-scroll">
            <button type="button" @click="activeCategory = 'all'"
                    :class="activeCategory === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-grid-fill"></i>
                <span>Semua Panduan</span>
            </button>
            <button type="button" @click="activeCategory = 'master'"
                    :class="activeCategory === 'master' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-database-fill text-indigo-400"></i>
                <span>Master Data</span>
            </button>
            <button type="button" @click="activeCategory = 'penjadwalan'"
                    :class="activeCategory === 'penjadwalan' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-calendar3 text-emerald-400"></i>
                <span>Penjadwalan</span>
            </button>
            <button type="button" @click="activeCategory = 'laporan'"
                    :class="activeCategory === 'laporan' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-file-earmark-spreadsheet-fill text-amber-400"></i>
                <span>Laporan</span>
            </button>
            <button type="button" @click="activeCategory = 'akses'"
                    :class="activeCategory === 'akses' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-shield-lock-fill text-sky-400"></i>
                <span>Hak Akses</span>
            </button>
            <button type="button" @click="activeCategory = 'faq'"
                    :class="activeCategory === 'faq' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
                <i class="bi bi-question-circle-fill text-rose-400"></i>
                <span>FAQ</span>
            </button>
        </div>

        <div class="relative w-full md:w-72 shrink-0">
            <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" x-model="searchQuery"
                   placeholder="Cari topik panduan (mis. bentrok, Excel)..."
                   class="w-full pl-9 pr-8 py-2 bg-white border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition shadow-2xs">
            <button type="button" x-show="searchQuery" x-cloak @click="searchQuery = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-xs">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    </div>

    <!-- DAFTAR MODUL PANDUAN -->
    <div class="space-y-4">

        <!-- 1. MASTER DATA -->
        <div x-show="showCard('semester-termin')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-calendar-range"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200 uppercase tracking-wide">Master Data</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Tahun Semester & Data Termin</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Dasar pengelompokan kalender akademik, modul, dan laporan beban mengajar dosen.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 no-print">
                    <a href="{{ route('admin.semesters.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Tahun Semester</a>
                    <a href="{{ route('admin.termins.index') }}" class="px-2.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 rounded-lg text-[11px] font-semibold transition">Data Termin</a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-mortarboard text-indigo-600"></i> Tahun Semester
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Format kode semester: <code class="px-1 bg-white rounded border border-slate-200">2026.1</code> (Ganjil) dan <code class="px-1 bg-white rounded border border-slate-200">2026.2</code> (Genap).</li>
                        <li>Saat semester baru dibuat, sistem otomatis menyiapkan Termin 1–4.</li>
                        <li>Tombol <strong>Aktifkan</strong> menentukan semester resmi yang tampil di <strong>Portal Publik</strong>.</li>
                    </ul>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-calendar-week text-emerald-600"></i> Data Termin (6 Minggu)
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Pastikan <strong>tanggal mulai & selesai</strong> tidak saling tumpang tindih dengan termin lain di semester berbeda.</li>
                        <li>Sistem otomatis membagi periode termin menjadi tab <strong>Minggu 1 s/d Minggu 6</strong>.</li>
                        <li>Aktifkan termin yang sedang berjalan agar menjadi default saat admin/mahasiswa membuka kalender.</li>
                    </ul>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-funnel-fill text-amber-600"></i> Filter Sesi (Navbar Atas)
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Klik pill periode di pojok kanan atas untuk melihat arsip Tahun Ajaran / Semester lain.</li>
                        <li>Filter ini <strong>hanya berlaku pada sesi Anda</strong> — tidak mengubah tampilan mahasiswa atau admin lain.</li>
                        <li>Klik <strong>Reset Filter</strong> untuk kembali ke periode resmi aktif.</li>
                    </ul>
                </div>
            </div>
        </div>

        <div x-show="showCard('katalog-modul')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-journal-bookmark-fill"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 uppercase tracking-wide">Master Data</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Katalog Modul, Modul Semester & Mata Kuliah</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pisahkan pustaka modul kurikulum permanen dengan modul yang dibuka pada semester & termin berjalan.</p>
                    </div>
                </div>
                @can('lihat-modul')
                <div class="flex items-center gap-2 shrink-0 no-print">
                    <a href="{{ route('admin.master-moduls.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Katalog Modul</a>
                    <a href="{{ route('admin.moduls.index') }}" class="px-2.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 rounded-lg text-[11px] font-semibold transition">Modul Semester</a>
                </div>
                @endcan
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-journal-bookmark text-brand-600"></i> Katalog Modul (Permanen)
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Menyimpan master kode, nama, dan warna blok kurikulum yang tidak terikat tahun ajaran. Jika modul katalog yang sudah di-plotting dihapus, sistem akan menampilkan <strong>popup peringatan</strong> daftar tabel terkait (tautan dilepas, jadwal/materi tidak ikut terhapus).</p>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-journals text-emerald-600"></i> Modul Semester & Termin
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Buka modul dari katalog (atau salin dari tahun ajaran sebelumnya). Pilih <strong>Tahun Ajaran</strong>, <strong>Ganjil/Genap</strong>, dan <strong>Periode Termin</strong> (mis. <code class="px-1 bg-white rounded border border-slate-200">Termin 1</code>, <code class="px-1 bg-white rounded border border-slate-200">Termin 2 - 3</code>, atau <code class="px-1 bg-white rounded border border-slate-200">Sepanjang Semester</code>). Menghapus modul yang tertaut akan menampilkan <strong>popup peringatan</strong> tabel terkait (materi & jadwal kotak sampah ikut terhapus permanen; jadwal aktif menolak penghapusan).</p>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-person-check-fill text-indigo-600"></i> PJ Modul & Mata Kuliah
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Atur <strong>PJ Modul</strong> (bisa lebih dari 1 dosen) di menu Modul Semester. Saat plotting jadwal, PJ Modul bersifat <strong>terkunci (read-only)</strong> dan terisi otomatis dari modul. Anda juga dapat mengisi daftar materi/mata kuliah di dalam modul agar pengisian form jadwal lebih cepat.</p>
                </div>
            </div>
        </div>

        <div x-show="showCard('dosen-ruangan')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200 uppercase tracking-wide">Master Data</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Data Dosen & Data Ruangan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Kelola kode inisial dosen pengampu serta ruangan kuliah/laboratorium yang dipakai saat deteksi bentrok.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0 no-print">
                    @can('lihat-dosen')
                    <a href="{{ route('admin.dosens.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Data Dosen</a>
                    @endcan
                    <a href="{{ route('admin.ruangans.index') }}" class="px-2.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 rounded-lg text-[11px] font-semibold transition">Data Ruangan</a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-file-earmark-excel text-emerald-600"></i> Data Dosen (Import/Export Excel)
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Setiap dosen wajib memiliki <strong>Inisial/Kode unik</strong> (misal <code class="px-1 bg-white rounded border border-slate-200">IF</code>, <code class="px-1 bg-white rounded border border-slate-200">ERY</code>, <code class="px-1 bg-white rounded border border-slate-200">YAN</code>) yang ditampilkan di kalender & matriks.</li>
                        <li>Gunakan tombol <strong>Download Template (.xlsx)</strong> untuk impor massal data dosen baru atau pembaruan massal melalui <strong>Import Excel</strong>.</li>
                        <li>Untuk dosen tamu/luar saat plotting jadwal, Anda bisa langsung mengetik namanya di kolom <strong>Dosen Pengampu</strong> lalu pilih <em>+ Daftarkan Dosen Luar</em>.</li>
                    </ul>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-door-open text-sky-600"></i> Master Data Ruangan
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Daftarkan seluruh ruang kuliah besar, ruang tutorial, auditorium, dan laboratorium beserta status aktifnya.</li>
                        <li>Nama ruangan yang konsisten sangat penting agar fitur <strong>deteksi bentrok ruangan</strong> berjalan akurat.</li>
                        <li>Ruangan yang dinonaktifkan tidak akan muncul pada pilihan form plotting jadwal baru.</li>
                    </ul>
                </div>
            </div>

            <div class="p-3.5 rounded-xl bg-amber-50/80 border border-amber-200/90 text-xs space-y-1.5">
                <span class="font-bold text-amber-900 flex items-center gap-1.5">
                    <i class="bi bi-exclamation-triangle-fill text-amber-600"></i> Peringatan Hapus Data Dosen & Ruangan Tertaut (Satuan & Massal)
                </span>
                <p class="text-[11px] text-amber-900/90 leading-relaxed">
                    Saat tombol <strong>Hapus</strong> (atau hapus massal) diklik pada <strong>Dosen</strong> maupun <strong>Ruangan</strong> yang sudah tertaut ke tabel lain, sistem otomatis memunculkan <strong>popup peringatan</strong> berisi daftar tabel yang terdampak beserta jumlah datanya:
                </p>
                <ul class="text-[11px] text-amber-900/90 leading-relaxed list-disc pl-4 grid grid-cols-1 md:grid-cols-2 gap-x-4 gap-y-0.5">
                    <li><strong>Data Dosen:</strong> Modul Semester (PJ / Koordinator), Jadwal Kuliah (Pengajar / Pendamping / PJ Modul), Mata Kuliah / Materi, & Kotak Sampah Jadwal.</li>
                    <li><strong>Data Ruangan:</strong> Jadwal Kuliah Aktif, Mata Kuliah / Materi Modul, & Kotak Sampah Jadwal.</li>
                </ul>
                <p class="text-[11px] text-amber-900/80 leading-relaxed">
                    <strong>Catatan:</strong> Penghapusan <em>Data Dosen</em> dan <em>Data Ruangan</em> bersifat <strong>permanen</strong> (tidak memakai Soft Delete). Dosen yang masih menjadi <strong>pengajar utama</strong> pada jadwal aktif ditolak otomatis sampai jadwalnya dialihkan. Untuk ruangan yang hanya tidak dipakai sementara, sebaiknya ubah statusnya menjadi <strong>Nonaktif</strong>.
                </p>
            </div>
        </div>

        <!-- 2. PENJADWALAN -->
        <div x-show="showCard('mode-tampilan')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-brand-50 text-brand-600 border border-brand-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-calendar3"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-brand-100 text-brand-800 border border-brand-200 uppercase tracking-wide">Penjadwalan</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Mode Tampilan: Kalender, Matriks & Tabel</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tiga sudut pandang jadwal yang saling terhubung untuk memudahkan pengecekan dan plotting harian.</p>
                    </div>
                </div>
                @can('lihat-jadwal')
                <div class="flex items-center gap-2 shrink-0 no-print">
                    <a href="{{ route('admin.jadwals.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Kalender</a>
                    <a href="{{ route('admin.jadwals.matrix') }}" class="px-2.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 rounded-lg text-[11px] font-semibold transition">Matriks</a>
                    <a href="{{ route('admin.jadwals.table') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Tabel</a>
                </div>
                @endcan
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-calendar3 text-brand-600"></i> Tampilan Kalender
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Geser bulan maju/mundur — tab <strong>Minggu 1–6</strong>, daftar modul, dan info header otomatis menyesuaikan termin bulan yang dilihat.</li>
                        <li>Gunakan panel kanan untuk filter cepat berdasarkan <strong>Modul</strong>, <strong>Dosen</strong>, atau <strong>Kelompok</strong>.</li>
                        <li>Klik sebuah <strong>tanggal kosong</strong> untuk langsung membuka tampilan Matriks pada tanggal tersebut.</li>
                        <li>Klik <strong>kegiatan jadwal</strong> untuk melihat detail lengkap, mengedit, atau menghapus.</li>
                    </ul>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-grid-3x3 text-emerald-600"></i> Tampilan Matriks
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Berformat spreadsheet per <strong>Modul × Sesi (1–9)</strong> untuk setiap hari Senin–Sabtu.</li>
                        <li>Centang <strong>Pisah Kolom (A.1 / A.2)</strong> untuk melihat pembagian kelompok praktikum/tutorial secara berdampingan.</li>
                        <li>Arahkan kursor ke sel kosong lalu klik tombol <strong>+ Plot</strong> — formulir otomatis terisi modul, tanggal, kelompok, dan jam sesi.</li>
                        <li>Gunakan tombol <strong>Sembunyikan</strong> panel kanan atau <strong>Lebarkan</strong> agar tabel lebih lega.</li>
                    </ul>
                </div>

                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1.5">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-trash3-fill text-rose-600"></i> Tampilan Tabel & Soft Delete (Kotak Sampah)
                    </span>
                    <ul class="text-[11px] text-slate-600 leading-relaxed list-disc pl-4 space-y-1">
                        <li>Lokasi menu <strong>Soft Delete</strong>: <strong>Dashboard → Tampilan Tabel → tab Kotak Sampah / Trash</strong> (<em>khusus untuk Jadwal Kuliah</em>).</li>
                        <li>Jadwal yang dihapus dari Kalender, Matriks, atau Tabel otomatis dipindahkan ke Kotak Sampah dan dapat <strong>dipulihkan (Restore)</strong> kapan saja.</li>
                        <li>Hapus permanen (<em>Force Delete</em> / <em>Kosongkan Kotak Sampah</em>) hanya dilakukan jika benar-benar yakin data tidak diperlukan.</li>
                        <li>Data master selain jadwal (Dosen, Modul, Ruangan, Termin, Semester) <strong>tidak</strong> menggunakan Soft Delete — penghapusan langsung bersifat permanen.</li>
                    </ul>
                    @can('lihat-jadwal')
                    <a href="{{ route('admin.jadwals.table', ['status' => 'trash']) }}"
                       class="inline-flex items-center gap-1 mt-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[10px] font-bold transition no-print">
                        <i class="bi bi-trash3"></i>
                        <span>Buka Kotak Sampah Jadwal</span>
                    </a>
                    @endcan
                </div>
            </div>
        </div>

        <div x-show="showCard('plotting-bentrok')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200 uppercase tracking-wide">Penjadwalan</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Plotting Jadwal, Deteksi Bentrok & Audit Trail</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Cara mengisi sesi multi-JP, menghindari bentrok dosen/ruangan, dan mencatat alasan penjadwalan ulang.</p>
                    </div>
                </div>
                @can('tambah-jadwal')
                <a href="{{ route('admin.jadwals.create') }}"
                   class="px-3 py-1.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-[11px] font-semibold transition shrink-0 no-print inline-flex items-center gap-1">
                    <i class="bi bi-plus-circle"></i>
                    <span>Tambah Jadwal</span>
                </a>
                @endcan
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-clock-history text-brand-600"></i> Pilih Sesi Multi-JP
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Klik beberapa tombol sesi berurutan (misal <strong>Sesi 2 & 3</strong> untuk 2 JP / 100 menit). Jam mulai & selesai akan terisi otomatis sesuai standar 50 menit/JP.</p>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-shield-exclamation text-rose-600"></i> Deteksi Bentrok Otomatis
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Saat mengisi form, sistem otomatis memeriksa bentrok <strong>Dosen Pengampu</strong>, <strong>Dosen Pendamping</strong>, <strong>Ruangan</strong>, dan <strong>Kelompok Mahasiswa</strong> secara real-time dan menampilkan peringatan merah jika tabrakan.</p>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-lock-fill text-indigo-600"></i> PJ Modul vs Pengampu
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed"><strong>PJ Modul</strong> otomatis mengikuti data modul (read-only). <strong>Dosen Pengampu</strong> adalah dosen yang benar-benar mengajar sesi tersebut dan dapat dipilih lebih dari 1 orang.</p>
                </div>

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-journal-text text-amber-600"></i> Alasan & Riwayat Perubahan
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Saat memindahkan jam/tanggal/ruangan jadwal (<em>reschedule</em>), isi kolom <strong>Alasan Perubahan</strong>. Seluruh riwayat tercatat di <strong>Audit Trail</strong> pada halaman Edit jadwal dan Roadmap.</p>
                </div>
            </div>

            <!-- Tabel Referensi 9 Sesi Jam Kuliah Tetap -->
            <div class="pt-3 border-t border-slate-100">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Referensi 9 Sesi Jam Kuliah Tetap (50 Menit / JP)</span>
                    <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-full">
                        Istirahat: 10.00–10.10 &bull; ISHOMA: 11.50–13.00
                    </span>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-5 lg:grid-cols-9 gap-2 text-center">
                    @foreach($slotJam as $slot)
                        <div class="p-2 rounded-xl bg-slate-50 border border-slate-200/80">
                            <span class="block text-[10px] font-bold text-brand-700 uppercase">Sesi {{ $slot['sesi'] }}</span>
                            <span class="block text-[11px] font-mono font-bold text-slate-800 mt-0.5">
                                {{ str_replace(':', '.', $slot['mulai']) }}–{{ str_replace(':', '.', $slot['selesai']) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- 3. LAPORAN & EVALUASI -->
        <div x-show="showCard('laporan-termin')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wide">Laporan</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Laporan Beban Mengajar Dosen (Excel & Cetak Resmi)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Rekap otomatis jam mengajar dosen per pekan (Minggu 1–6) beserta kekurangan/kelebihan target beban.</p>
                    </div>
                </div>
                <a href="{{ route('admin.termins.index') }}"
                   class="px-3 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-lg text-[11px] font-semibold transition shrink-0 no-print">
                    Buka Data Termin →
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800">1. Buka Laporan Termin</span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Masuk ke menu <strong>Data Termin</strong>, lalu klik tombol <strong>Laporan / Detail</strong> pada termin yang ingin dievaluasi. Anda dapat menyesuaikan angka <strong>Target Beban</strong> sesuai kebutuhan.</p>
                </div>
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800">2. Export Excel (.xlsx)</span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Klik <strong>Export Excel (.xlsx)</strong> untuk mengunduh file spreadsheet asli lengkap dengan border, format warna header, kolom Minggu 1–6, dan rumus selisih beban.</p>
                </div>
                <div class="p-3.5 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800">3. Cetak Resmi Dekanat (PDF/Print)</span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Klik <strong>Cetak Laporan</strong> untuk format A4 Landscape lengkap dengan KOP Fakultas Kedokteran serta kolom tanda tangan Wakil Dekan I & Ketua Prodi S1 Kedokteran.</p>
                </div>
            </div>
        </div>

        <!-- 4. HAK AKSES & AKUN -->
        <div x-show="showCard('hak-akses')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-700 border border-slate-200 flex items-center justify-center text-xl shrink-0">
                        <i class="bi bi-shield-lock-fill"></i>
                    </div>
                    <div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-slate-200 text-slate-800 border border-slate-300 uppercase tracking-wide">Hak Akses</span>
                        <h3 class="text-base font-bold text-slate-900 mt-1">Manajemen Pengguna, Peran (Roles) & Izin Akses</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Pembagian wewenang menu dan aksi berdasarkan peran akun pada sistem RBAC Spatie.</p>
                    </div>
                </div>
                @can('lihat-pengguna')
                <div class="flex items-center gap-2 shrink-0 no-print">
                    <a href="{{ route('admin.users.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Data Pengguna</a>
                    @can('lihat-peran')
                    <a href="{{ route('admin.roles.index') }}" class="px-2.5 py-1.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-[11px] font-semibold transition">Roles</a>
                    @endcan
                </div>
                @endcan
            </div>

            <div class="overflow-x-auto pt-3 border-t border-slate-100">
                <table class="w-full text-left text-xs border-collapse min-w-[600px]">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 uppercase text-[10px] tracking-wider border-b border-slate-200">
                            <th class="py-2.5 px-3 font-bold">Peran (Role)</th>
                            <th class="py-2.5 px-3 font-bold">Jadwal</th>
                            <th class="py-2.5 px-3 font-bold">Modul & Dosen</th>
                            <th class="py-2.5 px-3 font-bold">Pengguna / Role / Izin</th>
                            <th class="py-2.5 px-3 font-bold">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-[11px]">
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-brand-700">Super Admin</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-semibold">Penuh (CRUD + Hapus Permanen)</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-semibold">Penuh</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-semibold">Penuh (Akses Semua)</td>
                            <td class="py-2.5 px-3 text-slate-500">Pemilik penuh sistem. Jangan hapus akun Super Admin terakhir.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-slate-800">Administrator</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-semibold">Penuh (CRUD + Hapus)</td>
                            <td class="py-2.5 px-3 text-emerald-700 font-semibold">Penuh</td>
                            <td class="py-2.5 px-3 text-amber-700 font-semibold">Lihat/Tambah/Ubah Pengguna</td>
                            <td class="py-2.5 px-3 text-slate-500">Pengelola akademik utama tanpa izin hapus peran/izin.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-slate-800">Staf Akademik</td>
                            <td class="py-2.5 px-3 text-sky-700 font-semibold">Lihat, Tambah, Ubah</td>
                            <td class="py-2.5 px-3 text-sky-700 font-semibold">Lihat, Tambah, Ubah</td>
                            <td class="py-2.5 px-3 text-slate-400">Tidak Ada Akses</td>
                            <td class="py-2.5 px-3 text-slate-500">Operasional harian plotting jadwal tanpa hapus data.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-slate-800">Dosen / Pengajar</td>
                            <td class="py-2.5 px-3 text-slate-600">Hanya Lihat</td>
                            <td class="py-2.5 px-3 text-slate-600">Hanya Lihat</td>
                            <td class="py-2.5 px-3 text-slate-400">Tidak Ada Akses</td>
                            <td class="py-2.5 px-3 text-slate-500">Memantau jadwal mengajar dan modul.</td>
                        </tr>
                        <tr>
                            <td class="py-2.5 px-3 font-bold text-slate-800">Mahasiswa</td>
                            <td class="py-2.5 px-3 text-slate-600">Hanya Lihat</td>
                            <td class="py-2.5 px-3 text-slate-600">Hanya Lihat</td>
                            <td class="py-2.5 px-3 text-slate-400">Tidak Ada Akses</td>
                            <td class="py-2.5 px-3 text-slate-500">Dianjurkan mengakses Portal Jadwal Publik tanpa login.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. TANYA JAWAB (FAQ) -->
        <div x-show="showCard('faq-umum')"
             class="guide-card bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 sm:p-6 space-y-3">
            <div class="flex items-center gap-2.5 pb-2 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center text-base shrink-0">
                    <i class="bi bi-question-circle-fill"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tanya Jawab (FAQ) & Pemecahan Masalah</h3>
                    <p class="text-xs text-slate-500">Klik pertanyaan untuk membuka penjelasan dan solusi.</p>
                </div>
            </div>

            <div class="space-y-2 text-xs">
                <!-- FAQ 1 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(1)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Mengapa modul tertentu tidak muncul di Kalender atau Matriks?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 1 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 1" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100 space-y-1">
                        <p>Daftar modul otomatis disaring berdasarkan <strong>Tahun Ajaran</strong>, <strong>Tipe Semester (Ganjil/Genap)</strong>, dan <strong>Termin</strong> dari bulan/tanggal yang sedang dibuka.</p>
                        <p>Periksa pengaturan modul tersebut di menu <strong>Modul Semester</strong> — pastikan Tahun Ajaran, Ganjil/Genap, dan Periode Termin-nya sesuai dengan tanggal kalender (contoh: jika modul hanya diset <em>Termin 4</em>, maka ia tidak akan tampil pada bulan Termin 3).</p>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(2)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Mengapa kolom PJ Modul tidak bisa diubah atau ditambah saat input jadwal?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 2 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 2" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100">
                        <p><strong>PJ Modul</strong> sengaja dikunci (<em>read-only</em>) pada form plotting jadwal untuk menjaga konsistensi data. Jika ada pergantian koordinator/PJ Modul, silakan ubah langsung pada menu <strong>Modul Semester → Edit Modul</strong>, lalu perubahan akan otomatis mengikuti pada seluruh jadwal modul tersebut.</p>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(3)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Apakah mengganti Tahun Ajaran/Semester di pojok kanan atas mengubah tampilan mahasiswa?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 3 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 3" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100">
                        <p><strong>Tidak.</strong> Pengalih di navbar atas hanya berlaku sebagai filter tampilan sementara pada sesi login Anda. Untuk mengubah periode resmi yang dilihat mahasiswa di Portal Publik, ubah status aktif di menu <strong>Tahun Semester</strong> dan <strong>Data Termin</strong>.</p>
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(4)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Di mana menu Soft Delete (Kotak Sampah) dan data apa saja yang mendukungnya?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 4 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 4" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100 space-y-1">
                        <p>Saat ini fitur <strong>Soft Delete (Kotak Sampah)</strong> hanya tersedia untuk <strong>Jadwal Kuliah</strong>. Aksesnya melalui: <strong>Dashboard → Tampilan Tabel → tab Kotak Sampah / Trash</strong>.</p>
                        <p>Di tab tersebut Anda dapat mengklik <strong>Pulihkan (Restore)</strong> untuk mengembalikan jadwal ke kalender & matriks, atau menghapusnya secara permanen. Untuk data lain seperti <strong>Data Dosen, Modul, Ruangan, Termin, dan Semester</strong>, penghapusan bersifat permanen.</p>
                    </div>
                </div>

                <!-- FAQ 5 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(5)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Apa yang terjadi jika saya menghapus Data Dosen yang sudah menjadi PJ Modul atau Pengajar?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 5 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 5" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100 space-y-1">
                        <p>Sistem akan menampilkan popup peringatan <strong>&ldquo;Peringatan: Data Dosen Tertaut!&rdquo;</strong> yang merinci tabel mana saja yang terpengaruh beserta jumlah datanya (Modul Semester, Jadwal Kuliah, Mata Kuliah/Materi, hingga Kotak Sampah Jadwal).</p>
                        <p>Jika dosen masih tercatat sebagai <strong>pengajar utama</strong> pada jadwal kuliah aktif, sistem akan menolak penghapusan sampai jadwal tersebut dialihkan atau dihapus. Jika hanya tertaut sebagai PJ/Koordinator atau materi modul, pastikan Anda sudah mengganti penanggung jawabnya sebelum menghapus.</p>
                    </div>
                </div>

                <!-- FAQ 6 -->
                <div class="rounded-xl border border-slate-200/80 overflow-hidden">
                    <button type="button" @click="toggleFaq(6)"
                            class="w-full px-4 py-3 bg-slate-50/70 hover:bg-slate-50 flex items-center justify-between text-left font-bold text-slate-800 transition">
                        <span>Apa yang harus dilakukan jika muncul error 403 (User does not have the right permissions)?</span>
                        <i class="bi bi-chevron-down text-slate-400 transition-transform duration-200" :class="openFaq === 6 ? 'rotate-180 text-brand-600' : ''"></i>
                    </button>
                    <div x-show="openFaq === 6" x-cloak class="px-4 py-3 bg-white text-[11px] text-slate-600 leading-relaxed border-t border-slate-100">
                        <p>Pastikan akun Anda memiliki peran yang sesuai (<strong>Super Admin</strong>, <strong>Administrator</strong>, atau <strong>Staf Akademik</strong>) di menu <strong>Data Pengguna</strong>, bukan peran kosong/lama. Jika baru saja mengubah hak akses di server atau database, minta pengelola server menjalankan <code class="px-1 bg-slate-100 rounded border border-slate-200">php artisan permission:cache-reset</code> lalu muat ulang halaman.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Empty State Pencarian -->
        <div x-show="!hasVisibleCards"
             x-cloak
             class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center space-y-2">
            <i class="bi bi-search text-2xl text-slate-300"></i>
            <p class="text-sm font-bold text-slate-700">Topik panduan tidak ditemukan</p>
            <p class="text-xs text-slate-400">Coba kata kunci lain seperti <em>termin</em>, <em>bentrok</em>, <em>excel</em>, <em>PJ Modul</em>, atau <em>laporan</em>.</p>
            <button type="button" @click="searchQuery = ''; activeCategory = 'all'"
                    class="mt-2 px-3.5 py-1.5 bg-brand-50 hover:bg-brand-100 text-brand-700 border border-brand-200 rounded-lg text-xs font-semibold transition">
                Tampilkan Semua Panduan
            </button>
        </div>

    </div>

</div>
@endsection
