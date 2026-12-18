<?php

namespace App\Http\Requests;

use App\Models\Budget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()->id;
        /** @var Budget|null $budget */
        $budget = $this->route('budget');

        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(function ($query) use ($userId) {
                    $query->where('user_id', $userId)->orWhereNull('user_id');
                }),
                Rule::unique('budgets', 'category_id')
                    ->where(function ($query) use ($userId) {
                        $query->where('user_id', $userId)
                            ->where('year', (int) $this->input('year'))
                            ->where('month', (int) $this->input('month'));
                    })
                    ->ignore($budget?->id),
            ],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999.99'],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.unique' => 'A budget already exists for this category in the selected month.',
        ];
    }
}
