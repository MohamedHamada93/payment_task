<?php

namespace App\Http\Requests\Payments;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderPaymentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order' => [
                'required',
                'integer',
                Rule::exists('orders', 'id')->where(
                    fn (Builder $query) => $query->where('user_id', $this->user()?->id),
                ),
            ],
        ];
    }

    public function validationData(): array
    {
        return array_merge($this->all(), [
            'order' => $this->route('order'),
        ]);
    }
}
