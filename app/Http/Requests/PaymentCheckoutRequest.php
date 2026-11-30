<?php

namespace App\Http\Requests;

use App\Support\StoreSettings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class PaymentCheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        $channels = StoreSettings::enabledChannels();
        $channel = $this->input('channel');
        $needsPhone = config('xendit.direct_checkout') && is_string($channel)
            && ($channels[$channel]['needs_phone'] ?? false);

        return [
            'channel' => ['bail', 'nullable', 'string'],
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

    public function validateNewPayment(int $amount): void
    {
        $requested = $this->validated('channel');
        $channel = $this->directChannel() ?? 'INVOICE';
        $enabled = StoreSettings::enabledChannels();
        if (! isset($enabled[$requested ?? $channel], $enabled[$channel])) {
            throw ValidationException::withMessages(['channel' => 'Metode pembayaran ini sedang tidak tersedia.']);
        }
        if ($amount < $enabled[$channel]['min']) {
            throw ValidationException::withMessages(['channel' => 'Nominal di bawah minimum untuk metode ini']);
        }
    }
}
