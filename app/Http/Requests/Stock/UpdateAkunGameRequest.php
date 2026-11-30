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
        $rules['delete_images'] = ['nullable', 'array'];
        $rules['delete_images.*'] = ['integer'];
        $rules['image_order'] = ['nullable', 'array'];
        $rules['image_order.*'] = ['integer'];

        foreach (['judul', 'game_id', 'harga_beli', 'harga_jual'] as $field) {
            array_unshift($rules[$field], 'sometimes');
        }

        return $rules;
    }
}
