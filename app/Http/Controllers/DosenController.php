<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DosenController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:lihat-dosen', only: ['index', 'show', 'exportXlsx', 'templateXlsx']),
            new Middleware('permission:tambah-dosen', only: ['create', 'store', 'quickStore', 'importXlsx']),
            new Middleware('permission:ubah-dosen', only: ['edit', 'update']),
            new Middleware('permission:hapus-dosen', only: ['destroy', 'bulkDelete']),
        ];
    }

    /**
     * Tampilkan daftar dosen pengampu.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');

        $dosens = Dosen::withCount('jadwals', 'modulKoordinator')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('kode', 'like', "%{$search}%")
                      ->orWhere('nip', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode')
            ->paginate(15)
            ->withQueryString();

        $usageMap = Dosen::buildUsageMap($dosens->getCollection());

        return view('admin.dosens.index', compact('dosens', 'search', 'usageMap'));
    }

    /**
     * Tampilkan form tambah dosen.
     */
    public function create()
    {
        return view('admin.dosens.create');
    }

    /**
     * Simpan data dosen baru.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:dosens,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));

        Dosen::create($validated);

        return redirect()->route('admin.dosens.index')
            ->with('success', 'Data Dosen berhasil ditambahkan.');
    }

    /**
     * Tampilkan form ubah data dosen.
     */
    public function edit(Dosen $dosen)
    {
        return view('admin.dosens.edit', compact('dosen'));
    }

    /**
     * Perbarui data dosen.
     */
    public function update(Request $request, Dosen $dosen)
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('dosens')->ignore($dosen->id)],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));

        $dosen->update($validated);

        return redirect()->route('admin.dosens.index')
            ->with('success', 'Data Dosen berhasil diperbarui.');
    }

    /**
     * Hapus data dosen.
     */
    public function destroy(Dosen $dosen)
    {
        if ($dosen->jadwals()->count() > 0) {
            return back()->with('error', 'Dosen tidak dapat dihapus karena masih terdaftar pada jadwal kuliah aktif.');
        }

        $dosen->delete();

        return redirect()->route('admin.dosens.index')
            ->with('success', 'Data Dosen berhasil dihapus.');
    }

    /**
     * Hapus banyak dosen sekaligus (Bulk Delete).
     */
    public function bulkDelete(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['exists:dosens,id'],
        ]);

        $dosensWithJadwal = Dosen::whereIn('id', $validated['ids'])
            ->whereHas('jadwals')
            ->pluck('nama')
            ->toArray();

        if (!empty($dosensWithJadwal)) {
            $namaList = implode(', ', array_slice($dosensWithJadwal, 0, 3));
            if (count($dosensWithJadwal) > 3) {
                $namaList .= ' dan ' . (count($dosensWithJadwal) - 3) . ' dosen lainnya';
            }
            return back()->with('error', "Gagal menghapus: Dosen ($namaList) masih memiliki jadwal perkuliahan aktif. Hapus atau alihkan jadwal kuliah dosen tersebut terlebih dahulu.");
        }

        $count = Dosen::whereIn('id', $validated['ids'])->delete();

        return back()->with('success', "Sebanyak {$count} data dosen berhasil dihapus sekaligus.");
    }

    /**
     * Daftarkan dosen luar / tidak tetap secara cepat via AJAX dari formulir jadwal perkuliahan.
     */
    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'kode' => ['nullable', 'string', 'max:20'],
        ]);

        $nama = trim($validated['nama']);
        $kode = !empty($validated['kode']) ? strtoupper(trim($validated['kode'])) : null;

        if (!$kode) {
            $kode = $this->generateUniqueKode($nama);
        } else {
            if (Dosen::where('kode', $kode)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => "Inisial / Kode Dosen '{$kode}' sudah digunakan oleh dosen lain. Silakan ubah inisialnya.",
                ], 422);
            }
        }

        $dosen = Dosen::create([
            'kode' => $kode,
            'nama' => $nama,
        ]);

        return response()->json([
            'success' => true,
            'message' => "Dosen luar '{$nama}' [{$kode}] berhasil didaftarkan.",
            'dosen' => [
                'id' => $dosen->id,
                'kode' => $dosen->kode,
                'nama' => $dosen->nama,
            ],
        ]);
    }

    /**
     * Generate inisial unik dari nama dosen luar (misal: "dr. Bambang Wijaya" -> "BW" atau "BMW").
     */
    protected function generateUniqueKode(string $nama): string
    {
        // Bersihkan gelar kedokteran dan akademis umum
        $clean = preg_replace('/\b(dr|drg|prof|ir|sp|subsp|m\.kes|m\.ked|m\.sc|ph\.d|s\.ked|m\.biomed|aiv|k)\b/i', '', $nama);
        $clean = preg_replace('/[^a-zA-Z\s]/', '', $clean);
        $words = array_values(array_filter(explode(' ', trim($clean))));

        $candidate = '';
        if (count($words) >= 3) {
            $candidate = substr($words[0], 0, 1) . substr($words[1], 0, 1) . substr($words[2], 0, 1);
        } elseif (count($words) === 2) {
            $candidate = substr($words[0], 0, 2) . substr($words[1], 0, 1);
        } elseif (count($words) === 1) {
            $candidate = substr($words[0], 0, 3);
        }

        $candidate = strtoupper($candidate);
        if (strlen($candidate) < 2) {
            $candidate = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $nama), 0, 3));
        }
        if (strlen($candidate) < 2) {
            $candidate = 'DL';
        }

        $baseCandidate = $candidate;
        $counter = 1;
        while (Dosen::where('kode', $candidate)->exists()) {
            $candidate = substr($baseCandidate, 0, 16) . $counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * Ekspor seluruh data dosen ke file Excel (.xlsx).
     */
    public function exportXlsx()
    {
        $dosens = Dosen::withCount('jadwals', 'modulKoordinator')->orderBy('kode')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Dosen');

        // Judul Dokumen
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', 'DATA DOSEN PROGRAM STUDI S1 KEDOKTERAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF1E293B'));
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->mergeCells('A2:G2');
        $sheet->setCellValue('A2', 'Diekspor pada: ' . date('d F Y, H:i') . ' WIB | Total: ' . $dosens->count() . ' Dosen');
        $sheet->getStyle('A2')->getFont()->setSize(10)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        // Header Tabel
        $headers = [
            'A4' => 'No.',
            'B4' => 'Kode / Inisial',
            'C4' => 'Nama Dosen & Gelar',
            'D4' => 'NIP',
            'E4' => 'Email',
            'F4' => 'No. HP / Kontak',
            'G4' => 'Beban Jadwal (Sesi)',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4F46E5'], // Indigo-600
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '4338CA'],
                ],
            ],
        ];

        $sheet->getStyle('A4:G4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(28);

        // Isi Data Dosen
        $row = 5;
        $no = 1;
        foreach ($dosens as $d) {
            $sheet->setCellValue('A' . $row, $no++);
            $sheet->setCellValue('B' . $row, $d->kode);
            $sheet->setCellValue('C' . $row, $d->nama);
            $sheet->setCellValueExplicit('D' . $row, $d->nip ?: '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('E' . $row, $d->email ?: '-');
            $sheet->setCellValueExplicit('F' . $row, $d->no_hp ?: '-', \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('G' . $row, $d->jadwals_count . ' Sesi');

            // Format Baris Data
            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('B' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->applyFromArray(['font' => ['bold' => true]]);
            $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Warna selang-seling (zebra)
            if ($row % 2 === 0) {
                $sheet->getStyle('A' . $row . ':G' . $row)->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            $sheet->getStyle('A' . $row . ':G' . $row)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setRGB('E2E8F0');

            $sheet->getRowDimension($row)->setRowHeight(22);
            $row++;
        }

        // Auto-fit kolom
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Data_Dosen_S1_Kedokteran_' . date('Ymd_His') . '.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Unduh template file Excel untuk impor data dosen.
     */
    public function templateXlsx()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template Import');

        // Header Petunjuk
        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', 'TEMPLATE IMPORT DATA DOSEN S1 KEDOKTERAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF0F172A'));

        $sheet->mergeCells('A2:E2');
        $sheet->setCellValue('A2', 'Petunjuk: Kolom [Kode] dan [Nama] wajib diisi. [NIP], [Email], dan [No_HP] opsional. Kode yang sudah ada akan diperbarui datanya.');
        $sheet->getStyle('A2')->getFont()->setSize(9)->setItalic(true)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF64748B'));

        // Baris Header Kolom
        $headers = [
            'A4' => 'Kode',
            'B4' => 'Nama',
            'C4' => 'NIP',
            'D4' => 'Email',
            'E4' => 'No_HP',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A4:E4')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']], // Emerald-600
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '047857']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(26);

        // Contoh Data (Sample Rows)
        $samples = [
            ['ABR', 'Abror I', '198501012010121001', 'abror@untan.ac.id', '081234567890'],
            ['ADR', 'Andriani', '198705052012122002', 'andriani@untan.ac.id', '081234567891'],
            ['ALX', 'Alex', '198909092015041003', 'alex@untan.ac.id', '081234567892'],
            ['AMB', 'Ambar R', '199011112018032004', 'ambar@untan.ac.id', '081234567893'],
            ['AN', 'An An', '199202022020121005', 'anan@untan.ac.id', '081234567894'],
        ];

        $r = 5;
        foreach ($samples as $sample) {
            $sheet->setCellValue('A' . $r, $sample[0]);
            $sheet->setCellValue('B' . $r, $sample[1]);
            $sheet->setCellValueExplicit('C' . $r, $sample[2], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            $sheet->setCellValue('D' . $r, $sample[3]);
            $sheet->setCellValueExplicit('E' . $r, $sample[4], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);

            $sheet->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->applyFromArray(['font' => ['bold' => true]]);
            $sheet->getStyle('A' . $r . ':E' . $r)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
            $sheet->getRowDimension($r)->setRowHeight(22);
            $r++;
        }

        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'Template_Import_Dosen_Kedokteran.xlsx';

        return new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Impor data dosen dari file Excel (.xlsx, .xls, .csv).
     */
    public function importXlsx(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows)) {
                return back()->with('error', 'File Excel kosong atau tidak terbaca.');
            }

            // Temukan baris header kolom
            $headerRowIndex = null;
            $colMap = [
                'kode' => null,
                'nama' => null,
                'nip' => null,
                'email' => null,
                'no_hp' => null,
            ];

            foreach ($rows as $rowIndex => $cols) {
                foreach ($cols as $colLetter => $val) {
                    if (!$val) continue;
                    $cleanVal = strtolower(trim((string)$val));
                    if (in_array($cleanVal, ['kode', 'inisial', 'kode dosen', 'inisial dosen', 'id'])) {
                        $colMap['kode'] = $colLetter;
                    } elseif (in_array($cleanVal, ['nama', 'nama dosen', 'nama lengkap', 'nama dosen & gelar', 'dosen'])) {
                        $colMap['nama'] = $colLetter;
                    } elseif (in_array($cleanVal, ['nip', 'no nip', 'nomor induk'])) {
                        $colMap['nip'] = $colLetter;
                    } elseif (in_array($cleanVal, ['email', 'e-mail', 'surel'])) {
                        $colMap['email'] = $colLetter;
                    } elseif (in_array($cleanVal, ['no_hp', 'no hp', 'hp', 'telepon', 'kontak', 'no telepon', 'wa', 'whatsapp'])) {
                        $colMap['no_hp'] = $colLetter;
                    }
                }

                // Header terdeteksi jika minimal kolom nama atau kode ditemukan
                if ($colMap['nama'] !== null || $colMap['kode'] !== null) {
                    $headerRowIndex = $rowIndex;
                    break;
                }
            }

            // Fallback default jika header tidak terdeteksi via nama kolom
            if ($headerRowIndex === null) {
                $headerRowIndex = 1;
                $colMap['kode'] = 'A';
                $colMap['nama'] = 'B';
                $colMap['nip'] = 'C';
                $colMap['email'] = 'D';
                $colMap['no_hp'] = 'E';
            }

            $createdCount = 0;
            $updatedCount = 0;
            $skippedCount = 0;

            foreach ($rows as $rowIndex => $cols) {
                // Lewati baris sebelum dan termasuk header
                if ($rowIndex <= $headerRowIndex) {
                    continue;
                }

                $rawNama = $colMap['nama'] ? ($cols[$colMap['nama']] ?? '') : '';
                $rawKode = $colMap['kode'] ? ($cols[$colMap['kode']] ?? '') : '';
                $rawNip = $colMap['nip'] ? ($cols[$colMap['nip']] ?? null) : null;
                $rawEmail = $colMap['email'] ? ($cols[$colMap['email']] ?? null) : null;
                $rawNoHp = $colMap['no_hp'] ? ($cols[$colMap['no_hp']] ?? null) : null;

                $nama = trim((string)$rawNama);
                $kode = strtoupper(trim((string)$rawKode));

                // Jika baris kosong sama sekali, lewati
                if (empty($nama) && empty($kode)) {
                    $skippedCount++;
                    continue;
                }

                // Jika nama kosong tetapi kode ada
                if (empty($nama)) {
                    $nama = $kode;
                }

                // Jika kode kosong tetapi nama ada, otomatis buat inisial unik
                if (empty($kode)) {
                    $kode = $this->generateUniqueKode($nama);
                }

                $nip = !empty($rawNip) && trim((string)$rawNip) !== '-' ? trim((string)$rawNip) : null;
                $email = !empty($rawEmail) && trim((string)$rawEmail) !== '-' ? trim((string)$rawEmail) : null;
                $noHp = !empty($rawNoHp) && trim((string)$rawNoHp) !== '-' ? trim((string)$rawNoHp) : null;

                $existing = Dosen::where('kode', $kode)->first();

                if ($existing) {
                    $existing->update([
                        'nama' => $nama,
                        'nip' => $nip ?: $existing->nip,
                        'email' => $email ?: $existing->email,
                        'no_hp' => $noHp ?: $existing->no_hp,
                    ]);
                    $updatedCount++;
                } else {
                    Dosen::create([
                        'kode' => $kode,
                        'nama' => $nama,
                        'nip' => $nip,
                        'email' => $email,
                        'no_hp' => $noHp,
                    ]);
                    $createdCount++;
                }
            }

            $msg = "Impor data dosen selesai: {$createdCount} dosen baru ditambahkan, {$updatedCount} dosen diperbarui.";
            if ($skippedCount > 0) {
                $msg .= " ({$skippedCount} baris kosong dilewati)";
            }

            return redirect()->route('admin.dosens.index')->with('success', $msg);

        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memproses file Excel: ' . $e->getMessage());
        }
    }
}

