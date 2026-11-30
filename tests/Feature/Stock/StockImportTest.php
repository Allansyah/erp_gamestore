<?php

namespace Tests\Feature\Stock;

use App\Models\AkunGame;
use App\Models\KategoriGame;
use App\Models\ServerGame;
use App\Services\Stock\StockSpreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use ZipArchive;

class StockImportTest extends StockTestCase
{
    // ZipStream allocates a 16 MB read buffer. Keep XLSX writes away from the retained full-suite state.
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_template_has_expected_sheets_headers_and_dropdowns(): void
    {
        $this->actingAs($this->staff('create'));
        $bytes = $this->get(route('stock.import.template'))->assertOk()->assertDownload('template-stok-akun.xlsx')->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'stok-template-');
        try {
            file_put_contents($file, $bytes);
            $book = (new XlsxReader())->load($file);
            $this->assertSame(['Stok', 'Referensi', 'Petunjuk'], $book->getSheetNames());
            $row = $book->getSheetByName('Stok')->rangeToArray('A1:P1')[0];
            $this->assertSame(explode(',', 'judul,game,jenis_akun,server,level,gender,harga_beli,harga_jual,email_login,password,password_email,karakter,lokasi_penyimpanan,tanggal_beli,deskripsi,catatan_internal'), $row);
            $this->assertSame('Game Uji', $book->getSheetByName('Referensi')->getCell('A2')->getValue());
            $archive = new ZipArchive();
            $this->assertTrue($archive->open($file));
            $xml = $archive->getFromName('xl/worksheets/sheet1.xml');
            foreach (['B', 'C', 'D', 'F', 'M'] as $column) {
                $this->assertStringContainsString('sqref="'.$column.'2:'.$column.'1001"', $xml);
            }
            $archive->close();
            $book->disconnectWorksheets();
        } finally {
            unlink($file);
        }
    }

    public function test_csv_previews_duplicates_and_bad_rows_and_only_saves_valid_stock_as_encrypted_drafts(): void
    {
        $user = $this->staff('create');
        $this->actingAs($user);
        $this->account(['email' => 'existing@example.test']);
        $other = KategoriGame::create(['name' => 'Game lain', 'code' => 'GL']);
        ServerGame::create(['kategori_game_id' => $other->id, 'name' => 'Server Lain', 'code' => 'SL']);

        $preview = $this->upload($this->csv([
            $this->row(),
            $this->row(['judul' => 'Harga salah', 'email_login' => 'invalid@example.test', 'harga_jual' => '0', 'server' => 'Server Lain', 'password' => '=UnsafeExample()']),
            $this->row(['judul' => 'Stok lama', 'email_login' => 'EXISTING@example.test']),
            $this->row(['judul' => 'Ganda satu', 'email_login' => 'same@example.test']),
            $this->row(['judul' => 'Ganda dua', 'email_login' => 'SAME@example.test']),
        ], ';'));
        $url = $preview->headers->get('Location');
        $token = $this->token($preview);
        $this->assertDatabaseCount('akun_game', 1);

        $this->get($url)->assertOk()->assertSee('5 total')->assertSee('1 valid')->assertSee('4 galat')
            ->assertSee('Email login sudah digunakan di stok.')->assertSee('Email login muncul lebih dari sekali di file.')
            ->assertSee('Server tidak ditemukan pada referensi yang sesuai.')->assertSee('st***@ex***.test')
            ->assertDontSee('stock@example.test')->assertDontSee('FakeImportPass123')->assertDontSee('=UnsafeExample()');
        $encrypted = Cache::get('stock:import:'.$user->id);
        $this->assertIsString($encrypted);
        $this->assertStringNotContainsString('FakeImportPass123', $encrypted);
        $this->assertSame('FakeImportPass123', Crypt::decrypt($encrypted)['rows'][0]['cells']['password']);

        $this->post(route('stock.import.store'), ['preview' => $token])->assertRedirect($url)->assertSessionHas('success');
        $this->assertDatabaseCount('akun_game', 2);
        $saved = AkunGame::where('judul', 'Baris Valid')->sole();
        $this->assertSame('ready', $saved->status);
        $this->assertFalse($saved->is_active);
        $this->assertSame($this->simpan->id, $saved->simpan_id);
        $this->assertSame($this->server->id, $saved->server_id);
        $this->assertSame([$this->character->id], $saved->characters()->pluck('master_character.id')->all());
        $this->assertSame('stock@example.test', $saved->email);
        $raw = DB::table('akun_game')->find($saved->id);
        $this->assertSame('FakeImportPass123', Crypt::decryptString($raw->password));
        $this->assertNotSame('stock@example.test', $raw->email);
        $this->assertNotSame('FakeEmailPass123', $raw->email_password);

        $log = DB::table('activity_log')->where('log_name', 'impor stok')->sole();
        $this->assertSame(1, json_decode($log->properties, true)['jumlah']);
        $this->assertStringNotContainsString('FakeImportPass123', json_encode($log));
        $this->assertStringNotContainsString('stock@example.test', json_encode($log));
        $this->postJson(route('stock.import.store'), ['preview' => $token])->assertUnprocessable();
        $this->assertDatabaseCount('akun_game', 2);

        $downloadUrl = route('stock.import.failed', ['preview' => $token]);
        $csv = $this->get($downloadUrl)->assertDownload('stok-gagal.csv')->streamedContent();
        $this->assertStringContainsString('alasan', $csv);
        $this->assertStringContainsString('invalid@example.test', $csv);
        $this->assertStringContainsString("'=UnsafeExample()", $csv);
        $this->assertStringNotContainsString('stock@example.test', $csv);
        $this->get($downloadUrl)->assertNotFound();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_xlsx_upload_accepts_native_dates_and_rejects_formulas_without_reading_their_result(): void
    {
        $this->actingAs($this->staff('create'));
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Stok');
        $sheet->fromArray(StockSpreadsheet::HEADERS);
        foreach ($this->row() as $i => $cell) {
            $sheet->setCellValueExplicit([$i + 1, 2], $cell, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit([$i + 1, 3], $cell, DataType::TYPE_STRING);
        }
        $sheet->setCellValue('N2', Date::PHPToExcel(new \DateTimeImmutable('2026-12-01')));
        $sheet->getStyle('N2')->getNumberFormat()->setFormatCode('yyyy-mm-dd');
        $sheet->setCellValue('I3', 'formula@example.test')->setCellValue('A3', 'Baris rumus');
        $sheet->setCellValue('H3', '=100000+50000');
        $file = tempnam(sys_get_temp_dir(), 'stok-xlsx-');
        try {
            $writer = new Xlsx($book);
            $writer->setPreCalculateFormulas(false)->save($file);
            $upload = UploadedFile::fake()->createWithContent('stok.xlsx', file_get_contents($file));
            $sheet->setCellValue('A1002', 'Melewati batas baris');
            $writer->save($file);
            $tooManyRows = UploadedFile::fake()->createWithContent('stok.xlsx', file_get_contents($file));
        } finally {
            unlink($file);
            $book->disconnectWorksheets();
        }

        $this->postJson(route('stock.import.preview'), ['file' => $tooManyRows])->assertJsonValidationErrors('file');
        $result = $this->upload($upload);
        $this->get($result->headers->get('Location'))->assertOk()->assertSee('1 valid')->assertSee('Ganti rumus atau galat Excel');
        $this->post(route('stock.import.store'), ['preview' => $this->token($result), 'is_active' => 1])->assertSessionHas('success');
        $saved = AkunGame::sole();
        $this->assertTrue($saved->is_active);
        $this->assertSame('2026-12-01', $saved->tanggal_beli);
    }

    public function test_another_user_cannot_access_save_or_download_and_preview_expires(): void
    {
        $owner = $this->staff('create');
        $this->actingAs($owner);
        $preview = $this->upload($this->csv([$this->row(), $this->row(['email_login' => 'invalid', 'harga_jual' => 0])]));
        $token = $this->token($preview);

        $this->actingAs($this->staff('create'));
        $this->get($preview->headers->get('Location'))->assertNotFound();
        $this->postJson(route('stock.import.store'), ['preview' => $token])->assertUnprocessable();
        $this->get(route('stock.import.failed', ['preview' => $token]))->assertNotFound();
        $this->assertDatabaseCount('akun_game', 0);

        $this->travel(31)->minutes();
        $this->actingAs($owner)->get($preview->headers->get('Location'))->assertNotFound();
        $this->postJson(route('stock.import.store'), ['preview' => $token])->assertUnprocessable();
    }

    public function test_limits_and_permissions_and_recheck_after_another_stock_write(): void
    {
        $this->actingAs($this->staff('read'))->get(route('stock.import.template'))->assertForbidden();
        $this->actingAs($this->staff('create'));
        $this->postJson(route('stock.import.preview'), [
            'file' => UploadedFile::fake()->create('stok.csv', 5121, 'text/csv'),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');
        $this->postJson(route('stock.import.preview'), [
            'file' => $this->csv(array_fill(0, 1001, $this->row())),
        ])->assertUnprocessable()->assertJsonValidationErrors('file');

        $preview = $this->upload($this->csv([$this->row()]));
        $this->account(['email' => 'STOCK@example.test']);
        $this->post(route('stock.import.store'), ['preview' => $this->token($preview)])->assertSessionHas('error');
        $this->assertDatabaseCount('akun_game', 1);
        $this->get($preview->headers->get('Location'))->assertSee('Email login sudah digunakan di stok.');
    }

    private function row(array $overrides = []): array
    {
        return array_values(array_replace(array_combine(StockSpreadsheet::HEADERS, [
            'Baris Valid', ' game uji ', 'uTama', 'ASIA UJI', '70', 'other', '100000', '150000',
            'stock@example.test', 'FakeImportPass123', 'FakeEmailPass123', 'pahlawan', 'BRANKAS UJI', '2026-12-01',
            'Deskripsi umum', 'Catatan internal contoh',
        ]), $overrides));
    }

    private function csv(array $rows, string $delimiter = ','): UploadedFile
    {
        $stream = fopen('php://temp', 'w+b');
        fwrite($stream, "\xEF\xBB\xBF");
        foreach ([StockSpreadsheet::HEADERS, ...$rows] as $row) {
            fputcsv($stream, $row, $delimiter, '"', '');
        }
        rewind($stream);
        $bytes = stream_get_contents($stream);
        fclose($stream);

        return UploadedFile::fake()->createWithContent('stok.csv', $bytes);
    }

    private function upload(UploadedFile $file): TestResponse
    {
        return $this->post(route('stock.import.preview'), ['file' => $file])
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');
    }

    private function token(TestResponse $response): string
    {
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['preview'];
    }
}
