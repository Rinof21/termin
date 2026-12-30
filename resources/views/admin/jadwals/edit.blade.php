@extends('layouts.app', ['title' => 'Ubah Jadwal Kuliah'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <a href="{{ route('admin.jadwals.index') }}" class="text-slate-400 hover:text-slate-600">Jadwal Kuliah</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Ubah</span>
@endsection

@section('content')
<div class="w-full space-y-6">
    <!-- Header Formulir -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ubah Jadwal Kuliah</h1>
            <p class="text-sm text-slate-500 mt-0.5">Perbarui waktu, ruangan, dosen, atau materi perkuliahan</p>
        </div>
        <a href="{{ $returnTo ?? route('admin.jadwals.index') }}" 
           class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 border border-slate-200 rounded-xl hover:bg-white bg-slate-50 transition">
            <i class="bi bi-arrow-left"></i>
            <span>{{ !empty($returnTo) ? 'Kembali' : 'Kembali ke Kalender' }}</span>
        </a>
    </div>

    <!-- Kartu Formulir -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 md:p-8">
        <form action="{{ route('admin.jadwals.update', $jadwal->id) }}" method="POST" class="space-y-6"
              x-data="jadwalFormApp(@js($modulMataKuliahMap ?? []), @js($modulPjMap ?? []), '{{ old('modul_id', $jadwal->modul_id) }}', '{{ old('nama_kuliah', $jadwal->nama_kuliah) }}', {{ $jadwal->id }})"
              @dosen-changed.window="checkConflict()"
              @sesi-changed.window="checkConflict()">
            @csrf
            @method('PUT')
            <input type="hidden" name="return_to" value="{{ old('return_to', $returnTo ?? '') }}">

            <!-- Modul & Tipe Kegiatan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="modul_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Modul Pembelajaran <span class="text-rose-500">*</span>
                    </label>
                    <select name="modul_id" id="modul_id" required
                            x-model="selectedModulId"
                            @change="onModulChange()"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('modul_id') border-rose-300 @enderror">
                        @foreach($moduls as $modul)
                            <option value="{{ $modul->id }}" {{ old('modul_id', $jadwal->modul_id) == $modul->id ? 'selected' : '' }}>
                                {{ $modul->kode }} - {{ $modul->nama }} ({{ $modul->termin }})
                            </option>
                        @endforeach
                    </select>
                    @error('modul_id')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="tipe_kegiatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Tipe / Bentuk Kegiatan <span class="text-rose-500">*</span>
                        </label>
                        <a href="{{ route('admin.tipe-kegiatans.index') }}" target="_blank"
                           class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-600 hover:text-brand-800 transition"
                           title="Kelola daftar Tipe / Bentuk Kegiatan (buka tab baru)">
                            <i class="bi bi-gear text-[10px]"></i>
                            <span>Kelola</span>
                        </a>
                    </div>
                    <select name="tipe_kegiatan" id="tipe_kegiatan" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('tipe_kegiatan') border-rose-300 @enderror">
                        @foreach($tipeKegiatan as $tipe)
                            <option value="{{ $tipe }}" {{ old('tipe_kegiatan', $jadwal->tipe_kegiatan) == $tipe ? 'selected' : '' }}>
                                {{ $tipe }}
                            </option>
                        @endforeach
                    </select>
                    @error('tipe_kegiatan')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Nama Kuliah / Topik Pembelajaran -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="nama_kuliah" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Nama Kuliah / Topik Materi <span class="text-rose-500">*</span>
                    </label>
                    <span class="text-[11px] text-slate-400">Bisa pilih dari data modul atau ketik topik baru</span>
                </div>

                <!-- Dropdown Pilih Dari Mata Kuliah Modul (Jika Ada) -->
                <div x-show="availableMataKuliahs.length > 0" x-cloak 
                     class="p-2.5 rounded-xl bg-brand-50/70 border border-brand-200/80 transition">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="text-[10px] font-bold text-brand-800 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="bi bi-collection-fill text-brand-600"></i>
                            Pilih Dari Data Mata Kuliah Modul Ini (<span x-text="availableMataKuliahs.length"></span> materi):
                        </span>
                        <span class="text-[10px] text-brand-600 italic">Otomatis mengisi form jika dipilih</span>
                    </div>
                    <select x-model="selectedMataKuliahId" @change="onSelectMataKuliah($event.target.value)"
                            class="w-full px-3.5 py-2 bg-white border border-brand-300 rounded-lg text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                        <option value="">-- Pilih Mata Kuliah yang Sudah Ada di Modul --</option>
                        <template x-for="mk in availableMataKuliahs" :key="mk.id">
                            <option :value="mk.id" x-text="mk.nama + ' (' + mk.tipe_kegiatan + ')'"></option>
                        </template>
                    </select>
                </div>

                <!-- Input Ketik Nama Kuliah / Topik Baru -->
                <div>
                    <input type="text" name="nama_kuliah" id="nama_kuliah" required 
                           x-model="namaKuliah"
                           placeholder="Contoh: Praktikum Histologi-Patobiologi, Tanaman Obat Kalbar, TBL 1"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('nama_kuliah') border-rose-300 @enderror">
                    @error('nama_kuliah')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Baris: PJ Modul & Dosen Pengampu -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- PJ Modul (Penanggung Jawab Modul - Bisa Lebih Dari 1 Orang & Belum Tentu Mengajar) -->
                @php
                    $initialPjModulVal = old('pj_modul', $jadwal->pj_modul ?: ($jadwal->modul ? $jadwal->modul->pj_modul : ''));
                @endphp
                <div x-data="pjModulPickerJadwal(@js($dosens->map(fn($d) => ['id' => $d->id, 'kode' => $d->kode, 'nama' => $d->nama])), @js($initialPjModulVal))"
                     @set-pj-modul.window="setFromCodes($event.detail)"
                     class="relative">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            PJ Modul
                        </label>
                        <span class="text-[10px] font-semibold text-slate-500 bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                            <i class="bi bi-lock-fill text-[9px] text-slate-400"></i>
                            Otomatis dari Modul
                        </span>
                    </div>

                    <!-- Hidden Input untuk Dikirimkan Form -->
                    <input type="hidden" name="pj_modul" id="pj_modul" :value="selected.join(', ')">

                    <!-- Tampilan Read-Only PJ Modul (Tidak dapat diubah atau ditambah di halaman ini) -->
                    <div class="w-full min-h-[44px] px-3.5 py-2 bg-slate-100/70 border border-slate-200 rounded-xl text-sm flex items-center justify-between">
                        <div x-show="selected.length > 0" class="flex flex-wrap items-center gap-1.5">
                            <template x-for="code in selected" :key="code">
                                <span class="inline-flex items-center gap-1.5 pl-2.5 pr-3 py-1 rounded-lg text-xs font-semibold bg-white text-indigo-900 border border-indigo-200/90 shadow-2xs">
                                    <span class="font-bold text-indigo-700 font-mono text-[11px]" x-text="'[' + code + ']'"></span>
                                    <span class="truncate max-w-[200px]" x-text="getDosenName(code)"></span>
                                </span>
                            </template>
                        </div>
                        <div x-show="selected.length === 0" class="text-xs text-slate-400 italic flex items-center gap-1.5">
                            <i class="bi bi-info-circle text-slate-400"></i>
                            <span>Otomatis terisi dari penanggung jawab modul saat modul dipilih.</span>
                        </div>
                        <i class="bi bi-lock text-slate-400 text-xs shrink-0 ml-2" title="PJ Modul diatur pada data modul (Read-only)"></i>
                    </div>

                    <span class="text-[11px] text-slate-400 mt-1 block">
                        PJ Modul mengoordinasikan modul dan diatur pada Master Modul.
                    </span>
                </div>

                <!-- Dosen Pengampu / Mengajar (Bisa Dicari dengan Cara Diketik) -->
                @php
                    $initialTeachingCodes = [];
                    if ($jadwal->dosen && $jadwal->dosen->kode) {
                        $initialTeachingCodes[] = $jadwal->dosen->kode;
                    }
                    if ($jadwal->dosen_pendamping) {
                        foreach (explode(',', $jadwal->dosen_pendamping) as $c) {
                            $cClean = trim($c);
                            if ($cClean && !in_array($cClean, $initialTeachingCodes)) {
                                $initialTeachingCodes[] = $cClean;
                            }
                        }
                    }
                    $initialDpVal = old('dosen_pengampu', old('dosen_pendamping', implode(', ', $initialTeachingCodes)));
                @endphp
                <div x-data="dosenPendampingPicker(@js($dosens->map(fn($d) => ['id' => $d->id, 'kode' => $d->kode, 'nama' => $d->nama])), @js($initialDpVal))"
                     @set-dosen-pendamping.window="setFromCodes($event.detail)"
                     @set-dosen-pengampu.window="setFromCodes($event.detail)"
                     class="relative">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Dosen Pengampu (Mengajar)
                        </label>
                        <span class="text-[10px] text-slate-400 font-medium">Bisa pilih lebih dari 1</span>
                    </div>

                    <!-- Hidden input untuk menyimpan dan mengirimkan dosen mengajar -->
                    <input type="hidden" name="dosen_id" :value="selectedFirstId">
                    <input type="hidden" name="dosen_pendamping" :value="selectedRemainingCodes">
                    <input type="hidden" name="dosen_pengampu" :value="selected.join(', ')">

                    <div class="space-y-2">
                        <!-- Trigger Dropdown Pencarian Dosen Pendamping -->
                        <div class="relative" @click.outside="isOpen = false">
                            <div @click.stop="toggle()"
                                 role="button"
                                 tabindex="0"
                                 class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm flex items-center justify-between text-left transition cursor-pointer select-none hover:bg-white focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10"
                                 :class="isOpen ? 'bg-white border-brand-500 ring-4 ring-brand-500/10' : 'bg-slate-50 hover:bg-white'">
                                <span class="text-slate-500">+ Tambah Dosen Pengampu dari Data Dosen...</span>
                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="isOpen ? 'rotate-180 text-brand-600' : ''"></i>
                            </div>

                            <!-- Dropdown Panel Pencarian -->
                            <div x-cloak x-show="isOpen"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-slate-200 p-2.5 z-50 space-y-2">
                                
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="bi bi-search"></i>
                                    </div>
                                    <input type="text" x-ref="pendampingSearchInput" x-model="search" @input="onSearchChange()"
                                           placeholder="Ketik inisial [DES] atau nama dosen..."
                                           class="w-full pl-9 pr-7 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                                    <button type="button" x-show="search" @click="search = ''; showCustomForm = false; $refs.pendampingSearchInput.focus()"
                                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>

                                <!-- Tombol / Form Daftarkan Dosen Luar untuk Pendamping -->
                                <div x-show="search.trim().length > 0" class="pt-1">
                                    <div x-show="!showCustomForm" 
                                         @click="openCustomForm()"
                                         class="p-2.5 rounded-xl bg-indigo-50/90 hover:bg-indigo-100/90 border border-indigo-200/90 text-indigo-950 cursor-pointer transition flex items-center justify-between group shadow-2xs">
                                        <div class="flex items-center gap-2 truncate">
                                            <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shrink-0 shadow-2xs">
                                                <i class="bi bi-person-plus-fill"></i>
                                            </span>
                                            <div class="truncate text-left">
                                                <span class="block text-[11px] font-bold text-indigo-950 truncate">
                                                    + Daftarkan Dosen Luar: "<span class="underline" x-text="search.trim()"></span>"
                                                </span>
                                                <span class="block text-[10px] text-indigo-600 font-normal">Klik untuk atur inisial & tambahkan</span>
                                            </div>
                                        </div>
                                        <span class="text-[10px] bg-white border border-indigo-200 text-indigo-700 font-bold px-2 py-0.5 rounded-md shrink-0 shadow-2xs">
                                            Dosen Luar
                                        </span>
                                    </div>

                                    <!-- Form Inline Pendaftaran Dosen Luar -->
                                    <div x-show="showCustomForm" class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 space-y-2 shadow-2xs">
                                        <div class="flex items-center justify-between text-[11px] font-bold text-indigo-950 pb-1 border-b border-indigo-200/60">
                                            <span class="flex items-center gap-1.5">
                                                <i class="bi bi-person-plus-fill text-indigo-600"></i>
                                                Daftarkan Dosen Luar / Tidak Tetap
                                            </span>
                                            <button type="button" @click="showCustomForm = false" class="text-slate-400 hover:text-slate-600 text-xs">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-12 gap-2">
                                            <div class="col-span-4">
                                                <label class="block text-[10px] font-bold uppercase text-indigo-700 mb-0.5">Inisial / Kode</label>
                                                <input type="text" x-model="newDosenKode" placeholder="[KOD]" maxlength="10"
                                                       class="w-full px-2 py-1.5 bg-white border border-indigo-300 rounded-lg text-xs font-mono font-bold text-center uppercase focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                            </div>
                                            <div class="col-span-8">
                                                <label class="block text-[10px] font-bold uppercase text-indigo-700 mb-0.5">Nama & Gelar Dosen</label>
                                                <input type="text" x-model="newDosenNama" placeholder="Nama Dosen Luar..."
                                                       class="w-full px-2.5 py-1.5 bg-white border border-indigo-300 rounded-lg text-xs font-medium focus:outline-none focus:ring-2 focus:ring-indigo-400">
                                            </div>
                                        </div>
                                        <div x-show="errorMessage" class="text-[11px] text-rose-600 font-semibold" x-text="errorMessage"></div>
                                        <div class="flex items-center justify-end gap-2 pt-1">
                                            <button type="button" @click="showCustomForm = false" class="px-2.5 py-1 text-slate-500 hover:text-slate-700 text-xs font-medium">Batal</button>
                                            <button type="button" @click="saveNewDosen()" :disabled="isSubmitting"
                                                    class="px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white rounded-lg text-xs font-bold shadow-xs transition flex items-center gap-1.5">
                                                <span x-show="!isSubmitting"><i class="bi bi-check-lg"></i> Simpan & Tambahkan</span>
                                                <span x-show="isSubmitting"><i class="bi bi-arrow-repeat animate-spin"></i> Menyimpan...</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="max-h-56 overflow-y-auto space-y-1 text-xs">
                                    <template x-for="d in availableDosens" :key="d.kode">
                                        <div @click="addDosen(d.kode)"
                                             class="px-3 py-2 rounded-xl cursor-pointer hover:bg-indigo-50 transition flex items-center justify-between text-slate-700">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="px-1.5 py-0.5 rounded font-mono text-[10px] font-bold shrink-0 bg-slate-100 text-slate-700 border border-slate-200"
                                                      x-text="'[' + d.kode + ']'"></span>
                                                <span class="truncate" x-text="d.nama"></span>
                                            </div>
                                            <span class="text-[10px] text-indigo-600 font-semibold shrink-0 ml-2">+ Tambah</span>
                                        </div>
                                    </template>

                                    <div x-show="availableDosens.length === 0" class="py-4 text-center text-slate-400 italic">
                                        <span x-show="!search">Semua dosen sudah terpilih</span>
                                        <span x-show="search">Tidak ada dosen cocok dengan "<span x-text="search" class="font-semibold text-slate-600"></span>"</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Badge Dosen Terpilih -->
                        <div class="flex flex-wrap items-center gap-1.5 min-h-[38px] p-2 bg-slate-50/70 border border-dashed border-slate-200 rounded-xl">
                            <template x-for="(code, idx) in selected" :key="idx">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 text-xs font-semibold shadow-2xs">
                                    <span class="font-mono font-bold" x-text="'[' + code + ']'"></span>
                                    <span class="text-[11px] font-medium text-slate-600 truncate max-w-[150px]" x-text="getDosenName(code)"></span>
                                    <button type="button" @click="removeDosen(idx)" class="text-indigo-400 hover:text-rose-600 transition ml-0.5" title="Hapus">
                                        <i class="bi bi-x-circle-fill text-xs"></i>
                                    </button>
                                </span>
                            </template>
                            <span x-show="selected.length === 0" class="text-xs text-slate-400 italic px-1">
                                Belum ada dosen pengampu dipilih (opsional).
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tanggal & Jam Perkuliahan Tetap S1 Kedokteran -->
            <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-4"
                 x-data="multiSesiApp('{{ old('jam_mulai', substr($jadwal->jam_mulai, 0, 5)) }}', '{{ old('jam_selesai', substr($jadwal->jam_selesai, 0, 5)) }}')">
                <div class="flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wider block">Waktu & Sesi Jam Kuliah Tetap</span>
                        <p class="text-[11px] text-slate-400 mt-0.5">Sesuai kurikulum S1 Kedokteran (50 Menit per JP, ISHOMA 11.50 - 13.00)</p>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-brand-50 text-brand-700 border border-brand-200">
                        9 Sesi Tetap
                    </span>
                </div>

                <!-- Tombol Pemilihan Sesi (Mendukung Lebih dari 1 Sesi) -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <span class="text-[11px] font-bold text-slate-700 uppercase tracking-wider block">
                                Pilih Sesi Perkuliahan (Bisa Lebih dari 1 Sesi):
                            </span>
                            <span class="text-[11px] text-slate-500">
                                Klik sesi untuk memilih. Klik beberapa sesi untuk perkuliahan multi-JP (misal: Sesi 2 & 3 untuk 2 JP).
                            </span>
                        </div>
                        <div x-show="selected.length > 0">
                            <button type="button" @click="resetSesi()" 
                                    class="text-[11px] font-semibold text-slate-500 hover:text-rose-600 underline transition">
                                Reset Pilihan
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-9 gap-1.5 text-center">
                        <template x-for="s in sessions" :key="s.sesi">
                            <button type="button" @click="toggleSesi(s.sesi)"
                                    :class="isSelected(s.sesi) 
                                        ? 'bg-brand-600 text-white border-brand-600 shadow-sm ring-2 ring-brand-400/50' 
                                        : 'bg-white hover:bg-brand-50 hover:border-brand-300 text-slate-700 border-slate-200'"
                                    class="p-2 rounded-xl border text-[11px] font-semibold transition relative group">
                                <span class="block text-[10px] font-bold"
                                      :class="isSelected(s.sesi) ? 'text-brand-100' : 'text-slate-400'">
                                    Sesi <span x-text="s.sesi"></span>
                                </span>
                                <span class="font-mono text-xs font-bold block mt-0.5" x-text="s.label"></span>
                                
                                <span x-show="isSelected(s.sesi)" 
                                      class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[9px] shadow-xs">
                                    <i class="bi bi-check"></i>
                                </span>
                            </button>
                        </template>
                    </div>

                    <!-- Keterangan Sesi Terpilih -->
                    <div x-show="selectionSummary" class="mt-2.5 p-2.5 px-3.5 bg-brand-50 border border-brand-200 rounded-xl text-xs text-brand-900 flex items-center justify-between">
                        <div class="flex items-center gap-2 font-semibold">
                            <i class="bi bi-clock-fill text-brand-600"></i>
                            <span x-text="selectionSummary"></span>
                        </div>
                        <span class="px-2 py-0.5 bg-brand-600 text-white rounded-md text-[10px] font-mono font-bold" x-text="selected.length + ' JP'"></span>
                    </div>
                </div>

                <!-- Input Tanggal & Dropdown Jam Terpilih -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 border-t border-slate-200/60">
                    <div>
                        <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Tanggal Perkuliahan <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="tanggal" id="tanggal" required value="{{ old('tanggal', $jadwal->tanggal->format('Y-m-d')) }}"
                               @change="checkConflict()"
                               class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition @error('tanggal') border-rose-300 @enderror">
                        @error('tanggal')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jam_mulai" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Jam Mulai <span class="text-rose-500">*</span>
                        </label>
                        <select name="jam_mulai" id="jam_mulai" required @change="onDropdownChange(); $dispatch('sesi-changed')"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition @error('jam_mulai') border-rose-300 @enderror">
                            @php
                                $jamMulaiList = ['07:30', '08:20', '09:10', '10:10', '11:00', '13:00', '13:50', '14:40', '15:30'];
                                $currentMulai = substr($jadwal->jam_mulai, 0, 5);
                            @endphp
                            @foreach($jamMulaiList as $jm)
                                <option value="{{ $jm }}" {{ old('jam_mulai', $currentMulai) == $jm ? 'selected' : '' }}>
                                    {{ $jm }} WIB
                                </option>
                            @endforeach
                        </select>
                        @error('jam_mulai')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="jam_selesai" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                            Jam Selesai <span class="text-rose-500">*</span>
                        </label>
                        <select name="jam_selesai" id="jam_selesai" required @change="onDropdownChange(); $dispatch('sesi-changed')"
                                class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition @error('jam_selesai') border-rose-300 @enderror">
                            @php
                                $jamSelesaiList = ['08:20', '09:10', '10:00', '11:00', '11:50', '13:50', '14:40', '15:30', '16:20'];
                                $currentSelesai = substr($jadwal->jam_selesai, 0, 5);
                            @endphp
                            @foreach($jamSelesaiList as $js)
                                <option value="{{ $js }}" {{ old('jam_selesai', $currentSelesai) == $js ? 'selected' : '' }}>
                                    {{ $js }} WIB
                                </option>
                            @endforeach
                        </select>
                        @error('jam_selesai')
                            <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Kelompok & Ruangan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="kelompok" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kelompok Mahasiswa
                    </label>
                    <input type="text" name="kelompok" id="kelompok" value="{{ old('kelompok', $jadwal->kelompok) }}"
                           @input.debounce.300ms="checkConflict()"
                           @change="checkConflict()"
                           placeholder="Contoh: A.1, A.2, Kelompok 8, Semua Kelompok"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="ruangan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Ruangan / Tempat Pelaksanaan
                        </label>
                        <a href="{{ route('admin.ruangans.index') }}" target="_blank" class="text-[10px] text-brand-600 hover:text-brand-800 font-semibold flex items-center gap-1">
                            <i class="bi bi-door-open"></i> Master Ruangan
                        </a>
                    </div>
                    <input type="text" name="ruangan" id="ruangan" value="{{ old('ruangan', $jadwal->ruangan) }}" list="ruangan-list"
                           @input.debounce.300ms="checkConflict()"
                           @change="checkConflict()"
                           placeholder="Pilih dari master ruangan atau ketik baru..."
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition">
                    <datalist id="ruangan-list">
                        @if(isset($ruangans))
                            @foreach($ruangans as $r)
                                <option value="{{ $r->nama }}">{{ $r->tipe }} ({{ $r->kode ?: '-' }})</option>
                            @endforeach
                        @endif
                    </datalist>
                </div>
            </div>

            <!-- Catatan Kuliah -->
            <div>
                <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan / Instruksi Khusus
                </label>
                <textarea name="catatan" id="catatan" rows="2"
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition">{{ old('catatan', $jadwal->catatan) }}</textarea>
            </div>

            <!-- Alasan Perubahan / Reschedule (Audit Trail) -->
            <div class="p-4 bg-amber-50/70 rounded-2xl border border-amber-200/80">
                <div class="flex items-center justify-between mb-1.5">
                    <label for="alasan_perubahan" class="block text-xs font-bold uppercase tracking-wider text-amber-900 flex items-center gap-1.5">
                        <i class="bi bi-clock-history text-amber-600"></i>
                        <span>Alasan Perubahan / Reschedule (Audit Trail)</span>
                    </label>
                    <span class="text-[11px] text-amber-700 italic">Tercatat ke log audit sistem</span>
                </div>
                <textarea name="alasan_perubahan" id="alasan_perubahan" rows="2"
                          placeholder="Tuliskan alasan jika mengubah tanggal, jam, dosen, atau ruangan (cth: Permintaan dosen pengampu, kendala ruangan, dsb)..."
                          class="w-full px-4 py-2.5 bg-white border border-amber-300 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-amber-500 focus:ring-4 focus:ring-amber-500/10 transition">{{ old('alasan_perubahan') }}</textarea>
            </div>

            <!-- Banner Peringatan Bentrok Real-Time -->
            <div x-cloak x-show="hasConflict" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-900 text-xs flex items-start gap-3 shadow-sm">
                <div class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center shrink-0 text-base shadow-xs mt-0.5">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div class="flex-1">
                    <div class="font-bold text-sm text-rose-950 flex items-center gap-2">
                        <span>Peringatan Bentrok Jadwal Terdeteksi!</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-200 text-rose-800">BENTROK</span>
                    </div>
                    <p class="text-rose-700 mt-1 leading-relaxed font-medium" x-text="conflictMessage"></p>
                    <span class="text-[11px] text-rose-500 mt-1 block">Silakan sesuaikan jam, ruangan, atau dosen pengampu sebelum memperbarui jadwal.</span>
                </div>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ $returnTo ?? route('admin.jadwals.index') }}" 
                   class="px-5 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
                    Perbarui Jadwal Kuliah
                </button>
            </div>
        </form>
    </div>

    <!-- Riwayat Perubahan & Audit Trail Reschedule -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 md:p-8">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-clock-history text-brand-600"></i>
                    <span>Riwayat Perubahan & Audit Trail</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Catatan transparansi waktu, admin pengubah, serta pergeseran jadwal (reschedule)</p>
            </div>
            <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold">
                {{ isset($histories) ? count($histories) : 0 }} Catatan
            </span>
        </div>

        <div class="mt-6 space-y-4">
            @if(isset($histories) && count($histories) > 0)
                <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-slate-200">
                    @foreach($histories as $h)
                        @php
                            $badgeColor = match($h->aksi) {
                                'dibuat' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'dijadwal_ulang' => 'bg-amber-100 text-amber-800 border-amber-200',
                                'dihapus' => 'bg-rose-100 text-rose-800 border-rose-200',
                                default => 'bg-blue-100 text-blue-800 border-blue-200',
                            };
                            $dotColor = match($h->aksi) {
                                'dibuat' => 'bg-emerald-500 ring-emerald-100',
                                'dijadwal_ulang' => 'bg-amber-500 ring-amber-100',
                                'dihapus' => 'bg-rose-500 ring-rose-100',
                                default => 'bg-blue-500 ring-blue-100',
                            };
                        @endphp
                        <div class="relative group">
                            <!-- Bullet Marker -->
                            <div class="absolute -left-6 top-1.5 w-4 h-4 rounded-full {{ $dotColor }} ring-4 bg-white border-2 border-white shadow-2xs"></div>

                            <div class="bg-slate-50/70 hover:bg-slate-50 p-4 rounded-xl border border-slate-200/70 transition">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $badgeColor }}">
                                            {{ str_replace('_', ' ', $h->aksi) }}
                                        </span>
                                        <span class="text-xs font-semibold text-slate-800">{{ $h->user_name }}</span>
                                    </div>
                                    <span class="text-[11px] text-slate-400 font-mono">
                                        {{ $h->created_at->translatedFormat('d M Y, H:i') }} WIB ({{ $h->created_at->diffForHumans() }})
                                    </span>
                                </div>

                                @if($h->keterangan)
                                    <p class="text-xs text-slate-700 italic bg-white px-3 py-2 rounded-lg border border-slate-200/60 mb-2.5">
                                        &ldquo;{{ $h->keterangan }}&rdquo;
                                    </p>
                                @endif

                                @if(!empty($h->perubahan) && is_array($h->perubahan))
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                        @foreach($h->perubahan as $field => $diff)
                                            <div class="p-2 rounded-lg bg-white border border-slate-100 flex items-center justify-between gap-2">
                                                <span class="text-slate-500 font-medium capitalize">{{ str_replace('_', ' ', $field) }}:</span>
                                                <div class="flex items-center gap-1.5 font-mono text-[11px]">
                                                    <span class="text-slate-400 line-through">{{ $diff['old'] ?? '-' }}</span>
                                                    <i class="bi bi-arrow-right text-slate-400 text-[10px]"></i>
                                                    <span class="font-bold text-slate-800">{{ $diff['new'] ?? '-' }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-6 text-slate-400 text-xs">
                    <i class="bi bi-journal-text text-2xl block mb-1"></i>
                    <span>Belum ada catatan riwayat perubahan pada jadwal ini. Log akan otomatis tersimpan saat Anda memperbarui jadwal.</span>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    function setJam(mulai, selesai) {
        document.getElementById('jam_mulai').value = mulai;
        document.getElementById('jam_selesai').value = selesai;
    }

    function jadwalFormApp(modulMataKuliahMap, modulPjMap, initialModulId = '', initialNama = '', excludeJadwalId = null) {
        return {
            modulMap: modulMataKuliahMap || {},
            modulPjMap: modulPjMap || {},
            selectedModulId: initialModulId,
            namaKuliah: initialNama,
            selectedMataKuliahId: '',
            excludeJadwalId: excludeJadwalId,
            hasConflict: false,
            conflictMessage: '',
            isCheckingConflict: false,
            conflictTimeout: null,

            checkConflict() {
                clearTimeout(this.conflictTimeout);
                this.conflictTimeout = setTimeout(() => {
                    this.performConflictCheck();
                }, 300);
            },

            async performConflictCheck() {
                const tanggalEl = document.getElementById('tanggal');
                const jamMulaiEl = document.getElementById('jam_mulai');
                const jamSelesaiEl = document.getElementById('jam_selesai');
                const ruanganEl = document.getElementById('ruangan');
                const kelompokEl = document.getElementById('kelompok');

                const tanggal = tanggalEl ? tanggalEl.value : '';
                const jamMulai = jamMulaiEl ? jamMulaiEl.value : '';
                const jamSelesai = jamSelesaiEl ? jamSelesaiEl.value : '';
                const ruangan = ruanganEl ? ruanganEl.value : '';
                const kelompok = kelompokEl ? kelompokEl.value : '';

                let dosenId = '';
                let dosenPendamping = '';
                if (window.dosenPendampingInstance) {
                    dosenId = window.dosenPendampingInstance.selectedFirstId || '';
                    dosenPendamping = window.dosenPendampingInstance.selectedRemainingCodes || '';
                }

                if (!tanggal || !jamMulai || !jamSelesai) {
                    this.hasConflict = false;
                    this.conflictMessage = '';
                    return;
                }

                this.isCheckingConflict = true;
                try {
                    const params = new URLSearchParams({
                        tanggal: tanggal,
                        jam_mulai: jamMulai,
                        jam_selesai: jamSelesai,
                        dosen_id: dosenId,
                        dosen_pendamping: dosenPendamping,
                        ruangan: ruangan,
                        kelompok: kelompok,
                    });
                    if (this.excludeJadwalId) {
                        params.append('exclude_id', this.excludeJadwalId);
                    }

                    const res = await fetch(`{{ route('admin.jadwals.check-conflict') }}?${params.toString()}`);
                    const data = await res.json();
                    this.hasConflict = data.has_conflict;
                    this.conflictMessage = data.message || '';
                } catch (err) {
                    console.error('Gagal memeriksa bentrok:', err);
                } finally {
                    this.isCheckingConflict = false;
                }
            },

            init() {
                if (this.selectedModulId && this.namaKuliah) {
                    const list = this.availableMataKuliahs;
                    const found = list.find(mk => mk.nama.trim().toLowerCase() === this.namaKuliah.trim().toLowerCase());
                    if (found) {
                        this.selectedMataKuliahId = found.id;
                    }
                }
            },

            get availableMataKuliahs() {
                return this.modulMap[this.selectedModulId] || [];
            },

            onModulChange() {
                const list = this.availableMataKuliahs;
                const found = list.find(mk => mk.id == this.selectedMataKuliahId);
                if (!found) {
                    this.selectedMataKuliahId = '';
                }

                // Otomatis sesuaikan PJ Modul saat modul pembelajaran diganti
                if (this.selectedModulId && this.modulPjMap[this.selectedModulId]) {
                    window.dispatchEvent(new CustomEvent('set-pj-modul', { 
                        detail: this.modulPjMap[this.selectedModulId] 
                    }));
                }
            },

            onSelectMataKuliah(mkId) {
                this.selectedMataKuliahId = mkId;
                if (!mkId) return;

                const list = this.availableMataKuliahs;
                const mk = list.find(item => item.id == mkId);
                if (mk) {
                    this.namaKuliah = mk.nama;

                    if (mk.tipe_kegiatan) {
                        const elTipe = document.getElementById('tipe_kegiatan');
                        if (elTipe) elTipe.value = mk.tipe_kegiatan;
                    }

                    const elRuangan = document.getElementById('ruangan');
                    if (elRuangan) {
                        elRuangan.value = mk.ruangan || '';
                    }

                    // Kumpulkan dosen pengampu yang mengajar
                    let codes = [];
                    if (mk.dosen_id) {
                        const allDosens = @js($dosens->map(fn($d) => ['id' => $d->id, 'kode' => $d->kode]));
                        const dObj = allDosens.find(d => String(d.id) === String(mk.dosen_id));
                        if (dObj) codes.push(dObj.kode);
                    }
                    if (mk.dosen_pendamping) {
                        mk.dosen_pendamping.split(',').forEach(c => {
                            const trimmed = c.trim();
                            if (trimmed && !codes.includes(trimmed)) codes.push(trimmed);
                        });
                    }

                    window.dispatchEvent(new CustomEvent('set-dosen-pengampu', { 
                        detail: codes 
                    }));
                }
            }
        };
    }

    function pjModulPickerJadwal(dosenList, initialValue = '') {
        return {
            dosenList: dosenList || [],
            selected: initialValue ? (Array.isArray(initialValue) ? initialValue : initialValue.split(',').map(s => s.trim()).filter(Boolean)) : [],

            setFromCodes(codes) {
                if (Array.isArray(codes)) {
                    this.selected = codes.map(c => typeof c === 'string' ? c.trim() : (c?.kode || '')).filter(Boolean);
                } else if (typeof codes === 'string' && codes.trim()) {
                    this.selected = codes.split(',').map(s => s.trim()).filter(Boolean);
                } else {
                    this.selected = [];
                }
            },

            getDosenName(code) {
                if (!code) return '';
                const found = this.dosenList.find(d => d.kode && d.kode.toUpperCase() === code.toUpperCase());
                return found ? found.nama : code;
            }
        };
    }

    function searchableDosenSelect(dosenList, initialId = '') {
        return {
            dosenList: dosenList || [],
            selectedId: initialId ? String(initialId) : '',
            search: '',
            isOpen: false,
            newDosenKode: '',
            newDosenNama: '',
            showCustomForm: false,
            isSubmitting: false,
            errorMessage: '',

            init() {
                window.addEventListener('dosen-added', (e) => {
                    if (e.detail && !this.dosenList.some(d => String(d.id) === String(e.detail.id))) {
                        this.dosenList.push(e.detail);
                    }
                });
            },

            get filteredDosens() {
                if (!this.search.trim()) {
                    return this.dosenList;
                }
                const q = this.search.toLowerCase().trim();
                return this.dosenList.filter(d => 
                    (d.kode && d.kode.toLowerCase().includes(q)) ||
                    (d.nama && d.nama.toLowerCase().includes(q))
                );
            },

            get selectedLabel() {
                if (!this.selectedId) {
                    return '-- Pilih Dosen Pengampu --';
                }
                const found = this.dosenList.find(d => String(d.id) === String(this.selectedId));
                return found ? `[${found.kode}] ${found.nama}` : '-- Pilih Dosen Pengampu --';
            },

            onSearchChange() {
                const raw = this.search.trim();
                if (raw) {
                    this.newDosenNama = raw;
                    this.newDosenKode = this.suggestKode(raw);
                }
                this.errorMessage = '';
            },

            openCustomForm() {
                this.newDosenNama = this.search.trim();
                this.newDosenKode = this.suggestKode(this.newDosenNama);
                this.showCustomForm = true;
                this.errorMessage = '';
            },

            suggestKode(name) {
                const clean = (name || '').replace(/\b(dr|drg|prof|ir|sp|subsp|m\.kes|m\.ked|m\.sc|ph\.d|s\.ked|m\.biomed|aiv|k)\b/gi, '')
                                  .replace(/[^a-zA-Z\s]/g, '')
                                  .trim();
                const words = clean.split(/\s+/).filter(Boolean);
                let code = '';
                if (words.length >= 3) {
                    code = words[0][0] + words[1][0] + words[2][0];
                } else if (words.length === 2) {
                    code = words[0].substring(0, 2) + words[1][0];
                } else if (words.length === 1) {
                    code = words[0].substring(0, 3);
                } else {
                    code = (name || '').replace(/[^a-zA-Z]/g, '').substring(0, 3);
                }
                return (code || 'DL').toUpperCase();
            },

            async saveNewDosen() {
                if (!this.newDosenNama.trim()) {
                    this.errorMessage = 'Nama dosen tidak boleh kosong.';
                    return;
                }
                this.isSubmitting = true;
                this.errorMessage = '';

                try {
                    const res = await fetch('{{ route("admin.dosens.quick-store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            nama: this.newDosenNama.trim(),
                            kode: this.newDosenKode.trim()
                        })
                    });

                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        this.errorMessage = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Gagal menambahkan dosen.');
                        this.isSubmitting = false;
                        return;
                    }

                    const newDosen = data.dosen;
                    this.dosenList.push(newDosen);
                    this.choose(newDosen.id);
                    this.showCustomForm = false;
                    this.isSubmitting = false;

                    // Beritahu picker dosen pendamping
                    window.dispatchEvent(new CustomEvent('dosen-added', { detail: newDosen }));
                } catch (err) {
                    this.errorMessage = 'Terjadi kesalahan koneksi.';
                    this.isSubmitting = false;
                }
            },

            toggle() {
                this.isOpen = !this.isOpen;
                if (this.isOpen) {
                    this.search = '';
                    this.showCustomForm = false;
                    this.errorMessage = '';
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) {
                            this.$refs.searchInput.focus();
                        }
                    });
                }
            },

            choose(id) {
                this.selectedId = id ? String(id) : '';
                this.isOpen = false;
                this.search = '';
                this.showCustomForm = false;
                const el = document.getElementById('dosen_id');
                if (el) el.value = this.selectedId;
            },

            clear() {
                this.selectedId = '';
                this.isOpen = false;
                this.search = '';
                this.showCustomForm = false;
                const el = document.getElementById('dosen_id');
                if (el) el.value = '';
            },

            selectById(id) {
                this.selectedId = id ? String(id) : '';
                const el = document.getElementById('dosen_id');
                if (el) el.value = this.selectedId;
            }
        };
    }

    function dosenPendampingPicker(dosenList, initialValue = '') {
        const picker = {
            dosenList: dosenList || [],
            selected: initialValue ? initialValue.split(',').map(s => s.trim()).filter(s => s.length > 0) : [],
            search: '',
            isOpen: false,
            newDosenKode: '',
            newDosenNama: '',
            showCustomForm: false,
            isSubmitting: false,
            errorMessage: '',

            init() {
                window.addEventListener('dosen-added', (e) => {
                    if (e.detail && !this.dosenList.some(d => d.kode === e.detail.kode)) {
                        this.dosenList.push(e.detail);
                    }
                });
            },

            get availableDosens() {
                let list = this.dosenList.filter(d => !this.selected.includes(d.kode));
                if (!this.search.trim()) {
                    return list;
                }
                const q = this.search.toLowerCase().trim();
                return list.filter(d => 
                    (d.kode && d.kode.toLowerCase().includes(q)) ||
                    (d.nama && d.nama.toLowerCase().includes(q))
                );
            },

            onSearchChange() {
                const raw = this.search.trim();
                if (raw) {
                    this.newDosenNama = raw;
                    this.newDosenKode = this.suggestKode(raw);
                }
                this.errorMessage = '';
            },

            openCustomForm() {
                this.newDosenNama = this.search.trim();
                this.newDosenKode = this.suggestKode(this.newDosenNama);
                this.showCustomForm = true;
                this.errorMessage = '';
            },

            suggestKode(name) {
                const clean = (name || '').replace(/\b(dr|drg|prof|ir|sp|subsp|m\.kes|m\.ked|m\.sc|ph\.d|s\.ked|m\.biomed|aiv|k)\b/gi, '')
                                  .replace(/[^a-zA-Z\s]/g, '')
                                  .trim();
                const words = clean.split(/\s+/).filter(Boolean);
                let code = '';
                if (words.length >= 3) {
                    code = words[0][0] + words[1][0] + words[2][0];
                } else if (words.length === 2) {
                    code = words[0].substring(0, 2) + words[1][0];
                } else if (words.length === 1) {
                    code = words[0].substring(0, 3);
                } else {
                    code = (name || '').replace(/[^a-zA-Z]/g, '').substring(0, 3);
                }
                return (code || 'DL').toUpperCase();
            },

            async saveNewDosen() {
                if (!this.newDosenNama.trim()) {
                    this.errorMessage = 'Nama dosen tidak boleh kosong.';
                    return;
                }
                this.isSubmitting = true;
                this.errorMessage = '';

                try {
                    const res = await fetch('{{ route("admin.dosens.quick-store") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            nama: this.newDosenNama.trim(),
                            kode: this.newDosenKode.trim()
                        })
                    });

                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        this.errorMessage = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Gagal menambahkan dosen.');
                        this.isSubmitting = false;
                        return;
                    }

                    const newDosen = data.dosen;
                    this.dosenList.push(newDosen);
                    this.addDosen(newDosen.kode);
                    this.showCustomForm = false;
                    this.isSubmitting = false;

                    // Beritahu komponen lain (seperti select dosen utama)
                    window.dispatchEvent(new CustomEvent('dosen-added', { detail: newDosen }));
                } catch (err) {
                    this.errorMessage = 'Terjadi kesalahan koneksi.';
                    this.isSubmitting = false;
                }
            },

            toggle() {
                this.isOpen = !this.isOpen;
                if (this.isOpen) {
                    this.search = '';
                    this.showCustomForm = false;
                    this.errorMessage = '';
                    this.$nextTick(() => {
                        if (this.$refs.pendampingSearchInput) {
                            this.$refs.pendampingSearchInput.focus();
                        }
                    });
                }
            },

            addDosen(kode) {
                if (kode && !this.selected.includes(kode)) {
                    this.selected.push(kode);
                    this.search = '';
                    this.showCustomForm = false;
                    window.dispatchEvent(new CustomEvent('dosen-changed'));
                }
                this.isOpen = false;
            },

            removeDosen(idx) {
                this.selected.splice(idx, 1);
                window.dispatchEvent(new CustomEvent('dosen-changed'));
            },

            setFromCodes(codes) {
                if (Array.isArray(codes)) {
                    this.selected = [...codes];
                } else if (typeof codes === 'string' && codes.trim()) {
                    this.selected = codes.split(',').map(s => s.trim()).filter(Boolean);
                } else {
                    this.selected = [];
                }
                window.dispatchEvent(new CustomEvent('dosen-changed'));
            },

            get selectedFirstId() {
                if (this.selected.length === 0) return '';
                const firstCode = this.selected[0];
                const found = this.dosenList.find(d => d.kode.toUpperCase() === firstCode.toUpperCase());
                return found ? found.id : '';
            },

            get selectedRemainingCodes() {
                if (this.selected.length <= 1) return '';
                return this.selected.slice(1).join(', ');
            },

            getDosenName(kode) {
                const found = this.dosenList.find(d => d.kode === kode);
                return found ? found.nama : kode;
            }
        };
        window.dosenPendampingInstance = picker;
        return picker;
    }

    function multiSesiApp(initialMulai = '', initialSelesai = '') {
        const SESSIONS = [
            { sesi: 1, mulai: '07:30', selesai: '08:20', label: '07.30-08.20' },
            { sesi: 2, mulai: '08:20', selesai: '09:10', label: '08.20-09.10' },
            { sesi: 3, mulai: '09:10', selesai: '10:00', label: '09.10-10.00' },
            { sesi: 4, mulai: '10:10', selesai: '11:00', label: '10.10-11.00' },
            { sesi: 5, mulai: '11:00', selesai: '11:50', label: '11.00-11.50' },
            { sesi: 6, mulai: '13:00', selesai: '13:50', label: '13.00-13.50' },
            { sesi: 7, mulai: '13:50', selesai: '14:40', label: '13.50-14.40' },
            { sesi: 8, mulai: '14:40', selesai: '15:30', label: '14.40-15.30' },
            { sesi: 9, mulai: '15:30', selesai: '16:20', label: '15.30-16.20' },
        ];

        return {
            sessions: SESSIONS,
            jamMulai: initialMulai,
            jamSelesai: initialSelesai,
            selected: [],

            init() {
                this.syncFromInputs();
            },

            syncFromInputs() {
                if (!this.jamMulai || !this.jamSelesai) {
                    this.selected = [];
                    return;
                }
                const startSesi = this.sessions.find(s => s.mulai === this.jamMulai);
                const endSesi = this.sessions.find(s => s.selesai === this.jamSelesai);
                if (startSesi && endSesi && startSesi.sesi <= endSesi.sesi) {
                    const arr = [];
                    for (let i = startSesi.sesi; i <= endSesi.sesi; i++) {
                        arr.push(i);
                    }
                    this.selected = arr;
                } else if (startSesi) {
                    this.selected = [startSesi.sesi];
                } else {
                    this.selected = [];
                }
            },

            toggleSesi(sesiNum) {
                if (this.selected.length === 0) {
                    this.selected = [sesiNum];
                } else if (this.selected.includes(sesiNum)) {
                    if (this.selected.length === 1) {
                        this.selected = [];
                    } else if (sesiNum === Math.min(...this.selected)) {
                        this.selected = this.selected.filter(n => n !== sesiNum);
                    } else if (sesiNum === Math.max(...this.selected)) {
                        this.selected = this.selected.filter(n => n !== sesiNum);
                    } else {
                        this.selected = [sesiNum];
                    }
                } else {
                    const min = Math.min(...this.selected, sesiNum);
                    const max = Math.max(...this.selected, sesiNum);
                    const arr = [];
                    for (let i = min; i <= max; i++) {
                        arr.push(i);
                    }
                    this.selected = arr;
                }

                this.applyToInputs();
            },

            isSelected(sesiNum) {
                return this.selected.includes(sesiNum);
            },

            applyToInputs() {
                if (this.selected.length > 0) {
                    const minSesi = Math.min(...this.selected);
                    const maxSesi = Math.max(...this.selected);
                    const first = this.sessions.find(s => s.sesi === minSesi);
                    const last = this.sessions.find(s => s.sesi === maxSesi);
                    if (first && last) {
                        this.jamMulai = first.mulai;
                        this.jamSelesai = last.selesai;
                        
                        const elMulai = document.getElementById('jam_mulai');
                        const elSelesai = document.getElementById('jam_selesai');
                        if (elMulai) elMulai.value = first.mulai;
                        if (elSelesai) elSelesai.value = last.selesai;
                    }
                } else {
                    this.jamMulai = '';
                    this.jamSelesai = '';
                    const elMulai = document.getElementById('jam_mulai');
                    const elSelesai = document.getElementById('jam_selesai');
                    if (elMulai) elMulai.value = '';
                    if (elSelesai) elSelesai.value = '';
                }
            },

            onDropdownChange() {
                const elMulai = document.getElementById('jam_mulai');
                const elSelesai = document.getElementById('jam_selesai');
                if (elMulai) this.jamMulai = elMulai.value;
                if (elSelesai) this.jamSelesai = elSelesai.value;
                this.syncFromInputs();
            },

            resetSesi() {
                this.selected = [];
                this.applyToInputs();
            },

            get selectionSummary() {
                if (this.selected.length === 0 || !this.jamMulai || !this.jamSelesai) {
                    return null;
                }
                const min = Math.min(...this.selected);
                const max = Math.max(...this.selected);
                const count = this.selected.length;
                const jpText = `${count} JP (${count * 50} Menit)`;
                if (min === max) {
                    return `Sesi ${min} • 1 JP (50 Menit) • ${this.jamMulai} - ${this.jamSelesai} WIB`;
                }
                return `Sesi ${min} s/d Sesi ${max} • ${jpText} • ${this.jamMulai} - ${this.jamSelesai} WIB`;
            }
        };
    }
</script>
@endsection

