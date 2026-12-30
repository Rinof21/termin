@extends('layouts.app', ['title' => 'Tambah Tipe Kegiatan'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <a href="{{ route('admin.tipe-kegiatans.index') }}" class="text-slate-400 hover:text-slate-600">Tipe Kegiatan</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Tambah</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tambah Tipe Kegiatan Baru</h1>
            <p class="text-sm text-slate-500 mt-0.5">Tambahkan opsi baru untuk dropdown Tipe / Bentuk Kegiatan.</p>
        </div>
        <a href="{{ route('admin.tipe-kegiatans.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 border border-slate-200 rounded-xl hover:bg-white bg-slate-50 transition">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 md:p-8">
        <form action="{{ route('admin.tipe-kegiatans.store') }}" method="POST" class="space-y-5">
            @csrf

            <div>
                <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Nama Tipe / Bentuk Kegiatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="nama" id="nama" value="{{ old('nama') }}" required maxlength="100"
                       placeholder="Contoh: Tutorial PjBL, Seminar, Responsi"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('nama') border-rose-300 @enderror">
                @error('nama')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="keterangan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Keterangan <span class="text-slate-400 font-normal normal-case">(opsional)</span>
                </label>
                <textarea name="keterangan" id="keterangan" rows="3" maxlength="500"
                          placeholder="Deskripsi singkat mengenai bentuk kegiatan ini..."
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('keterangan') border-rose-300 @enderror">{{ old('keterangan') }}</textarea>
                @error('keterangan')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label for="urutan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Urutan Tampil
                    </label>
                    <input type="number" name="urutan" id="urutan" value="{{ old('urutan', $nextUrutan) }}" min="0" max="9999"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition">
                </div>
                <div class="pt-5">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', 1) ? 'checked' : '' }}
                               class="w-4 h-4 rounded text-brand-600 border-slate-300 focus:ring-brand-500">
                        <span class="text-sm font-medium text-slate-700">Aktif (tampil di dropdown)</span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('admin.tipe-kegiatans.index') }}" class="px-5 py-2.5 text-sm font-medium text-slate-600 hover:text-slate-800 transition">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-sm font-semibold shadow-sm transition">
                    Simpan Tipe Kegiatan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
