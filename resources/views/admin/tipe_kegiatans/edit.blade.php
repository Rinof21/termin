@extends('layouts.app', ['title' => 'Ubah Tipe Kegiatan'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <a href="{{ route('admin.tipe-kegiatans.index') }}" class="text-slate-400 hover:text-slate-600">Tipe Kegiatan</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Ubah</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ubah Tipe Kegiatan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Perubahan nama otomatis disinkronkan ke jadwal &amp; mata kuliah terkait.</p>
        </div>
        <a href="{{ route('admin.tipe-kegiatans.index') }}"
           class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-slate-600 hover:text-slate-900 border border-slate-200 rounded-xl hover:bg-white bg-slate-50 transition">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali</span>
        </a>
    </div>

    @if(!empty($usage['is_linked']))
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-3 text-xs">
            <i class="bi bi-info-circle-fill text-amber-600 text-base shrink-0 mt-0.5"></i>
            <div>
                <span class="font-bold block">Tipe kegiatan ini sedang digunakan</span>
                <p class="mt-0.5">
                    Tertaut pada: {{ implode(', ', $usage['details']) }}. Jika nama diubah, seluruh data terkait akan ikut diperbarui otomatis.
                </p>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6 md:p-8">
        <form action="{{ route('admin.tipe-kegiatans.update', $tipeKegiatan->id) }}" method="POST" class="space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="nama" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Nama Tipe / Bentuk Kegiatan <span class="text-rose-500">*</span>
                </label>
                <input type="text" name="nama" id="nama" value="{{ old('nama', $tipeKegiatan->nama) }}" required maxlength="100"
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
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition @error('keterangan') border-rose-300 @enderror">{{ old('keterangan', $tipeKegiatan->keterangan) }}</textarea>
                @error('keterangan')
                    <p class="mt-1 text-xs text-rose-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                <div>
                    <label for="urutan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Urutan Tampil
                    </label>
                    <input type="number" name="urutan" id="urutan" value="{{ old('urutan', $tipeKegiatan->urutan) }}" min="0" max="9999"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-500/10 transition">
                </div>
                <div class="pt-5">
                    <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                        <input type="hidden" name="is_aktif" value="0">
                        <input type="checkbox" name="is_aktif" value="1" {{ old('is_aktif', $tipeKegiatan->is_aktif) ? 'checked' : '' }}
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
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
