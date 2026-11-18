@extends('layouts.app', ['title' => 'Tambah Modul Baru'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <a href="{{ route('admin.moduls.index') }}" class="text-slate-400 hover:text-slate-600">Data Modul</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Tambah</span>
@endsection

@section('content')
<div class="w-full space-y-6">
    <!-- Header Formulir -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Modul Baru</h1>
            <p class="text-sm text-slate-500 mt-0.5">Definisikan modul kurikulum blok kedokteran dan warna tampilan kalendernya</p>
        </div>
        <a href="{{ route('admin.moduls.index') }}" 
           class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 border border-slate-200 rounded-xl hover:bg-white bg-slate-50 transition">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Kartu Formulir -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 md:p-8">
        <form action="{{ route('admin.moduls.store') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Pilihan dari Katalog Master Modul -->
            <div class="p-4 bg-gradient-to-r from-brand-50/80 to-indigo-50/40 border border-brand-200/80 rounded-2xl space-y-2.5"
                 x-data="{
                     selectedMasterId: '{{ old('master_modul_id', $selectedMasterModul->id ?? '') }}',
                     katalog: {{ json_encode($masterModuls->map(fn($m) => ['id' => $m->id, 'kode' => $m->kode, 'nama' => $m->nama, 'warna' => $m->warna])) }},
                     onSelectMaster(id) {
                         const found = this.katalog.find(k => k.id == id);
                         if (found) {
                             document.getElementById('kode').value = found.kode;
                             document.getElementById('nama').value = found.nama;
                             document.getElementById('warna').value = found.warna;
                         }
                     }
                 }">
                <div class="flex items-center justify-between">
                    <label for="master_modul_select" class="block text-xs font-bold text-brand-900 uppercase tracking-wider">
                        <i class="bi bi-journal-bookmark-fill text-brand-600 mr-1"></i>
                        Pilih Modul dari Katalog Master (Pilihan B)
                    </label>
                    <a href="{{ route('admin.master-moduls.index') }}" target="_blank" class="text-[11px] font-bold text-brand-600 hover:underline">
                        Kelola Katalog &rarr;
                    </a>
                </div>

                <div>
                    <select id="master_modul_select" name="master_modul_id" 
                            x-model="selectedMasterId"
                            @change="onSelectMaster($event.target.value)"
                            class="w-full px-3.5 py-2.5 bg-white border border-brand-300 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 shadow-2xs">
                        <option value="">-- Pilih dari Katalog Modul (Otomatis Mengisi Kode, Nama, & Warna) --</option>
                        @foreach($masterModuls as $mm)
                            <option value="{{ $mm->id }}" {{ (old('master_modul_id', $selectedMasterModul->id ?? '') == $mm->id) ? 'selected' : '' }}>
                                [{{ $mm->kode }}] {{ $mm->nama }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Pilih modul kurikulum yang sudah ada di katalog master, atau ketik nama/kode baru di bawah untuk mendaftarkan modul baru.
                    </p>
                </div>
            </div>

            <!-- Kode & Nama Modul -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="kode" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kode Modul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="kode" id="kode" required value="{{ old('kode', $selectedMasterModul->kode ?? '') }}"
                           placeholder="Contoh: BM1, ETN"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white transition @error('kode') border-rose-300 @enderror">
                    @error('kode')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Modul Kedokteran <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" id="nama" required value="{{ old('nama', $selectedMasterModul->nama ?? '') }}"
                           placeholder="Contoh: Ilmu Biomedis, Etnomedik, Saraf Jiwa"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white transition @error('nama') border-rose-300 @enderror">
                    @error('nama')
                        <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Tipe Semester (Ganjil / Genap) -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Tipe Semester <span class="text-rose-500">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-3 p-3.5 border rounded-xl cursor-pointer transition hover:bg-slate-50 border-slate-200 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50 has-[:checked]:ring-1 has-[:checked]:ring-indigo-600">
                        <input type="radio" name="tipe_semester" value="Ganjil" {{ old('tipe_semester', $activeSemester ?? 'Ganjil') === 'Ganjil' ? 'checked' : '' }}
                               class="w-4 h-4 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="bi bi-sun-fill text-indigo-600"></i>
                                <span>Semester Ganjil</span>
                            </span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Termin perkuliahan semester ganjil (Termin 1 - 4)</span>
                        </div>
                    </label>

                    <label class="flex items-center gap-3 p-3.5 border rounded-xl cursor-pointer transition hover:bg-slate-50 border-slate-200 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50/50 has-[:checked]:ring-1 has-[:checked]:ring-emerald-600">
                        <input type="radio" name="tipe_semester" value="Genap" {{ old('tipe_semester', $activeSemester ?? 'Ganjil') === 'Genap' ? 'checked' : '' }}
                               class="w-4 h-4 text-emerald-600 focus:ring-emerald-500">
                        <div>
                            <span class="block text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                <i class="bi bi-moon-stars-fill text-emerald-600"></i>
                                <span>Semester Genap</span>
                            </span>
                            <span class="block text-[11px] text-slate-500 mt-0.5">Termin perkuliahan semester genap (Termin 1 - 4)</span>
                        </div>
                    </label>
                </div>
                @error('tipe_semester')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <!-- Tahun Ajaran & Termin Modul -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="tahun_ajaran" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tahun Ajaran <span class="text-rose-500">*</span>
                    </label>
                    <select name="tahun_ajaran" id="tahun_ajaran" 
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                        @foreach($daftarTahunAjaran as $th)
                            <option value="{{ $th }}" {{ old('tahun_ajaran', $activeTahunAjaran) === $th ? 'selected' : '' }}>
                                T.A. {{ $th }} {{ $th === $activeTahunAjaran ? '• Aktif' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2" 
                     x-data="{
                         selectedNumbers: [{{ str_contains(old('termin', 'Termin 4'), '1') ? '1,' : '' }}{{ str_contains(old('termin', 'Termin 4'), '2') ? '2,' : '' }}{{ str_contains(old('termin', 'Termin 4'), '3') ? '3,' : '' }}{{ str_contains(old('termin', 'Termin 4'), '4') ? '4' : '' }}].filter(n => n),
                         terminLabel: '{{ old('termin', 'Termin 4') }}',
                         init() {
                             if (this.selectedNumbers.length === 0) {
                                 this.parseFromLabel(this.terminLabel);
                             }
                         },
                         parseFromLabel(label) {
                             if (!label) return;
                             this.selectedNumbers = [];
                             for (let i = 1; i <= 4; i++) {
                                 if (label.includes(i.toString())) {
                                     this.selectedNumbers.push(i);
                                 }
                             }
                             if (this.selectedNumbers.length === 0) this.selectedNumbers = [4];
                         },
                         toggleNum(num) {
                             if (this.selectedNumbers.includes(num)) {
                                 this.selectedNumbers = this.selectedNumbers.filter(n => n !== num);
                             } else {
                                 this.selectedNumbers.push(num);
                             }
                             this.selectedNumbers.sort((a, b) => a - b);
                             this.generateLabel();
                         },
                         setRange(start, end) {
                             this.selectedNumbers = [];
                             for (let i = start; i <= end; i++) {
                                 this.selectedNumbers.push(i);
                             }
                             this.generateLabel();
                         },
                         generateLabel() {
                             if (this.selectedNumbers.length === 0) {
                                 this.terminLabel = 'Lintas Termin';
                             } else if (this.selectedNumbers.length === 1) {
                                 this.terminLabel = 'Termin ' + this.selectedNumbers[0];
                             } else if (this.selectedNumbers.length === 4) {
                                 this.terminLabel = 'Termin 1 - 4 (Sepanjang Semester)';
                             } else {
                                 const isContiguous = this.selectedNumbers.every((val, idx, arr) => idx === 0 || val === arr[idx - 1] + 1);
                                 if (isContiguous) {
                                     this.terminLabel = 'Termin ' + this.selectedNumbers[0] + ' - ' + this.selectedNumbers[this.selectedNumbers.length - 1];
                                 } else {
                                     this.terminLabel = 'Termin ' + this.selectedNumbers.join(', ');
                                 }
                             }
                         }
                     }">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            Perkiraan Periode Termin Modul <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[10px] text-slate-400 font-medium">Bisa multi-termin / antara termin</span>
                    </div>

                    <!-- Pilihan Ceklis Termin (Bisa Lebih Dari 1) -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-2">
                        <template x-for="n in [1, 2, 3, 4]" :key="n">
                            <button type="button" @click="toggleNum(n)"
                                    :class="selectedNumbers.includes(n) ? 'bg-brand-50 border-brand-500 text-brand-700 ring-1 ring-brand-500 shadow-2xs' : 'bg-slate-50 hover:bg-slate-100 border-slate-200 text-slate-700'"
                                    class="p-2.5 border rounded-xl font-bold text-xs flex items-center justify-between transition cursor-pointer text-left">
                                <span x-text="'Termin ' + n"></span>
                                <i class="bi" :class="selectedNumbers.includes(n) ? 'bi-check-circle-fill text-brand-600' : 'bi-circle text-slate-300'"></i>
                            </button>
                        </template>
                    </div>

                    <!-- Preset Cepat Rentang Termin -->
                    <div class="flex items-center gap-1.5 flex-wrap mb-2">
                        <span class="text-[11px] font-semibold text-slate-400">Pilihan Cepat:</span>
                        <button type="button" @click="setRange(1, 2)" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 border border-slate-200 transition">
                            Termin 1 - 2
                        </button>
                        <button type="button" @click="setRange(2, 3)" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 border border-slate-200 transition">
                            Termin 2 - 3
                        </button>
                        <button type="button" @click="setRange(3, 4)" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 border border-slate-200 transition">
                            Termin 3 - 4
                        </button>
                        <button type="button" @click="setRange(1, 4)" class="px-2 py-0.5 rounded-lg text-[11px] font-semibold bg-slate-100 hover:bg-brand-50 hover:text-brand-700 text-slate-600 border border-slate-200 transition">
                            Sepanjang Semester (1 - 4)
                        </button>
                    </div>

                    <!-- Label Hasil Penanda Termin (Bisa Diedit Manual) -->
                    <div class="relative">
                        <input type="text" name="termin" id="termin" x-model="terminLabel" required
                               placeholder="Contoh: Termin 2 - 3, Termin 4"
                               class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-400 text-xs">
                            <i class="bi bi-tag-fill text-brand-500"></i>
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">
                        Termin di sini hanya sebagai penanda perkiraan periode (misal: dapat berada di antara Termin 2 & 3). Penjadwalan riil tetap mengikuti tanggal kalender.
                    </p>
                </div>
                <input type="hidden" name="semester" id="semester" value="{{ old('semester', 'Semester ' . ($activeSemester ?? 'Ganjil')) }}">
                <input type="hidden" name="tahun_semester" id="tahun_semester" value="{{ old('tahun_semester', '') }}">
            </div>

            <!-- Warna Tampilan & Koordinator -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="warna" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Warna Event Kalender <span class="text-rose-500">*</span>
                    </label>
                    <div class="flex items-center gap-3">
                        <input type="color" name="warna" id="warna" value="{{ old('warna', '#ec4899') }}"
                               class="w-12 h-10 p-1 rounded-xl border border-slate-200 cursor-pointer">
                        <input type="text" id="warnaHex" readonly :value="document.getElementById('warna')?.value || '#ec4899'"
                               class="flex-1 px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-slate-700">
                    </div>
                </div>

                <!-- PJ Modul (Penanggung Jawab Modul - Bisa Lebih Dari 1 Orang) -->
                <div x-data="pjModulPicker(@js($dosens->map(fn($d) => ['id' => $d->id, 'kode' => $d->kode, 'nama' => $d->nama])), @js(old('pj_modul', '')))" 
                     class="relative">
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                            PJ Modul (Penanggung Jawab)
                        </label>
                        <span class="text-[10px] font-bold text-brand-600 bg-brand-50 border border-brand-200 px-2 py-0.5 rounded-full">
                            Bisa lebih dari 1 orang
                        </span>
                    </div>

                    <!-- Hidden Input untuk kirim string koma (contoh: "IF, EFI") -->
                    <input type="hidden" name="pj_modul" :value="selected.join(', ')">

                    <div class="space-y-2">
                        <!-- Trigger Dropdown Pencarian PJ Modul -->
                        <div class="relative">
                            <div @click="toggle()"
                                 role="button"
                                 tabindex="0"
                                 class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm flex items-center justify-between text-left transition cursor-pointer select-none hover:bg-white focus:outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10"
                                 :class="isOpen ? 'bg-white border-brand-500 ring-4 ring-brand-500/10' : 'bg-slate-50 hover:bg-white'">
                                <span class="text-slate-500 text-xs font-medium">+ Tambah PJ Modul dari Data Dosen...</span>
                                <i class="bi bi-chevron-down text-xs text-slate-400 transition-transform duration-200" :class="isOpen ? 'rotate-180 text-brand-600' : ''"></i>
                            </div>

                            <!-- Dropdown Panel Pencarian -->
                            <div x-cloak x-show="isOpen" @click.outside="isOpen = false"
                                 x-transition:enter="transition ease-out duration-100"
                                 x-transition:enter-start="transform opacity-0 scale-95"
                                 x-transition:enter-end="transform opacity-100 scale-100"
                                 x-transition:leave="transition ease-in duration-75"
                                 x-transition:leave-start="transform opacity-100 scale-100"
                                 x-transition:leave-end="transform opacity-0 scale-95"
                                 class="absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-xl border border-slate-200 p-2.5 z-50 space-y-2 max-h-64 overflow-hidden flex flex-col">
                                
                                <div class="relative shrink-0">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400 text-xs">
                                        <i class="bi bi-search"></i>
                                    </div>
                                    <input type="text" x-ref="pjSearchInput" x-model="search"
                                           placeholder="Ketik inisial atau nama dosen PJ Modul..."
                                           class="w-full pl-9 pr-7 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                                    <button type="button" x-show="search" @click="search = ''; $refs.pjSearchInput.focus()"
                                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 text-xs">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>

                                <div class="overflow-y-auto space-y-1 max-h-48 pr-0.5">
                                    <template x-for="d in filteredDosens" :key="d.id">
                                        <div @click="toggleDosen(d.kode)"
                                             class="p-2 rounded-xl text-xs cursor-pointer flex items-center justify-between transition hover:bg-slate-50 border border-transparent hover:border-slate-100"
                                             :class="isSelected(d.kode) ? 'bg-brand-50/80 border-brand-200 text-brand-900 font-bold' : 'text-slate-700'">
                                            <div class="flex items-center gap-2 truncate">
                                                <span class="font-mono text-[10px] px-1.5 py-0.5 rounded border shadow-2xs shrink-0"
                                                      :class="isSelected(d.kode) ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-100 text-slate-700 border-slate-200'"
                                                      x-text="'[' + d.kode + ']'"></span>
                                                <span class="truncate" x-text="d.nama"></span>
                                            </div>
                                            <i x-show="isSelected(d.kode)" class="bi bi-check-lg text-brand-600 font-bold ml-2 shrink-0"></i>
                                        </div>
                                    </template>
                                    <div x-show="filteredDosens.length === 0" class="py-3 text-center text-slate-400 italic text-xs">
                                        Tidak ada dosen cocok
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Badge Daftar PJ Modul Terpilih -->
                        <div x-show="selected.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                            <template x-for="(code, idx) in selected" :key="code">
                                <span class="inline-flex items-center gap-1.5 pl-2.5 pr-1.5 py-1 rounded-xl text-xs font-semibold bg-emerald-50 text-emerald-900 border border-emerald-200 shadow-2xs">
                                    <span class="font-bold text-emerald-700 font-mono text-[11px]" x-text="'[' + code + ']'"></span>
                                    <span class="truncate max-w-[180px]" x-text="getDosenName(code)"></span>
                                    <button type="button" @click="remove(code)" 
                                            class="w-4 h-4 rounded-md hover:bg-emerald-200/60 text-emerald-600 hover:text-emerald-900 flex items-center justify-center transition">
                                        <i class="bi bi-x text-xs"></i>
                                    </button>
                                </span>
                            </template>
                        </div>
                        <div x-show="selected.length === 0" class="text-[11px] text-slate-400 italic">
                            Belum ada PJ Modul dipilih.
                        </div>
                    </div>
                    <span class="text-[11px] text-slate-500 mt-1 block">
                        PJ Modul mengoordinasikan modul (bisa lebih dari 1 orang) dan belum tentu mengajar sesi jadwal.
                    </span>
                </div>
            </div>

            <!-- Keterangan Modul -->
            <div>
                <label for="keterangan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Keterangan Singkat
                </label>
                <textarea name="keterangan" id="keterangan" rows="2"
                          placeholder="Mencakup topik pembelajaran, target kompetensi, atau rincian blok..."
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">{{ old('keterangan') }}</textarea>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.moduls.index') }}" 
                   class="px-5 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
                    Simpan Modul
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const radioGanjil = document.querySelector('input[name="tipe_semester"][value="Ganjil"]');
    const radioGenap = document.querySelector('input[name="tipe_semester"][value="Genap"]');
    const semesterInput = document.getElementById('semester');
    const warnaInput = document.getElementById('warna');
    const warnaHex = document.getElementById('warnaHex');

    if (warnaInput && warnaHex) {
        warnaInput.addEventListener('input', function() {
            warnaHex.value = this.value;
        });
    }

    function syncSemester() {
        if (!semesterInput) return;
        const checked = document.querySelector('input[name="tipe_semester"]:checked');
        const val = checked ? checked.value : 'Ganjil';
        semesterInput.value = 'Semester ' + val;
    }

    if (radioGanjil) radioGanjil.addEventListener('change', syncSemester);
    if (radioGenap) radioGenap.addEventListener('change', syncSemester);
    syncSemester();
});

function pjModulPicker(dosenList, initialValue = '') {
    return {
        dosenList: dosenList || [],
        selected: initialValue ? initialValue.split(',').map(s => s.trim()).filter(Boolean) : [],
        search: '',
        isOpen: false,

        get filteredDosens() {
            if (!this.search.trim()) return this.dosenList;
            const q = this.search.toLowerCase().trim();
            return this.dosenList.filter(d => 
                (d.kode && d.kode.toLowerCase().includes(q)) ||
                (d.nama && d.nama.toLowerCase().includes(q))
            );
        },

        isSelected(kode) {
            return this.selected.some(c => c.toUpperCase() === kode.toUpperCase());
        },

        toggleDosen(kode) {
            if (this.isSelected(kode)) {
                this.remove(kode);
            } else {
                this.selected.push(kode);
            }
        },

        remove(kode) {
            this.selected = this.selected.filter(c => c.toUpperCase() !== kode.toUpperCase());
        },

        getDosenName(code) {
            const found = this.dosenList.find(d => d.kode.toUpperCase() === code.toUpperCase());
            return found ? found.nama : code;
        },

        toggle() {
            this.isOpen = !this.isOpen;
            if (this.isOpen) {
                this.search = '';
                this.$nextTick(() => {
                    if (this.$refs.pjSearchInput) this.$refs.pjSearchInput.focus();
                });
            }
        }
    };
}
</script>
@endpush
@endsection

