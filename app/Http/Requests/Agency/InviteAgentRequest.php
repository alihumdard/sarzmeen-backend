<?php

declare(strict_types=1);

namespace App\Http\Requests\Agency;

use App\Rules\UniquePhone;
use Illuminate\Foundation\Http\FormRequest;

class InviteAgentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('agents.invite');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20', new UniquePhone()],
            'title' => ['nullable', 'string', 'max:100'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'office_address' => ['nullable', 'string', 'max:255'],
        ];
    }
}
