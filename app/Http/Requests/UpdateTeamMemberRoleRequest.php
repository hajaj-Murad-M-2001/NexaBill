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
        $user = $this->user();

        if (! $user || ! $user->can('updateTeamMemberRole', [$team, $targetUser])) {
            return false;
        }

        // Only the team owner can assign the Admin role.
        if (
            $this->input('role') === TeamUser::ROLE_ADMIN &&
            (int) $team->owner_id !== (int) $user->id
        ) {
            return false;
        }

        return true;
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
