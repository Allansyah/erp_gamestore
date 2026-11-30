<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\System\BackupManager;
use App\Services\System\SystemStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Throwable;

class SystemStatusController extends Controller
{
    public function index()
    {
        Gate::authorize('read konfigurasi/status-sistem');

        $backups = app(BackupManager::class);

        return view('konfigurasi.status-sistem', [
            'title' => 'Status Sistem',
            'status' => SystemStatus::snapshot(),
            'backups' => $backups->files(),
            'keepDays' => $backups->keepDays(),
            'backupDirectory' => $backups->directory(),
        ]);
    }

    public function backup(Request $request)
    {
        Gate::authorize('manage konfigurasi/status-sistem');

        try {
            $result = app(BackupManager::class)->run();
        } catch (Throwable $e) {
            return back()->with('error', 'Backup gagal: '.mb_substr($e->getMessage(), 0, 300));
        }

        try {
            activity('sistem')->causedBy($request->user())->event('backup')->withProperties([
                'file' => $result['name'],
                'bytes' => $result['bytes'],
            ])->log('Backup database dibuat');
        } catch (Throwable) {
            // Backup tetap berhasil walau log aktivitas gagal ditulis.
        }

        return back()->with('success', 'Backup dibuat: '.$result['name'].' ('.number_format($result['bytes'] / 1024, 1, ',', '.').' KB).');
    }
}
