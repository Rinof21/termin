<?php

namespace App\Http\Controllers;

use App\Support\AcademicContext;
use Illuminate\Http\Request;

class AcademicContextController extends Controller
{
    /**
     * Beralih filter tahun ajaran, semester, atau termin untuk sesi admin saat ini.
     * Tidak mengubah data global di database sehingga halaman publik & user lain tidak terpengaruh.
     */
    public function switch(Request $request)
    {
        $request->validate([
            'tahun_semester' => 'nullable|string|max:20',
            'termin_id' => 'nullable|integer|exists:termins,id',
        ]);

        AcademicContext::setSessionFilter(
            $request->input('tahun_semester'),
            $request->filled('termin_id') ? (int) $request->input('termin_id') : null
        );

        $activeTa = AcademicContext::getActiveTahunAjaran();
        $activeSem = AcademicContext::getActiveSemester();

        return $this->cleanRedirectBack(
            $request,
            "Filter sesi Anda aktif: T.A. {$activeTa} (Semester {$activeSem}). Halaman publik dan pengguna lain tidak terpengaruh."
        );
    }

    /**
     * Kembalikan filter sesi ke periode resmi akademik yang sedang berjalan.
     */
    public function reset(Request $request)
    {
        AcademicContext::clearSessionFilter();

        return $this->cleanRedirectBack(
            $request,
            'Filter sesi dinonaktifkan. Tampilan kembali mengikuti periode resmi akademik berjalan.'
        );
    }

    /**
     * Redirect kembali dengan menghapus parameter query filter lokal yang bentrok dengan sesi.
     */
    protected function cleanRedirectBack(Request $request, string $message)
    {
        $referer = $request->headers->get('referer');
        if ($referer) {
            $urlParts = parse_url($referer);
            $path = $urlParts['path'] ?? '/admin/moduls';
            $queryParams = [];
            if (isset($urlParts['query'])) {
                parse_str($urlParts['query'], $queryParams);
                unset(
                    $queryParams['tahun_ajaran'], 
                    $queryParams['tipe'], 
                    $queryParams['semester'], 
                    $queryParams['tahun_semester'], 
                    $queryParams['termin_id']
                );
            }
            $cleanUrl = $path . (!empty($queryParams) ? '?' . http_build_query($queryParams) : '');
            return redirect($cleanUrl)->with('success', $message);
        }

        return redirect()->back()->with('success', $message);
    }
}

