<?php

namespace App\Http\Requests\Api\V1\AccessControl;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Role;

class SyncRolePermissionsRequest extends FormRequest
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
        $guardName = $role?->guard_name ?? Guard::getDefaultName(User::class);

        return [
            'permissions' => ['required', 'array'],
            'permissions.*' => [
                'required',
                'string',
                Rule::exists(config('permission.table_names.permissions', 'permissions'), 'name')
                    ->where('guard_name', $guardName),
            ],
        ];
    }
}
