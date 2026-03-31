<?php

namespace App\Http\Requests\Payments;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShowPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payment' => [
                'required',
                'integer',
                Rule::exists('payments', 'id')->where(function (Builder $query): Builder {
                    return $query->whereIn('order_id', function ($subQuery) {
                        $subQuery
                            ->select('id')
                            ->from('orders')
                            ->where('user_id', $this->user()?->id);
                    });
                }),
            ],
        ];
    }

    public function validationData(): array
    {
        return array_merge($this->all(), [
            'payment' => $this->route('payment'),
        ]);
    }
}
