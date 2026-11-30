<?php

namespace App\Http\Requests\Stock;

class UpdateAkunGameRequest extends StoreAkunGameRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update jual/my-account');
    }

    public function rules(): array
    {
        $rules = parent::rules();
        $rules['delete_image'] = ['boolean'];

        foreach (['judul', 'game_id', 'harga_beli', 'harga_jual'] as $field) {
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }
}
