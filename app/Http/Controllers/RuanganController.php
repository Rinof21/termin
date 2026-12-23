<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RuanganController extends Controller
{
    /**
     * Tampilkan daftar master ruangan perkuliahan & laboratorium.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $tipeFilter = $request->query('tipe');
        $statusFilter = $request->query('status');

        $counts = [
            'total' => Ruangan::count(),
            'ruang_kuliah' => Ruangan::where('tipe', 'Ruang Kuliah')->count(),
            'laboratorium' => Ruangan::where('tipe', 'Laboratorium')->count(),
            'ruang_diskusi' => Ruangan::where('tipe', 'Ruang Diskusi')->count(),
            'aktif' => Ruangan::where('is_aktif', true)->count(),
        ];

        $tipes = Ruangan::distinct()->pluck('tipe')->filter()->values();

        $ruangans = Ruangan::query()
            ->when($search, function ($q, $search) {
                return $q->where(function ($sub) use ($search) {
                    $sub->where('nama', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->when($tipeFilter && $tipeFilter !== 'Semua', function ($q) use ($tipeFilter) {
                return $q->where('tipe', $tipeFilter);
            })
            ->when($statusFilter !== null && $statusFilter !== '' && $statusFilter !== 'Semua', function ($q) use ($statusFilter) {
                return $q->where('is_aktif', $statusFilter === 'aktif' || $statusFilter === '1');
            })
            ->orderBy('tipe', 'asc')
            ->orderBy('nama', 'asc')
            ->paginate(15)
            ->withQueryString();

        $usageMap = Ruangan::buildUsageMap($ruangans->getCollection());

        return view('admin.ruangans.index', compact(
            'ruangans',
            'counts',
            'tipes',
            'search',
            'tipeFilter',
            'statusFilter',
            'usageMap'
        ));
    }

    /**
     * Tampilkan form pembuatan data ruangan baru.
     */
    public function create()
    {
        $tipes = ['Ruang Kuliah', 'Laboratorium', 'Ruang Diskusi', 'Auditorium', 'Lainnya'];
        return view('admin.ruangans.create', compact('tipes'));
    }

    /**
     * Simpan ruangan baru ke basis data.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'nullable|string|max:50|unique:ruangans,kode',
            'tipe' => 'required|string|max:50',
            'kapasitas' => 'nullable|integer|min:1|max:2000',
            'lokasi' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:1000',
            'is_aktif' => 'nullable|boolean',
        ]);

        if (empty($validated['kode'])) {
            $words = preg_split('/\s+/', $validated['nama']);
            $initials = '';
            foreach ($words as $w) {
                $initials .= Str::upper(substr($w, 0, 1));
            }
            $baseKode = substr(preg_replace('/[^A-Za-z0-9]/', '', $initials), 0, 8);
            if (empty($baseKode)) {
                $baseKode = 'RNG';
            }
            $candidate = $baseKode;
            $counter = 1;
            while (Ruangan::where('kode', $candidate)->exists()) {
                $candidate = $baseKode . '-' . $counter;
                $counter++;
            }
            $validated['kode'] = $candidate;
        }

        $validated['is_aktif'] = $request->has('is_aktif') ? (bool)$request->is_aktif : true;

        $ruangan = Ruangan::create($validated);

        return redirect()->route('admin.ruangans.index')
            ->with('success', "Ruangan '{$ruangan->nama}' berhasil ditambahkan ke master data.");
    }

    /**
     * Tampilkan form pengubahan data ruangan.
     */
    public function edit(Ruangan $ruangan)
    {
        $tipes = ['Ruang Kuliah', 'Laboratorium', 'Ruang Diskusi', 'Auditorium', 'Lainnya'];
        return view('admin.ruangans.edit', compact('ruangan', 'tipes'));
    }

    /**
     * Perbarui data ruangan di basis data.
     */
    public function update(Request $request, Ruangan $ruangan)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:150',
            'kode' => 'nullable|string|max:50|unique:ruangans,kode,' . $ruangan->id,
            'tipe' => 'required|string|max:50',
            'kapasitas' => 'nullable|integer|min:1|max:2000',
            'lokasi' => 'nullable|string|max:100',
            'keterangan' => 'nullable|string|max:1000',
            'is_aktif' => 'nullable|boolean',
        ]);

        $validated['is_aktif'] = $request->has('is_aktif') ? (bool)$request->is_aktif : false;

        $ruangan->update($validated);

        return redirect()->route('admin.ruangans.index')
            ->with('success', "Data ruangan '{$ruangan->nama}' berhasil diperbarui.");
    }

    /**
     * Hapus data ruangan.
     */
    public function destroy(Ruangan $ruangan)
    {
        $nama = $ruangan->nama;
        $ruangan->delete();

        return redirect()->route('admin.ruangans.index')
            ->with('success', "Ruangan '{$nama}' berhasil dihapus dari sistem.");
    }

    /**
     * Hapus massal data ruangan terpilih.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:ruangans,id',
        ]);

        $count = count($request->ids);
        Ruangan::whereIn('id', $request->ids)->delete();

        return redirect()->route('admin.ruangans.index')
            ->with('success', "Berhasil menghapus {$count} data ruangan terpilih secara massal.");
    }
}

