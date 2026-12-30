<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Modul;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\Setting;
use App\Models\Termin;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PublicScheduleController extends Controller
{
    /**
     * Dashboard Publik: Menampilkan Kalender Termin & Matriks Jadwal Perkuliahan.
     */
    public function index(Request $request)
    {
        \Carbon\Carbon::setLocale('id');
        app()->setLocale('id');

        $activeSemester = Setting::getActiveSemester();
        $semesterFilter = $request->query('semester', 'Semua');
        if (!in_array($semesterFilter, ['Semua', 'Ganjil', 'Genap'], true)) {
            $semesterFilter = 'Semua';
        }
        $currentView = $request->query('view', 'calendar'); // 'calendar' (default homepage) atau 'matrix'
        $terminId = $request->query('termin_id');
        // Default tercentang: Pisah kolom per kelompok A.1 / A.2
        $splitKelompok = $request->boolean('split_kelompok', true);
        // Sembunyikan kolom modul/kelompok yang tidak memiliki jadwal pada hari terpilih
        $hideEmpty = $request->boolean('hide_empty', false);

        $today = Carbon::today();
        $todayDateStr = $today->format('Y-m-d');

        // Ambil Termin yang sesuai
        if ($terminId) {
            $currentTermin = Termin::find($terminId);
        } else {
            $terminQuery = Termin::query();
            if ($semesterFilter !== 'Semua') {
                $terminQuery->where('tipe_semester', $semesterFilter);
            }
            $currentTermin = (clone $terminQuery)
                ->whereDate('tanggal_mulai', '<=', $todayDateStr)
                ->whereDate('tanggal_selesai', '>=', $todayDateStr)
                ->orderByDesc('is_aktif')
                ->first()
                ?: (clone $terminQuery)->where('is_aktif', true)->first()
                ?: (clone $terminQuery)->orderByDesc('tanggal_mulai')->first();
        }

        $termins = Termin::when($semesterFilter !== 'Semua', fn ($q) => $q->where('tipe_semester', $semesterFilter))
            ->orderBy('tahun_ajaran', 'desc')
            ->orderBy('nomor')
            ->get();
        $allTerminsList = Termin::orderBy('tanggal_mulai')->get();
        $allSemestersList = Semester::orderBy('tanggal_mulai')->get();

        // Ambil Daftar Minggu
        $daftarMinggu = $currentTermin ? $currentTermin->daftar_minggu : [];
        if (empty($daftarMinggu)) {
            $startFallback = Carbon::now()->startOfWeek(Carbon::MONDAY);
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

        // --- DETEKSI TANGGAL HARI INI (TODAY) SECARA OTOMATIS ---
        $daySlugMap = [
            Carbon::MONDAY => 'senin',
            Carbon::TUESDAY => 'selasa',
            Carbon::WEDNESDAY => 'rabu',
            Carbon::THURSDAY => 'kamis',
            Carbon::FRIDAY => 'jumat',
            Carbon::SATURDAY => 'sabtu',
            Carbon::SUNDAY => 'senin',
        ];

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

        // Tentukan nomor minggu aktif
        $mingguNomor = $request->has('minggu') ? (int) $request->query('minggu') : $defaultMingguNomor;

        // Tentukan hari aktif: jika user memilih hari, pakai pilihan user.
        // Jika tidak ada di query, dan minggu terpilih adalah minggu hari ini, maka langsung buka HARI INI!
        if ($request->has('hari')) {
            $hariSlug = $request->query('hari');
        } elseif ($mingguNomor === $defaultMingguNomor && $todayInTermin) {
            $hariSlug = $defaultHariSlug;
        } else {
            $hariSlug = 'senin';
        }

        // --- DUKUNGAN KLIK KOTAK TANGGAL DARI KALENDER: ?tanggal=YYYY-MM-DD ---
        if ($request->has('tanggal') && !empty($request->query('tanggal'))) {
            try {
                $targetDate = Carbon::parse($request->query('tanggal'));
                $targetDateStr = $targetDate->format('Y-m-d');

                // Cari termin yang mencakup tanggal ini jika ada
                $matchingTermin = Termin::when($semesterFilter !== 'Semua', fn ($q) => $q->where('tipe_semester', $semesterFilter))
                    ->where('tanggal_mulai', '<=', $targetDateStr)
                    ->where('tanggal_selesai', '>=', $targetDateStr)
                    ->orderByDesc('is_aktif')
                    ->first();
                if ($matchingTermin) {
                    $currentTermin = $matchingTermin;
                    $daftarMinggu = $currentTermin->daftar_minggu;
                }

                foreach ($daftarMinggu as $m) {
                    if ($targetDateStr >= $m['tanggal_mulai'] && $targetDateStr <= $m['tanggal_selesai']) {
                        $mingguNomor = (int) $m['nomor'];
                        break;
                    }
                }

                // Jika user tidak memilih 'hari' secara spesifik, gunakan hari dari tanggal kalender
                if (!$request->has('hari')) {
                    $hariSlug = $daySlugMap[$targetDate->dayOfWeek] ?? 'senin';
                }
            } catch (\Exception $e) {
                // Abaikan jika format tidak valid
            }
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

        // Tanggal awal tampilan Kalender Publik: default hari ini agar selalu membuka bulan berjalan
        if ($request->filled('tanggal')) {
            try {
                $calendarInitialDate = Carbon::parse($request->query('tanggal'))->format('Y-m-d');
            } catch (\Exception $e) {
                $calendarInitialDate = $todayDateStr;
            }
        } elseif ($request->filled('termin_id') || $request->filled('minggu')) {
            $calendarInitialDate = $selectedDate;
        } else {
            $calendarInitialDate = $todayDateStr;
        }

        // Ambil modul-modul sesuai termin & tahun ajaran tanggal terpilih
        $moduls = AcademicContext::getModulsForDate($selectedDate, $semesterFilter, $currentTermin);
        $allModulsList = Modul::with('terminModel')->orderBy('nama')->get();
        $dosens = Dosen::orderBy('nama')->get();
        $ruangans = Ruangan::getFilterOptions();
        $kelompoks = Jadwal::when($semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
                $query->whereHas('modul', function ($q) use ($semesterFilter) {
                    $q->where('tipe_semester', $semesterFilter);
                });
            })
            ->whereNotNull('kelompok')
            ->distinct()
            ->pluck('kelompok')
            ->all();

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

        // Ambil Jadwal pada tanggal terpilih untuk Matriks
        $jadwalsOnDate = Jadwal::with(['modul', 'dosen', 'mataKuliah'])
            ->whereDate('tanggal', $selectedDate)
            ->get();

        // Pemetaan Grid Matriks: $grid[slot_idx][col_idx]
        $grid = [];
        $occupied = [];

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

                $matchedJadwal = null;
                foreach ($jadwalsOnDate as $j) {
                    if ($j->modul_id != $col['modul_id']) {
                        continue;
                    }

                    if (!empty($col['kelompok'])) {
                        $jKelompok = trim($j->kelompok ?? '');
                        if (!empty($jKelompok) && 
                            $jKelompok !== 'Semua Kelompok' && 
                            $jKelompok !== 'Semua' && 
                            stripos($jKelompok, $col['kelompok']) === false) {
                            continue;
                        }
                    }

                    $jMulai = substr($j->jam_mulai, 0, 5);
                    $jSelesai = substr($j->jam_selesai, 0, 5);

                    if ($jMulai < $slotSelesai && $jSelesai > $slotMulai) {
                        $matchedJadwal = $j;
                        break;
                    }
                }

                if ($matchedJadwal) {
                    $rowspan = 1;
                    $maxSlotIndex = ($s < 5) ? 4 : 8; // Batasi sebelum ISHOMA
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

        // Hitung jumlah kolom kosong & saring jika opsi Sembunyikan Kolom Kosong aktif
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

        // Jadwal untuk panel ringkasan kanan pada tampilan kalender:
        // Selalu utamakan jadwal hari ini (WIB); jika kosong, tampilkan tanggal jadwal terdekat berikutnya.
        $upcomingDay = null;
        $upcomingJadwals = collect();
        if ($currentView === 'calendar') {
            $todayWib = Carbon::today('Asia/Jakarta');
            $todayWibStr = $todayWib->format('Y-m-d');

            $baseUpcomingQuery = Jadwal::with(['modul', 'dosen', 'mataKuliah'])
                ->when($semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
                    $query->whereHas('modul', function ($q) use ($semesterFilter) {
                        $q->where('tipe_semester', $semesterFilter);
                    });
                });

            // 1. Cek jadwal hari ini terlebih dahulu
            $todayJadwals = (clone $baseUpcomingQuery)
                ->whereDate('tanggal', $todayWibStr)
                ->orderBy('jam_mulai')
                ->get();

            if ($todayJadwals->isNotEmpty()) {
                $upcomingJadwals = $todayJadwals;
                $upcomingDay = [
                    'nama' => $todayWib->translatedFormat('l'),
                    'short_date' => $todayWib->translatedFormat('d M'),
                    'date' => $todayWibStr,
                    'is_today' => true,
                    'is_upcoming' => false,
                ];
            } else {
                // 2. Jika hari ini kosong, cari tanggal jadwal terdekat berikutnya
                $nextScheduleDate = (clone $baseUpcomingQuery)
                    ->whereDate('tanggal', '>', $todayWibStr)
                    ->orderBy('tanggal')
                    ->value('tanggal');

                if ($nextScheduleDate) {
                    $targetPanelDate = Carbon::parse($nextScheduleDate)->format('Y-m-d');
                    $upcomingJadwals = (clone $baseUpcomingQuery)
                        ->whereDate('tanggal', $targetPanelDate)
                        ->orderBy('jam_mulai')
                        ->get();
                    $panelDateObj = Carbon::parse($targetPanelDate);
                    $upcomingDay = [
                        'nama' => $panelDateObj->translatedFormat('l'),
                        'short_date' => $panelDateObj->translatedFormat('d M'),
                        'date' => $targetPanelDate,
                        'is_today' => false,
                        'is_upcoming' => true,
                    ];
                } else {
                    $upcomingDay = [
                        'nama' => $todayWib->translatedFormat('l'),
                        'short_date' => $todayWib->translatedFormat('d M'),
                        'date' => $todayWibStr,
                        'is_today' => true,
                        'is_upcoming' => false,
                    ];
                }
            }
        }

        // Statistik singkat untuk portal publik
        $totalModulsCount = $moduls->count();
        $totalDosensCount = $dosens->count();
        $totalJadwalsCount = Jadwal::when($semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
            $query->whereHas('modul', function ($q) use ($semesterFilter) {
                $q->where('tipe_semester', $semesterFilter);
            });
        })->count();

        return view('public.dashboard', compact(
            'activeSemester',
            'semesterFilter',
            'currentView',
            'currentTermin',
            'termins',
            'allTerminsList',
            'allSemestersList',
            'daftarMinggu',
            'selectedMinggu',
            'mingguNomor',
            'days',
            'selectedDay',
            'hariSlug',
            'selectedDate',
            'calendarInitialDate',
            'columns',
            'timeSlots',
            'grid',
            'jadwalsOnDate',
            'upcomingDay',
            'upcomingJadwals',
            'moduls',
            'allModulsList',
            'dosens',
            'ruangans',
            'kelompoks',
            'splitKelompok',
            'hideEmpty',
            'hiddenEmptyCount',
            'totalModulsCount',
            'totalDosensCount',
            'totalJadwalsCount'
        ));
    }

    /**
     * JSON Endpoint Publik untuk Kalender FullCalendar.js.
     */
    public function events(Request $request)
    {
        $semesterFilter = $request->query('semester', 'Semua');
        if (!in_array($semesterFilter, ['Semua', 'Ganjil', 'Genap'], true)) {
            $semesterFilter = 'Semua';
        }
        $modulId = $request->query('modul_id');
        $dosenId = $request->query('dosen_id');
        $kelompok = $request->query('kelompok');
        $ruangan = $request->query('ruangan');
        $start = $request->query('start');
        $end = $request->query('end');

        $jadwals = Jadwal::with('modul', 'dosen')
            ->when($start, function ($q, $start) {
                return $q->whereDate('tanggal', '>=', substr($start, 0, 10));
            })
            ->when($end, function ($q, $end) {
                return $q->whereDate('tanggal', '<=', substr($end, 0, 10));
            })
            ->when($semesterFilter && $semesterFilter !== 'Semua', function ($query) use ($semesterFilter) {
                return $query->whereHas('modul', function ($q) use ($semesterFilter) {
                    $q->where('tipe_semester', $semesterFilter);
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

            $titlePrefix = '';
            if ($dosenInisial) {
                $titlePrefix .= "[{$dosenInisial}] ";
            }
            if ($j->kelompok && $j->kelompok !== 'Semua Kelompok') {
                $titlePrefix .= "[{$j->kelompok}] ";
            }

            return [
                'id' => $j->id,
                'title' => $titlePrefix . $j->nama_kuliah,
                'start' => $start,
                'end' => $end,
                'backgroundColor' => $warna,
                'borderColor' => $warna,
                'textColor' => '#ffffff',
                'extendedProps' => [
                    'nama_kuliah' => $j->nama_kuliah,
                    'tipe_kegiatan' => $j->tipe_kegiatan,
                    'modul_id' => $j->modul_id,
                    'modul_nama' => $j->modul->nama ?? '-',
                    'modul_kode' => $j->modul->kode ?? '-',
                    'modul_warna' => $warna,
                    'dosen_id' => $j->dosen_id,
                    'dosen' => $dosenLabel,
                    'dosen_utama' => $dosenUtama,
                    'dosen_pendamping' => $pendampingList,
                    'dosen_pengampu_list' => $j->dosen_pengampu_list,
                    'dosen_all_labels' => $allLabels,
                    'dosen_inisial' => $dosenInisial,
                    'pj_modul' => $j->pj_modul_formatted,
                    'pj_modul_list' => $j->pj_modul_list->map(fn($p) => ['kode' => $p->kode, 'nama' => $p->nama])->values()->all(),
                    'ruangan' => $j->ruangan ?? '-',
                    'kelompok' => $j->kelompok ?? 'Semua Kelompok',
                    'catatan' => $j->catatan ?? '-',
                    'jam' => substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5) . ' WIB',
                    'tanggal_indo' => $j->tanggal->translatedFormat('l, d F Y'),
                ]
            ];
        });

        return response()->json($events);
    }
}

