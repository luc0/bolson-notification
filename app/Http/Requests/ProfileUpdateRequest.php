<?php

namespace App\Http\Requests;

use App\Domains\Members\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Optional with a passkey (huella): it's only the plan B to sign in.
            'phone' => [Rule::requiredIf(! $this->user()->hasPasskeysEnabled()), 'nullable', 'string', 'max:20', Rule::unique(User::class)->ignore($this->user()->id)],
        ];
    }
}
