<?php

namespace App\Http\Controllers;

use App\Models\Jadwal;
use App\Models\MataKuliah;
use App\Models\TipeKegiatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TipeKegiatanController extends Controller
{
    /**
     * Tampilkan daftar master tipe / bentuk kegiatan perkuliahan.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $statusFilter = $request->query('status');

        $counts = [
            'total' => TipeKegiatan::count(),
            'aktif' => TipeKegiatan::where('is_aktif', true)->count(),
            'nonaktif' => TipeKegiatan::where('is_aktif', false)->count(),
        ];

        $tipeKegiatans = TipeKegiatan::query()
            ->when($search, function ($q, $search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->when($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'Semua', function ($q) use ($statusFilter) {
                return $q->where('is_aktif', $statusFilter === 'aktif' || $statusFilter === '1');
            })
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $usageMap = TipeKegiatan::buildUsageMap($tipeKegiatans);

        return view('admin.tipe_kegiatans.index', compact(
            'tipeKegiatans',
            'usageMap',
            'counts',
            'search',
            'statusFilter'
        ));
    }

    /**
     * Tampilkan form tambah tipe kegiatan baru.
     */
    public function create()
    {
        $nextUrutan = ((int) TipeKegiatan::max('urutan')) + 1;
        return view('admin.tipe_kegiatans.create', compact('nextUrutan'));
    }

    /**
     * Simpan tipe kegiatan baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:tipe_kegiatans,nama'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $validated['nama'] = trim($validated['nama']);
        $validated['urutan'] = $validated['urutan'] ?? (((int) TipeKegiatan::max('urutan')) + 1);
        $validated['is_aktif'] = $request->boolean('is_aktif', true);

        TipeKegiatan::create($validated);

        return redirect()->route('admin.tipe-kegiatans.index')
            ->with('success', "Tipe kegiatan '{$validated['nama']}' berhasil ditambahkan.");
    }

    /**
     * Tampilkan form ubah tipe kegiatan.
     */
    public function edit(TipeKegiatan $tipeKegiatan)
    {
        $usage = $tipeKegiatan->getUsageSummary();
        return view('admin.tipe_kegiatans.edit', compact('tipeKegiatan', 'usage'));
    }

    /**
     * Perbarui tipe kegiatan (dan sinkronkan nama pada jadwal/mata kuliah jika nama berubah).
     */
    public function update(Request $request, TipeKegiatan $tipeKegiatan)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('tipe_kegiatans', 'nama')->ignore($tipeKegiatan->id)],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'urutan' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $oldNama = $tipeKegiatan->nama;
        $newNama = trim($validated['nama']);
        $validated['nama'] = $newNama;
        $validated['urutan'] = $validated['urutan'] ?? $tipeKegiatan->urutan;
        $validated['is_aktif'] = $request->boolean('is_aktif');

        $tipeKegiatan->update($validated);

        // Sinkronkan perubahan nama ke tabel jadwals dan mata_kuliahs
        if ($oldNama !== $newNama) {
            Jadwal::withTrashed()->where('tipe_kegiatan', $oldNama)->update(['tipe_kegiatan' => $newNama]);
            MataKuliah::where('tipe_kegiatan', $oldNama)->update(['tipe_kegiatan' => $newNama]);
        }

        return redirect()->route('admin.tipe-kegiatans.index')
            ->with('success', "Tipe kegiatan '{$newNama}' berhasil diperbarui.");
    }

    /**
     * Hapus tipe kegiatan.
     */
    public function destroy(TipeKegiatan $tipeKegiatan)
    {
        $nama = $tipeKegiatan->nama;
        $usage = $tipeKegiatan->getUsageSummary();

        $tipeKegiatan->delete();

        $msg = "Tipe kegiatan '{$nama}' berhasil dihapus dari daftar master.";
        if ($usage['is_linked']) {
            $msg .= ' Data jadwal/mata kuliah yang sudah memakai teks tersebut tetap tersimpan.';
        }

        return redirect()->route('admin.tipe-kegiatans.index')
            ->with('success', $msg);
    }
}
