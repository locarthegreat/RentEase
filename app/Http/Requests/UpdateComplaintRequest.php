<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateComplaintRequest extends FormRequest
{
    /**
     * The error bag the validation errors are flashed to.
     *
     * @var string
     */
    protected $errorBag = 'editComplaint';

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
            'edit_subject' => ['required', 'string', 'max:100'],
            'edit_description' => ['required', 'string', 'max:2000'],
            'edit_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'edit_remove_image' => ['nullable', 'boolean'],
        ];
    }
}
