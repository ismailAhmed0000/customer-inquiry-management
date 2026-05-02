<?php

namespace App\Http\Requests;

// use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class InquiryStoreRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'category' => ['required', 'in:trading,market_data,technical_issues,general_questions'],
            'subject' => ['nullable', 'string'],
            'message' => ['required', 'string'],

        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Name is required.',
            'name.max' => 'Name must not exceed 255 characters.',

            'email.required' => 'Email is required.',
            'email.email' => 'Please provide a valid email address.',

            'category.required' => 'Category is required.',
            'category.in' => 'Category must be one of: trading, market_data, technical_issues, general_questions.',

            'subject.string' => 'Subject must be text.',

            'message.required' => 'Message is required.',
            'message.string' => 'Message must be text.',

        ];
    }
}
