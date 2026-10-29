<?php

namespace App\Http\Requests;

use App\Models\TeamUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $team = $this->route('team');
        $targetUser = $this->route('user');

        return $this->user()->can('updateTeamMemberRole', [$team, $targetUser]);
    }

    public function rules(): array
    {
        return [
            'role' => [
                'required',
                'string',
                Rule::in([
                    TeamUser::ROLE_ADMIN,
                    TeamUser::ROLE_MEMBER,
                    TeamUser::ROLE_BILLING_MANAGER,
                ]),
            ],
        ];
    }
}