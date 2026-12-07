<?php

namespace App\Http\Requests;

use App\Models\TeamUser;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $team = $this->route('team');

        if (! $user->can('addTeamMember', $team)) {
            return false;
        }

        // إنشاء Admin مسموح لمالك الفريق فقط.
        if ($this->input('role') === TeamUser::ROLE_ADMIN) {
            return $team->owner_id === $user->id;
        }

        return true;
    }

    public function rules(): array
    {
        $team = $this->route('team');

        return [
            'email' => [
                'required',
                'email',
                'exists:users,email',
                function ($attribute, $value, $fail) use ($team) {
                    $userToAdd = User::where('email', $value)->first();

                    if (
                        $userToAdd &&
                        $team->users()
                            ->where('user_id', $userToAdd->id)
                            ->exists()
                    ) {
                        $fail('هذا المستخدم عضو في الفريق بالفعل.');
                    }
                },
            ],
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
