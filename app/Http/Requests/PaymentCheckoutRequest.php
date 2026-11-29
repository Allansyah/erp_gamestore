<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PaymentCheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        $channels = config('xendit.channels');
        $channel = $this->input('channel');
        $needsPhone = config('xendit.direct_checkout') && is_string($channel)
            && ($channels[$channel]['needs_phone'] ?? false);

        return [
            'channel' => ['bail', 'nullable', 'string', Rule::in(array_keys($channels))],
            'ovo_phone' => $needsPhone ? ['bail', 'required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/D'] : ['exclude'],
        ];
    }

    public function directChannel(): ?string
    {
        $channel = $this->validated('channel');

        return config('xendit.direct_checkout') && $channel !== 'INVOICE' ? $channel : null;
    }

    public function phone(): ?string
    {
        $phone = $this->validated('ovo_phone');

        return $phone === null ? null : preg_replace('/^(\+62|62|0)/', '+62', $phone);
    }

    public function validateMinimum(int $amount): void
    {
        $channel = $this->directChannel() ?? 'INVOICE';
        if ($amount < config("xendit.channels.$channel.min")) {
            throw ValidationException::withMessages(['channel' => 'Nominal di bawah minimum untuk metode ini']);
        }
    }
}
