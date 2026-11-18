<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class DosenExcelTest extends TestCase
{
    protected function getAdminUser(): User
    {
        return User::where('email', 'admin@admin.com')->first() ?: User::first();
    }

    public function test_dosen_export_xlsx_downloads_spreadsheet(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/dosens/export-xlsx');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertTrue(str_contains($response->headers->get('Content-Disposition'), 'attachment; filename="Data_Dosen_S1_Kedokteran_'));
    }

    public function test_dosen_template_xlsx_downloads_template(): void
    {
        $admin = $this->getAdminUser();

        $response = $this->actingAs($admin)->get('/admin/dosens/template-xlsx');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertTrue(str_contains($response->headers->get('Content-Disposition'), 'Template_Import_Dosen_Kedokteran.xlsx'));
    }

    public function test_dosen_import_xlsx_creates_and_updates_dosens(): void
    {
        $admin = $this->getAdminUser();

        // 1. Buat file Excel .xlsx temporer di memori/storage
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Header
        $sheet->setCellValue('A1', 'Kode');
        $sheet->setCellValue('B1', 'Nama');
        $sheet->setCellValue('C1', 'NIP');
        $sheet->setCellValue('D1', 'Email');
        $sheet->setCellValue('E1', 'No_HP');

        // Baris 1: Dosen baru
        $sheet->setCellValue('A2', 'EX1');
        $sheet->setCellValue('B2', 'dr. Eksport Satu, Sp.A');
        $sheet->setCellValue('C2', '198501012010121999');
        $sheet->setCellValue('D2', 'eksport1@untan.ac.id');
        $sheet->setCellValue('E2', '081299990001');

        // Baris 2: Dosen baru tanpa kode (otomatis digenerate)
        $sheet->setCellValue('A3', '');
        $sheet->setCellValue('B3', 'dr. Eksport Dua Wijaya');
        $sheet->setCellValue('C3', '198602022011012998');
        $sheet->setCellValue('D3', 'eksport2@untan.ac.id');
        $sheet->setCellValue('E3', '081299990002');

        $tempPath = tempnam(sys_get_temp_dir(), 'xlsx_test_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'import_dosen_test.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // 2. Kirim request POST import
        $response = $this->actingAs($admin)->post('/admin/dosens/import-xlsx', [
            'file' => $uploadedFile,
        ]);

        $response->assertRedirect('/admin/dosens');
        $response->assertSessionHas('success');

        // 3. Verifikasi data tersimpan di basis data
        $this->assertDatabaseHas('dosens', [
            'kode' => 'EX1',
            'nama' => 'dr. Eksport Satu, Sp.A',
            'nip' => '198501012010121999',
            'email' => 'eksport1@untan.ac.id',
        ]);

        $this->assertDatabaseHas('dosens', [
            'nama' => 'dr. Eksport Dua Wijaya',
        ]);

        // Bersihkan file temporer & data uji
        @unlink($tempPath);
        Dosen::where('kode', 'EX1')->delete();
        Dosen::where('nama', 'dr. Eksport Dua Wijaya')->delete();
    }
}

