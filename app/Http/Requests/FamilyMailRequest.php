<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FamilyMailRequest extends FormRequest
{
    /** Web form: back to the fields, where the errors are shown. */
    protected $redirect = '/family#family-mail';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'in:465,587'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:100'],
            'enabled' => ['sometimes', 'boolean'],
            'daily_limit' => ['sometimes', 'integer', 'min:1', 'max:500'],
        ];
    }

    /** @return array{host: string, port: int, username: string, password: string|null, from_address: string, from_name: string|null, enabled: bool, daily_limit: int} */
    public function settings(): array
    {
        return [
            'host' => $this->string('host')->toString(),
            'port' => $this->integer('port'),
            'username' => $this->string('username')->toString(),
            'password' => $this->filled('password') ? $this->string('password')->toString() : null,
            'from_address' => $this->string('from_address')->toString(),
            'from_name' => $this->filled('from_name') ? $this->string('from_name')->toString() : null,
            'enabled' => $this->boolean('enabled', true),
            'daily_limit' => $this->integer('daily_limit', 50),
        ];
    }
}
