<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\JadwalHistory;
use App\Models\MataKuliah;
use App\Models\Modul;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;
use App\Models\TipeKegiatan;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class JadwalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:lihat-jadwal', only: ['index', 'table', 'matrix', 'events', 'show', 'modulesForDate', 'checkConflictApi']),
            new Middleware('permission:tambah-jadwal', only: ['create', 'store']),
            new Middleware('permission:ubah-jadwal', only: ['edit', 'update', 'move']),
            new Middleware('permission:hapus-jadwal', only: ['destroy', 'bulkDelete', 'restore', 'forceDelete', 'bulkRestore', 'bulkForceDelete', 'emptyTrash']),
        ];
    }

    /**
     * Tampilan Kalender FullCalendar.js interaktif.
     */
    public function index(Request $request)
    {
        $todayStr = Carbon::today()->format('Y-m-d');
        $tanggal = $request->query('tanggal') ?: $todayStr;

        $activeSemester = AcademicContext::getActiveSemester();
        $semesterFilter = $request->query('semester', 'Semua');
        if (!in_array($semesterFilter, ['Semua', 'Ganjil', 'Genap'], true)) {
            $semesterFilter = 'Semua';
        }

        $activeTermin = AcademicContext::getActiveTermin();
        $activeTahunAjaran = AcademicContext::getTahunAjaranForDate($tanggal) ?: AcademicContext::getActiveTahunAjaran();
        $targetTermin = AcademicContext::getTerminForDate($tanggal, $semesterFilter, $activeTahunAjaran) ?: $activeTermin;
        $daftarMinggu = $targetTermin ? $targetTermin->daftar_minggu : [];

        // Modul yang tampil disesuaikan dengan tahun ajaran, semester, dan termin pada tanggal berjalan
        $moduls = AcademicContext::getModulsForDate($tanggal, $semesterFilter, $targetTermin);
        $dosens = Dosen::orderBy('nama')->get();
        $ruangans = Ruangan::getFilterOptions();
        $kelompoks = Jadwal::when($semesterFilter !== 'Semua', function ($query) use ($semesterFilter, $activeTahunAjaran) {
                $query->whereHas('modul', function ($q) use ($semesterFilter, $activeTahunAjaran) {
                    $q->where('tipe_semester', $semesterFilter);
                    if ($activeTahunAjaran) {
                        $q->where(function ($mq) use ($activeTahunAjaran) {
                            $mq->where('tahun_ajaran', $activeTahunAjaran)->orWhereNull('tahun_ajaran');
                        });
                    }
                });
            })
            ->whereNotNull('kelompok')
            ->distinct()
            ->pluck('kelompok')
            ->all();

        return view('admin.jadwals.calendar', compact(
            'moduls',
            'dosens',
            'ruangans',
            'kelompoks',
            'activeSemester',
            'semesterFilter',
            'activeTahunAjaran',
            'activeTermin',
            'daftarMinggu',
            'tanggal'
        ));
    }

    /**
     * Tampilan Tabel / List Jadwal Lengkap dengan Paginasi & Pencarian.
     */
    public function table(Request $request)
    {
        $search = $request->query('search');
        $modulId = $request->query('modul_id');
        $dosenId = $request->query('dosen_id');
        $ruangan = $request->query('ruangan');
        $tanggal = $request->query('tanggal');
        $activeSemester = AcademicContext::getActiveSemester();
        $semesterFilter = $request->query('semester', $activeSemester);
        $status = $request->query('status', 'active');

        // Jumlah jadwal aktif dan yang berada di kotak sampah (soft deleted)
        $activeCount = Jadwal::when($semesterFilter && $semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
            return $query->whereHas('modul', function ($q) use ($semesterFilter) {
                $q->where('tipe_semester', $semesterFilter);
            });
        })->count();

        $trashCount = Jadwal::onlyTrashed()
            ->when($semesterFilter && $semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
                return $query->whereHas('modul', function ($q) use ($semesterFilter) {
                    $q->where('tipe_semester', $semesterFilter);
                });
            })->count();

        $baseQuery = $status === 'trash'
            ? Jadwal::onlyTrashed()->with('modul', 'dosen')
            : Jadwal::with('modul', 'dosen');

        $jadwals = $baseQuery
            ->when($semesterFilter && $semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
                return $query->whereHas('modul', function ($q) use ($semesterFilter) {
                    $q->where('tipe_semester', $semesterFilter);
                });
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama_kuliah', 'like', "%{$search}%")
                      ->orWhere('ruangan', 'like', "%{$search}%")
                      ->orWhere('kelompok', 'like', "%{$search}%")
                      ->orWhere('dosen_pendamping', 'like', "%{$search}%")
                      ->orWhereHas('dosen', function ($dq) use ($search) {
                          $dq->where('nama', 'like', "%{$search}%")
                             ->orWhere('kode', 'like', "%{$search}%");
                      });
                });
            })
            ->when($modulId, function ($query, $modulId) {
                return $query->where('modul_id', $modulId);
            })
            ->when($dosenId, function ($query, $dosenId) {
                return $query->forDosen($dosenId);
            })
            ->when($ruangan, function ($query, $ruangan) {
                return $query->where('ruangan', $ruangan);
            })
            ->when($tanggal, function ($query, $tanggal) {
                return $query->whereDate('tanggal', $tanggal);
            })
            ->orderBy($status === 'trash' ? 'deleted_at' : 'tanggal', 'desc')
            ->orderBy('jam_mulai', 'asc')
            ->paginate(15)
            ->withQueryString();

        $moduls = AcademicContext::getModulsForDate($tanggal, $semesterFilter);

        $dosens = Dosen::orderBy('nama')->get();
        $ruangans = Ruangan::getFilterOptions();

        return view('admin.jadwals.index', compact(
            'jadwals', 'moduls', 'dosens', 'ruangans', 'search', 'modulId', 'dosenId', 'ruangan', 'tanggal', 
            'activeSemester', 'semesterFilter', 'status', 'activeCount', 'trashCount'
        ));
    }

    /**
     * Tampilan Matriks Jadwal Kuliah Spreadsheet (Baris atas Nama Modul / Kelompok).
     */
    public function matrix(Request $request)
    {
        \Carbon\Carbon::setLocale('id');
        app()->setLocale('id');

        $activeSemester = AcademicContext::getActiveSemester();
        $semesterFilter = $request->query('semester', $activeSemester);
        $terminId = $request->query('termin_id');
        // Default tercentang: Pisah kolom per kelompok A.1 / A.2
        $splitKelompok = $request->boolean('split_kelompok', true);
        // Sembunyikan kolom modul/kelompok yang tidak memiliki jadwal pada hari terpilih
        $hideEmpty = $request->boolean('hide_empty', false);

        $daySlugMap = [
            Carbon::MONDAY => 'senin',
            Carbon::TUESDAY => 'selasa',
            Carbon::WEDNESDAY => 'rabu',
            Carbon::THURSDAY => 'kamis',
            Carbon::FRIDAY => 'jumat',
            Carbon::SATURDAY => 'sabtu',
            Carbon::SUNDAY => 'senin',
        ];

        // 1. Periksa apakah ada parameter tanggal (misal dari klik kalender / navigasi tanggal)
        $targetDateStr = null;
        $targetDateObj = null;
        if ($request->filled('tanggal')) {
            try {
                $targetDateObj = Carbon::parse($request->query('tanggal'));
                $targetDateStr = $targetDateObj->format('Y-m-d');
                $detectedSemester = AcademicContext::getSemesterTipeForDate($targetDateStr);
                if ($detectedSemester && !$request->has('semester')) {
                    $semesterFilter = $detectedSemester;
                }
            } catch (\Exception $e) {}
        }

        // 2. Tentukan Termin:
        // Prioritas 1: Berdasarkan targetDateStr jika ada (mencari termin yang menaungi tanggal ini dan semester terpilih)
        $currentTermin = null;
        if ($targetDateStr) {
            $currentTermin = \App\Models\Termin::where('tanggal_mulai', '<=', $targetDateStr)
                ->where('tanggal_selesai', '>=', $targetDateStr)
                ->where('tipe_semester', $semesterFilter)
                ->orderByDesc('is_aktif')
                ->first();

            if (!$currentTermin) {
                $currentTermin = \App\Models\Termin::where('tanggal_mulai', '<=', $targetDateStr)
                    ->where('tanggal_selesai', '>=', $targetDateStr)
                    ->orderByDesc('is_aktif')
                    ->first();
                if ($currentTermin && !$request->has('semester')) {
                    $semesterFilter = $currentTermin->tipe_semester;
                }
            }

            if ($currentTermin) {
                $terminId = $currentTermin->id;
            }
        }

        // Prioritas 2: Berdasarkan termin_id jika diberikan
        if (!$currentTermin && $terminId) {
            $currentTermin = \App\Models\Termin::find($terminId);
            if ($currentTermin) {
                $semesterFilter = $currentTermin->tipe_semester;
            }
        }

        // Prioritas 3: Default termin aktif pada semester terpilih
        if (!$currentTermin) {
            $currentTermin = \App\Models\Termin::where('tipe_semester', $semesterFilter)
                ->where('is_aktif', true)
                ->first()
                ?: \App\Models\Termin::where('tipe_semester', $semesterFilter)->first();
            if ($currentTermin) {
                $terminId = $currentTermin->id;
            }
        }

        $termins = \App\Models\Termin::where('tipe_semester', $semesterFilter)->orderBy('nomor')->get();

        // 3. Ambil Daftar Minggu dari termin yang terpilih
        $daftarMinggu = $currentTermin ? $currentTermin->daftar_minggu : [];
        if (empty($daftarMinggu)) {
            $startFallback = $targetDateObj ? (clone $targetDateObj)->startOfWeek(Carbon::MONDAY) : Carbon::now()->startOfWeek(Carbon::MONDAY);
            for ($i = 1; $i <= 6; $i++) {
                $ws = (clone $startFallback)->addWeeks($i - 1);
                $we = (clone $ws)->addDays(5);
                $daftarMinggu[] = [
                    'nomor' => $i,
                    'label' => 'Minggu ' . $i,
                    'tanggal_mulai' => $ws->format('Y-m-d'),
                    'tanggal_selesai' => $we->format('Y-m-d'),
                    'rentang' => $ws->translatedFormat('d M') . ' - ' . $we->translatedFormat('d M Y'),
                ];
            }
        }

        // 4. Deteksi tanggal hari ini (today) jika hari ini berada di termin ini
        $today = Carbon::today();
        $todayDateStr = $today->format('Y-m-d');

        $defaultMingguNomor = 1;
        $defaultHariSlug = 'senin';
        $todayInTermin = false;

        foreach ($daftarMinggu as $m) {
            if ($todayDateStr >= $m['tanggal_mulai'] && $todayDateStr <= $m['tanggal_selesai']) {
                $defaultMingguNomor = (int) $m['nomor'];
                $defaultHariSlug = $daySlugMap[$today->dayOfWeek] ?? 'senin';
                $todayInTermin = true;
                break;
            }
        }

        // 5. Tentukan nomor minggu aktif
        if ($request->has('minggu')) {
            $mingguNomor = (int) $request->query('minggu');
        } elseif ($targetDateStr) {
            $mingguNomor = 1;
            foreach ($daftarMinggu as $m) {
                if ($targetDateStr >= $m['tanggal_mulai'] && $targetDateStr <= $m['tanggal_selesai']) {
                    $mingguNomor = (int) $m['nomor'];
                    break;
                }
            }
        } else {
            $mingguNomor = $defaultMingguNomor;
        }

        // 6. Tentukan hari aktif
        if ($request->has('hari')) {
            $hariSlug = $request->query('hari');
        } elseif ($targetDateObj && !$request->has('hari')) {
            $hariSlug = $daySlugMap[$targetDateObj->dayOfWeek] ?? 'senin';
        } elseif ($mingguNomor === $defaultMingguNomor && $todayInTermin) {
            $hariSlug = $defaultHariSlug;
        } else {
            $hariSlug = 'senin';
        }

        $selectedMinggu = collect($daftarMinggu)->firstWhere('nomor', $mingguNomor) ?: $daftarMinggu[0];
        $weekStartDate = Carbon::parse($selectedMinggu['tanggal_mulai']);

        // 6 Hari Perkuliahan (Senin s/d Sabtu)
        $days = [];
        $dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', "Jum'at", 'Sabtu'];
        foreach ($dayNames as $idx => $dName) {
            $dateObj = (clone $weekStartDate)->addDays($idx);
            $slug = strtolower(str_replace("'", "", $dName));
            $isToday = ($dateObj->format('Y-m-d') === $todayDateStr);
            $days[] = [
                'index' => $idx,
                'slug' => $slug,
                'nama' => $dName,
                'date' => $dateObj->format('Y-m-d'),
                'formatted' => $dateObj->translatedFormat('l, d F Y'),
                'short_date' => $dateObj->translatedFormat('d M'),
                'is_today' => $isToday,
            ];
        }

        $selectedDay = collect($days)->firstWhere('slug', $hariSlug) ?: $days[0];
        $selectedDate = $selectedDay['date'];

        // Ambil modul-modul sesuai termin & tahun ajaran tanggal terpilih
        $moduls = AcademicContext::getModulsForDate($selectedDate, $semesterFilter, $currentTermin);

        // Susun Kolom Matriks: 1 Modul = 1 Kolom Murni (Persis sesuai jumlah data modul di aplikasi)
        $columns = [];
        foreach ($moduls as $m) {
            if ($splitKelompok) {
                // Hanya jika opsi 'Pisah Kolom' dicentang oleh user
                $kelompoksInDb = Jadwal::where('modul_id', $m->id)
                    ->whereNotNull('kelompok')
                    ->whereNotIn('kelompok', ['Semua Kelompok', 'Semua', ''])
                    ->distinct()
                    ->pluck('kelompok')
                    ->filter(function ($k) {
                        $k = trim($k);
                        // Abaikan gabungan seperti 'A.1 & A.2', 'A.1/A.2', 'A.1 dan A.2' agar tidak membuat kolom ketiga yang redundan
                        return !str_contains($k, '&') && !str_contains($k, '/') && !str_contains(strtolower($k), 'dan');
                    })
                    ->values()
                    ->all();

                if (!empty($kelompoksInDb)) {
                    if (in_array('A.1', $kelompoksInDb) && !in_array('A.2', $kelompoksInDb)) {
                        $kelompoksInDb[] = 'A.2';
                    }
                    sort($kelompoksInDb);
                    foreach ($kelompoksInDb as $grp) {
                        $columns[] = [
                            'id' => 'modul_' . $m->id . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $grp),
                            'modul_id' => $m->id,
                            'modul' => $m,
                            'kelompok' => $grp,
                            'nama' => $m->nama . ' (' . $grp . ')',
                            'kode' => $m->kode,
                            'warna' => $m->warna ?: '#4f46e5',
                        ];
                    }
                    continue;
                }
            }

            // Default: 1 Modul = 1 Kolom Murni
            $columns[] = [
                'id' => 'modul_' . $m->id,
                'modul_id' => $m->id,
                'modul' => $m,
                'kelompok' => null,
                'nama' => $m->nama,
                'kode' => $m->kode,
                'warna' => $m->warna ?: '#4f46e5',
            ];
        }

        // 9 Sesi Standar Kurikulum S1 Kedokteran
        $timeSlots = [
            ['sesi' => 1, 'mulai' => '07:30', 'selesai' => '08:20', 'label' => '07.30 - 08.20'],
            ['sesi' => 2, 'mulai' => '08:20', 'selesai' => '09:10', 'label' => '08.20 - 09.10'],
            ['sesi' => 3, 'mulai' => '09:10', 'selesai' => '10:00', 'label' => '09.10 - 10.00'],
            ['sesi' => 4, 'mulai' => '10:10', 'selesai' => '11:00', 'label' => '10.10 - 11.00'],
            ['sesi' => 5, 'mulai' => '11:00', 'selesai' => '11:50', 'label' => '11.00 - 11.50'],
            ['sesi' => 6, 'mulai' => '13:00', 'selesai' => '13:50', 'label' => '13.00 - 13.50'],
            ['sesi' => 7, 'mulai' => '13:50', 'selesai' => '14:40', 'label' => '13.50 - 14.40'],
            ['sesi' => 8, 'mulai' => '14:40', 'selesai' => '15:30', 'label' => '14.40 - 15.30'],
            ['sesi' => 9, 'mulai' => '15:30', 'selesai' => '16:20', 'label' => '15.30 - 16.20'],
        ];

        // Ambil Jadwal pada tanggal terpilih
        $jadwalsOnDate = Jadwal::with(['modul', 'dosen', 'mataKuliah'])
            ->whereDate('tanggal', $selectedDate)
            ->get();

        // Pemetaan Grid: $grid[slot_idx][col_idx]
        $grid = [];
        $occupied = []; // [slot_idx][col_idx] => true jika sudah di-cover oleh rowspan/colspan sebelumnya

        $numSlots = count($timeSlots);
        $numCols = count($columns);

        for ($s = 0; $s < $numSlots; $s++) {
            $slot = $timeSlots[$s];
            $slotMulai = substr($slot['mulai'], 0, 5);
            $slotSelesai = substr($slot['selesai'], 0, 5);

            for ($c = 0; $c < $numCols; $c++) {
                if (isset($occupied[$s][$c])) {
                    $grid[$s][$c] = [
                        'type' => 'spanned',
                    ];
                    continue;
                }

                $col = $columns[$c];

                // Cari jadwal yang cocok dengan kolom ini dan slot ini
                $matchedJadwal = null;
                foreach ($jadwalsOnDate as $j) {
                    if ($j->modul_id != $col['modul_id']) {
                        continue;
                    }

                    // Cocokkan kelompok
                    if (!empty($col['kelompok'])) {
                        $jKelompok = trim($j->kelompok ?? '');
                        if (!empty($jKelompok) && 
                            $jKelompok !== 'Semua Kelompok' && 
                            $jKelompok !== 'Semua' && 
                            stripos($jKelompok, $col['kelompok']) === false) {
                            continue;
                        }
                    }

                    // Cocokkan waktu (overlap)
                    $jMulai = substr($j->jam_mulai, 0, 5);
                    $jSelesai = substr($j->jam_selesai, 0, 5);

                    if ($jMulai < $slotSelesai && $jSelesai > $slotMulai) {
                        $matchedJadwal = $j;
                        break;
                    }
                }

                if ($matchedJadwal) {
                    // Hitung rowspan
                    $rowspan = 1;
                    $maxSlotIndex = ($s < 5) ? 4 : 8; // Jangan tembus ISHOMA
                    for ($nextS = $s + 1; $nextS <= $maxSlotIndex; $nextS++) {
                        $nextSlot = $timeSlots[$nextS];
                        $nextMulai = substr($nextSlot['mulai'], 0, 5);
                        $nextSelesai = substr($nextSlot['selesai'], 0, 5);

                        $jMulai = substr($matchedJadwal->jam_mulai, 0, 5);
                        $jSelesai = substr($matchedJadwal->jam_selesai, 0, 5);

                        if ($jMulai < $nextSelesai && $jSelesai > $nextMulai) {
                            $rowspan++;
                            $occupied[$nextS][$c] = true;
                        } else {
                            break;
                        }
                    }

                    // Cek colspan (jika kolom berikutnya milik modul yang sama dan memiliki jadwal yang sama)
                    $colspan = 1;
                    if ($c + 1 < $numCols) {
                        $nextCol = $columns[$c + 1];
                        if ($nextCol['modul_id'] == $col['modul_id']) {
                            $jKelompok = trim($matchedJadwal->kelompok ?? '');
                            if (empty($jKelompok) || $jKelompok === 'Semua Kelompok' || stripos($jKelompok, '&') !== false) {
                                $colspan = 2;
                                $occupied[$s][$c + 1] = true;
                                for ($k = 1; $k < $rowspan; $k++) {
                                    $occupied[$s + $k][$c + 1] = true;
                                }
                            }
                        }
                    }

                    $grid[$s][$c] = [
                        'type' => 'event',
                        'jadwal' => $matchedJadwal,
                        'rowspan' => $rowspan,
                        'colspan' => $colspan,
                        'modul' => $col['modul'],
                    ];
                } else {
                    $grid[$s][$c] = [
                        'type' => 'empty',
                        'rowspan' => 1,
                        'colspan' => 1,
                        'modul' => $col['modul'],
                        'kelompok' => $col['kelompok'],
                        'slot' => $slot,
                    ];
                }
            }
        }

        // Hitung & saring kolom kosong jika opsi Sembunyikan Jadwal Kosong aktif
        $hiddenEmptyCount = 0;
        if ($hideEmpty && !empty($columns)) {
            $activeColIndices = [];
            for ($c = 0; $c < $numCols; $c++) {
                $hasContent = false;
                for ($s = 0; $s < $numSlots; $s++) {
                    $cellType = $grid[$s][$c]['type'] ?? 'empty';
                    if ($cellType === 'event' || $cellType === 'spanned') {
                        $hasContent = true;
                        break;
                    }
                }
                if ($hasContent) {
                    $activeColIndices[] = $c;
                } else {
                    $hiddenEmptyCount++;
                }
            }

            $filteredColumns = [];
            $filteredGrid = [];
            foreach ($activeColIndices as $newIdx => $oldIdx) {
                $filteredColumns[$newIdx] = $columns[$oldIdx];
                for ($s = 0; $s < $numSlots; $s++) {
                    $filteredGrid[$s][$newIdx] = $grid[$s][$oldIdx];
                }
            }
            $columns = $filteredColumns;
            $grid = $filteredGrid;
        }

        $dosens = Dosen::orderBy('nama')->get();

        return view('admin.jadwals.matrix', compact(
            'activeSemester',
            'semesterFilter',
            'currentTermin',
            'termins',
            'daftarMinggu',
            'selectedMinggu',
            'mingguNomor',
            'days',
            'selectedDay',
            'hariSlug',
            'selectedDate',
            'columns',
            'timeSlots',
            'grid',
            'jadwalsOnDate',
            'moduls',
            'dosens',
            'splitKelompok',
            'hideEmpty',
            'hiddenEmptyCount'
        ));
    }

    /**
     * JSON Endpoint untuk FullCalendar.js
     */
    public function events(Request $request)
    {
        $activeSemester = AcademicContext::getActiveSemester();
        $semesterParam = $request->query('semester');
        if ($semesterParam !== null && $semesterParam !== '') {
            $semesterFilter = in_array($semesterParam, ['Semua', 'Ganjil', 'Genap'], true) ? $semesterParam : 'Semua';
        } else {
            // Pertahankan perilaku default API (terfilter semester aktif) jika param semester tidak dikirim
            $semesterFilter = $activeSemester;
        }
        $modulId = $request->query('modul_id');
        $dosenId = $request->query('dosen_id');
        $kelompok = $request->query('kelompok');
        $ruangan = $request->query('ruangan');
        $start = $request->query('start');
        $end = $request->query('end');

        $referenceDate = $start ? Carbon::parse($start)->addDays(15)->format('Y-m-d') : date('Y-m-d');
        $tahunAjaran = AcademicContext::getTahunAjaranForDate($referenceDate) ?: AcademicContext::getActiveTahunAjaran();

        $jadwals = Jadwal::with('modul', 'dosen')
            ->when($start, function ($q, $start) {
                return $q->whereDate('tanggal', '>=', substr($start, 0, 10));
            })
            ->when($end, function ($q, $end) {
                return $q->whereDate('tanggal', '<=', substr($end, 0, 10));
            })
            ->when(!$modulId && $semesterFilter !== 'Semua', function ($query) use ($semesterFilter, $tahunAjaran, $semesterParam) {
                return $query->whereHas('modul', function ($q) use ($semesterFilter, $tahunAjaran, $semesterParam) {
                    $q->where('tipe_semester', $semesterFilter);
                    // Jika param semester eksplisit dikirim, jangan memotong lintas tahun ajaran saat kalender digeser
                    if (!$semesterParam && $tahunAjaran) {
                        $q->where(function ($mq) use ($tahunAjaran) {
                            $mq->where('tahun_ajaran', $tahunAjaran)->orWhereNull('tahun_ajaran');
                        });
                    }
                });
            })
            ->when($modulId, function ($query, $modulId) {
                return $query->where('modul_id', $modulId);
            })
            ->when($dosenId, function ($query, $dosenId) {
                return $query->forDosen($dosenId);
            })
            ->when($kelompok, function ($query, $kelompok) {
                return $query->where('kelompok', $kelompok);
            })
            ->when($ruangan, function ($query, $ruangan) {
                return $query->where('ruangan', $ruangan);
            })
            ->get();

        $events = $jadwals->map(function ($j) {
            $dateStr = $j->tanggal->format('Y-m-d');
            $start = $dateStr . 'T' . substr($j->jam_mulai, 0, 5) . ':00';
            $end = $dateStr . 'T' . substr($j->jam_selesai, 0, 5) . ':00';

            $warna = $j->modul->warna ?? '#3b82f6';
            $dosenInisial = $j->dosen ? $j->dosen->kode : '';
            if ($j->dosen_pendamping) {
                $dosenInisial = $dosenInisial ? "{$dosenInisial}/{$j->dosen_pendamping}" : $j->dosen_pendamping;
            }

            $dosenUtama = $j->dosen ? [
                'id' => $j->dosen->id,
                'kode' => $j->dosen->kode,
                'nama' => $j->dosen->nama,
                'label' => "[{$j->dosen->kode}] {$j->dosen->nama}",
            ] : null;

            $pendampingList = $j->dosen_pendamping_details;

            $dosenLabel = $dosenUtama ? $dosenUtama['label'] : 'Dosen Belum Ditentukan';
            if (!empty($pendampingList)) {
                $pendampingLabels = array_column($pendampingList, 'label');
                $dosenLabel .= ' (Pendamping: ' . implode(', ', $pendampingLabels) . ')';
            }

            $allLabels = [];
            if ($dosenUtama) {
                $allLabels[] = $dosenUtama['label'];
            }
            foreach ($pendampingList as $p) {
                $allLabels[] = $p['label'];
            }
            $dosenLengkapText = implode(', ', $allLabels);
            $totalDosenCount = ($dosenUtama ? 1 : 0) + count($pendampingList);

            $prefix = '';
            if ($j->kelompok) {
                $prefix .= '[' . $j->kelompok . '] ';
            }
            if ($dosenInisial) {
                $prefix .= '[' . $dosenInisial . '] ';
            }

            return [
                'id' => $j->id,
                'title' => $prefix . $j->nama_kuliah,
                'start' => $start,
                'end' => $end,
                'backgroundColor' => $warna,
                'borderColor' => $warna,
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'id' => $j->id,
                    'nama_kuliah' => $j->nama_kuliah,
                    'modul_nama' => $j->modul->nama ?? '-',
                    'modul_kode' => $j->modul->kode ?? '-',
                    'tipe_kegiatan' => $j->tipe_kegiatan,
                    'kelompok' => $j->kelompok ?? '-',
                    'ruangan' => $j->ruangan ?? 'Belum ditentukan',
                    'dosen' => $dosenLabel,
                    'dosen_kode' => $j->dosen->kode ?? '',
                    'dosen_nama' => $j->dosen->nama ?? '',
                    'dosen_inisial' => $dosenInisial,
                    'dosen_utama' => $dosenUtama,
                    'pendamping_list' => $pendampingList,
                    'dosen_pengampu_list' => $j->dosen_pengampu_list,
                    'dosen_lengkap_text' => $dosenLengkapText,
                    'total_dosen_count' => $totalDosenCount,
                    'pj_modul' => $j->pj_modul_formatted,
                    'pj_modul_list' => $j->pj_modul_list->map(fn($p) => ['kode' => $p->kode, 'nama' => $p->nama])->values()->all(),
                    'jam' => substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5) . ' WIB',
                    'tanggal_format' => $j->tanggal->translatedFormat('l, d F Y'),
                    'catatan' => $j->catatan ?? '-',
                    'edit_url' => route('admin.jadwals.edit', $j->id),
                ],
            ];
        });

        return response()->json($events);
    }

    /**
     * Endpoint API JSON untuk mengambil modul pada jangkauan tahun ajaran berdasarkan tanggal (misal saat kalender bergeser bulan).
     */
    public function modulesForDate(Request $request)
    {
        $date = $request->query('date', date('Y-m-d'));
        $semester = $request->query('semester');

        $tahunAjaran = AcademicContext::getTahunAjaranForDate($date) ?: AcademicContext::getActiveTahunAjaran();
        if ($semester === 'Semua') {
            $termin = AcademicContext::getTerminForDate($date, 'Semua', $tahunAjaran);
            $tipeSemester = $termin && $termin->tipe_semester ? $termin->tipe_semester : 'Semua';
        } else {
            $tipeSemester = $semester ?: (AcademicContext::getSemesterTipeForDate($date) ?: AcademicContext::getActiveSemester());
            $termin = AcademicContext::getTerminForDate($date, $tipeSemester, $tahunAjaran);
        }

        $moduls = AcademicContext::getModulsForDate($date, $tipeSemester, $termin);

        $daftarMinggu = $termin ? $termin->daftar_minggu : [];

        $semObj = $tipeSemester !== 'Semua'
            ? Semester::where('tahun_ajaran', $tahunAjaran)->where('tipe', $tipeSemester)->first()
            : null;
        $tahunSemester = $semObj
            ? $semObj->kode
            : ($termin && $termin->tahun_semester
                ? $termin->tahun_semester
                : ($tipeSemester === 'Semua' ? '' : (substr($tahunAjaran, 0, 4) . ($tipeSemester === 'Genap' ? '.2' : '.1'))));

        return response()->json([
            'date' => $date,
            'tahun_ajaran' => $tahunAjaran,
            'tahun_semester' => $tahunSemester,
            'tipe_semester' => $tipeSemester,
            'termin_id' => $termin ? $termin->id : null,
            'termin_nama' => $termin ? $termin->nama : ($tipeSemester === 'Semua' ? 'Di Luar Periode Termin' : 'Termin'),
            'termin_nomor' => $termin ? $termin->nomor : null,
            'daftar_minggu' => $daftarMinggu,
            'moduls' => $moduls->map(function ($m) {
                return [
                    'id' => $m->id,
                    'kode' => $m->kode,
                    'nama' => $m->nama,
                    'warna' => $m->warna,
                    'termin' => $m->termin,
                    'tahun_ajaran' => $m->tahun_ajaran,
                ];
            })->values(),
        ]);
    }

    /**
     * Daftar slot jam perkuliahan standar S1 Kedokteran (50 Menit per JP).
     */
    public static function getSlotJam()
    {
        return [
            ['sesi' => 1, 'mulai' => '07:30', 'selesai' => '08:20', 'label' => 'Sesi 1: 07.30 - 08.20'],
            ['sesi' => 2, 'mulai' => '08:20', 'selesai' => '09:10', 'label' => 'Sesi 2: 08.20 - 09.10'],
            ['sesi' => 3, 'mulai' => '09:10', 'selesai' => '10:00', 'label' => 'Sesi 3: 09.10 - 10.00'],
            ['sesi' => 4, 'mulai' => '10:10', 'selesai' => '11:00', 'label' => 'Sesi 4: 10.10 - 11.00'],
            ['sesi' => 5, 'mulai' => '11:00', 'selesai' => '11:50', 'label' => 'Sesi 5: 11.00 - 11.50'],
            ['sesi' => 6, 'mulai' => '13:00', 'selesai' => '13:50', 'label' => 'Sesi 6: 13.00 - 13.50'],
            ['sesi' => 7, 'mulai' => '13:50', 'selesai' => '14:40', 'label' => 'Sesi 7: 13.50 - 14.40'],
            ['sesi' => 8, 'mulai' => '14:40', 'selesai' => '15:30', 'label' => 'Sesi 8: 14.40 - 15.30'],
            ['sesi' => 9, 'mulai' => '15:30', 'selesai' => '16:20', 'label' => 'Sesi 9: 15.30 - 16.20'],
        ];
    }

    /**
     * Validasi URL tujuan kembali (return_to) agar hanya menerima path/host lokal yang aman.
     */
    protected function sanitizeReturnUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }
        $url = trim($url);
        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }
        $parsed = parse_url($url);
        if (!$parsed || empty($parsed['host'])) {
            return null;
        }
        $allowedHosts = array_filter([
            strtolower((string) parse_url(url('/'), PHP_URL_HOST)),
            strtolower((string) request()->getHost()),
        ]);
        if (!in_array(strtolower($parsed['host']), $allowedHosts, true)) {
            return null;
        }
        return $url;
    }

    /**
     * Tampilkan form buat jadwal baru.
     */
    public function create(Request $request)
    {
        $tanggal = $request->query('tanggal', \Carbon\Carbon::today()->format('Y-m-d'));
        $tahunAjaran = AcademicContext::getTahunAjaranForDate($tanggal) ?: AcademicContext::getActiveTahunAjaran();
        
        // Prioritas semester: dari query string eksplisit ?semester=, atau dari modul yang di-plot, atau tanggal, lalu semester aktif sistem
        $activeSemester = $request->query('semester')
            ?: ($request->filled('tanggal') ? AcademicContext::getSemesterTipeForDate($tanggal) : null)
            ?: AcademicContext::getActiveSemester();

        $presetModulId = $request->query('modul_id');
        $presetModul = $presetModulId ? Modul::with(['terminModel', 'mataKuliahs' => function ($q) {
            $q->orderBy('nama');
        }])->find($presetModulId) : null;

        if ($presetModul) {
            if ($presetModul->tahun_ajaran) {
                $tahunAjaran = $presetModul->tahun_ajaran;
            }
            if ($request->filled('semester')) {
                $activeSemester = $request->query('semester');
            } elseif ($presetModul->tipe_semester) {
                $activeSemester = $presetModul->tipe_semester;
            }
        }

        $moduls = Modul::where(function ($q) use ($tahunAjaran) {
                $q->where('tahun_ajaran', $tahunAjaran)
                  ->orWhereNull('tahun_ajaran');
            })
            ->where('tipe_semester', $activeSemester)
            ->with(['terminModel', 'mataKuliahs' => function ($q) {
                $q->orderBy('nama');
            }])
            ->orderBy('nama')
            ->get();

        // Jika dibuka dari matriks / kalender dengan tanggal tertentu, prioritaskan modul sesuai termin tanggal tersebut
        if ($request->filled('tanggal')) {
            $targetTermin = AcademicContext::getTerminForDate($tanggal, $activeSemester, $tahunAjaran);
            if ($targetTermin) {
                $filteredModuls = $moduls->filter(function (Modul $m) use ($targetTermin, $presetModulId) {
                    if ($presetModulId && (string) $m->id === (string) $presetModulId) {
                        return true;
                    }
                    return $m->matchesTermin($targetTermin);
                })->values();

                if ($filteredModuls->isNotEmpty()) {
                    $moduls = $filteredModuls;
                }
            }
        }

        // Pastikan modul yang dipilih saat klik Plot selalu tersedia di dropdown
        if ($presetModul && !$moduls->contains('id', $presetModul->id)) {
            $moduls->push($presetModul);
            $moduls = $moduls->sortBy('nama', SORT_NATURAL | SORT_FLAG_CASE)->values();
        }
        $dosens = Dosen::orderBy('nama')->get();
        $slotJam = self::getSlotJam();

        // 9 Sesi Standar Kurikulum S1 Kedokteran
        $standardSlots = [
            1 => ['mulai' => '07:30', 'selesai' => '08:20'],
            2 => ['mulai' => '08:20', 'selesai' => '09:10'],
            3 => ['mulai' => '09:10', 'selesai' => '10:00'],
            4 => ['mulai' => '10:10', 'selesai' => '11:00'],
            5 => ['mulai' => '11:00', 'selesai' => '11:50'],
            6 => ['mulai' => '13:00', 'selesai' => '13:50'],
            7 => ['mulai' => '13:50', 'selesai' => '14:40'],
            8 => ['mulai' => '14:40', 'selesai' => '15:30'],
            9 => ['mulai' => '15:30', 'selesai' => '16:20'],
        ];

        $sesi = (int) $request->query('sesi', 0);
        $jamMulai = $request->query('jam_mulai', '');
        $jamSelesai = $request->query('jam_selesai', '');

        if ($sesi && isset($standardSlots[$sesi])) {
            if (!$jamMulai) {
                $jamMulai = $standardSlots[$sesi]['mulai'];
            }
            if (!$jamSelesai) {
                $jamSelesai = $standardSlots[$sesi]['selesai'];
            }
        } elseif ($jamMulai && !$sesi) {
            $jmClean = substr($jamMulai, 0, 5);
            foreach ($standardSlots as $sNum => $sData) {
                if ($sData['mulai'] === $jmClean) {
                    $sesi = $sNum;
                    if (!$jamSelesai) {
                        $jamSelesai = $sData['selesai'];
                    }
                    break;
                }
            }
        }

        if ($jamMulai) {
            $jamMulai = substr($jamMulai, 0, 5);
        }
        if ($jamSelesai) {
            $jamSelesai = substr($jamSelesai, 0, 5);
        }

        $preset = [
            'modul_id' => $request->query('modul_id', ''),
            'tanggal' => $request->query('tanggal', \Carbon\Carbon::today()->format('Y-m-d')),
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'kelompok' => $request->query('kelompok', ''),
            'sesi' => $sesi,
            'from_matrix' => $request->has('tanggal') || $request->has('sesi') || $request->has('jam_mulai'),
        ];

        $tipeKegiatan = TipeKegiatan::getOptions();

        $modulMataKuliahMap = $moduls->mapWithKeys(function ($m) {
            return [
                $m->id => $m->mataKuliahs->map(function ($mk) {
                    return [
                        'id' => $mk->id,
                        'nama' => $mk->nama,
                        'tipe_kegiatan' => $mk->tipe_kegiatan,
                        'dosen_id' => $mk->dosen_id,
                        'dosen_pendamping' => $mk->dosen_pendamping,
                        'ruangan' => $mk->ruangan,
                    ];
                })
            ];
        });

        $modulPjMap = $moduls->mapWithKeys(function ($m) {
            return [
                $m->id => $m->pj_modul_kodes,
            ];
        });

        $ruangans = Ruangan::aktif()->orderBy('tipe')->orderBy('nama')->get();
        $returnTo = $this->sanitizeReturnUrl($request->query('return_to'));

        return view('admin.jadwals.create', compact('moduls', 'dosens', 'ruangans', 'tipeKegiatan', 'slotJam', 'activeSemester', 'modulMataKuliahMap', 'modulPjMap', 'preset', 'returnTo'));
    }

    /**
     * Periksa bentrok jadwal perkuliahan secara komprehensif:
     * 1. Bentrok Dosen (Utama & Pendamping)
     * 2. Bentrok Ruangan
     * 3. Bentrok Kelompok Mahasiswa (jika bukan pleno/semua kelompok)
     *
     * Mengembalikan pesan error jika ditemukan bentrok, atau null jika aman.
     */
    protected function checkDosenConflict(
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $dosenId,
        ?string $dosenPendamping,
        ?int $excludeJadwalId = null,
        ?string $ruangan = null,
        ?string $kelompok = null
    ): ?string {
        $jamMulai = substr($jamMulai, 0, 5);
        $jamSelesai = substr($jamSelesai, 0, 5);

        // Kumpulkan semua dosen yang terlibat dalam jadwal ini
        $assignedDosenMap = [];
        $allDosens = Dosen::all();
        $dosensById = $allDosens->keyBy('id');
        $dosensByKode = $allDosens->keyBy(fn($d) => strtoupper(trim($d->kode)));

        if ($dosenId && ($d = $dosensById->get($dosenId))) {
            $kodeUpper = strtoupper(trim($d->kode));
            $assignedDosenMap[$kodeUpper] = [
                'id' => $d->id,
                'kode' => $d->kode,
                'nama' => $d->nama,
                'label' => "[{$d->kode}] {$d->nama}",
                'role' => 'Dosen Pengampu Utama',
            ];
        }

        if (!empty($dosenPendamping)) {
            $coCodes = array_filter(array_map('trim', explode(',', $dosenPendamping)));
            foreach ($coCodes as $code) {
                $codeUpper = strtoupper($code);
                if (!isset($assignedDosenMap[$codeUpper])) {
                    $d = $dosensByKode->get($codeUpper);
                    $nama = $d ? $d->nama : '';
                    $assignedDosenMap[$codeUpper] = [
                        'id' => $d ? $d->id : null,
                        'kode' => $d ? $d->kode : $code,
                        'nama' => $nama,
                        'label' => $nama ? "[{$code}] {$nama}" : "[{$code}]",
                        'role' => 'Dosen Pengampu',
                    ];
                }
            }
        }

        $cleanRuangan = $ruangan ? trim($ruangan) : null;
        $ignoredRuangan = ['-', '', 'belum ditentukan', 'online', 'zoom', 'daring', 'mandiri'];
        $shouldCheckRuangan = $cleanRuangan && !in_array(strtolower($cleanRuangan), $ignoredRuangan, true);

        $cleanKelompok = $kelompok ? trim($kelompok) : null;
        $ignoredKelompok = ['-', '', 'semua', 'semua kelompok', 'pleno', 'angkatan', 'seluruh'];
        $shouldCheckKelompok = $cleanKelompok && !in_array(strtolower($cleanKelompok), $ignoredKelompok, true);

        // Jika tidak ada dosen, ruangan, maupun kelompok yang perlu dicek, skip
        if (empty($assignedDosenMap) && !$shouldCheckRuangan && !$shouldCheckKelompok) {
            return null;
        }

        // Cari jadwal lain pada tanggal yang sama
        $otherJadwals = Jadwal::with(['dosen', 'modul'])
            ->whereDate('tanggal', $tanggal)
            ->when($excludeJadwalId, function ($q, $excludeId) {
                return $q->where('id', '!=', $excludeId);
            })
            ->get();

        $formattedDate = Carbon::parse($tanggal)->translatedFormat('d F Y');

        foreach ($otherJadwals as $other) {
            $otherMulai = substr($other->jam_mulai, 0, 5);
            $otherSelesai = substr($other->jam_selesai, 0, 5);

            // Cek irisan waktu: overlap jika startA < endB && endA > startB
            if ($otherMulai < $jamSelesai && $otherSelesai > $jamMulai) {
                $modulNama = $other->modul ? " (Modul: {$other->modul->nama})" : '';

                // 1. Cek bentrok Ruangan
                if ($shouldCheckRuangan && !empty($other->ruangan)) {
                    if (strcasecmp(trim($other->ruangan), $cleanRuangan) === 0) {
                        return "Jadwal bentrok! Ruangan '{$other->ruangan}' sudah digunakan untuk jadwal '{$other->nama_kuliah}'{$modulNama} pada hari {$formattedDate} jam {$otherMulai} - {$otherSelesai} WIB.";
                    }
                }

                // 2. Cek bentrok Dosen
                if (!empty($assignedDosenMap)) {
                    $otherCodes = [];

                    if ($other->dosen) {
                        $otherCodes[strtoupper(trim($other->dosen->kode))] = [
                            'label' => "[{$other->dosen->kode}] {$other->dosen->nama}",
                            'role' => 'Dosen Pengampu Utama',
                        ];
                    } elseif ($other->dosen_id && ($od = $dosensById->get($other->dosen_id))) {
                        $otherCodes[strtoupper(trim($od->kode))] = [
                            'label' => "[{$od->kode}] {$od->nama}",
                            'role' => 'Dosen Pengampu Utama',
                        ];
                    }

                    if (!empty($other->dosen_pendamping)) {
                        $otherCo = array_filter(array_map('trim', explode(',', $other->dosen_pendamping)));
                        foreach ($otherCo as $oc) {
                            $ocUpper = strtoupper($oc);
                            if (!isset($otherCodes[$ocUpper])) {
                                $d = $dosensByKode->get($ocUpper);
                                $otherCodes[$ocUpper] = [
                                    'label' => $d ? "[{$oc}] {$d->nama}" : "[{$oc}]",
                                    'role' => 'Dosen Pengampu',
                                ];
                            }
                        }
                    }

                    // Cek apakah ada dosen yang bentrok
                    foreach ($assignedDosenMap as $codeUpper => $assignedInfo) {
                        if (isset($otherCodes[$codeUpper])) {
                            $dosenLabel = $assignedInfo['label'];
                            return "Jadwal bentrok! Dosen {$dosenLabel} sudah memiliki jadwal '{$other->nama_kuliah}'{$modulNama} pada hari {$formattedDate} jam {$otherMulai} - {$otherSelesai} WIB.";
                        }
                    }
                }

                // 3. Cek bentrok Kelompok Mahasiswa
                if ($shouldCheckKelompok && !empty($other->kelompok)) {
                    if (strcasecmp(trim($other->kelompok), $cleanKelompok) === 0) {
                        return "Jadwal bentrok! Kelompok Mahasiswa '{$other->kelompok}' sudah memiliki agenda '{$other->nama_kuliah}'{$modulNama} pada hari {$formattedDate} jam {$otherMulai} - {$otherSelesai} WIB.";
                    }
                }
            }
        }

        return null;
    }

    /**
     * Endpoint AJAX untuk mengecek bentrok jadwal secara real-time saat mengisi form.
     */
    public function checkConflictApi(Request $request)
    {
        $tanggal = $request->query('tanggal');
        $jamMulai = $request->query('jam_mulai');
        $jamSelesai = $request->query('jam_selesai');
        $dosenId = $request->filled('dosen_id') ? (int) $request->query('dosen_id') : null;
        $dosenPendamping = $request->query('dosen_pendamping');
        $ruangan = $request->query('ruangan');
        $kelompok = $request->query('kelompok');
        $excludeId = $request->filled('exclude_id') ? (int) $request->query('exclude_id') : null;

        if (!$tanggal || !$jamMulai || !$jamSelesai) {
            return response()->json(['has_conflict' => false]);
        }

        $conflict = $this->checkDosenConflict(
            $tanggal,
            $jamMulai,
            $jamSelesai,
            $dosenId,
            $dosenPendamping,
            $excludeId,
            $ruangan,
            $kelompok
        );

        return response()->json([
            'has_conflict' => !empty($conflict),
            'message' => $conflict,
        ]);
    }

    /**
     * Simpan jadwal baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'modul_id' => ['required', 'exists:moduls,id'],
            'pj_modul' => ['nullable'],
            'dosen_id' => ['nullable', 'exists:dosens,id'],
            'dosen_pengampu' => ['nullable'],
            'nama_kuliah' => ['required', 'string', 'max:255'],
            'tipe_kegiatan' => ['required', 'string', 'max:100'],
            'kelompok' => ['nullable', 'string', 'max:100'],
            'ruangan' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'dosen_pendamping' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
        ]);

        // Olah data pj_modul (bisa array atau string)
        if (isset($validated['pj_modul'])) {
            if (is_array($validated['pj_modul'])) {
                $validated['pj_modul'] = implode(', ', array_filter(array_map('trim', $validated['pj_modul'])));
            } else {
                $validated['pj_modul'] = trim($validated['pj_modul']);
            }
        }
        if (empty($validated['pj_modul']) && !empty($validated['modul_id'])) {
            $mObj = Modul::find($validated['modul_id']);
            if ($mObj && $mObj->pj_modul) {
                $validated['pj_modul'] = $mObj->pj_modul;
            }
        }

        // Jika dosen_pengampu dikirim (format multi-picker dosen mengajar)
        if (!empty($validated['dosen_pengampu'])) {
            $dpCodes = is_array($validated['dosen_pengampu']) 
                ? $validated['dosen_pengampu'] 
                : array_filter(array_map('trim', explode(',', $validated['dosen_pengampu'])));
            
            if (!empty($dpCodes)) {
                $firstCode = array_shift($dpCodes);
                $firstDosen = Dosen::where('kode', $firstCode)->first() ?: Dosen::where('id', $firstCode)->first();
                if ($firstDosen) {
                    $validated['dosen_id'] = $firstDosen->id;
                }
                $validated['dosen_pendamping'] = !empty($dpCodes) ? implode(', ', $dpCodes) : null;
            }
        }
        unset($validated['dosen_pengampu']);

        // Bersihkan dosen pendamping jika ada duplikasi dengan dosen pengampu utama
        if (!empty($validated['dosen_id']) && !empty($validated['dosen_pendamping'])) {
            $primaryDosen = Dosen::find($validated['dosen_id']);
            if ($primaryDosen) {
                $coList = array_filter(array_map('trim', explode(',', $validated['dosen_pendamping'])));
                $coList = array_values(array_filter($coList, fn($c) => strtoupper($c) !== strtoupper($primaryDosen->kode)));
                $validated['dosen_pendamping'] = !empty($coList) ? implode(', ', $coList) : null;
            }
        }

        // Validasi bentrok jadwal (Dosen & Ruangan)
        $conflict = $this->checkDosenConflict(
            $validated['tanggal'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $validated['dosen_id'] ?? null,
            $validated['dosen_pendamping'] ?? null,
            null,
            $validated['ruangan'] ?? null
        );

        if ($conflict) {
            $errors = ['jam_mulai' => $conflict];
            if (str_contains($conflict, 'Ruangan')) {
                $errors['ruangan'] = $conflict;
            }
            if (str_contains($conflict, 'Dosen')) {
                $errors['dosen_id'] = $conflict;
            }

            return back()
                ->withInput()
                ->withErrors($errors)
                ->with('error', $conflict);
        }

        $modul = Modul::findOrFail($validated['modul_id']);

        // Hitung beban jam perkuliahan berdasarkan jam mulai dan jam selesai
        $bebanJam = null;
        try {
            $start = Carbon::createFromFormat('H:i', substr($validated['jam_mulai'], 0, 5));
            $end = Carbon::createFromFormat('H:i', substr($validated['jam_selesai'], 0, 5));
            $diffMinutes = $start->diffInMinutes($end);
            $jp = (int) round($diffMinutes / 50);
            $bebanJam = $jp > 0 ? "{$jp} JP ({$diffMinutes} Menit)" : "{$diffMinutes} Menit";
        } catch (\Exception $e) {
            $bebanJam = null;
        }

        // Cari atau buat Mata Kuliah di bawah modul ini agar otomatis masuk ke Data Modul
        $mataKuliah = MataKuliah::firstOrCreate(
            [
                'modul_id' => $modul->id,
                'nama' => trim($validated['nama_kuliah']),
            ],
            [
                'kode' => $modul->kode,
                'tipe_kegiatan' => $validated['tipe_kegiatan'],
                'dosen_id' => $validated['dosen_id'] ?? null,
                'dosen_pendamping' => $validated['dosen_pendamping'] ?? null,
                'beban_jam' => $bebanJam,
                'ruangan' => $validated['ruangan'] ?? null,
                'deskripsi' => $validated['catatan'] ?? null,
            ]
        );

        if (!$mataKuliah->wasRecentlyCreated) {
            $mataKuliahUpdates = [];
            if (!$mataKuliah->dosen_id && !empty($validated['dosen_id'])) {
                $mataKuliahUpdates['dosen_id'] = $validated['dosen_id'];
            }
            if (!$mataKuliah->dosen_pendamping && !empty($validated['dosen_pendamping'])) {
                $mataKuliahUpdates['dosen_pendamping'] = $validated['dosen_pendamping'];
            }
            if (!$mataKuliah->ruangan && !empty($validated['ruangan'])) {
                $mataKuliahUpdates['ruangan'] = $validated['ruangan'];
            }
            if (!empty($mataKuliahUpdates)) {
                $mataKuliah->update($mataKuliahUpdates);
            }
        }

        $validated['mata_kuliah_id'] = $mataKuliah->id;

        $jadwal = Jadwal::create($validated);

        try {
            JadwalHistory::create([
                'jadwal_id' => $jadwal->id,
                'user_id' => auth()->id(),
                'user_name' => auth()->user() ? auth()->user()->name : 'Sistem / Admin',
                'aksi' => 'dibuat',
                'perubahan' => [
                    'tanggal' => ['old' => null, 'new' => $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : null],
                    'jam' => ['old' => null, 'new' => substr($jadwal->jam_mulai, 0, 5) . ' - ' . substr($jadwal->jam_selesai, 0, 5)],
                    'ruangan' => ['old' => null, 'new' => $jadwal->ruangan ?: '-'],
                    'dosen' => ['old' => null, 'new' => $jadwal->dosen ? "[{$jadwal->dosen->kode}] {$jadwal->dosen->nama}" : '-'],
                ],
                'keterangan' => 'Jadwal perkuliahan baru berhasil dibuat.',
            ]);
        } catch (\Exception $e) {
        }

        $returnTo = $this->sanitizeReturnUrl($request->input('return_to'));
        $redirectResponse = $returnTo ? redirect()->to($returnTo) : redirect()->route('admin.jadwals.index');

        return $redirectResponse
            ->with('success', "Jadwal kuliah berhasil ditambahkan ke kalender dan tersinkronkan ke Data Modul {$modul->nama}.");
    }

    /**
     * Tampilkan form ubah jadwal.
     */
    public function edit(Request $request, Jadwal $jadwal)
    {
        $tanggal = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : null;
        $tahunAjaran = $jadwal->modul->tahun_ajaran 
            ?? (AcademicContext::getTahunAjaranForDate($tanggal) ?: AcademicContext::getActiveTahunAjaran());
        $activeSemester = $jadwal->modul->tipe_semester ?? AcademicContext::getActiveSemester();

        $moduls = Modul::where(function ($q) use ($tahunAjaran) {
                $q->where('tahun_ajaran', $tahunAjaran)
                  ->orWhereNull('tahun_ajaran');
            })
            ->where('tipe_semester', $activeSemester)
            ->orWhere('id', $jadwal->modul_id)
            ->with(['mataKuliahs' => function ($q) {
                $q->orderBy('nama');
            }])
            ->orderBy('nama')
            ->get();
        $dosens = Dosen::orderBy('nama')->get();
        $slotJam = self::getSlotJam();

        $tipeKegiatan = TipeKegiatan::getOptions($jadwal->tipe_kegiatan);

        $modulMataKuliahMap = $moduls->mapWithKeys(function ($m) {
            return [
                $m->id => $m->mataKuliahs->map(function ($mk) {
                    return [
                        'id' => $mk->id,
                        'nama' => $mk->nama,
                        'tipe_kegiatan' => $mk->tipe_kegiatan,
                        'dosen_id' => $mk->dosen_id,
                        'dosen_pendamping' => $mk->dosen_pendamping,
                        'ruangan' => $mk->ruangan,
                    ];
                })
            ];
        });

        $modulPjMap = $moduls->mapWithKeys(function ($m) {
            return [
                $m->id => $m->pj_modul_kodes,
            ];
        });

        $ruangans = Ruangan::aktif()->orderBy('tipe')->orderBy('nama')->get();
        $histories = $jadwal->histories()->latest()->get();
        $returnTo = $this->sanitizeReturnUrl($request->query('return_to'));

        return view('admin.jadwals.edit', compact('jadwal', 'moduls', 'dosens', 'ruangans', 'tipeKegiatan', 'slotJam', 'activeSemester', 'modulMataKuliahMap', 'modulPjMap', 'histories', 'returnTo'));
    }

    /**
     * Perbarui jadwal.
     */
    public function update(Request $request, Jadwal $jadwal)
    {
        $validated = $request->validate([
            'modul_id' => ['required', 'exists:moduls,id'],
            'pj_modul' => ['nullable'],
            'dosen_id' => ['nullable', 'exists:dosens,id'],
            'dosen_pengampu' => ['nullable'],
            'nama_kuliah' => ['required', 'string', 'max:255'],
            'tipe_kegiatan' => ['required', 'string', 'max:100'],
            'kelompok' => ['nullable', 'string', 'max:100'],
            'ruangan' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'jam_mulai' => ['required'],
            'jam_selesai' => ['required'],
            'dosen_pendamping' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string'],
            'alasan_perubahan' => ['nullable', 'string', 'max:500'],
        ]);

        $alasanPerubahan = $validated['alasan_perubahan'] ?? null;
        unset($validated['alasan_perubahan']);

        // Olah data pj_modul (bisa array atau string)
        if (isset($validated['pj_modul'])) {
            if (is_array($validated['pj_modul'])) {
                $validated['pj_modul'] = implode(', ', array_filter(array_map('trim', $validated['pj_modul'])));
            } else {
                $validated['pj_modul'] = trim($validated['pj_modul']);
            }
        }
        if (empty($validated['pj_modul']) && !empty($validated['modul_id'])) {
            $mObj = Modul::find($validated['modul_id']);
            if ($mObj && $mObj->pj_modul) {
                $validated['pj_modul'] = $mObj->pj_modul;
            }
        }

        // Jika dosen_pengampu dikirim (format multi-picker dosen mengajar)
        if (!empty($validated['dosen_pengampu'])) {
            $dpCodes = is_array($validated['dosen_pengampu']) 
                ? $validated['dosen_pengampu'] 
                : array_filter(array_map('trim', explode(',', $validated['dosen_pengampu'])));
            
            if (!empty($dpCodes)) {
                $firstCode = array_shift($dpCodes);
                $firstDosen = Dosen::where('kode', $firstCode)->first() ?: Dosen::where('id', $firstCode)->first();
                if ($firstDosen) {
                    $validated['dosen_id'] = $firstDosen->id;
                }
                $validated['dosen_pendamping'] = !empty($dpCodes) ? implode(', ', $dpCodes) : null;
            }
        }
        unset($validated['dosen_pengampu']);

        // Bersihkan dosen pendamping jika ada duplikasi dengan dosen pengampu utama
        if (!empty($validated['dosen_id']) && !empty($validated['dosen_pendamping'])) {
            $primaryDosen = Dosen::find($validated['dosen_id']);
            if ($primaryDosen) {
                $coList = array_filter(array_map('trim', explode(',', $validated['dosen_pendamping'])));
                $coList = array_values(array_filter($coList, fn($c) => strtoupper($c) !== strtoupper($primaryDosen->kode)));
                $validated['dosen_pendamping'] = !empty($coList) ? implode(', ', $coList) : null;
            }
        }

        // Validasi bentrok jadwal (Dosen & Ruangan) - kecualikan ID jadwal ini
        $conflict = $this->checkDosenConflict(
            $validated['tanggal'],
            $validated['jam_mulai'],
            $validated['jam_selesai'],
            $validated['dosen_id'] ?? null,
            $validated['dosen_pendamping'] ?? null,
            $jadwal->id,
            $validated['ruangan'] ?? null
        );

        if ($conflict) {
            $errors = ['jam_mulai' => $conflict];
            if (str_contains($conflict, 'Ruangan')) {
                $errors['ruangan'] = $conflict;
            }
            if (str_contains($conflict, 'Dosen')) {
                $errors['dosen_id'] = $conflict;
            }

            return back()
                ->withInput()
                ->withErrors($errors)
                ->with('error', $conflict);
        }

        $modul = Modul::findOrFail($validated['modul_id']);

        // Hitung beban jam perkuliahan
        $bebanJam = null;
        try {
            $start = Carbon::createFromFormat('H:i', substr($validated['jam_mulai'], 0, 5));
            $end = Carbon::createFromFormat('H:i', substr($validated['jam_selesai'], 0, 5));
            $diffMinutes = $start->diffInMinutes($end);
            $jp = (int) round($diffMinutes / 50);
            $bebanJam = $jp > 0 ? "{$jp} JP ({$diffMinutes} Menit)" : "{$diffMinutes} Menit";
        } catch (\Exception $e) {
            $bebanJam = null;
        }

        // Cari atau buat Mata Kuliah di bawah modul ini agar otomatis masuk ke Data Modul
        $mataKuliah = MataKuliah::firstOrCreate(
            [
                'modul_id' => $modul->id,
                'nama' => trim($validated['nama_kuliah']),
            ],
            [
                'kode' => $modul->kode,
                'tipe_kegiatan' => $validated['tipe_kegiatan'],
                'dosen_id' => $validated['dosen_id'] ?? null,
                'dosen_pendamping' => $validated['dosen_pendamping'] ?? null,
                'beban_jam' => $bebanJam,
                'ruangan' => $validated['ruangan'] ?? null,
                'deskripsi' => $validated['catatan'] ?? null,
            ]
        );

        $validated['mata_kuliah_id'] = $mataKuliah->id;

        // Catat jejak perubahan sebelum update
        $oldTanggal = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : null;
        $oldJamMulai = substr($jadwal->jam_mulai, 0, 5);
        $oldJamSelesai = substr($jadwal->jam_selesai, 0, 5);
        $oldRuangan = $jadwal->ruangan;
        $oldDosenId = $jadwal->dosen_id;
        $oldDosenText = $jadwal->dosen ? "[{$jadwal->dosen->kode}] {$jadwal->dosen->nama}" : '-';

        $newJamMulai = substr($validated['jam_mulai'], 0, 5);
        $newJamSelesai = substr($validated['jam_selesai'], 0, 5);

        $isRescheduled = ($oldTanggal !== $validated['tanggal']) ||
                         ($oldJamMulai !== $newJamMulai) ||
                         ($oldJamSelesai !== $newJamSelesai);

        $perubahan = [];
        if ($oldTanggal !== $validated['tanggal']) {
            $perubahan['tanggal'] = ['old' => $oldTanggal, 'new' => $validated['tanggal']];
        }
        if ($oldJamMulai !== $newJamMulai || $oldJamSelesai !== $newJamSelesai) {
            $perubahan['jam'] = [
                'old' => "{$oldJamMulai} - {$oldJamSelesai}",
                'new' => "{$newJamMulai} - {$newJamSelesai}",
            ];
        }
        if ($oldRuangan !== ($validated['ruangan'] ?? null)) {
            $perubahan['ruangan'] = ['old' => $oldRuangan ?: '-', 'new' => $validated['ruangan'] ?: '-'];
        }
        if ($oldDosenId != ($validated['dosen_id'] ?? null)) {
            $newD = !empty($validated['dosen_id']) ? Dosen::find($validated['dosen_id']) : null;
            $perubahan['dosen'] = [
                'old' => $oldDosenText,
                'new' => $newD ? "[{$newD->kode}] {$newD->nama}" : '-',
            ];
        }

        $aksi = $isRescheduled ? 'dijadwal_ulang' : 'diperbarui';

        $jadwal->update($validated);

        if (!empty($perubahan) || !empty($alasanPerubahan)) {
            try {
                JadwalHistory::create([
                    'jadwal_id' => $jadwal->id,
                    'user_id' => auth()->id(),
                    'user_name' => auth()->user() ? auth()->user()->name : 'Sistem / Admin',
                    'aksi' => $aksi,
                    'perubahan' => $perubahan,
                    'keterangan' => $alasanPerubahan ?: ($isRescheduled ? 'Jadwal perkuliahan diatur ulang (Rescheduled).' : 'Pembaruan data jadwal perkuliahan.'),
                ]);
            } catch (\Exception $e) {
            }
        }

        $returnTo = $this->sanitizeReturnUrl($request->input('return_to'));
        $redirectResponse = $returnTo ? redirect()->to($returnTo) : redirect()->route('admin.jadwals.index');

        return $redirectResponse
            ->with('success', 'Jadwal kuliah berhasil diperbarui dan tersinkronkan ke Data Modul.');
    }

    /**
     * Pindahkan jadwal lewat Drag & Drop (Matriks & Kalender Admin) dengan validasi bentrok & audit trail.
     */
    public function move(Request $request, Jadwal $jadwal)
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:matrix,calendar'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'target_sesi' => ['nullable', 'integer', 'min:1', 'max:9'],
            'target_rowspan' => ['nullable', 'integer', 'min:1', 'max:5'],
            'target_modul_id' => ['nullable', 'integer'],
            'target_kelompok' => ['nullable', 'string', 'max:100'],
            'jam_mulai' => ['nullable', 'date_format:H:i'],
            'jam_selesai' => ['nullable', 'date_format:H:i'],
        ]);

        $standardSlots = [
            1 => ['mulai' => '07:30', 'selesai' => '08:20'],
            2 => ['mulai' => '08:20', 'selesai' => '09:10'],
            3 => ['mulai' => '09:10', 'selesai' => '10:00'],
            4 => ['mulai' => '10:10', 'selesai' => '11:00'],
            5 => ['mulai' => '11:00', 'selesai' => '11:50'],
            6 => ['mulai' => '13:00', 'selesai' => '13:50'],
            7 => ['mulai' => '13:50', 'selesai' => '14:40'],
            8 => ['mulai' => '14:40', 'selesai' => '15:30'],
            9 => ['mulai' => '15:30', 'selesai' => '16:20'],
        ];

        $oldTanggal = $jadwal->tanggal ? $jadwal->tanggal->format('Y-m-d') : null;
        $oldJamMulai = substr((string) $jadwal->jam_mulai, 0, 5);
        $oldJamSelesai = substr((string) $jadwal->jam_selesai, 0, 5);
        $oldKelompok = $jadwal->kelompok;

        $newTanggal = $validated['tanggal'];
        $newJamMulai = $oldJamMulai;
        $newJamSelesai = $oldJamSelesai;
        $newKelompok = $oldKelompok;

        if ($validated['mode'] === 'matrix') {
            if (!empty($validated['target_modul_id']) && (int) $validated['target_modul_id'] !== (int) $jadwal->modul_id) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Jadwal hanya dapat digeser di dalam modul yang sama (ubah jam sesi atau kelompok A.1 ↔ A.2).',
                ], 422);
            }

            $targetSesi = (int) ($validated['target_sesi'] ?? 0);
            if (!isset($standardSlots[$targetSesi])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Slot sesi tujuan tidak valid.',
                ], 422);
            }

            // Hitung jumlah sesi: gunakan target_rowspan jika mode tarik durasi (resize), atau pertahankan durasi saat ini
            if (!empty($validated['target_rowspan'])) {
                $sessionCount = (int) $validated['target_rowspan'];
            } else {
                $sessionCount = 0;
                foreach ($standardSlots as $sData) {
                    if ($oldJamMulai < $sData['selesai'] && $oldJamSelesai > $sData['mulai']) {
                        $sessionCount++;
                    }
                }
                $sessionCount = max(1, $sessionCount);
            }

            $endSesi = $targetSesi + $sessionCount - 1;
            $maxAllowedEnd = ($targetSesi <= 5) ? 5 : 9;
            if ($endSesi > $maxAllowedEnd) {
                $batasText = ($targetSesi <= 5) ? 'jam ISHOMA (11:50)' : 'akhir Sesi 9 (16:20)';
                return response()->json([
                    'ok' => false,
                    'message' => "Tidak dapat mengubah/memindahkan jadwal ({$sessionCount} sesi) ke Sesi {$targetSesi} karena melewati {$batasText}.",
                ], 422);
            }

            $newJamMulai = $standardSlots[$targetSesi]['mulai'];
            $newJamSelesai = $standardSlots[$endSesi]['selesai'];

            if (array_key_exists('target_kelompok', $validated)) {
                $tk = trim((string) $validated['target_kelompok']);
                if ($tk !== '') {
                    $newKelompok = $tk;
                }
            }

            // Cek apakah slot tujuan pada modul & kelompok yang sama sudah terisi jadwal lain
            $sameModuleOverlap = Jadwal::where('id', '!=', $jadwal->id)
                ->where('modul_id', $jadwal->modul_id)
                ->whereDate('tanggal', $newTanggal)
                ->where(function ($q) use ($newJamMulai, $newJamSelesai) {
                    $q->where('jam_mulai', '<', $newJamSelesai)
                      ->where('jam_selesai', '>', $newJamMulai);
                })
                ->get()
                ->first(function (Jadwal $other) use ($newKelompok) {
                    $k1 = trim((string) $newKelompok);
                    $k2 = trim((string) $other->kelompok);
                    $isAll1 = ($k1 === '' || $k1 === 'Semua Kelompok' || $k1 === 'Semua' || str_contains($k1, '&'));
                    $isAll2 = ($k2 === '' || $k2 === 'Semua Kelompok' || $k2 === 'Semua' || str_contains($k2, '&'));
                    if ($isAll1 || $isAll2) {
                        return true;
                    }
                    return strcasecmp($k1, $k2) === 0;
                });

            if ($sameModuleOverlap) {
                return response()->json([
                    'ok' => false,
                    'message' => "Slot tujuan sudah terisi oleh \"{$sameModuleOverlap->nama_kuliah}\" (" . substr($sameModuleOverlap->jam_mulai, 0, 5) . " - " . substr($sameModuleOverlap->jam_selesai, 0, 5) . ').',
                ], 422);
            }
        } else {
            if (!empty($validated['jam_mulai']) && !empty($validated['jam_selesai'])) {
                if ($validated['jam_selesai'] <= $validated['jam_mulai']) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Jam selesai harus lebih besar dari jam mulai.',
                    ], 422);
                }
                $newJamMulai = $validated['jam_mulai'];
                $newJamSelesai = $validated['jam_selesai'];
            }
        }

        // Tidak ada perubahan posisi
        if (
            $oldTanggal === $newTanggal
            && $oldJamMulai === $newJamMulai
            && $oldJamSelesai === $newJamSelesai
            && trim((string) $oldKelompok) === trim((string) $newKelompok)
        ) {
            return response()->json([
                'ok' => true,
                'unchanged' => true,
                'message' => 'Posisi jadwal tidak berubah.',
            ]);
        }

        // Validasi bentrok komprehensif (dosen, ruangan, kelompok)
        $conflictMessage = $this->checkDosenConflict(
            $newTanggal,
            $newJamMulai,
            $newJamSelesai,
            $jadwal->dosen_id ? (int) $jadwal->dosen_id : null,
            $jadwal->dosen_pendamping,
            (int) $jadwal->id,
            $jadwal->ruangan,
            $newKelompok
        );
        if ($conflictMessage) {
            return response()->json([
                'ok' => false,
                'message' => $conflictMessage,
            ], 422);
        }

        $jadwal->update([
            'tanggal' => $newTanggal,
            'jam_mulai' => $newJamMulai,
            'jam_selesai' => $newJamSelesai,
            'kelompok' => $newKelompok,
        ]);

        // Catat audit trail
        $perubahan = [];
        if ($oldTanggal !== $newTanggal) {
            $perubahan['tanggal'] = ['old' => $oldTanggal, 'new' => $newTanggal];
        }
        if ($oldJamMulai !== $newJamMulai || $oldJamSelesai !== $newJamSelesai) {
            $perubahan['jam'] = ['old' => "{$oldJamMulai} - {$oldJamSelesai}", 'new' => "{$newJamMulai} - {$newJamSelesai}"];
        }
        if (trim((string) $oldKelompok) !== trim((string) $newKelompok)) {
            $perubahan['kelompok'] = ['old' => $oldKelompok ?: '-', 'new' => $newKelompok ?: '-'];
        }

        try {
            JadwalHistory::create([
                'jadwal_id' => $jadwal->id,
                'user_id' => auth()->id(),
                'user_name' => auth()->user() ? auth()->user()->name : 'Sistem / Admin',
                'aksi' => 'diatur_ulang',
                'perubahan' => $perubahan,
                'keterangan' => 'Jadwal digeser melalui fitur Drag & Drop (' . ($validated['mode'] === 'matrix' ? 'Matriks' : 'Kalender') . ').',
            ]);
        } catch (\Exception $e) {
        }

        return response()->json([
            'ok' => true,
            'message' => "Jadwal \"{$jadwal->nama_kuliah}\" berhasil dipindahkan ke {$newTanggal} ({$newJamMulai} - {$newJamSelesai}).",
            'jadwal' => [
                'id' => $jadwal->id,
                'tanggal' => $newTanggal,
                'jam_mulai' => $newJamMulai,
                'jam_selesai' => $newJamSelesai,
                'kelompok' => $newKelompok,
            ],
        ]);
    }

    /**
     * Hapus jadwal (Soft Delete).
     */
    public function destroy(Jadwal $jadwal)
    {
        $nama = $jadwal->nama_kuliah;

        try {
            JadwalHistory::create([
                'jadwal_id' => $jadwal->id,
                'user_id' => auth()->id(),
                'user_name' => auth()->user() ? auth()->user()->name : 'Sistem / Admin',
                'aksi' => 'dihapus',
                'perubahan' => [
                    'status' => ['old' => 'Aktif', 'new' => 'Dihapus (Soft Delete)'],
                ],
                'keterangan' => "Jadwal '{$nama}' dipindahkan ke kotak sampah.",
            ]);
        } catch (\Exception $e) {
        }

        $jadwal->delete();

        return back()->with('success', "Jadwal '{$nama}' berhasil dipindahkan ke kotak sampah (soft delete).");
    }

    /**
     * Hapus banyak jadwal sekaligus (Bulk Soft Delete).
     */
    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['exists:jadwals,id'],
        ]);

        $count = Jadwal::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', "Sebanyak {$count} jadwal perkuliahan berhasil dipindahkan ke kotak sampah (soft delete).");
    }

    /**
     * Pulihkan jadwal dari kotak sampah (Restore).
     */
    public function restore($id)
    {
        $jadwal = Jadwal::onlyTrashed()->findOrFail($id);
        $jadwal->restore();

        return back()->with('success', "Jadwal '{$jadwal->nama_kuliah}' berhasil dipulihkan dari kotak sampah.");
    }

    /**
     * Hapus permanen jadwal dari database (Force Delete).
     */
    public function forceDelete($id)
    {
        $jadwal = Jadwal::withTrashed()->findOrFail($id);
        $nama = $jadwal->nama_kuliah;
        $jadwal->forceDelete();

        return back()->with('success', "Jadwal '{$nama}' berhasil dihapus secara permanen.");
    }

    /**
     * Pulihkan banyak jadwal sekaligus dari kotak sampah (Bulk Restore).
     */
    public function bulkRestore(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
        ]);

        $count = Jadwal::onlyTrashed()->whereIn('id', $validated['ids'])->restore();

        return back()->with('success', "Sebanyak {$count} jadwal perkuliahan berhasil dipulihkan.");
    }

    /**
     * Hapus permanen banyak jadwal sekaligus dari kotak sampah (Bulk Force Delete).
     */
    public function bulkForceDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
        ]);

        $jadwals = Jadwal::withTrashed()->whereIn('id', $validated['ids'])->get();
        $count = 0;
        foreach ($jadwals as $j) {
            $j->forceDelete();
            $count++;
        }

        return back()->with('success', "Sebanyak {$count} jadwal perkuliahan berhasil dihapus secara permanen.");
    }

    /**
     * Kosongkan seluruh isi kotak sampah.
     */
    public function emptyTrash()
    {
        $jadwals = Jadwal::onlyTrashed()->get();
        $count = 0;
        foreach ($jadwals as $j) {
            $j->forceDelete();
            $count++;
        }

        return back()->with('success', "Kotak sampah berhasil dikosongkan ({$count} data dihapus permanen).");
    }
}

