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
        return $this->user()->can(
            'addTeamMember',
            $this->route('team')
        );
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