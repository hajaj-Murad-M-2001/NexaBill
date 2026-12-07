<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TeamManagementController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404, 'No associated team found.');

        $this->authorize('viewTeamMembers', $team);

        $members = $team->users()
            ->select('users.id', 'users.name', 'users.email')
            ->orderBy('users.name')
            ->get();

        return view('teams.index', compact('team', 'members'));
    }
}
