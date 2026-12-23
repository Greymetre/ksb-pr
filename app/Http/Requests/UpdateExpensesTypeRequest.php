<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpensesTypeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return auth()->user()->can(['expenses_type_update']);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'name' => 'required',
            'allowance_type_id' => 'required',
            'payroll_id' => 'required|array|min:1',
            'payroll_id.*' => 'required|in:' . implode(',', array_keys(config('constants.pay_roll'))),
            'odoo_category_code' => 'nullable|string|max:64',
        ];
    }
}
