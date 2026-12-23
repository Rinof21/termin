<?php

namespace App\Http\Controllers;

use App\Models\MasterModul;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class MasterModulController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:lihat-modul', only: ['index', 'show']),
            new Middleware('permission:tambah-modul', only: ['create', 'store']),
            new Middleware('permission:ubah-modul', only: ['edit', 'update']),
            new Middleware('permission:hapus-modul', only: ['destroy', 'bulkDelete']),
        ];
    }

    /**
     * Tampilkan daftar katalog master modul kurikulum.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');

        $masterModuls = MasterModul::withCount('moduls')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('kode', 'like', "%{$search}%")
                      ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode', 'asc')
            ->paginate(12)
            ->withQueryString();

        $usageMap = MasterModul::buildUsageMap($masterModuls->getCollection());

        return view('admin.master_moduls.index', compact('masterModuls', 'search', 'usageMap'));
    }

    /**
     * Form tambah master modul baru ke katalog.
     */
    public function create()
    {
        return view('admin.master_moduls.create');
    }

    /**
     * Simpan master modul baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => 'required|string|max:50|unique:master_moduls,kode',
            'nama' => 'required|string|max:255',
            'warna' => 'nullable|string|max:20',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $validated['warna'] = $validated['warna'] ?: '#0284c7';

        $masterModul = MasterModul::create($validated);

        return redirect()->route('admin.master-moduls.index')
            ->with('success', "Modul {$masterModul->nama} ({$masterModul->kode}) berhasil ditambahkan ke Katalog Master.");
    }

    /**
     * Form edit data master modul.
     */
    public function edit(MasterModul $masterModul)
    {
        return view('admin.master_moduls.edit', compact('masterModul'));
    }

    /**
     * Perbarui data master modul.
     */
    public function update(Request $request, MasterModul $masterModul)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('master_moduls', 'kode')->ignore($masterModul->id)],
            'nama' => 'required|string|max:255',
            'warna' => 'nullable|string|max:20',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $validated['warna'] = $validated['warna'] ?: '#0284c7';

        $masterModul->update($validated);

        return redirect()->route('admin.master-moduls.index')
            ->with('success', "Modul {$masterModul->nama} ({$masterModul->kode}) berhasil diperbarui.");
    }

    /**
     * Hapus master modul.
     */
    public function destroy(MasterModul $masterModul)
    {
        $count = $masterModul->moduls()->count();
        $nama = $masterModul->nama;
        $kode = $masterModul->kode;

        $masterModul->delete();

        $info = $count > 0 ? " ({$count} plotting semester terkait dilepas tautannya)" : "";

        return redirect()->route('admin.master-moduls.index')
            ->with('success', "Modul {$nama} ({$kode}) berhasil dihapus dari Katalog Master{$info}.");
    }

    /**
     * Hapus beberapa master modul sekaligus.
     */
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:master_moduls,id',
        ]);

        $linkedPlottingCount = \App\Models\Modul::whereIn('master_modul_id', $request->ids)->count();
        $count = MasterModul::whereIn('id', $request->ids)->delete();

        $info = $linkedPlottingCount > 0 ? " ({$linkedPlottingCount} plotting semester terkait dilepas tautannya)" : "";

        return redirect()->route('admin.master-moduls.index')
            ->with('success', "{$count} modul berhasil dihapus dari Katalog Master{$info}.");
    }
}

