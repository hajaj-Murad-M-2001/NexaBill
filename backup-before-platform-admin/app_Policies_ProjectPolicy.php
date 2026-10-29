<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->personalTeam;
    }

    public function view(User $user, Project $project): bool
    {
        $team = $user->personalTeam;
        return $team && $project->team_id === $team->id;
    }

    public function create(User $user): bool
    {
        return (bool) $user->personalTeam;
    }


    public function delete(User $user, Project $project): bool
    {
        $team = $user->personalTeam;
        
        if (! $team || $project->team_id !== $team->id) {
            return false;
        }

        $teamUser = $team->users()->where('user_id', $user->id)->first();

        return $teamUser && in_array($teamUser->pivot->role, ['owner', 'admin'], true);
    }
}