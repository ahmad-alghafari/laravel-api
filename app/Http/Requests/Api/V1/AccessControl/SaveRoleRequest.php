<?php

namespace App\Http\Requests\Api\V1\AccessControl;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Role;

class SaveRoleRequest extends FormRequest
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
        /** @var Role|null $role */
        $role = $this->route('role');
        $guardName = $this->input('guard_name', $role?->guard_name ?? Guard::getDefaultName(User::class));
        $allowedGuards = array_keys(config('auth.guards', []));

        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(config('permission.table_names.roles', 'roles'), 'name')
                    ->where('guard_name', $guardName)
                    ->ignore($role?->id),
            ],
            'guard_name' => ['sometimes', 'string', Rule::in($allowedGuards)],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists(config('permission.table_names.permissions', 'permissions'), 'name')
                    ->where('guard_name', $guardName),
            ],
        ];
    }
}
