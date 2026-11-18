@extends('layouts.app', ['title' => 'Ubah Data Ruangan'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <a href="{{ route('admin.ruangans.index') }}" class="text-slate-400 hover:text-slate-600">Data Ruangan</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Ubah</span>
@endsection

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header Halaman -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ubah Data Ruangan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Perbarui informasi ruangan {{ $ruangan->nama }}</p>
        </div>
        <a href="{{ route('admin.ruangans.index') }}" 
           class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-600 bg-white border border-slate-200 rounded-xl hover:bg-slate-50 transition shadow-2xs">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    <!-- Form Kartu Ubah Ruangan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 sm:p-8">
        <form action="{{ route('admin.ruangans.update', $ruangan) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Nama Ruangan & Kode Ruangan -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-8">
                    <label for="nama" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Nama Ruangan <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" id="nama" value="{{ old('nama', $ruangan->nama) }}" required
                           placeholder="Contoh: Ruang Kuliah A.1.12 atau Laboratorium Mikroskopik D.2.5"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('nama') border-rose-400 bg-rose-50/30 @enderror">
                    @error('nama')
                        <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-4">
                    <label for="kode" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kode / Inisial Ruangan
                    </label>
                    <input type="text" name="kode" id="kode" value="{{ old('kode', $ruangan->kode) }}"
                           placeholder="Contoh: RK-A112"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono font-bold uppercase text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('kode') border-rose-400 bg-rose-50/30 @enderror">
                    @error('kode')
                        <p class="mt-1 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Tipe Ruangan & Kapasitas -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-7">
                    <label for="tipe" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tipe Ruangan <span class="text-rose-500">*</span>
                    </label>
                    <select name="tipe" id="tipe" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('tipe') border-rose-400 @enderror">
                        @foreach($tipes as $t)
                            <option value="{{ $t }}" {{ old('tipe', $ruangan->tipe) === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                    @error('tipe')
                        <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="md:col-span-5">
                    <label for="kapasitas" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Kapasitas Mahasiswa (Kursi)
                    </label>
                    <input type="number" name="kapasitas" id="kapasitas" value="{{ old('kapasitas', $ruangan->kapasitas) }}" min="1" max="2000"
                           placeholder="50"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('kapasitas') border-rose-400 @enderror">
                    @error('kapasitas')
                        <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Lokasi / Gedung -->
            <div>
                <label for="lokasi" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Lokasi / Gedung & Lantai
                </label>
                <input type="text" name="lokasi" id="lokasi" value="{{ old('lokasi', $ruangan->lokasi) }}"
                       placeholder="Contoh: Gedung A Lantai 1, Gedung D Lantai 2, atau Gedung CBT Center"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('lokasi') border-rose-400 @enderror">
                @error('lokasi')
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Keterangan Fasilitas / Kegunaan -->
            <div>
                <label for="keterangan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Keterangan Fasilitas / Peruntukan (Opsional)
                </label>
                <textarea name="keterangan" id="keterangan" rows="3"
                          placeholder="Contoh: Digunakan untuk praktikum Anatomi, dilengkapi proyektor, AC, dan mikroskop binokuler."
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('keterangan') border-rose-400 @enderror">{{ old('keterangan', $ruangan->keterangan) }}</textarea>
                @error('keterangan')
                    <p class="mt-1.5 text-xs text-rose-500 font-medium">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status Aktif -->
            <div class="pt-2">
                <label class="flex items-center gap-3 cursor-pointer select-none">
                    <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $ruangan->is_aktif ? '1' : '0') == '1' ? 'checked' : '' }}
                           class="w-4 h-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500/20 cursor-pointer">
                    <span class="text-sm font-semibold text-slate-800">Ruangan Aktif (dapat dipilih untuk jadwal perkuliahan)</span>
                </label>
            </div>

            <!-- Tombol Aksi -->
            <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.ruangans.index') }}" 
                   class="px-5 py-2.5 text-sm font-semibold text-slate-600 hover:text-slate-800 transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-sm font-bold shadow-sm transition flex items-center gap-2">
                    <i class="bi bi-check-lg"></i>
                    <span>Perbarui Ruangan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

