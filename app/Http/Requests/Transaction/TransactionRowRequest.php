<?php

namespace App\Http\Requests\Transaction;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransactionRowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'customer_name' => 'required|string|max:255',
            'email' => 'required|email|max:255', // No unique constraint - handled in business logic
            'last4' => 'required|string|size:4|regex:/^[0-9]{4}$/',
            'currency' => ['required', 'string', Rule::enum(Currency::class)],
            'amount' => 'required|numeric|min:0.01|max:999999.99', // Minimum amount should be > 0
            'type' => ['required', 'string', Rule::enum(TransactionType::class)],
            'status' => ['required', 'string', Rule::enum(TransactionStatus::class)],
            'transaction_date' => 'required|date_format:Y-m-d H:i:s|before_or_equal:now',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Customer name is required.',
            'customer_name.max' => 'Customer name must not exceed 255 characters.',
            'email.required' => 'Email is required.',
            'email.email' => 'Email must be a valid email address.',
            'email.max' => 'Email must not exceed 255 characters.',
            'last4.required' => 'Last4 digits are required.',
            'last4.size' => 'Last4 must be exactly 4 characters.',
            'last4.regex' => 'Last4 must contain exactly 4 digits.',
            'currency.required' => 'Currency is required.',
            'currency.enum' => 'Currency must be a valid currency code.',
            'amount.required' => 'Amount is required.',
            'amount.numeric' => 'Amount must be a valid number.',
            'amount.min' => 'Amount must be greater than 0.',
            'amount.max' => 'Amount must not exceed 999,999.99.',
            'type.required' => 'Transaction type is required.',
            'type.enum' => 'Type must be: payment, refund, or chargeback.',
            'status.required' => 'Transaction status is required.',
            'status.enum' => 'Status must be: completed, pending, or failed.',
            'transaction_date.required' => 'Transaction date is required.',
            'transaction_date.date_format' => 'Transaction date must be in format: YYYY-MM-DD HH:MM:SS.',
            'transaction_date.before_or_equal' => 'Transaction date cannot be in the future.',
        ];
    }
}
