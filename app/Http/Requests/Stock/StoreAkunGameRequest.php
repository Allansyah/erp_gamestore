<?php

namespace App\Http\Requests\Stock;

use App\Models\AkunGame;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class StoreAkunGameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create jual/my-account');
    }

    public static function fields(): array
    {
        $wholeRupiah = static function (string $field, mixed $value, \Closure $fail): void {
            if (! is_int($value) && (! is_string($value) || ! preg_match('/^-?[0-9]+$/D', $value))) {
                $fail(str_replace('_', ' ', $field).' harus berupa bilangan bulat.');
            }
        };

        return [
            'judul' => ['required', 'string', 'max:255'],
            'game_id' => ['bail', 'required', 'integer'],
            'kategori_akun_id' => ['bail', 'nullable', 'integer'],
            'server_id' => ['bail', 'nullable', 'integer'],
            'simpan_id' => ['bail', 'nullable', 'integer'],
            'character_ids' => ['nullable', 'array'],
            'character_ids.*' => ['bail', 'required', 'integer', 'distinct'],
            'level' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'harga_beli' => ['bail', 'required', $wholeRupiah, 'integer', 'min:0'],
            'harga_jual' => ['bail', 'required', $wholeRupiah, 'integer', 'min:1'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'email_password' => ['nullable', 'string', 'max:255'],
            'tanggal_beli' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public static function labels(): array
    {
        return [
            'game_id' => 'game', 'kategori_akun_id' => 'jenis akun', 'server_id' => 'server',
            'simpan_id' => 'lokasi penyimpanan', 'character_ids' => 'karakter', 'character_ids.*' => 'karakter',
            'email' => 'email login', 'email_password' => 'password email', 'catatan' => 'catatan internal',
        ];
    }

    public static function indonesianMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max.string' => ':attribute maksimal :max karakter.',
            'max.file' => ':attribute maksimal 2 MB.',
            'max.array' => ':attribute maksimal :max item.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format email login tidak valid.',
            'exists' => ':attribute tidak ditemukan pada referensi yang sesuai.',
            'distinct' => 'Karakter yang dipilih berulang.',
            'in' => 'Pilihan :attribute tidak valid.',
            'date_format' => ':attribute harus memakai format YYYY-MM-DD.',
            'after_or_equal' => ':attribute minimal :date.',
            'image' => 'Unggah gambar JPG, PNG, atau WebP.',
            'mimes' => 'Unggah gambar JPG, PNG, atau WebP.',
        ];
    }

    public function messages(): array
    {
        return self::indonesianMessages();
    }

    public function attributes(): array
    {
        return self::labels();
    }

    public function rules(): array
    {
        $game = $this->input('game_id', $this->route('akun')?->game_id);
        $game = filter_var($game, FILTER_VALIDATE_INT) ?: 0;
        $rules = self::fields();
        $rules['game_id'][] = Rule::exists('kategori_game', 'id')->where('is_active', true)->withoutTrashed();
        $rules['kategori_akun_id'][] = Rule::exists('kategori_akun', 'id')->where('game_id', $game)->withoutTrashed();
        $rules['server_id'][] = Rule::exists('master_server_game', 'id')->where('kategori_game_id', $game)->withoutTrashed();
        $rules['simpan_id'][] = Rule::exists('master_simpan', 'id')->withoutTrashed();
        $rules['character_ids.*'][] = Rule::exists('master_character', 'id')->where('game_id', $game)->withoutTrashed();
        $rules['image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $rules['images'] = ['nullable', 'array', 'max:'.\App\Services\Stock\StockAccounts::MAX_IMAGES];
        $rules['images.*'] = ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
        $rules['add_another'] = ['sometimes', 'boolean'];

        return $rules;
    }

    protected function failedValidation(Validator $validator)
    {
        $this->session()->flash('error', $validator->errors()->first());
        if ($this->expectsJson()) {
            parent::failedValidation($validator);
        }

        // Jangan flash input login akun ke sesi, termasuk password email.
        throw new HttpResponseException(back()->withErrors($validator));
    }
}
