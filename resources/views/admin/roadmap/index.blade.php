@extends('layouts.app', ['title' => 'Roadmap Pengembangan & Log Pembaruan Sistem'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Roadmap Pengembangan</span>
@endsection

@section('content')
<div class="space-y-6" x-data="{ activeCategory: 'all' }">

    <!-- Header Halaman -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Roadmap Pengembangan Sistem SINAPS</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center gap-1">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    Versi 2.5 (Production)
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                    46/46 Tests Pass (100%)
                </span>
            </div>
            <p class="text-xs text-slate-500 font-medium mt-0.5">Sistem Integrasi Akademik, Perencanaan, dan Sistem Evaluasi</p>
            <p class="text-sm text-slate-500 mt-1">
                Dokumentasi menyeluruh seluruh fitur, peningkatan arsitektur, dan log pembaruan sistem yang telah berhasil diimplementasikan.
            </p>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <a href="{{ route('dashboard') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold shadow-xs transition">
                <i class="bi bi-calendar3 text-brand-600"></i>
                <span>Buka Kalender</span>
            </a>
            <a href="{{ route('admin.jadwals.matrix') }}" 
               class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                <i class="bi bi-grid-3x3"></i>
                <span>Buka Matriks</span>
            </a>
        </div>
    </div>

    <!-- Ringkasan Statistik Sistem -->
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 sm:gap-4">
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Modul Aktif</span>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $stats['total_moduls'] }}</div>
            <span class="text-[10px] text-emerald-600 font-medium">T.A. Berjalan</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Katalog Master</span>
            <div class="text-xl font-black text-brand-700 font-mono">{{ $stats['total_master_moduls'] }}</div>
            <span class="text-[10px] text-slate-500 font-medium">Blok Permanen</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Dosen Pengampu</span>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $stats['total_dosens'] }}</div>
            <span class="text-[10px] text-indigo-600 font-medium">Dosen FK</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Ruang Kuliah</span>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $stats['total_ruangans'] }}</div>
            <span class="text-[10px] text-slate-500 font-medium">Lab & Tutorial</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Total Jadwal</span>
            <div class="text-xl font-black text-emerald-700 font-mono">{{ $stats['total_jadwals'] }}</div>
            <span class="text-[10px] text-emerald-600 font-medium">Sesi Terplot</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Audit Trail</span>
            <div class="text-xl font-black text-amber-700 font-mono">{{ $stats['total_histories'] }}</div>
            <span class="text-[10px] text-amber-700 font-medium">Log Riwayat</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Termin Blok</span>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $stats['total_termins'] }}</div>
            <span class="text-[10px] text-slate-500 font-medium">Siklus 6 Minggu</span>
        </div>
        <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Tahun Semester</span>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $stats['total_semesters'] }}</div>
            <span class="text-[10px] text-slate-500 font-medium">Ganjil & Genap</span>
        </div>
    </div>

    <!-- Filter Tab Kategori Milestone -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 no-scrollbar touch-scroll">
        <button type="button" @click="activeCategory = 'all'"
                :class="activeCategory === 'all' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
            <i class="bi bi-grid-fill"></i>
            <span>Semua Pembaruan</span>
        </button>
        <button type="button" @click="activeCategory = 'roadmap_utama'"
                :class="activeCategory === 'roadmap_utama' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
            <i class="bi bi-star-fill text-amber-400"></i>
            <span>4 Tahap Roadmap Utama</span>
        </button>
        <button type="button" @click="activeCategory = 'kalender_matriks'"
                :class="activeCategory === 'kalender_matriks' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
            <i class="bi bi-calendar3 text-indigo-400"></i>
            <span>Kalender, Matriks & Termin</span>
        </button>
        <button type="button" @click="activeCategory = 'modul_konsep'"
                :class="activeCategory === 'modul_konsep' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
            <i class="bi bi-journal-check text-emerald-400"></i>
            <span>Katalog Modul (Pilihan B)</span>
        </button>
        <button type="button" @click="activeCategory = 'keamanan'"
                :class="activeCategory === 'keamanan' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white hover:bg-slate-50 text-slate-700 border border-slate-200'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shrink-0 flex items-center gap-1.5">
            <i class="bi bi-shield-lock-fill text-sky-400"></i>
            <span>Keamanan & Hak Akses</span>
        </button>
    </div>

    <!-- DAFTAR PENCAPAIAN ROADMAP (TIMELINE & DETAIL) -->
    <div class="space-y-4">

        <!-- KELOMPOK 1: 4 TAHAP ROADMAP UTAMA -->
        
        <!-- Milestone 1: Conflict Detection -->
        <div x-show="activeCategory === 'all' || activeCategory === 'roadmap_utama'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 border border-rose-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-rose-100 text-rose-800 border border-rose-200 uppercase tracking-wide">Tahap 1</span>
                            <h3 class="text-base font-bold text-slate-900">Real-Time Conflict Detection (Dosen & Ruangan)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="bi bi-check2"></i> Selesai
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Pencegahan tabrakan jadwal kuliah untuk Dosen Pengampu, Dosen Pendamping, dan Ruang Kuliah/Laboratorium.</p>
                    </div>
                </div>
                <span class="text-xs font-mono text-slate-400 shrink-0">Status: Aktif</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-person-fill-exclamation text-rose-500"></i> Validasi Dosen
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Mendeteksi bentrok jam overlap pada dosen utama dan dosen pendamping di semua modul berjalan.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-door-closed-fill text-amber-500"></i> Validasi Ruangan
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Memastikan laboratorium atau ruang kelas tidak digunakan oleh 2 mata kuliah berbeda pada jam yang sama.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-lightning-charge-fill text-indigo-500"></i> AJAX Live Check
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Endpoint API otomatis memeriksa bentrok secara instan saat mengetik form, memunculkan alert banner merah interaktif.</p>
                </div>
            </div>
        </div>

        <!-- Milestone 2: Excel & Print Laporan -->
        <div x-show="activeCategory === 'all' || activeCategory === 'roadmap_utama'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                        <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 uppercase tracking-wide">Tahap 2</span>
                            <h3 class="text-base font-bold text-slate-900">Laporan Resmi Beban Mengajar (Export Excel .xlsx & Cetak Dekanat)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="bi bi-check2"></i> Selesai
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Rekapitulasi beban mengajar dosen per pekan (Minggu 1 s/d 6) dengan target beban, selisih jam, dan format cetak resmi.</p>
                    </div>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a href="{{ route('admin.termins.index') }}" class="text-xs text-brand-600 hover:text-brand-800 font-semibold flex items-center gap-1">
                        <span>Lihat Menu Termin</span> <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-filetype-xlsx text-emerald-600"></i> Export File Excel (.xlsx) Asli
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Menggunakan PhpSpreadsheet menghasilkan file spreadsheet rapi lengkap dengan border, styling header warna, auto-width kolom, dan formula selisih beban mengajar.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-printer-fill text-brand-600"></i> Format Cetak Resmi Dekanat (PDF/Print)
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Tata letak A4 Landscape dengan KOP Fakultas Kedokteran, tabel pekan 1 s/d 6, serta kolom tanda tangan Wakil Dekan I Bidang Akademik dan Ketua Program Studi Sarjana Kedokteran.</p>
                </div>
            </div>
        </div>

        <!-- Milestone 3: Navigasi Dinamis & Sinkronisasi Kalender/Matriks -->
        <div x-show="activeCategory === 'all' || activeCategory === 'roadmap_utama'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 border border-indigo-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                        <i class="bi bi-calendar-range-fill"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-indigo-100 text-indigo-800 border border-indigo-200 uppercase tracking-wide">Tahap 3</span>
                            <h3 class="text-base font-bold text-slate-900">Navigasi Kalender Multi-Bulan & Sinkronisasi Termin Dinamis</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="bi bi-check2"></i> Selesai
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Perpindahan antar bulan di kalender otomatis mendeteksi termin, rentang 6 pekan perkuliahan, dan sinkron dengan tampilan matriks jadwal.</p>
                    </div>
                </div>
                <a href="{{ route('admin.jadwals.index') }}" class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold flex items-center gap-1 shrink-0">
                    <span>Buka Kalender</span> <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-arrow-left-right text-indigo-600"></i> Deteksi Termin Otomatis
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Geser kalender mundur atau maju otomatis membaca termin dan rentang 6 minggu sesuai tanggal tanpa me-reset ke bulan awal.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-grid-3x3 text-brand-600"></i> Buka Matriks Langsung
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Klik tanggal atau tombol matriks dari kalender langsung membuka tab termin, minggu, dan tanggal bulan terpilih.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-columns text-emerald-600"></i> Perapihan Kolom Gabungan
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Sesi perkuliahan gabungan (seperti A.1 & A.2) otomatis membentang rapi dengan colspan tanpa membuat kolom redundan.</p>
                </div>
            </div>
        </div>

        <!-- Milestone 4: Audit Trail & Reschedule Tracking -->
        <div x-show="activeCategory === 'all' || activeCategory === 'roadmap_utama'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 mb-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-amber-100 text-amber-800 border border-amber-200 uppercase tracking-wide">Tahap 4</span>
                            <h3 class="text-base font-bold text-slate-900">Audit Trail & Riwayat Penjadwalan Ulang (Reschedule Tracking)</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                <i class="bi bi-check2"></i> Selesai
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">Transparansi perubahan jadwal kuliah, mencatat admin pengubah, tanggal lama vs baru, dan alasan perubahan jadwal.</p>
                    </div>
                </div>
                <span class="text-xs font-mono text-slate-400 shrink-0">Database: jadwal_histories</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-diagram-3-fill text-amber-600"></i> Pencatatan Otomatis
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Menyimpan snapshot otomatis saat jadwal dibuat, dijadwal ulang, diperbarui, atau dihapus ke trash.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-chat-left-quote text-indigo-600"></i> Alasan Reschedule
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Field khusus untuk mengisi justifikasi pergeseran waktu (cth: permintaan dosen, tugas klinik, dsb).</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-timeline text-emerald-600"></i> Visual Timeline Card
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Tersedia kartu riwayat audit visual di bagian bawah form Ubah Jadwal dengan perbandingan data lama vs baru.</p>
                </div>
            </div>
        </div>

        <!-- KELOMPOK 2: KALENDER, MATRIKS & TERMIN -->
        <div x-show="activeCategory === 'all' || activeCategory === 'kalender_matriks'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex items-start gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                    <i class="bi bi-calendar3"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-sky-100 text-sky-800 border border-sky-200 uppercase tracking-wide">Pembaruan UI/UX</span>
                        <h3 class="text-base font-bold text-slate-900">Sinkronisasi Dinamis Kalender, 6 Pekan & Header Periode</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <i class="bi bi-check2"></i> Aktif
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Navigasi bulan bebas di kalender tanpa terputus konteks akademik, tersinkron langsung ke matriks dan widget atas.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-arrow-repeat text-sky-600"></i> Header Widget Reaktif
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Saat kalender digeser ke bulan mana pun (cth: Juni 2025 atau Maret 2026), pill di pojok kanan atas otomatis berganti ke T.A., Semester, dan Termin yang menaungi bulan tersebut dengan badge 'KALENDER'.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-calendar-range text-emerald-600"></i> Tab 6 Pekan Dinamis
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">6 tab minggu di atas kalender otomatis berganti rentang tanggalnya sesuai siklus termin bulan yang sedang aktif dilihat di layar.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-cursor-fill text-indigo-600"></i> Klik Kotak Tanggal Presisi
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Mengklik tanggal mana pun di kalender (misal 14 Maret 2026) langsung membuka Matriks pada Termin 2, Minggu 4, Sabtu 14 Maret 2026 secara akurat.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-layout-three-columns text-purple-600"></i> Logika Kolom Matriks Cerdas
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Menyaring kelompok gabungan seperti 'A.1 & A.2' agar tidak membuat kolom ketiga yang redundan. Jadwal gabungan otomatis merentang (colspan) mengisi kolom A.1 dan A.2 sekaligus.</p>
                </div>
            </div>
        </div>

        <!-- KELOMPOK 3: KATALOG MASTER MODUL (PILIKAN B) -->
        <div x-show="activeCategory === 'all' || activeCategory === 'modul_konsep'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex items-start gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 border border-emerald-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                    <i class="bi bi-journal-bookmark-fill"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-200 uppercase tracking-wide">Konsep Baru</span>
                        <h3 class="text-base font-bold text-slate-900">Katalog Master Modul Independen (Pilihan B)</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <i class="bi bi-check2"></i> Aktif
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Data modul kurikulum kedokteran disimpan secara utuh tanpa terikat ganjil/genap, dan dapat diplotkan fleksibel ke semester mana pun.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-collection text-emerald-600"></i> Katalog Master Terpusat
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Menu khusus 'Katalog Modul' untuk mengelola daftar modul acuan kurikulum S1 Kedokteran secara permanen.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-plus-square text-brand-600"></i> Buka Modul di Semester
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Pilih modul dari katalog master dengan 1 klik untuk langsung dibuka dan dijalankan pada semester ganjil atau genap terpilih.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-copy text-indigo-600"></i> Salin Antar Tahun Ajaran
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Fitur duplikasi batch seluruh modul dan mata kuliah dari satu tahun ajaran ke tahun ajaran berikutnya dalam hitungan detik.</p>
                </div>
            </div>
        </div>

        <!-- KELOMPOK 4: KEAMANAN & AKSES -->
        <div x-show="activeCategory === 'all' || activeCategory === 'keamanan'" 
             class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 transition-all hover:border-slate-300">
            <div class="flex items-start gap-3.5 mb-4">
                <div class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-800 border border-slate-200 flex items-center justify-center text-xl shrink-0 shadow-2xs">
                    <i class="bi bi-shield-shaded"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-extrabold bg-slate-200 text-slate-800 border border-slate-300 uppercase tracking-wide">Infrastruktur</span>
                        <h3 class="text-base font-bold text-slate-900">Keamanan Akses Berbasis Peran & Isolasi Sesi Admin</h3>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                            <i class="bi bi-check2"></i> Aman
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">Spatie Permission RBAC, isolasi sesi admin saat melihat arsip lama tanpa merusak data publik, dan soft-delete perlindungan data.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-people-fill text-brand-600"></i> Spatie RBAC & Roles
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Pembatasan hak akses berbasis izin (permissions) untuk Super Admin, Staf Akademik, dan Dosen.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-shield-check text-emerald-600"></i> Isolasi Filter Sesi Admin
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Admin dapat berpindah tahun ajaran arsip lama secara terisolasi tanpa memengaruhi kalender mahasiswa atau pengguna lain.</p>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl border border-slate-100 space-y-1">
                    <span class="font-bold text-slate-800 flex items-center gap-1.5">
                        <i class="bi bi-trash3-fill text-rose-600"></i> Soft Delete & Trash Recovery
                    </span>
                    <p class="text-[11px] text-slate-600 leading-relaxed">Semua jadwal perkuliahan menggunakan soft-delete dengan menu Kotak Sampah untuk pemulihan instan jika terjadi salah hapus.</p>
                </div>
            </div>
        </div>

    </div>

    <!-- LOG AKTIVITAS AUDIT TERKINI (LIVE STREAM) -->
    @if(isset($recentHistories) && count($recentHistories) > 0)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <i class="bi bi-activity text-brand-600 text-base"></i>
                    <h3 class="text-sm font-bold text-slate-900">Aktivitas & Log Audit Perubahan Terakhir</h3>
                </div>
                <span class="text-xs text-slate-400 font-mono">{{ count($recentHistories) }} entri terbaru</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($recentHistories as $h)
                    @php
                        $badgeColor = match($h->aksi) {
                            'dibuat' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                            'dijadwal_ulang' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'dihapus' => 'bg-rose-100 text-rose-800 border-rose-200',
                            default => 'bg-blue-100 text-blue-800 border-blue-200',
                        };
                    @endphp
                    <div class="p-3 bg-slate-50/70 hover:bg-slate-50 rounded-xl border border-slate-200/70 flex items-start justify-between gap-3 text-xs transition">
                        <div class="space-y-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badgeColor }}">
                                    {{ str_replace('_', ' ', $h->aksi) }}
                                </span>
                                <span class="font-bold text-slate-900 truncate">
                                    {{ $h->jadwal ? $h->jadwal->nama_kuliah : 'Jadwal Kuliah #' . $h->jadwal_id }}
                                </span>
                            </div>
                            @if($h->keterangan)
                                <p class="text-[11px] text-slate-600 italic line-clamp-1">&ldquo;{{ $h->keterangan }}&rdquo;</p>
                            @endif
                            <div class="flex items-center gap-2 text-[10px] text-slate-400">
                                <span><i class="bi bi-person"></i> {{ $h->user_name }}</span>
                                <span>&bull;</span>
                                <span>{{ $h->created_at->diffForHumans() }}</span>
                            </div>
                        </div>
                        @if($h->jadwal && !$h->jadwal->trashed())
                            <a href="{{ route('admin.jadwals.edit', $h->jadwal_id) }}" 
                               class="px-2 py-1 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-[10px] font-semibold text-slate-600 shrink-0 shadow-2xs">
                                Rincian
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
@endsection

