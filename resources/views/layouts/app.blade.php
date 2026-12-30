<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Dashboard' }} - SINAPS</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/sinaps-logo-fav.jpeg') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/sinaps-logo-fav.jpeg') }}">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
        /* Utility smooth touch scrolling & no-scrollbar */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        .touch-scroll { -webkit-overflow-scrolling: touch; }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-slate-50" 
      x-data="{ 
          sidebarOpen: false, 
          sidebarCollapsed: localStorage.getItem('termin_sidebar_collapsed') === 'true',
          toggleSidebar() {
              if (window.innerWidth < 768) {
                  this.sidebarOpen = !this.sidebarOpen;
              } else {
                  this.sidebarCollapsed = !this.sidebarCollapsed;
                  localStorage.setItem('termin_sidebar_collapsed', this.sidebarCollapsed);
              }
          }
      }">
    <div class="min-h-full flex flex-col md:flex-row">
        <!-- Backdrop Sidebar Mobile -->
        <div x-cloak x-show="sidebarOpen" 
             x-transition:enter="transition-opacity ease-linear duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-linear duration-300"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="sidebarOpen = false" 
             class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm md:hidden"></div>

        <!-- Sidebar Menu Navigasi (Bisa Disembunyikan / Toggleable) -->
        <aside :class="{
                   'translate-x-0': sidebarOpen,
                   '-translate-x-full': !sidebarOpen,
                   'md:translate-x-0 md:w-64': !sidebarCollapsed,
                   'md:-translate-x-full md:w-0 md:border-r-0 md:overflow-hidden md:p-0': sidebarCollapsed
               }" 
               class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/80 flex flex-col transition-all duration-300 ease-in-out md:sticky md:top-0 md:h-screen md:shrink-0 md:z-40">
            
            <div class="w-64 flex flex-col h-full shrink-0">
                <!-- Logo & Nama Aplikasi -->
                <div class="h-16 px-5 flex items-center justify-between border-b border-slate-100 shrink-0">
                    <a href="{{ route('dashboard') }}" class="flex flex-col leading-tight min-w-0">
                        <img src="{{ asset('images/sinaps-logo.jpeg') }}" alt="SINAPS" class="h-8 w-auto object-contain object-left mix-blend-multiply">
                        <span class="text-[9px] uppercase font-semibold text-teal-700 tracking-wider mt-0.5">Panel Admin</span>
                    </a>
                    <!-- Tombol Tutup Mobile & Sembunyikan Desktop -->
                    <button type="button" @click="toggleSidebar()" 
                            class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-lg transition"
                            title="Sembunyikan Sidebar">
                        <i class="bi bi-x-lg text-base md:hidden"></i>
                        <i class="bi bi-chevron-left text-sm hidden md:inline"></i>
                    </button>
                </div>

            <!-- Tautan Menu Navigasi -->
            <div class="flex-1 px-4 py-5 space-y-6 overflow-y-auto">
                <!-- Bagian 1: Utama -->
                <div>
                    <p class="px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Menu Utama</p>
                    <nav class="space-y-1">
                        <a href="{{ route('dashboard') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('dashboard') || request()->routeIs('admin.jadwals.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-calendar3 text-lg {{ request()->routeIs('dashboard') || request()->routeIs('admin.jadwals.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Dashboard</span>
                        </a>

                        <a href="{{ route('admin.roadmap.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.roadmap.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-rocket-takeoff text-lg {{ request()->routeIs('admin.roadmap.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Roadmap Sistem</span>
                            <span class="px-1.5 py-0.2 text-[10px] font-bold rounded-md bg-emerald-100 text-emerald-800 border border-emerald-200">Baru</span>
                        </a>

                        <a href="{{ route('admin.guide.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.guide.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-book-half text-lg {{ request()->routeIs('admin.guide.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Petunjuk Penggunaan</span>
                        </a>
                    </nav>
                </div>

                <!-- Bagian 2: Jadwal Termin & Perkuliahan S1 Kedokteran -->
                <div>
                    <p class="px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Pengaturan</p>
                    <nav class="space-y-1">
                        <!-- Jadwal Termin Akademik -->
                        <a href="{{ route('admin.termins.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.termins.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-calendar-range text-lg {{ request()->routeIs('admin.termins.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Data Termin</span>
                        </a>

                        <!-- Master Tahun Semester (2026.1, 2026.2, dll) -->
                        <a href="{{ route('admin.semesters.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.semesters.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-mortarboard text-lg {{ request()->routeIs('admin.semesters.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Tahun Semester</span>
                        </a>

                        <!-- Katalog Master Modul (Independen, Pilihan B) -->
                        @can('lihat-modul')
                        <a href="{{ route('admin.master-moduls.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.master-moduls.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-journal-bookmark text-lg {{ request()->routeIs('admin.master-moduls.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Katalog Modul</span>
                        </a>

                        <!-- Plotting Modul Semester Berjalan -->
                        <a href="{{ route('admin.moduls.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.moduls.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-journals text-lg {{ request()->routeIs('admin.moduls.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Modul Semester</span>
                        </a>
                        @endcan

                        <!-- Data Dosen -->
                        @can('lihat-dosen')
                        <a href="{{ route('admin.dosens.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.dosens.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-person-lines-fill text-lg {{ request()->routeIs('admin.dosens.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Data Dosen</span>
                        </a>
                        @endcan

                        <!-- Data Ruangan -->
                        <a href="{{ route('admin.ruangans.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.ruangans.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-door-open text-lg {{ request()->routeIs('admin.ruangans.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Data Ruangan</span>
                        </a>

                        <!-- Tipe Kegiatan -->
                        <a href="{{ route('admin.tipe-kegiatans.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.tipe-kegiatans.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-tags text-lg {{ request()->routeIs('admin.tipe-kegiatans.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Tipe Kegiatan</span>
                        </a>
                    </nav>
                </div>

                <!-- Bagian 3: Manajemen Akses Spatie -->
                @canany(['lihat-pengguna', 'lihat-peran', 'lihat-izin'])
                <div>
                    <p class="px-3 text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-2">Kontrol Hak Akses</p>
                    <nav class="space-y-1">
                        <!-- Pengguna -->
                        @can('lihat-pengguna')
                        <a href="{{ route('admin.users.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-people-fill text-lg {{ request()->routeIs('admin.users.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Data Pengguna</span>
                        </a>
                        @endcan

                        <!-- Peran (Roles) -->
                        @can('lihat-peran')
                        <a href="{{ route('admin.roles.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.roles.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-person-badge-fill text-lg {{ request()->routeIs('admin.roles.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Kelola Peran (Roles)</span>
                        </a>
                        @endcan

                        <!-- Izin Akses (Permissions) -->
                        @can('lihat-izin')
                        <a href="{{ route('admin.permissions.index') }}" 
                           class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('admin.permissions.*') ? 'bg-brand-50 text-brand-700 font-semibold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                            <i class="bi bi-key-fill text-lg {{ request()->routeIs('admin.permissions.*') ? 'text-brand-600' : 'text-slate-400' }}"></i>
                            <span class="flex-1">Izin Akses (Permissions)</span>
                        </a>
                        @endcan
                    </nav>
                </div>
                @endcanany
            </div>

            <!-- Info Profil Pengguna di Bawah Sidebar -->
            <div class="p-4 border-t border-slate-100 bg-slate-50/60 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-brand-100 text-brand-700 font-semibold flex items-center justify-center text-sm shadow-xs border border-brand-200">
                        {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 2)) }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold text-slate-800 truncate">{{ Auth::user()->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ Auth::user()->roles->pluck('name')->first() ?? 'Tanpa Peran' }}</p>
                    </div>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" title="Keluar / Logout" class="p-1.5 text-slate-400 hover:text-rose-600 rounded-lg hover:bg-white transition">
                            <i class="bi bi-box-arrow-right text-lg"></i>
                        </button>
                    </form>
                </div>
            </div>
            </div>
        </aside>

        <!-- Area Konten Utama -->
        <div class="flex-1 flex flex-col min-w-0 transition-all duration-300">
            <!-- Header Navigasi Atas -->
            <header class="h-16 bg-white border-b border-slate-200/80 px-4 md:px-6 flex items-center justify-between sticky top-0 z-30 shadow-xs">
                <div class="flex items-center gap-2.5">
                    <!-- Tombol Toggle Sidebar (Mobile & Desktop) -->
                    <button type="button" @click="toggleSidebar()" 
                            class="p-2 text-slate-500 hover:text-brand-600 hover:bg-slate-100 rounded-xl transition flex items-center justify-center shrink-0"
                            :title="sidebarCollapsed ? 'Tampilkan Sidebar' : 'Sembunyikan Sidebar'">
                        <i class="bi text-xl" :class="sidebarCollapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset'"></i>
                    </button>

                    <div class="text-sm font-medium text-slate-500 hidden sm:block">
                        @yield('breadcrumbs')
                    </div>
                </div>

                <!-- Bagian Kanan Header -->
                <div class="flex items-center gap-2.5">
                    <!-- Widget Pengalih Semester & Termin Aktif (Filter Sesi Admin) -->
                    <div class="relative" 
                         x-data="{ 
                            openSwitcher: false,
                            ta: '{{ $activeTahunAjaran ?? '2026/2027' }}',
                            ts: '{{ $activeTahunSemester ?? '2026.1' }}',
                            sem: '{{ $activeSemester ?? 'Ganjil' }}',
                            termin: '{{ $activeTermin ? $activeTermin->nama : 'Termin' }}',
                            isViewed: false
                         }"
                         @calendar-period-changed.window="
                            ta = $event.detail.tahun_ajaran;
                            ts = $event.detail.tahun_semester || ts;
                            sem = $event.detail.tipe_semester;
                            termin = $event.detail.termin_nama;
                            isViewed = $event.detail.is_different;
                         "
                         @click.away="openSwitcher = false">
                        <button @click="openSwitcher = !openSwitcher" 
                                class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-1.5 rounded-xl text-xs font-semibold border transition shadow-xs max-w-[210px] sm:max-w-none"
                                :class="isViewed ? 'bg-sky-50 text-sky-900 border-sky-300 hover:bg-sky-100 ring-2 ring-sky-300' : '{{ ($isSessionFiltered ?? false) ? 'bg-amber-50/90 text-amber-900 border-amber-300 hover:bg-amber-100' : (($activeSemester ?? 'Ganjil') === 'Ganjil' ? 'bg-indigo-50/80 text-indigo-700 border-indigo-200 hover:bg-indigo-100' : 'bg-emerald-50/80 text-emerald-700 border-emerald-200 hover:bg-emerald-100') }}'"
                                title="Klik untuk memfilter Tahun Ajaran, Semester & Termin sesi ini (Halaman publik & admin lain tidak terpengaruh)">
                            <span class="w-2 h-2 rounded-full shrink-0 animate-pulse"
                                  :class="isViewed ? 'bg-sky-500' : '{{ ($isSessionFiltered ?? false) ? 'bg-amber-500' : (($activeSemester ?? 'Ganjil') === 'Ganjil' ? 'bg-indigo-600' : 'bg-emerald-600') }}'"></span>
                            <span class="hidden sm:inline font-bold text-slate-800" x-text="'T.A. ' + ta">T.A. {{ $activeTahunAjaran ?? '2026/2027' }}</span>
                            <span class="hidden sm:inline text-slate-300 font-normal">|</span>
                            <span class="font-mono font-extrabold text-brand-700 bg-white px-1.5 py-0.5 rounded border border-slate-200/80 shadow-2xs shrink-0" x-text="ts">{{ $activeTahunSemester ?? '2026.1' }}</span>
                            <span class="hidden md:inline" x-text="sem === 'Semua' ? 'Semua Sem.' : ('Sem. ' + sem)">Sem. {{ $activeSemester ?? 'Ganjil' }}</span>
                            <span class="hidden md:inline text-slate-300 font-normal">|</span>
                            <span class="font-bold text-slate-800 truncate" x-text="termin">{{ $activeTermin ? $activeTermin->nama : 'Termin' }}</span>
                            
                            <template x-if="isViewed">
                                <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded bg-sky-200 text-sky-900 shadow-xs shrink-0" title="Menampilkan periode yang sedang Anda lihat di kalender">Kalender</span>
                            </template>
                            <template x-if="!isViewed">
                                <span class="shrink-0">
                                    @if($isSessionFiltered ?? false)
                                        <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded bg-amber-200/90 border border-amber-300 text-amber-900 shadow-xs" title="Filter sesi aktif khusus akun ini">Filter</span>
                                    @else
                                        <span class="text-[10px] uppercase font-bold px-1.5 py-0.2 rounded bg-white/90 border border-slate-200/80 text-emerald-700 shadow-xs" title="Mengikuti periode resmi sistem">Aktif</span>
                                    @endif
                                </span>
                            </template>
                            <i class="bi bi-chevron-down text-[10px] ml-0.5 shrink-0"></i>
                        </button>

                        <!-- Dropdown Pilihan Semester & Termin -->
                        <div x-cloak x-show="openSwitcher" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-[calc(100vw-2rem)] sm:w-96 max-w-sm max-h-[85vh] flex flex-col bg-white rounded-2xl shadow-2xl border border-slate-200/90 py-2.5 z-50">
                            
                            <!-- Header Info -->
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                                <div>
                                    <h4 class="text-xs font-bold text-slate-800">Filter Tampilan (Sesi Ini)</h4>
                                    <p class="text-[10px] text-slate-400">Hanya untuk sesi Anda, halaman publik & admin lain tidak terpengaruh</p>
                                </div>
                                @if($isSessionFiltered ?? false)
                                    <form action="{{ route('admin.context.reset') }}" method="POST">
                                        @csrf
                                        <button type="submit" 
                                                title="Reset filter ke periode resmi akademik"
                                                class="text-[10px] font-bold text-rose-600 hover:text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 px-2 py-0.5 rounded-lg transition">
                                            Reset Filter
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if($isSessionFiltered ?? false)
                                <div class="mx-3 mt-2 px-3 py-1.5 bg-amber-50 border border-amber-200 rounded-xl text-[10px] text-amber-800 flex items-center justify-between gap-1">
                                    <div class="flex items-center gap-1.5">
                                        <i class="bi bi-funnel-fill text-amber-600"></i>
                                        <span>Filter aktif hanya untuk sesi Anda saat ini</span>
                                    </div>
                                    <span class="text-[9px] text-amber-700 font-semibold">Publik: T.A. {{ $officialTahunAjaran }} (Sem. {{ $officialSemester }})</span>
                                </div>
                            @endif

                            <!-- Daftar Tahun Ajaran & Semester Berjalan -->
                            <div class="px-4 py-2.5 overflow-y-auto max-h-60 space-y-2.5">
                                @php
                                    $groupedSemesters = ($allSemesters ?? collect())->groupBy('tahun_ajaran');
                                @endphp

                                @forelse($groupedSemesters as $ta => $semestersGroup)
                                    @php
                                        $isGroupActive = $semestersGroup->contains('kode', $activeTahunSemester);
                                    @endphp
                                    <div class="rounded-xl border {{ $isGroupActive ? 'border-brand-200 bg-brand-50/20' : 'border-slate-200/80 bg-slate-50/50' }} p-2.5 transition">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center gap-1.5">
                                                <i class="bi bi-calendar3 text-xs {{ $isGroupActive ? 'text-brand-600' : 'text-slate-400' }}"></i>
                                                <span class="text-xs font-bold {{ $isGroupActive ? 'text-brand-900' : 'text-slate-700' }}">
                                                    T.A. {{ $ta ?: 'Umum' }}
                                                </span>
                                            </div>
                                            @if($isGroupActive)
                                                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full {{ ($isSessionFiltered ?? false) ? 'bg-amber-100 text-amber-800 border border-amber-300' : 'bg-emerald-100 text-emerald-800 border border-emerald-300' }}">
                                                    {{ ($isSessionFiltered ?? false) ? 'Filter Dipilih' : 'Resmi Aktif' }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="grid grid-cols-2 gap-2">
                                            @foreach($semestersGroup as $sem)
                                                @php
                                                    $isThisActive = ($sem->kode === $activeTahunSemester);
                                                @endphp
                                                @if($isThisActive)
                                                    <div class="px-2.5 py-2 rounded-xl text-xs font-bold border {{ ($isSessionFiltered ?? false) ? 'bg-amber-500 text-white border-amber-500' : 'bg-emerald-600 text-white border-emerald-600' }} shadow-xs flex items-center justify-between">
                                                        <div class="flex flex-col text-left">
                                                            <span class="text-[10px] font-mono opacity-90">{{ $sem->kode }}</span>
                                                            <span class="text-xs font-extrabold leading-tight">Sem. {{ $sem->tipe }}</span>
                                                        </div>
                                                        <i class="bi bi-check-circle-fill text-sm {{ ($isSessionFiltered ?? false) ? 'text-amber-200' : 'text-emerald-200' }}"></i>
                                                    </div>
                                                @else
                                                    <form action="{{ route('admin.context.switch') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="tahun_semester" value="{{ $sem->kode }}">
                                                        <button type="submit" 
                                                                title="Filter tampilan sesi ke {{ $sem->nama }} ({{ $sem->kode }})"
                                                                class="w-full px-2.5 py-2 rounded-xl text-xs font-bold border transition text-left flex items-center justify-between bg-white text-slate-700 hover:bg-brand-50 hover:text-brand-700 hover:border-brand-300 border-slate-200 shadow-2xs">
                                                            <div class="flex flex-col text-left">
                                                                <span class="text-[10px] font-mono text-slate-400">{{ $sem->kode }}</span>
                                                                <span class="text-xs leading-tight">Sem. {{ $sem->tipe }}</span>
                                                            </div>
                                                            <i class="bi bi-funnel text-xs text-slate-300 group-hover:text-brand-500"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-center py-4 text-xs text-slate-500">
                                        Belum ada data semester tersedia.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 hidden sm:inline-flex">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Akses Aktif
                    </span>

                    <!-- Dropdown Profil -->
                    <div class="relative" x-data="{ open: false }" @click.away="open = false">
                        <button @click="open = !open" class="flex items-center gap-2 p-1.5 rounded-xl hover:bg-slate-100 transition">
                            <div class="w-8 h-8 rounded-full bg-brand-600 text-white font-medium flex items-center justify-center text-xs shadow-xs">
                                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                            </div>
                            <span class="text-xs font-medium text-slate-700 hidden md:block">{{ Auth::user()->name }}</span>
                            <i class="bi bi-chevron-down text-slate-400 text-xs hidden md:block"></i>
                        </button>

                        <div x-cloak x-show="open" 
                             x-transition:enter="transition ease-out duration-100"
                             x-transition:enter-start="transform opacity-0 scale-95"
                             x-transition:enter-end="transform opacity-100 scale-100"
                             x-transition:leave="transition ease-in duration-75"
                             x-transition:leave-start="transform opacity-100 scale-100"
                             x-transition:leave-end="transform opacity-0 scale-95"
                             class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-200/80 py-1.5 z-50">
                            <div class="px-4 py-2 border-b border-slate-100 text-xs">
                                <p class="font-semibold text-slate-800">{{ Auth::user()->name }}</p>
                                <p class="text-slate-500 truncate">{{ Auth::user()->email }}</p>
                            </div>
                            <a href="{{ route('home') }}" target="_blank" class="w-full text-left px-4 py-2 text-xs text-slate-700 hover:bg-slate-50 flex items-center gap-2 transition border-b border-slate-100">
                                <i class="bi bi-box-arrow-up-right text-brand-600"></i>
                                <span>Lihat Portal Publik</span>
                            </a>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 flex items-center gap-2 transition">
                                    <i class="bi bi-box-arrow-right"></i>
                                    <span>Keluar (Logout)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Isi Halaman (Container Fluid: Lebar Penuh) -->
            <main class="flex-1 p-3.5 sm:p-5 md:p-6 lg:p-8 w-full max-w-full overflow-x-hidden">
                <!-- Notifikasi Berhasil -->
                @if (session('success'))
                    <div x-data="{ show: true }" x-show="show" class="mb-6 flex items-center justify-between p-4 text-sm text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl shadow-xs">
                        <div class="flex items-center gap-3">
                            <i class="bi bi-check-circle-fill text-emerald-600 text-lg"></i>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button @click="show = false" class="text-emerald-500 hover:text-emerald-700">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                @endif

                <!-- Notifikasi Peringatan / Gagal -->
                @if (session('error'))
                    <div x-data="{ show: true }" x-show="show" class="mb-6 flex items-center justify-between p-4 text-sm text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-xs">
                        <div class="flex items-center gap-3">
                            <i class="bi bi-slash-circle-fill text-rose-600 text-lg"></i>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button @click="show = false" class="text-rose-500 hover:text-rose-700">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                @endif

                <!-- Notifikasi Kesalahan Validasi -->
                @if ($errors->any())
                    <div x-data="{ show: true }" x-show="show" class="mb-6 p-4 text-sm text-rose-800 bg-rose-50 border border-rose-200 rounded-xl shadow-xs">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2 font-semibold">
                                <i class="bi bi-exclamation-triangle-fill text-rose-600"></i>
                                <span>Mohon periksa kembali isian formulir:</span>
                            </div>
                            <button @click="show = false" class="text-rose-500 hover:text-rose-700">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <ul class="list-disc list-inside text-xs text-rose-700 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
    @stack('scripts')

    <!-- SweetAlert2 Notifikasi Global & Konfirmasi Aksi -->
    <script>
        // Global SweetAlert Toast mixin
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        });

        // Helper fungsi global konfirmasi & alert SweetAlert2
        window.swalConfirm = function(title, text, confirmCallback, options = {}) {
            const config = {
                title: title || 'Konfirmasi',
                icon: options.icon || 'warning',
                showCancelButton: true,
                confirmButtonColor: options.confirmColor || '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: options.confirmText || 'Ya, Lanjutkan!',
                cancelButtonText: options.cancelText || 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl font-sans shadow-xl',
                    confirmButton: 'rounded-xl px-4 py-2.5 text-sm font-semibold',
                    cancelButton: 'rounded-xl px-4 py-2.5 text-sm font-semibold'
                }
            };
            if (options.html) {
                config.html = options.html;
            } else {
                config.text = text || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            }
            Swal.fire(config).then((result) => {
                if (result.isConfirmed) {
                    confirmCallback();
                }
            });
        };

        window.swalAlert = function(title, text, icon = 'info') {
            Swal.fire({
                title: title,
                text: text,
                icon: icon,
                confirmButtonColor: '#4f46e5',
                confirmButtonText: 'OK',
                customClass: {
                    popup: 'rounded-2xl font-sans shadow-xl',
                    confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold'
                }
            });
        };

        // Trigger Notifikasi Flash saat Halaman Dimuat
        document.addEventListener('DOMContentLoaded', function () {
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: @json(session('success')),
                    timer: 3000,
                    timerProgressBar: true,
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'OK',
                    customClass: {
                        popup: 'rounded-2xl font-sans shadow-xl',
                        confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold'
                    }
                });
            @endif

            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Peringatan / Gagal',
                    text: @json(session('error')),
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'Tutup',
                    customClass: {
                        popup: 'rounded-2xl font-sans shadow-xl',
                        confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold'
                    }
                });
            @endif

            @if ($errors->any())
                let errorHtml = '<div class="text-left mt-2"><p class="text-xs font-semibold text-slate-700 mb-2">Mohon periksa data formulir berikut:</p><ul class="list-disc list-inside text-xs text-rose-600 space-y-1">';
                @foreach ($errors->all() as $error)
                    errorHtml += '<li>' + @json($error) + '</li>';
                @endforeach
                errorHtml += '</ul></div>';

                Swal.fire({
                    icon: 'warning',
                    title: 'Periksa Isian Formulir',
                    html: errorHtml,
                    confirmButtonColor: '#4f46e5',
                    confirmButtonText: 'Perbaiki',
                    customClass: {
                        popup: 'rounded-2xl font-sans shadow-xl',
                        confirmButton: 'rounded-xl px-5 py-2.5 text-sm font-semibold'
                    }
                });
            @endif
        });

        // Global Form Submission Interceptor untuk konfirmasi hapus / submit
        document.addEventListener('submit', function (e) {
            const form = e.target;
            const isDelete = form.querySelector('input[name="_method"][value="DELETE"]') !== null;
            const hasDataConfirm = form.hasAttribute('data-confirm');

            if ((isDelete || hasDataConfirm) && !form.dataset.swalConfirmed) {
                e.preventDefault();
                e.stopImmediatePropagation();

                const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini tidak dapat dibatalkan.';
                const htmlMessage = form.getAttribute('data-confirm-html');
                const title = form.getAttribute('data-confirm-title') || 'Konfirmasi Hapus';
                const confirmText = form.getAttribute('data-confirm-btn') || 'Ya, Lanjutkan!';
                const confirmIcon = form.getAttribute('data-confirm-icon') || 'warning';

                const swalConfig = {
                    title: title,
                    icon: confirmIcon,
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl font-sans shadow-xl',
                        confirmButton: 'rounded-xl px-4 py-2.5 text-sm font-semibold',
                        cancelButton: 'rounded-xl px-4 py-2.5 text-sm font-semibold'
                    }
                };
                if (htmlMessage) {
                    swalConfig.html = htmlMessage;
                } else {
                    swalConfig.text = message;
                }

                Swal.fire(swalConfig).then((result) => {
                    if (result.isConfirmed) {
                        form.dataset.swalConfirmed = 'true';
                        form.submit();
                    }
                });
                return false;
            }
        }, true);
    </script>
</body>
</html>
