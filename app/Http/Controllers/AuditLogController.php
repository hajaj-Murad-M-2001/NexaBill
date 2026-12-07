<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_unless($team, 404, 'No associated team found.');

        $this->authorize('viewAuditLogs', $team);

        $logs = $team->auditLogs()
            ->with('user:id,name,email')
            ->latest()
            ->paginate(20);

        return view('audit-logs.index', compact('team', 'logs'));
    }
}
