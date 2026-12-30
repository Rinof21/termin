@extends('layouts.app', ['title' => 'Master Tipe Kegiatan'])

@section('breadcrumbs')
    <a href="{{ route('dashboard') }}" class="text-slate-400 hover:text-slate-600">Beranda</a>
    <span class="text-slate-400">/</span>
    <span class="text-slate-800 font-semibold">Tipe Kegiatan</span>
@endsection

@section('content')
<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Master Tipe / Bentuk Kegiatan</h1>
            <p class="text-sm text-slate-500 mt-0.5">Kelola daftar opsi bentuk kegiatan perkuliahan yang tampil di form Jadwal Kuliah dan Mata Kuliah Modul.</p>
        </div>
        <a href="{{ route('admin.tipe-kegiatans.create') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 active:bg-brand-800 text-white rounded-xl text-sm font-semibold shadow-sm transition shrink-0">
            <i class="bi bi-plus-lg"></i>
            <span>Tambah Tipe Kegiatan</span>
        </a>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-3 gap-3 sm:gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-lg shrink-0">
                <i class="bi bi-tags"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Total Tipe</span>
                <span class="text-xl font-bold text-slate-900">{{ $counts['total'] }}</span>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="bi bi-check-circle"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Aktif</span>
                <span class="text-xl font-bold text-emerald-700">{{ $counts['aktif'] }}</span>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center text-lg shrink-0">
                <i class="bi bi-pause-circle"></i>
            </div>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Nonaktif</span>
                <span class="text-xl font-bold text-slate-600">{{ $counts['nonaktif'] }}</span>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.tipe-kegiatans.index') }}" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="bi bi-search text-xs"></i>
                </div>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Cari nama atau keterangan tipe kegiatan..."
                       class="w-full pl-10 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-900 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition">
            </div>
            <select name="status" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none focus:border-brand-500 transition">
                <option value="Semua" {{ ($statusFilter ?? 'Semua') === 'Semua' ? 'selected' : '' }}>Semua Status</option>
                <option value="aktif" {{ ($statusFilter ?? '') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ ($statusFilter ?? '') === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
            </select>
            @if($search || ($statusFilter && $statusFilter !== 'Semua'))
                <a href="{{ route('admin.tipe-kegiatans.index') }}"
                   class="inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 bg-slate-50 border border-slate-200 rounded-xl hover:bg-slate-100 transition">
                    Reset
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Daftar Tipe Kegiatan -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-500 font-bold">
                    <tr>
                        <th class="px-5 py-3.5 w-16 text-center">Urutan</th>
                        <th class="px-5 py-3.5">Nama Tipe / Bentuk Kegiatan</th>
                        <th class="px-5 py-3.5">Keterkaitan Data</th>
                        <th class="px-5 py-3.5 w-28 text-center">Status</th>
                        <th class="px-5 py-3.5 w-32 text-right">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tipeKegiatans as $item)
                        @php
                            $usage = $usageMap[(int) $item->id] ?? ['is_linked' => false, 'total' => 0, 'details' => []];
                            $deleteHtml = '';
                            if (!empty($usage['is_linked'])) {
                                $detailListHtml = collect($usage['details'])->map(fn($d) => '<li>' . e($d) . '</li>')->implode('');
                                $deleteHtml = '<div class="text-left text-sm space-y-2">'
                                    . '<p>Tipe kegiatan <strong>' . e($item->nama) . '</strong> sedang digunakan oleh:</p>'
                                    . '<ul class="list-disc pl-5 text-amber-800 bg-amber-50 border border-amber-200 rounded-xl py-2 pr-3 space-y-1 text-xs">' . $detailListHtml . '</ul>'
                                    . '<p class="text-xs text-slate-600">Menghapus dari master hanya menghilangkan opsi dari dropdown; teks pada jadwal &amp; mata kuliah lama tetap tersimpan.</p>'
                                    . '</div>';
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-center font-mono text-xs text-slate-500 font-semibold">
                                {{ $item->urutan }}
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-slate-900">{{ $item->nama }}</div>
                                @if($item->keterangan)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $item->keterangan }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @if(!empty($usage['is_linked']))
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($usage['details'] as $detail)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-semibold">
                                                {{ $detail }}
                                            </span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">Belum digunakan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-center">
                                @if($item->is_aktif)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('admin.tipe-kegiatans.edit', $item->id) }}"
                                       class="p-2 text-slate-500 hover:text-brand-600 hover:bg-brand-50 rounded-lg transition"
                                       title="Ubah Tipe Kegiatan">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <form action="{{ route('admin.tipe-kegiatans.destroy', $item->id) }}" method="POST" class="inline"
                                          @if(!empty($usage['is_linked']))
                                              data-confirm-title="Tipe Kegiatan Sedang Digunakan"
                                              data-confirm-html="{{ $deleteHtml }}"
                                              data-confirm-btn="Ya, Tetap Hapus"
                                          @else
                                              data-confirm="Apakah Anda yakin ingin menghapus tipe kegiatan '{{ $item->nama }}'?"
                                          @endif>
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="p-2 text-slate-500 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
                                                title="Hapus Tipe Kegiatan">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                                <i class="bi bi-tags text-3xl block mb-2 text-slate-300"></i>
                                Belum ada tipe kegiatan yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
