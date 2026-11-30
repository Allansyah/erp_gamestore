<?php

namespace App\Http\Controllers;

use App\Services\Stock\StockAccounts;
use App\Services\Stock\StockImport;
use App\Services\Stock\StockSpreadsheet;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StockImportController extends Controller
{
    public function index(Request $request, StockImport $import)
    {
        $token = $request->query('preview');
        $preview = $import->get($request->user()->id, is_string($token) ? $token : null);
        abort_if($token !== null && ! $preview, 404, 'Pratinjau sudah diganti atau kedaluwarsa.');

        $rows = $preview ? array_map(fn ($row) => [
            'number' => $row['number'],
            'judul' => $row['cells']['judul'],
            'game' => $row['cells']['game'],
            'harga_jual' => $row['cells']['harga_jual'],
            'email_masked' => StockAccounts::maskEmail($row['cells']['email_login']),
            'has_password' => filled($row['cells']['password']),
            'has_email_password' => filled($row['cells']['password_email']),
            'errors' => $row['errors'],
        ], $preview['rows']) : [];
        $failed = count(array_filter($rows, fn ($row) => $row['errors'] !== []));

        return response()->view('master.master-stock-akun.import', [
            'title' => 'Impor Stok Akun',
            'token' => $token,
            'rows' => $rows,
            'failed' => $failed,
            'saved' => $preview['saved'] ?? null,
            'downloaded' => $preview['downloaded'] ?? false,
        ])->header('Cache-Control', 'no-store');
    }

    public function template(StockImport $import, StockSpreadsheet $spreadsheet)
    {
        $writer = $spreadsheet->template($import->referenceLists());

        return response()->streamDownload(fn () => $writer->save('php://output'), 'template-stok-akun.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function preview(Request $request, StockImport $import, StockSpreadsheet $spreadsheet)
    {
        try {
            $request->validate([
                'file' => ['bail', 'required', 'file', 'max:5120', 'extensions:xlsx,csv'],
            ], [
                'file.required' => 'Pilih file stok terlebih dahulu.',
                'file.uploaded' => 'File gagal diunggah. Ukuran maksimum 5 MB.',
                'file.max' => 'Ukuran file maksimum 5 MB.',
                'file.extensions' => 'Pilih file .xlsx atau .csv.',
            ]);

            $rows = $spreadsheet->read($request->file('file'));
            $token = $import->preview($request->user()->id, $rows);
        } catch (ValidationException $e) {
            return $this->validationError($request, $e);
        } catch (LockTimeoutException) {
            return $this->busy($request);
        }

        return redirect()->route('stock.import.index', ['preview' => $token])
            ->with('success', 'Pratinjau siap diperiksa.');
    }

    public function store(Request $request, StockImport $import)
    {
        try {
            $request->validate(['preview' => 'required|uuid', 'is_active' => 'sometimes|boolean']);
            $count = $import->save($request->user(), $request->input('preview'), $request->boolean('is_active'));
        } catch (ValidationException $e) {
            return $this->validationError($request, $e);
        } catch (LockTimeoutException) {
            return $this->busy($request);
        }

        $response = redirect()->route('stock.import.index', ['preview' => $request->input('preview')]);

        return $count > 0
            ? $response->with('success', number_format($count, 0, ',', '.').' akun berhasil diimpor.')
            : $response->with('error', 'Tidak ada baris valid yang dapat disimpan.');
    }

    public function failed(Request $request, StockImport $import)
    {
        abort_if($request->isMethod('HEAD'), 405);
        try {
            $token = $request->query('preview');
            $rows = $import->downloadFailures($request->user()->id, is_string($token) ? $token : null);
        } catch (ValidationException $e) {
            return $this->validationError($request, $e);
        } catch (LockTimeoutException) {
            return $this->busy($request);
        }

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [...StockSpreadsheet::HEADERS, 'alasan'], ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($output, [...array_map(StockSpreadsheet::escapeCsv(...), array_values($row['cells'])),
                    implode(' | ', $row['errors'])], ',', '"', '');
            }
            fclose($output);
        }, 'stok-gagal.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    private function validationError(Request $request, ValidationException $e)
    {
        if ($request->expectsJson()) {
            throw $e;
        }

        return back()->withErrors($e->errors())->with('error', $e->getMessage());
    }

    private function busy(Request $request)
    {
        $message = 'Impor sedang diproses. Coba lagi sebentar.';

        return $request->expectsJson() ? response()->json(['message' => $message], 409) : back()->with('error', $message);
    }
}
