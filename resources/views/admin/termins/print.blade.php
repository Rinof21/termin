<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Beban Mengajar Dosen - {{ $termin->nama }} ({{ $termin->tahun_ajaran }})</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 15mm 12mm 15mm;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: white !important;
                color: #0f172a !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                font-size: 11px;
            }
            .page-break {
                page-break-after: always;
            }
            table {
                page-break-inside: auto;
            }
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            thead {
                display: table-header-group;
            }
            tfoot {
                display: table-footer-group;
            }
        }
        body {
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f8fafc;
            color: #1e293b;
        }
    </style>
</head>
<body class="p-4 sm:p-8">

    <!-- Top Floating Toolbar (No Print) -->
    <div class="no-print max-w-6xl mx-auto mb-6 p-4 bg-white rounded-2xl shadow-sm border border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.termins.show', $termin) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-semibold">
                <i class="bi bi-arrow-left"></i> Kembali ke Termin
            </a>
            <span class="text-xs text-slate-400">|</span>
            <div>
                <h2 class="text-sm font-bold text-slate-800">Format Cetak Resmi Dekanat</h2>
                <p class="text-xs text-slate-500">Siap dicetak langsung atau disimpan sebagai PDF (A4 Landscape)</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.termins.export-xlsx', $termin) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition">
                <i class="bi bi-file-earmark-excel"></i> Unduh File Excel (.xlsx)
            </a>
            <button onclick="window.print()" class="inline-flex items-center gap-1.5 px-4 py-1.5 bg-brand-600 hover:bg-brand-700 text-white rounded-lg text-xs font-bold shadow-sm transition">
                <i class="bi bi-printer-fill"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <!-- Paper Sheet Container -->
    <div class="max-w-6xl mx-auto bg-white p-8 sm:p-12 shadow-md sm:rounded-2xl border border-slate-200 print:shadow-none print:border-none print:p-0">

        <!-- KOP SURAT FAKULTAS -->
        <div class="border-b-2 border-slate-900 pb-4 mb-6">
            <div class="flex items-center justify-between gap-6">
                <div class="w-20 h-20 flex items-center justify-center bg-slate-100 rounded-full border border-slate-300 font-bold text-slate-700 text-center leading-none text-xs">
                    LOGO<br>FAKULTAS
                </div>
                <div class="text-center flex-1">
                    <h2 class="text-sm font-semibold tracking-wider uppercase text-slate-600">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</h2>
                    <h1 class="text-lg sm:text-xl font-black uppercase text-slate-900 tracking-tight">FAKULTAS KEDOKTERAN</h1>
                    <h3 class="text-xs font-bold uppercase text-slate-700">PROGRAM STUDI SARJANA KEDOKTERAN</h3>
                    <p class="text-[11px] text-slate-500 mt-1">Jalan Pendidikan Kedokteran No. 1 &bull; Telp. (021) 1234567 &bull; Website: fk.ac.id</p>
                </div>
                <div class="w-20 text-right text-[10px] text-slate-400">
                    <span class="inline-block px-2 py-1 bg-slate-100 rounded border border-slate-200 font-mono">DOKUMEN RESMI</span>
                </div>
            </div>
        </div>

        <!-- JUDUL LAPORAN -->
        <div class="text-center mb-6">
            <h2 class="text-base sm:text-lg font-black uppercase text-slate-900 underline underline-offset-4 tracking-wide">
                REKAPITULASI LAPORAN BEBAN MENGAJAR DOSEN
            </h2>
            <p class="text-xs font-semibold text-slate-700 mt-1">
                {{ strtoupper($termin->nama) }} &bull; SEMESTER {{ strtoupper($termin->tipe_semester) }} TAHUN AKADEMIK {{ $termin->tahun_ajaran }}
            </p>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Periode Pelaksanaan: <strong>{{ $termin->rentang_tanggal }}</strong> ({{ count($daftarMinggu) }} Pekan Blok Perkuliahan)
            </p>
        </div>

        <!-- TABEL BEBAN MENGAJAR -->
        <div class="overflow-x-auto mb-8">
            <table class="w-full text-[11px] border-collapse border border-slate-400">
                <thead>
                    <tr class="bg-slate-100 text-slate-800 font-bold text-center">
                        <th class="border border-slate-400 px-2 py-2 w-8">NO</th>
                        <th class="border border-slate-400 px-3 py-2 text-left">NAMA DOSEN PENGAMPU</th>
                        <th class="border border-slate-400 px-2 py-2 w-16">KODE</th>
                        <th class="border border-slate-400 px-2 py-2 w-28">NIP</th>
                        @foreach($daftarMinggu as $m)
                            <th class="border border-slate-400 px-2 py-2 w-12">
                                M-{{ $m['nomor'] }}
                                <div class="text-[9px] font-normal text-slate-500">{{ \Carbon\Carbon::parse($m['tanggal_mulai'])->format('d/m') }}</div>
                            </th>
                        @endforeach
                        <th class="border border-slate-400 px-2 py-2 w-16 bg-slate-200">TOTAL SESI</th>
                        <th class="border border-slate-400 px-2 py-2 w-14">TARGET</th>
                        <th class="border border-slate-400 px-2 py-2 w-16">SELISIH</th>
                        <th class="border border-slate-400 px-3 py-2 text-left">CATATAN EVALUASI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($laporanDosen as $idx => $row)
                        <tr class="{{ $idx % 2 === 0 ? 'bg-white' : 'bg-slate-50/60' }} hover:bg-slate-100/50">
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-medium">{{ $idx + 1 }}</td>
                            <td class="border border-slate-400 px-3 py-1.5 font-bold text-slate-900">{{ $row['nama'] }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-mono text-slate-700">{{ $row['kode'] ?? '-' }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-mono text-slate-600">{{ $row['nip'] ?? '-' }}</td>
                            @foreach($daftarMinggu as $m)
                                @php $cnt = $row['minggu'][$m['nomor']] ?? 0; @endphp
                                <td class="border border-slate-400 px-2 py-1.5 text-center {{ $cnt > 0 ? 'font-bold text-slate-900' : 'text-slate-400' }}">
                                    {{ $cnt > 0 ? $cnt : '-' }}
                                </td>
                            @endforeach
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-black bg-slate-100 text-slate-900">{{ $row['total'] }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center text-slate-600">{{ $row['target'] }}</td>
                            <td class="border border-slate-400 px-2 py-1.5 text-center font-bold {{ $row['selisih'] < 0 ? 'text-amber-800' : ($row['selisih'] > 0 ? 'text-emerald-800' : 'text-slate-600') }}">
                                {{ $row['selisih'] > 0 ? '+' . $row['selisih'] : $row['selisih'] }}
                            </td>
                            <td class="border border-slate-400 px-3 py-1.5 text-slate-700">
                                {{ $row['catatan'] }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 8 + count($daftarMinggu) }}" class="border border-slate-400 px-4 py-8 text-center text-slate-400 italic">
                                Belum ada sesi jadwal kuliah yang terplot pada periode termin ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-slate-200 font-black text-slate-900">
                        <td colspan="4" class="border border-slate-400 px-3 py-2 text-right">TOTAL KESELURUHAN SESI PER PEKAN:</td>
                        @foreach($daftarMinggu as $m)
                            <td class="border border-slate-400 px-2 py-2 text-center">{{ $weeklyTotals[$m['nomor']] ?? 0 }}</td>
                        @endforeach
                        <td class="border border-slate-400 px-2 py-2 text-center text-emerald-900 text-xs">{{ $totalSeluruhSesi }}</td>
                        <td colspan="3" class="border border-slate-400 px-3 py-2 text-left text-[10px] text-slate-600 font-normal">
                            Total Dosen Pengampu: {{ $totalDosenAktif }} Orang
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- TANDA TANGAN PEJABAT DEKANAT -->
        <div class="grid grid-cols-2 gap-12 mt-12 pt-4 text-xs text-slate-800">
            <div>
                <p>Mengetahui,</p>
                <p class="font-bold text-slate-900">Wakil Dekan I Bidang Akademik</p>
                <div class="h-24"></div>
                <p class="font-black text-slate-900 underline underline-offset-2">Prof. Dr. dr. Nama Pejabat Dekan, Sp.A(K)</p>
                <p class="text-slate-600 text-[11px]">NIP. 19750101 200003 1 001</p>
            </div>
            <div class="text-right">
                <p>Dikeluarkan di: Kampus Kedokteran</p>
                <p>Pada tanggal: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
                <p class="font-bold text-slate-900 mt-2">Ketua Program Studi Sarjana Kedokteran</p>
                <div class="h-20"></div>
                <p class="font-black text-slate-900 underline underline-offset-2">dr. Nama Kaprodi Kedokteran, M.Biomed, Ph.D</p>
                <p class="text-slate-600 text-[11px]">NIP. 19800202 200501 2 002</p>
            </div>
        </div>

        <!-- Footer Catatan Sistem -->
        <div class="mt-8 pt-4 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-400">
            <span>Dicetak otomatis melalui Sistem Manajemen Jadwal S1 Kedokteran (TERMIN)</span>
            <span>Waktu Cetak: {{ \Carbon\Carbon::now()->format('d/m/Y H:i:s') }} WIB</span>
        </div>

    </div>

</body>
</html>

