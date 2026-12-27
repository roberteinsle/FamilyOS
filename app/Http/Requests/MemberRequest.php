<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Rules\PlainName;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Creating (all fields) or updating (only the fields sent) a member. */
class MemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $required = $creating ? 'required' : 'sometimes';

        return [
            'id' => $creating ? ['sometimes', 'nullable', 'uuid'] : ['prohibited'],
            'name' => [$required, 'string', 'max:50', new PlainName],
            'role' => [$required, 'string', Rule::in(Member::ROLES)],
        ];
    }
}
