<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+() .-]+$/'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'website' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => $this->clean($this->input('name')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => $this->clean($this->input('phone')),
            'subject' => $this->clean($this->input('subject')),
            'message' => $this->clean($this->input('message'), true),
        ]);
    }

    private function clean(mixed $value, bool $preserveLines = false): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim(strip_tags((string) $value));

        return $preserveLines
            ? preg_replace('/[^\S\r\n]+/', ' ', $value)
            : preg_replace('/\s+/', ' ', $value);
    }
}
