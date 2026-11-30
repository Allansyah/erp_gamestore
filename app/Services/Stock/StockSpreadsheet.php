<?php

namespace App\Services\Stock;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use ZipArchive;

class StockSpreadsheet
{
    public const HEADERS = [
        'judul', 'game', 'jenis_akun', 'server', 'level', 'gender', 'harga_beli', 'harga_jual',
        'email_login', 'password', 'password_email', 'karakter', 'lokasi_penyimpanan', 'tanggal_beli',
        'deskripsi', 'catatan_internal',
    ];

    private const MAX_ROWS = 1000;

    public function template(array $lists): XlsxWriter
    {
        $book = new Spreadsheet();
        $stock = $book->getActiveSheet()->setTitle('Stok');
        $reference = $book->createSheet()->setTitle('Referensi');
        $guide = $book->createSheet()->setTitle('Petunjuk');
        $stock->fromArray(self::HEADERS, null, 'A1');
        $this->writeStrings($stock, [
            'Contoh akun (hapus baris ini)', 'Game Contoh', 'Jenis Contoh', 'Server Contoh',
            '70', 'other', '100000', '150000', 'akun@example.test', 'ContohLogin123', 'ContohEmail123',
            'Karakter A, Karakter B', 'Lokasi Contoh', '2026-12-01', 'Deskripsi contoh untuk katalog.', 'Catatan contoh khusus staf.',
        ], 'A', 2);

        $lists['F'] = ['male', 'female', 'other'];
        $reference->fromArray(['Game', 'Jenis akun', 'Server', 'Lokasi penyimpanan', 'Gender'], null, 'A1');
        foreach (['B' => 'A', 'C' => 'B', 'D' => 'C', 'M' => 'D', 'F' => 'E'] as $stockColumn => $referenceColumn) {
            $values = array_values(array_unique($lists[$stockColumn]));
            foreach ($values as $index => $name) {
                $reference->setCellValueExplicit($referenceColumn.($index + 2), $name, DataType::TYPE_STRING);
            }
            $end = count($values) + 1;
            $name = 'Pilihan_'.$referenceColumn;
            $book->addNamedRange(new NamedRange($name, $reference, '$'.$referenceColumn.'$2:$'.$referenceColumn.'$'.max(2, $end)));
            $validation = (new DataValidation())
                ->setType(DataValidation::TYPE_LIST)
                ->setFormula1($name)
                ->setAllowBlank(true)
                ->setShowDropDown(true);
            $stock->setDataValidation($stockColumn.'2:'.$stockColumn.(self::MAX_ROWS + 1), $validation);
        }

        $guide->fromArray([
            ['Impor Stok Akun'],
            ['1. Hapus baris contoh di sheet Stok. Isi satu akun per baris, maksimum 1.000 baris dan 5 MB.'],
            ['2. Pertahankan nama serta urutan kolom. Judul, game, harga beli dan harga jual wajib diisi.'],
            ['3. Pilih game yang aktif. Jenis akun, server dan karakter harus terdaftar pada game itu. Pisahkan karakter dengan koma.'],
            ['4. Isi harga dalam rupiah bulat dan tanggal beli dalam format YYYY-MM-DD. Pilih male, female, atau other untuk gender.'],
            ['5. Jika memakai CSV, gunakan UTF-8 dan pemisah koma atau titik koma.'],
            ['6. Unggah dan periksa pratinjau. Simpan baris valid sebagai draf atau langsung tampilkan di katalog.'],
            ['7. File berisi kredensial. Simpan di lokasi terbatas dan hapus salinan yang sudah selesai dipakai.'],
        ]);
        $guide->getColumnDimension('A')->setWidth(118);
        $guide->getStyle('A1:A8')->getAlignment()->setWrapText(true);
        foreach (range(2, 8) as $row) {
            $guide->getRowDimension($row)->setRowHeight(32);
        }
        foreach ([[$stock, 'P'], [$reference, 'E'], [$guide, 'A']] as [$sheet, $last]) {
            $sheet->getStyle('A1:'.$last.'1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F7D72']],
            ]);
            $sheet->freezePane('A2');
            if ($sheet !== $guide) {
                foreach (range('A', $last) as $column) {
                    $sheet->getColumnDimension($column)->setWidth($column === 'A' && $sheet === $stock ? 35 : 23);
                }
            }
        }

        foreach (['I', 'J', 'K', 'N'] as $column) {
            $stock->getStyle($column.':'.$column)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }

        return new XlsxWriter($book);
    }

    private function writeStrings(Worksheet $sheet, array $values, string $start, int $row): void
    {
        foreach ($values as $value) {
            $sheet->setCellValueExplicit($start.$row, $value, DataType::TYPE_STRING);
            $start = chr(ord($start) + 1);
        }
    }

    public function read(UploadedFile $file): array
    {
        $path = $file->getPathname();
        try {
            $rows = match (strtolower($file->getClientOriginalExtension())) {
                'csv' => $this->readCsv($path),
                'xlsx' => $this->readExcel($path),
                default => throw $this->invalid('Pilih file .xlsx atau .csv.'),
            };
        } finally {
            // Gunakan file sementara dari PHP dan hapus segera setelah dibaca.
            if (is_uploaded_file($path)) {
                @unlink($path);
            }
        }

        if ($rows === []) {
            throw $this->invalid('File belum berisi baris stok.');
        }

        return $rows;
    }

    private function readCsv(string $path): array
    {
        $stream = fopen($path, 'rb');
        try {
            foreach ([',', ';'] as $delimiter) {
                rewind($stream);
                $prefix = fread($stream, 3);
                if ($prefix !== "\xEF\xBB\xBF") {
                    rewind($stream);
                }
                $header = $this->normalizeHeader(fgetcsv($stream, 0, $delimiter, '"', '') ?: []);
                $failedFile = $header === [...self::HEADERS, 'alasan'];
                if ($header === self::HEADERS || $failedFile) {
                    break;
                }
            }
            if ($header !== self::HEADERS && ! $failedFile) {
                throw $this->invalid('Kolom CSV harus mengikuti template stok.');
            }

            $rows = [];
            for ($number = 2; ($cells = fgetcsv($stream, 0, $delimiter, '"', '')) !== false; $number++) {
                $this->checkLimit($number);
                if (! mb_check_encoding($cells, 'UTF-8')) {
                    throw $this->invalid('Simpan CSV dengan encoding UTF-8.');
                }
                if ($cells === [null]) {
                    continue;
                }
                $errors = count($cells) === count($header) ? [] : ['Jumlah kolom tidak sesuai template.'];
                $cells = array_slice($cells, 0, count(self::HEADERS));
                if ($failedFile) {
                    $cells = array_map(fn ($value) => str_starts_with((string) $value, "'") ? substr($value, 1) : $value, $cells);
                }
                $this->addRow($rows, $number, $cells, $errors);
            }

            return $rows;
        } finally {
            fclose($stream);
        }
    }

    private function readExcel(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw $this->invalid('File Excel tidak dapat dibaca.');
        }

        try {
            $expanded = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $expanded += $zip->statIndex($i)['size'];
                if ($expanded > 32 * 1024 * 1024 || $zip->numFiles > 2048) {
                    throw $this->invalid('Isi file Excel terlalu besar. Gunakan template stok.');
                }
            }
        } finally {
            $zip->close();
        }

        $reader = (new Xlsx())->setReadEmptyCells(false)->setAllowExternalImages(false)->setLoadSheetsOnly('Stok');
        try {
            $info = collect($reader->listWorksheetInfo($path))->firstWhere('worksheetName', 'Stok');
            if ($info === null) {
                throw $this->invalid('File Excel harus memiliki sheet Stok.');
            }
            $this->checkLimit($info['totalRows']);
            if ($info['totalColumns'] > count(self::HEADERS)) {
                throw $this->invalid('Kolom pada sheet Stok harus mengikuti template.');
            }

            $book = $reader->load($path);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable) {
            throw $this->invalid('File Excel tidak dapat dibaca. Simpan ulang sebagai .xlsx menggunakan template.');
        }

        try {
            $sheet = $book->getSheetByName('Stok');
            $header = $sheet->rangeToArray('A1:P1', null, false, false)[0];
            if ($this->normalizeHeader($header) !== self::HEADERS) {
                throw $this->invalid('Kolom pada sheet Stok harus mengikuti template.');
            }

            $rows = [];
            $bytes = 0;
            for ($number = 2; $number <= $info['totalRows']; $number++) {
                $cells = [];
                $errors = [];
                foreach (range('A', 'P') as $column) {
                    $cell = $sheet->getCell($column.$number);
                    $value = $cell->getValue();
                    if (in_array($cell->getDataType(), [DataType::TYPE_FORMULA, DataType::TYPE_ERROR], true)) {
                        $errors[] = 'Ganti rumus atau galat Excel dengan nilai biasa.';
                    }
                    if ($column === 'N' && is_numeric($value) && Date::isDateTime($cell, $value)) {
                        if ($value >= 0 && $value < 2958466) {
                            $value = Date::excelToDateTimeObject((float) $value)->format('Y-m-d');
                        }
                    }
                    $cells[] = match (true) {
                        is_bool($value) => $value ? 'TRUE' : 'FALSE',
                        is_scalar($value), $value instanceof RichText => (string) $value,
                        default => null,
                    };
                }
                $bytes += array_sum(array_map(fn ($value) => strlen($value ?? ''), $cells));
                if ($bytes > 5 * 1024 * 1024) {
                    throw $this->invalid('Data pada sheet Stok maksimum 5 MB.');
                }
                $this->addRow($rows, $number, $cells, array_values(array_unique($errors)));
            }

            return $rows;
        } finally {
            $book->disconnectWorksheets();
        }
    }

    private function normalizeHeader(array $header): array
    {
        return array_map(fn ($cell) => is_scalar($cell) || $cell instanceof RichText
            ? mb_strtolower(trim((string) $cell))
            : '', $header);
    }

    private function checkLimit(int $lastRow): void
    {
        if ($lastRow > self::MAX_ROWS + 1) {
            throw $this->invalid('Maksimum 1.000 baris stok per file.');
        }
    }

    private function addRow(array &$rows, int $number, array $cells, array $errors): void
    {
        if ($errors === [] && ! array_filter($cells, fn ($value) => trim((string) $value) !== '')) {
            return;
        }

        $rows[] = [
            'number' => $number,
            'cells' => array_combine(self::HEADERS, array_pad($cells, count(self::HEADERS), null)),
            'errors' => $errors,
        ];
    }

    public static function escapeCsv(?string $value): string
    {
        $value ??= '';

        // Awalan apostrof menjaga spreadsheet agar memperlakukan sel sebagai teks. Saat unggah
        // CSV hasil unduhan, awalan ini dilepas lagi (CSV tersebut memiliki kolom alasan).
        return preg_match("/^(?:'|[\\t\\r\\n]|[\\s\\x{FEFF}]*[=+@-])/u", $value) ? "'".$value : $value;
    }

    private function invalid(string $message): ValidationException
    {
        return ValidationException::withMessages(['file' => $message]);
    }
}
