<?php

namespace App\Http\Requests\Payments;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProcessPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_id' => [
                'required',
                'integer',
                Rule::exists('orders', 'id')->where(
                    fn (Builder $query) => $query->where('user_id', $this->user()?->id),
                ),
            ],
            'gateway' => ['required', 'string', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('gateway') && $this->filled('payment_method')) {
            $this->merge([
                'gateway' => $this->input('payment_method'),
            ]);
        }
    }
}
