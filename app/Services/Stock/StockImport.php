<?php

namespace App\Services\Stock;

use App\Http\Requests\Stock\StoreAkunGameRequest;
use App\Models\AkunGame;
use App\Models\KategoriAkun;
use App\Models\KategoriGame;
use App\Models\MasterCharacter;
use App\Models\MasterSimpan;
use App\Models\ServerGame;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

class StockImport
{
    private const REFERENCE_FIELDS = [
        'game' => 'game_id',
        'jenis_akun' => 'kategori_akun_id',
        'server' => 'server_id',
        'lokasi_penyimpanan' => 'simpan_id',
    ];

    public function __construct(private StockAccounts $stock) {}

    public function referenceLists(): array
    {
        $references = $this->references();

        return [
            'B' => $references['game']->pluck('name')->all(),
            'C' => $references['jenis_akun']->where('is_active', true)->pluck('nama_tipe')->all(),
            'D' => $references['server']->where('is_active', true)->pluck('name')->all(),
            'M' => $references['lokasi_penyimpanan']->pluck('name')->all(),
        ];
    }

    public function preview(int $userId, array $rows): string
    {
        [$names, $existingEmails] = $this->lookup($rows);
        $emailCounts = array_count_values(array_map(fn ($row) => $this->key($row['cells']['email_login']), $rows));

        foreach ($rows as &$row) {
            $email = $this->key($row['cells']['email_login']);
            $duplicates = $email !== '' && $emailCounts[$email] > 1 ? ['Email login muncul lebih dari sekali di file.'] : [];
            [, $row['errors']] = $this->validateRow($row, $names, $existingEmails, $duplicates);
        }
        unset($row);

        $preview = [
            'token' => (string) Str::uuid(),
            'expires' => now()->addMinutes(30)->timestamp,
            'rows' => $rows,
            'saved' => null,
            'downloaded' => false,
        ];

        $this->withPreviewLock($userId, fn () => $this->put($userId, $preview));

        return $preview['token'];
    }

    public function get(int $userId, ?string $token): ?array
    {
        if (! $token || ! Str::isUuid($token)) {
            return null;
        }

        $encrypted = Cache::get($this->cacheKey($userId));
        $preview = $encrypted === null ? null : Crypt::decrypt($encrypted);

        return $preview && $preview['expires'] > now()->timestamp && hash_equals($preview['token'], $token)
            ? $preview
            : null;
    }

    public function save(User $user, string $token, bool $visible): int
    {
        return $this->withPreviewLock($user->id, function () use ($user, $token, $visible) {
            $preview = $this->get($user->id, $token);
            if (! $preview || $preview['saved'] !== null) {
                throw ValidationException::withMessages(['preview' => 'Pratinjau sudah dipakai, diganti, atau kedaluwarsa.']);
            }

            [$count, $rows] = $this->stock->serializeEmailWrites(fn () => DB::transaction(function () use ($user, $preview, $visible) {
                // Log berada dalam transaksi yang sama dan menjadi bukti simpan jika cache gagal diperbarui.
                $receipt = Activity::where('log_name', 'impor stok')->causedBy($user)
                    ->where('properties->preview', $preview['token'])->first();
                if ($receipt) {
                    return [(int) $receipt->getExtraProperty('jumlah'), $preview['rows']];
                }

                $rows = $preview['rows'];
                [$names, $existingEmails] = $this->lookup($rows);
                $count = 0;
                foreach (array_chunk($rows, 100, true) as $chunk) {
                    foreach ($chunk as $index => $row) {
                        if ($row['errors'] !== []) {
                            continue;
                        }
                        [$data, $rows[$index]['errors']] = $this->validateRow($row, $names, $existingEmails);
                        if ($rows[$index]['errors'] === []) {
                            $this->stock->create($data + ['is_active' => $visible]);
                            $count++;
                        }
                    }
                }

                activity('impor stok')->causedBy($user)
                    ->withProperties(['jumlah' => $count, 'preview' => $preview['token']])->log('impor stok');

                return [$count, $rows];
            }, 3));

            $preview['saved'] = $count;
            $preview['rows'] = $rows;
            $this->put($user->id, $preview);

            return $count;
        });
    }

    public function downloadFailures(int $userId, ?string $token): array
    {
        return $this->withPreviewLock($userId, function () use ($userId, $token) {
            $preview = $this->get($userId, $token);
            abort_if(! $preview || $preview['downloaded'], 404);

            $failed = array_values(array_filter($preview['rows'], fn ($row) => $row['errors'] !== []));
            abort_if($failed === [], 404);
            $preview['downloaded'] = true;
            $this->put($userId, $preview);

            return $failed;
        });
    }

    private function put(int $userId, array $preview): void
    {
        $ttl = max(1, $preview['expires'] - now()->timestamp);
        if (! Cache::put($this->cacheKey($userId), Crypt::encrypt($preview), $ttl)) {
            throw ValidationException::withMessages(['preview' => 'Pratinjau gagal diperbarui. Coba lagi.']);
        }
    }

    private function cacheKey(int $userId): string
    {
        return 'stock:import:'.$userId;
    }

    private function withPreviewLock(int $userId, callable $callback): mixed
    {
        return Cache::lock($this->cacheKey($userId).':lock', 240)->block(10, $callback);
    }

    private function references(): array
    {
        return [
            'game' => KategoriGame::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'jenis_akun' => KategoriAkun::orderBy('nama_tipe')->get(['id', 'game_id', 'nama_tipe', 'is_active']),
            'server' => ServerGame::orderBy('name')->get(['id', 'kategori_game_id', 'name', 'is_active']),
            'karakter' => MasterCharacter::get(['id', 'game_id', 'name']),
            'lokasi_penyimpanan' => MasterSimpan::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function lookup(array $rows): array
    {
        $names = [];
        foreach ($this->references() as $field => $records) {
            foreach ($records as $record) {
                $scope = $record->game_id ?? $record->kategori_game_id ?? 0;
                $names[$field][$scope][$this->key($record->nama_tipe ?? $record->name)][] = $record->id;
            }
        }

        $requestedEmails = [];
        foreach ($rows as $row) {
            $email = $this->key($row['cells']['email_login']);
            if ($email !== '') {
                $requestedEmails[$email] = true;
            }
        }

        $existingEmails = [];
        if ($requestedEmails !== []) {
            foreach (AkunGame::whereNotNull('email')->select(['id', 'email'])->lazyById(500) as $account) {
                $email = $this->key($account->email);
                if (isset($requestedEmails[$email])) {
                    $existingEmails[$email] = true;
                }
            }
        }

        return [$names, $existingEmails];
    }

    private function validateRow(array $row, array $names, array $existingEmails, array $duplicates = []): array
    {
        $cells = $row['cells'];
        $data = [];
        foreach ([
            'judul' => 'judul', 'level' => 'level', 'gender' => 'gender', 'harga_beli' => 'harga_beli',
            'harga_jual' => 'harga_jual', 'email_login' => 'email', 'password' => 'password',
            'password_email' => 'email_password', 'tanggal_beli' => 'tanggal_beli', 'deskripsi' => 'deskripsi',
            'catatan_internal' => 'catatan',
        ] as $source => $field) {
            $value = $cells[$source];
            if (! in_array($field, ['password', 'email_password'], true) && $value !== null) {
                $value = trim($value);
            }
            $data[$field] = $value === '' ? null : $value;
        }

        $errors = [...$row['errors'], ...$duplicates];
        foreach (self::REFERENCE_FIELDS as $source => $field) {
            $scope = in_array($source, ['jenis_akun', 'server'], true) ? ($data['game_id'] ?? 0) : 0;
            $data[$field] = $this->resolve($names, $source, $scope, $cells[$source], $errors);
        }

        $characters = $cells['karakter'] ?? '';
        if (mb_strlen($characters) > 5000) {
            $errors[] = 'Daftar karakter maksimal 5.000 karakter.';
        } else {
            foreach (explode(',', $characters) as $name) {
                $id = $this->resolve($names, 'karakter', $data['game_id'] ?? 0, $name, $errors);
                if ($id !== null) {
                    $data['character_ids'][] = $id;
                }
            }
        }

        if (isset($existingEmails[$this->key($data['email'])])) {
            $errors[] = 'Email login sudah digunakan di stok.';
        }

        $rules = StoreAkunGameRequest::fields();
        $validator = Validator::make($data, $rules, StoreAkunGameRequest::indonesianMessages(), StoreAkunGameRequest::labels());
        if ($validator->fails()) {
            $errors = [...$errors, ...$validator->errors()->all()];
        }

        return [$data, array_values(array_unique($errors))];
    }

    private function resolve(array $names, string $field, int $scope, ?string $value, array &$errors): ?int
    {
        $key = $this->key($value);
        if ($key === '') {
            return null;
        }

        $ids = $names[$field][$scope][$key] ?? [];
        $label = ucfirst(str_replace('_', ' ', $field));
        if (count($ids) === 1) {
            return $ids[0];
        }

        $errors[] = $ids === [] ? $label.' tidak ditemukan pada referensi yang sesuai.' : $label.' cocok dengan beberapa referensi.';

        return null;
    }

    private function key(?string $value): string
    {
        return mb_strtolower(trim($value ?? ''));
    }
}
