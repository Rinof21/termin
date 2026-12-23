<?php

namespace App\Http\Controllers;

class GuideController extends Controller
{
    /**
     * Tampilkan halaman petunjuk penggunaan untuk admin SINAPS.
     */
    public function index()
    {
        $slotJam = JadwalController::getSlotJam();

        return view('admin.guide.index', compact('slotJam'));
    }
}
