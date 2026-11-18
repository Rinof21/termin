@extends('layouts.app')

@section('title', 'Edit Modul Katalog Master')

@section('breadcrumbs')
    <div class="flex items-center gap-2 text-xs font-semibold text-slate-400">
        <a href="{{ route('dashboard') }}" class="hover:text-brand-600 transition">Beranda</a>
        <i class="bi bi-chevron-right text-[10px]"></i>
        <a href="{{ route('admin.master-moduls.index') }}" class="hover:text-brand-600 transition">Katalog Master Modul</a>
        <i class="bi bi-chevron-right text-[10px]"></i>
        <span class="text-slate-700">Edit Modul</span>
    </div>
@endsection

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-black tracking-tight text-slate-900">Edit Modul Katalog Master</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Perbarui data modul master kurikulum kedokteran.
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">
        <form action="{{ route('admin.master-moduls.update', $masterModul) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Kode & Nama Modul -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="kode" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Kode Modul <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="kode" id="kode" value="{{ old('kode', $masterModul->kode) }}" required
                           placeholder="Contoh: BM1, ETN"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition uppercase">
                    @error('kode')
                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="nama" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Nama Modul Kurikulum <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" name="nama" id="nama" value="{{ old('nama', $masterModul->nama) }}" required
                           placeholder="Contoh: Ilmu Biomedis Dasar, Sistem Kardiovaskular"
                           class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">
                    @error('nama')
                        <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Warna Tema Blok Modul -->
            <div>
                <label for="warna" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Warna Tema Blok Modul
                </label>
                <div class="flex items-center gap-3">
                    <input type="color" name="warna" id="warna" value="{{ old('warna', $masterModul->warna ?: '#0284c7') }}"
                           class="w-10 h-10 rounded-xl border border-slate-200 cursor-pointer p-0.5 bg-slate-50">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        @foreach(['#0284c7', '#ec4899', '#f97316', '#84cc16', '#8b5cf6', '#06b6d4', '#eab308', '#10b981'] as $c)
                            <button type="button" 
                                    onclick="document.getElementById('warna').value = '{{ $c }}'"
                                    class="w-6 h-6 rounded-lg border border-white shadow-2xs hover:scale-110 transition"
                                    style="background-color: {{ $c }};"></button>
                        @endforeach
                    </div>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">Warna ini digunakan sebagai penanda blok visual pada kalender perkuliahan dan matriks jadwal.</p>
            </div>

            <!-- Keterangan / Deskripsi -->
            <div>
                <label for="keterangan" class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    Keterangan / Deskripsi Modul (Opsional)
                </label>
                <textarea name="keterangan" id="keterangan" rows="3"
                          placeholder="Deskripsi singkat topik modul atau capaian pembelajaran..."
                          class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition">{{ old('keterangan', $masterModul->keterangan) }}</textarea>
                @error('keterangan')
                    <p class="text-rose-600 text-[11px] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <a href="{{ route('admin.master-moduls.index') }}" 
                   class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl text-xs font-semibold transition">
                    Batal
                </a>
                <button type="submit" 
                        class="px-5 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-xs font-semibold shadow-xs transition">
                    Perbarui Modul Katalog
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

