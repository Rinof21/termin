<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\MasterModul;
use App\Models\MataKuliah;
use App\Models\Modul;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class ModulController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:lihat-modul', only: ['index', 'show']),
            new Middleware('permission:tambah-modul', only: ['create', 'store', 'storeFromKatalog', 'duplicate', 'copyFromYear']),
            new Middleware('permission:ubah-modul', only: ['edit', 'update']),
            new Middleware('permission:hapus-modul', only: ['destroy']),
        ];
    }

    /**
     * Tampilkan daftar modul pembelajaran kedokteran.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $activeSemester = AcademicContext::getActiveSemester();
        $activeTahunAjaran = AcademicContext::getActiveTahunAjaran();
        $tipeFilter = $request->query('tipe', $activeSemester);

        // Ambil seluruh daftar tahun ajaran dari Semester & Modul
        $daftarTahunAjaran = Semester::orderBy('tahun_ajaran', 'desc')
            ->pluck('tahun_ajaran')
            ->merge(Modul::whereNotNull('tahun_ajaran')->pluck('tahun_ajaran'))
            ->filter()
            ->unique()
            ->values();

        if ($daftarTahunAjaran->isEmpty()) {
            $daftarTahunAjaran = collect([$activeTahunAjaran]);
        }

        // Default filter tahun ajaran mengikuti sesi aktif header (AcademicContext)
        $tahunAjaranFilter = AcademicContext::isSessionFiltered() 
            ? $activeTahunAjaran 
            : $request->query('tahun_ajaran', $activeTahunAjaran);

        $baseCount = Modul::when($tahunAjaranFilter && $tahunAjaranFilter !== 'Semua', function ($q) use ($tahunAjaranFilter) {
            return $q->where(function ($sub) use ($tahunAjaranFilter) {
                $sub->where('tahun_ajaran', $tahunAjaranFilter)
                    ->orWhere(function ($fallback) use ($tahunAjaranFilter) {
                        $fallback->whereNull('tahun_ajaran')
                                 ->where('semester', 'like', "%{$tahunAjaranFilter}%");
                    });
            });
        });

        $counts = [
            'Semua' => (clone $baseCount)->count(),
            'Ganjil' => (clone $baseCount)->where('tipe_semester', 'Ganjil')->count(),
            'Genap' => (clone $baseCount)->where('tipe_semester', 'Genap')->count(),
        ];

        $moduls = Modul::with('koordinator')
            ->withCount([
                'jadwals' => function ($jq) use ($tahunAjaranFilter) {
                    if ($tahunAjaranFilter && $tahunAjaranFilter !== 'Semua') {
                        $year = substr($tahunAjaranFilter, 0, 4);
                        $nextYear = substr($tahunAjaranFilter, 5, 4) ?: ($year + 1);
                        $jq->where(function ($d) use ($year, $nextYear) {
                            $d->whereYear('tanggal', $year)
                              ->orWhereYear('tanggal', $nextYear);
                        });
                    }
                },
                'mataKuliahs'
            ])
            ->when($tahunAjaranFilter && $tahunAjaranFilter !== 'Semua', function ($query) use ($tahunAjaranFilter) {
                return $query->where(function ($q) use ($tahunAjaranFilter) {
                    $q->where('tahun_ajaran', $tahunAjaranFilter)
                      ->orWhere(function ($fallback) use ($tahunAjaranFilter) {
                          $fallback->whereNull('tahun_ajaran')
                                   ->where('semester', 'like', "%{$tahunAjaranFilter}%");
                      });
                });
            })
            ->when($tipeFilter && $tipeFilter !== 'Semua', function ($query) use ($tipeFilter) {
                return $query->where('tipe_semester', $tipeFilter);
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('kode', 'like', "%{$search}%")
                      ->orWhere('termin', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        // Ambil daftar seluruh modul di katalog master untuk modal 'Tambah Modul dari Katalog'
        $masterModuls = MasterModul::orderBy('nama')->get();
        $existingModulsInYear = Modul::when($tahunAjaranFilter && $tahunAjaranFilter !== 'Semua', function ($q) use ($tahunAjaranFilter) {
                $q->where('tahun_ajaran', $tahunAjaranFilter);
            })
            ->get(['id', 'master_modul_id', 'kode', 'nama', 'tipe_semester', 'termin', 'tahun_ajaran']);

        $usageMap = Modul::buildUsageMap($moduls->getCollection());

        return view('admin.moduls.index', compact(
            'moduls', 'search', 'activeSemester', 'tipeFilter', 'counts',
            'daftarTahunAjaran', 'tahunAjaranFilter', 'activeTahunAjaran',
            'masterModuls', 'existingModulsInYear', 'usageMap'
        ));
    }

    /**
     * Tampilkan form tambah modul.
     */
    public function create(Request $request)
    {
        $dosens = Dosen::orderBy('nama')->get();
        $termins = Termin::orderBy('nomor')->get();
        $masterModuls = MasterModul::orderBy('nama')->get();
        $selectedMasterModul = null;

        if ($request->has('master_modul_id')) {
            $selectedMasterModul = MasterModul::find($request->query('master_modul_id'));
        }

        $activeSemester = AcademicContext::getActiveSemester();
        $activeTahunSemester = AcademicContext::getActiveTahunSemester();
        $activeTermin = AcademicContext::getActiveTermin();
        $activeTahunAjaran = AcademicContext::getActiveTahunAjaran();

        $daftarTahunAjaran = Semester::orderBy('tahun_ajaran', 'desc')
            ->pluck('tahun_ajaran')
            ->filter()
            ->unique()
            ->values();

        if ($daftarTahunAjaran->isEmpty()) {
            $daftarTahunAjaran = collect([$activeTahunAjaran]);
        }

        return view('admin.moduls.create', compact(
            'dosens', 'termins', 'masterModuls', 'selectedMasterModul',
            'activeSemester', 'activeTahunSemester', 'activeTermin', 'activeTahunAjaran', 'daftarTahunAjaran'
        ));
    }

    /**
     * Simpan data modul baru.
     */
    public function store(Request $request)
    {
        $activeSemesterModel = Semester::getActive();
        $activeTahunAjaran = $activeSemesterModel?->tahun_ajaran ?? '2026/2027';
        $targetTahunAjaran = $request->input('tahun_ajaran') ?: $activeTahunAjaran;

        $validated = $request->validate([
            'master_modul_id' => ['nullable', 'exists:master_moduls,id'],
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('moduls', 'kode')->where(fn($q) => $q->where('tahun_ajaran', $targetTahunAjaran)),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'tipe_semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['nullable', 'string', 'max:30'],
            'tahun_semester' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'string', 'max:100'],
            'termin' => ['nullable', 'string', 'max:50'],
            'termin_id' => ['nullable', 'exists:termins,id'],
            'warna' => ['required', 'string', 'max:20'],
            'koordinator_id' => ['nullable', 'exists:dosens,id'],
            'pj_modul' => ['nullable'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));

        // Otomatis kaitkan ke Katalog Master Modul atau buatkan baru jika belum ada
        if (empty($validated['master_modul_id'])) {
            $master = MasterModul::firstOrCreate(
                ['kode' => $validated['kode']],
                [
                    'nama' => $validated['nama'],
                    'warna' => $validated['warna'],
                    'keterangan' => $validated['keterangan'] ?? null,
                ]
            );
            $validated['master_modul_id'] = $master->id;
        }

        if (empty($validated['tahun_ajaran'])) {
            $validated['tahun_ajaran'] = $activeTahunAjaran;
        }

        if (empty($validated['semester'])) {
            $validated['semester'] = 'Semester ' . $validated['tipe_semester'];
        }

        // Normalisasi format pj_modul (bisa array atau string)
        if (isset($validated['pj_modul'])) {
            if (is_array($validated['pj_modul'])) {
                $validated['pj_modul'] = implode(', ', array_filter(array_map('trim', $validated['pj_modul'])));
            } else {
                $validated['pj_modul'] = trim($validated['pj_modul']);
            }

            // Sinkronkan koordinator_id dengan dosen pertama dari daftar PJ Modul
            if (!empty($validated['pj_modul'])) {
                $firstKode = explode(',', $validated['pj_modul'])[0] ?? '';
                $firstKode = trim($firstKode);
                $firstDosen = Dosen::where('kode', $firstKode)->first() ?: Dosen::where('id', $firstKode)->first();
                if ($firstDosen) {
                    $validated['koordinator_id'] = $firstDosen->id;
                }
            }
        } elseif (!empty($validated['koordinator_id'])) {
            $kd = Dosen::find($validated['koordinator_id']);
            if ($kd && $kd->kode) {
                $validated['pj_modul'] = $kd->kode;
            }
        }

        if (empty($validated['termin'])) {
            $validated['termin'] = 'Termin 4';
        }

        if (empty($validated['termin_id']) && !empty($validated['termin'])) {
            preg_match('/\d+/', $validated['termin'], $matches);
            $num = $matches[0] ?? 4;
            $t = Termin::where('tipe_semester', $validated['tipe_semester'])
                ->where('nomor', (int) $num)
                ->first();
            if ($t) {
                $validated['termin_id'] = $t->id;
                if (empty($validated['tahun_semester']) && $t->tahun_semester) {
                    $validated['tahun_semester'] = $t->tahun_semester;
                }
            }
        }

        if (empty($validated['tahun_semester'])) {
            $validated['tahun_semester'] = '2026.' . ($validated['tipe_semester'] === 'Genap' ? '2' : '1');
        }

        Modul::create($validated);

        return redirect()->route('admin.moduls.index')
            ->with('success', 'Modul kedokteran berhasil ditambahkan.');
    }

    /**
     * Tampilkan form ubah modul.
     */
    public function edit(Modul $modul)
    {
        $dosens = Dosen::orderBy('nama')->get();
        $termins = Termin::orderBy('nomor')->get();
        $masterModuls = MasterModul::orderBy('nama')->get();
        $activeSemester = AcademicContext::getActiveSemester();
        $activeTahunSemester = AcademicContext::getActiveTahunSemester();
        $activeTermin = AcademicContext::getActiveTermin();
        $activeTahunAjaran = AcademicContext::getActiveTahunAjaran();

        $daftarTahunAjaran = Semester::orderBy('tahun_ajaran', 'desc')
            ->pluck('tahun_ajaran')
            ->merge(Modul::whereNotNull('tahun_ajaran')->pluck('tahun_ajaran'))
            ->filter()
            ->unique()
            ->values();

        if ($daftarTahunAjaran->isEmpty()) {
            $daftarTahunAjaran = collect([$activeTahunAjaran]);
        }

        return view('admin.moduls.edit', compact('modul', 'dosens', 'termins', 'masterModuls', 'activeSemester', 'activeTahunSemester', 'activeTermin', 'activeTahunAjaran', 'daftarTahunAjaran'));
    }

    /**
     * Perbarui data modul.
     */
    public function update(Request $request, Modul $modul)
    {
        $activeSemesterModel = Semester::getActive();
        $activeTahunAjaran = $activeSemesterModel?->tahun_ajaran ?? '2026/2027';
        $targetTahunAjaran = $request->input('tahun_ajaran') ?: ($modul->tahun_ajaran ?: $activeTahunAjaran);

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:30',
                Rule::unique('moduls', 'kode')
                    ->where(fn($q) => $q->where('tahun_ajaran', $targetTahunAjaran))
                    ->ignore($modul->id),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'tipe_semester' => ['required', 'in:Ganjil,Genap'],
            'tahun_ajaran' => ['nullable', 'string', 'max:30'],
            'tahun_semester' => ['nullable', 'string', 'max:20'],
            'semester' => ['nullable', 'string', 'max:100'],
            'termin' => ['nullable', 'string', 'max:50'],
            'termin_id' => ['nullable', 'exists:termins,id'],
            'warna' => ['required', 'string', 'max:20'],
            'koordinator_id' => ['nullable', 'exists:dosens,id'],
            'pj_modul' => ['nullable'],
            'keterangan' => ['nullable', 'string'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));

        if (empty($validated['semester'])) {
            $validated['semester'] = 'Semester ' . $validated['tipe_semester'];
        }

        // Normalisasi format pj_modul (bisa array atau string)
        if (isset($validated['pj_modul'])) {
            if (is_array($validated['pj_modul'])) {
                $validated['pj_modul'] = implode(', ', array_filter(array_map('trim', $validated['pj_modul'])));
            } else {
                $validated['pj_modul'] = trim($validated['pj_modul']);
            }

            // Sinkronkan koordinator_id dengan dosen pertama dari daftar PJ Modul
            if (!empty($validated['pj_modul'])) {
                $firstKode = explode(',', $validated['pj_modul'])[0] ?? '';
                $firstKode = trim($firstKode);
                $firstDosen = Dosen::where('kode', $firstKode)->first() ?: Dosen::where('id', $firstKode)->first();
                if ($firstDosen) {
                    $validated['koordinator_id'] = $firstDosen->id;
                }
            }
        } elseif (!empty($validated['koordinator_id'])) {
            $kd = Dosen::find($validated['koordinator_id']);
            if ($kd && $kd->kode) {
                $validated['pj_modul'] = $kd->kode;
            }
        }

        if (empty($validated['termin'])) {
            $validated['termin'] = $modul->termin ?: 'Termin 4';
        }

        if (empty($validated['termin_id']) && !empty($validated['termin'])) {
            preg_match('/\d+/', $validated['termin'], $matches);
            $num = $matches[0] ?? 4;
            $t = Termin::where('tipe_semester', $validated['tipe_semester'])
                ->where('nomor', (int) $num)
                ->first();
            if ($t) {
                $validated['termin_id'] = $t->id;
                if (empty($validated['tahun_semester']) && $t->tahun_semester) {
                    $validated['tahun_semester'] = $t->tahun_semester;
                }
            }
        }

        if (empty($validated['tahun_semester'])) {
            $validated['tahun_semester'] = '2026.' . ($validated['tipe_semester'] === 'Genap' ? '2' : '1');
        }

        $modul->update($validated);

        return redirect()->route('admin.moduls.index')
            ->with('success', 'Data modul berhasil diperbarui.');
    }

    /**
     * Ganti semester & tahun semester aktif sistem (contoh: 2026.1, 2026.2, 2027.1, 2027.2 atau Ganjil/Genap).
     */
    public function switchSemester(Request $request)
    {
        $validated = $request->validate([
            'semester' => ['nullable', 'in:Ganjil,Genap'],
            'tahun_semester' => ['nullable', 'string', 'max:20'],
        ]);

        if (!empty($validated['tahun_semester'])) {
            $kode = trim($validated['tahun_semester']);
            Setting::setActiveTahunSemester($kode);
            $tipe = Setting::getActiveSemester();
        } else {
            $tipe = $validated['semester'] ?? 'Ganjil';
            $kode = '2026.' . ($tipe === 'Genap' ? '2' : '1');
            Setting::setActiveTahunSemester($kode);
        }

        // Sinkronkan termin aktif yang sesuai
        $termin = Termin::where(function ($q) use ($kode, $tipe) {
                $q->where('tahun_semester', $kode)
                  ->orWhere('tipe_semester', $tipe);
            })
            ->where('nomor', 4)
            ->first()
            ?: Termin::where('tipe_semester', $tipe)->first();

        if ($termin) {
            Termin::setActive($termin);
        }

        $label = Setting::formatTahunSemester($kode);

        return back()->with('success', "Tahun Semester aktif berhasil diubah menjadi: {$label}. Seluruh modul & jadwal termin disesuaikan.");
    }

    /**
     * Duplikat modul beserta seluruh mata kuliah di dalamnya.
     */
    public function duplicate(Modul $modul)
    {
        // Tentukan kode unik untuk modul hasil duplikasi
        $baseKode = $modul->kode . '_COPY';
        $newKode = $baseKode;
        $counter = 1;
        while (Modul::where('kode', $newKode)->exists()) {
            $counter++;
            $newKode = $baseKode . $counter;
        }

        // Tentukan nama untuk modul baru
        $newNama = $modul->nama . ' (Salinan)';

        // Buat modul baru
        $newModul = Modul::create([
            'kode' => $newKode,
            'nama' => $newNama,
            'semester' => $modul->semester,
            'tipe_semester' => $modul->tipe_semester,
            'tahun_ajaran' => $modul->tahun_ajaran,
            'tahun_semester' => $modul->tahun_semester,
            'termin' => $modul->termin,
            'termin_id' => $modul->termin_id,
            'warna' => $modul->warna,
            'koordinator_id' => $modul->koordinator_id,
            'pj_modul' => $modul->pj_modul,
            'keterangan' => $modul->keterangan,
        ]);

        // Duplikat semua mata kuliah yang ada di modul sumber
        $copiedCount = 0;
        foreach ($modul->mataKuliahs as $mk) {
            MataKuliah::create([
                'modul_id' => $newModul->id,
                'kode' => $newModul->kode,
                'nama' => $mk->nama,
                'tipe_kegiatan' => $mk->tipe_kegiatan,
                'dosen_id' => $mk->dosen_id,
                'dosen_pendamping' => $mk->dosen_pendamping,
                'beban_jam' => $mk->beban_jam,
                'ruangan' => $mk->ruangan,
                'deskripsi' => $mk->deskripsi,
            ]);
            $copiedCount++;
        }

        $msg = "Modul '{$newModul->nama}' berhasil diduplikat [Kode: {$newModul->kode}]";
        if ($copiedCount > 0) {
            $msg .= " beserta {$copiedCount} materi mata kuliah.";
        } else {
            $msg .= ".";
        }

        return redirect()->route('admin.moduls.index')->with('success', $msg);
    }

    /**
     * Salin seluruh modul (beserta materi mata kuliah) dari tahun ajaran sumber ke tahun ajaran tujuan.
     */
    public function copyFromYear(Request $request)
    {
        $validated = $request->validate([
            'source_tahun_ajaran' => ['required', 'string'],
            'target_tahun_ajaran' => ['required', 'string'],
            'include_mata_kuliah' => ['nullable'],
        ]);

        $srcYear = trim($validated['source_tahun_ajaran']);
        $tgtYear = trim($validated['target_tahun_ajaran']);
        $includeMataKuliah = $request->has('include_mata_kuliah');

        if ($srcYear === $tgtYear) {
            return back()->with('error', 'Tahun ajaran sumber dan tujuan tidak boleh sama.');
        }

        $sourceModuls = Modul::where(function ($q) use ($srcYear) {
                $q->where('tahun_ajaran', $srcYear)
                  ->orWhere('semester', 'like', "%{$srcYear}%");
            })
            ->with('mataKuliahs')
            ->get();

        if ($sourceModuls->isEmpty()) {
            return back()->with('error', "Tidak ada data modul yang ditemukan di Tahun Ajaran {$srcYear}.");
        }

        $copiedCount = 0;
        $skippedCount = 0;
        $copiedMkCount = 0;

        foreach ($sourceModuls as $src) {
            $exists = Modul::where('kode', $src->kode)
                ->where('tahun_ajaran', $tgtYear)
                ->exists();

            if ($exists) {
                $skippedCount++;
                continue;
            }

            $newModul = Modul::create([
                'kode' => $src->kode,
                'nama' => $src->nama,
                'tipe_semester' => $src->tipe_semester,
                'tahun_ajaran' => $tgtYear,
                'tahun_semester' => $src->tahun_semester,
                'semester' => 'Semester ' . $src->tipe_semester,
                'termin' => $src->termin,
                'termin_id' => $src->termin_id,
                'warna' => $src->warna,
                'koordinator_id' => $src->koordinator_id,
                'pj_modul' => $src->pj_modul,
                'keterangan' => $src->keterangan,
            ]);
            $copiedCount++;

            if ($includeMataKuliah) {
                foreach ($src->mataKuliahs as $mk) {
                    MataKuliah::create([
                        'modul_id' => $newModul->id,
                        'kode' => $newModul->kode,
                        'nama' => $mk->nama,
                        'tipe_kegiatan' => $mk->tipe_kegiatan,
                        'dosen_id' => $mk->dosen_id,
                        'dosen_pendamping' => $mk->dosen_pendamping,
                        'beban_jam' => $mk->beban_jam,
                        'ruangan' => $mk->ruangan,
                        'deskripsi' => $mk->deskripsi,
                    ]);
                    $copiedMkCount++;
                }
            }
        }

        $msg = "Berhasil menyalin {$copiedCount} modul";
        if ($copiedMkCount > 0) {
            $msg .= " beserta {$copiedMkCount} materi mata kuliah";
        }
        $msg .= " ke Tahun Ajaran {$tgtYear}!";

        if ($skippedCount > 0) {
            $msg .= " ({$skippedCount} modul dilewati karena kode modul sudah ada).";
        }

        return redirect()->route('admin.moduls.index', ['tahun_ajaran' => $tgtYear])
            ->with('success', $msg);
    }

    /**
     * Buka satu atau beberapa modul langsung dari Katalog Master ke semester dan tahun ajaran berjalan.
     */
    public function storeFromKatalog(Request $request)
    {
        $validated = $request->validate([
            'master_modul_ids' => 'required|array|min:1',
            'master_modul_ids.*' => 'exists:master_moduls,id',
            'tahun_ajaran' => 'required|string',
            'tipe_semester' => 'required|in:Ganjil,Genap',
            'termin' => 'required|string',
        ]);

        $tahunAjaran = $validated['tahun_ajaran'];
        $tipeSemester = $validated['tipe_semester'];
        $terminStr = $validated['termin'];

        // Cari termin_id yang bersesuaian jika ada
        preg_match('/(?:Termin\s*)?([1-4])/i', $terminStr, $matches);
        $firstNum = isset($matches[1]) ? (int)$matches[1] : 4;
        $terminModel = Termin::where('tipe_semester', $tipeSemester)->where('nomor', $firstNum)->first()
            ?: Termin::where('nomor', $firstNum)->first();
        $terminId = $terminModel ? $terminModel->id : null;

        $createdCount = 0;
        $skipped = [];

        foreach ($validated['master_modul_ids'] as $mId) {
            $master = MasterModul::find($mId);
            if (!$master) continue;

            // Cek apakah modul dengan kode ini sudah ada di tahun ajaran & semester yang sama
            $exists = Modul::where('kode', $master->kode)
                ->where('tipe_semester', $tipeSemester)
                ->where('tahun_ajaran', $tahunAjaran)
                ->first();

            if ($exists) {
                $skipped[] = $master->nama;
                continue;
            }

            Modul::create([
                'master_modul_id' => $master->id,
                'kode' => $master->kode,
                'nama' => $master->nama,
                'warna' => $master->warna ?? '#3b82f6',
                'tipe_semester' => $tipeSemester,
                'semester' => "Semester {$tipeSemester} {$tahunAjaran}",
                'tahun_ajaran' => $tahunAjaran,
                'tahun_semester' => null,
                'termin' => $terminStr,
                'termin_id' => $terminId,
                'keterangan' => $master->keterangan,
            ]);

            $createdCount++;
        }

        if ($createdCount === 0 && !empty($skipped)) {
            return redirect()->route('admin.moduls.index', ['tahun_ajaran' => $tahunAjaran, 'tipe' => $tipeSemester])
                ->with('warning', 'Modul terpilih (' . implode(', ', $skipped) . ') sudah ada di Semester ' . $tipeSemester . ' T.A. ' . $tahunAjaran . '.');
        }

        $message = "Berhasil menambahkan {$createdCount} modul dari Katalog ke Semester {$tipeSemester} T.A. {$tahunAjaran}!";
        if (!empty($skipped)) {
            $message .= ' (' . count($skipped) . ' modul dilewati karena sudah ada).';
        }

        return redirect()->route('admin.moduls.index', ['tahun_ajaran' => $tahunAjaran, 'tipe' => $tipeSemester])
            ->with('success', $message);
    }

    /**
     * Hapus data modul.
     */
    public function destroy(Modul $modul)
    {
        if ($modul->jadwals()->count() > 0) {
            return back()->with('error', 'Modul tidak dapat dihapus karena masih memiliki jadwal kuliah yang terhubung.');
        }

        $modul->delete();

        return redirect()->route('admin.moduls.index')
            ->with('success', 'Modul berhasil dihapus.');
    }
}

