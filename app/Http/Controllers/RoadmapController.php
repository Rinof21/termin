<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\JadwalHistory;
use App\Models\MasterModul;
use App\Models\Modul;
use App\Models\Ruangan;
use App\Models\Semester;
use App\Models\Termin;
use App\Support\AcademicContext;
use Illuminate\Http\Request;

class RoadmapController extends Controller
{
    /**
     * Tampilkan halaman roadmap pengembangan dan changelog sistem perkuliahan.
     */
    public function index()
    {
        $stats = [
            'total_moduls' => Modul::count(),
            'total_master_moduls' => MasterModul::count(),
            'total_dosens' => Dosen::count(),
            'total_ruangans' => Ruangan::count(),
            'total_jadwals' => Jadwal::count(),
            'total_histories' => JadwalHistory::count(),
            'total_termins' => Termin::count(),
            'total_semesters' => Semester::count(),
        ];

        $recentHistories = JadwalHistory::with('jadwal')
            ->latest()
            ->take(8)
            ->get();

        return view('admin.roadmap.index', compact('stats', 'recentHistories'));
    }
}

