<?php

namespace App\Http\Requests\Api\V1\AccessControl;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Guard;

class SyncUserRolesRequest extends FormRequest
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
        $guardName = Guard::getDefaultName(User::class);

        return [
            'roles' => ['required', 'array'],
            'roles.*' => [
                'required',
                'string',
                Rule::exists(config('permission.table_names.roles', 'roles'), 'name')
                    ->where('guard_name', $guardName),
            ],
        ];
    }
}
