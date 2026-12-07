<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Team;
use App\Models\TeamUser;
use App\Services\AuditLogService;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    protected UsageService $usageService;

    protected AuditLogService $auditLogs;

    public function __construct(
        UsageService $usageService,
        AuditLogService $auditLogs
    ) {
        $this->usageService = $usageService;
        $this->auditLogs = $auditLogs;
    }

    public function index(Request $request)
    {
        $team = $request->user()->currentTeam();

        $projects = Project::where('team_id', $team?->id)
            ->latest()
            ->get();

        if ($request->expectsJson()) {
            return response()->json([
                'projects' => $projects,
            ]);
        }

        return view('projects.index', compact('projects'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $team = $request->user()->currentTeam();

        if (! $team) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'لم يتم العثور على الفريق.',
                ], 400);
            }

            return redirect()
                ->back()
                ->with('error', 'لم يتم العثور على الفريق.');
        }

        $project = DB::transaction(function () use ($team, $request) {
            Team::whereKey($team->id)
                ->lockForUpdate()
                ->first();

            if (! $team->canUse('projects_limit')) {
                return null;
            }

            $project = Project::create([
                'team_id' => $team->id,
                'name' => $request->name,
            ]);

            $this->auditLogs->log(
                action: 'project.created',
                team: $team,
                user: $request->user(),
                subject: $project,
                description: 'تم إنشاء مشروع جديد.',
                properties: [
                    'project_name' => $project->name,
                ],
                category: 'project',
            );

            return $project;
        });

        if (! $project) {
            $message = 'لقد وصلت للحد الأقصى المسموح به من المشاريع في خطتك الحالية.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 403);
            }

            return redirect()
                ->back()
                ->with('error', $message);
        }

        $this->usageService->checkAndNotifyUsageThreshold(
            $team,
            'projects_limit'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم إنشاء المشروع بنجاح.',
                'project' => $project,
            ], 201);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'تم إنشاء المشروع بنجاح.');
    }

    public function destroy(Project $project, Request $request)
    {
        $user = $request->user();
        $team = $user->currentTeam();

        abort_if(
            ! $team || (int) $project->team_id !== (int) $team->id,
            403,
            'غير مصرح لك بحذف هذا المشروع.'
        );

        $isOwner = (int) $team->owner_id === (int) $user->id;

        $isAdmin = $team->users()
            ->where('users.id', $user->id)
            ->wherePivot('role', TeamUser::ROLE_ADMIN)
            ->exists();

        abort_unless(
            $isOwner || $isAdmin,
            403,
            'لا تملك صلاحية حذف المشاريع في هذا الفريق.'
        );

        DB::transaction(function () use ($project, $team, $user) {
            $project->delete();

            $this->auditLogs->log(
                action: 'project.deleted',
                team: $team,
                user: $user,
                subject: $project,
                description: 'تم حذف مشروع.',
                properties: [
                    'project_name' => $project->name,
                ],
                category: 'project',
            );
        });

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'تم حذف المشروع وتحديث الاستهلاك بنجاح.',
            ]);
        }

        return redirect()
            ->route('projects.index')
            ->with('success', 'تم حذف المشروع وتحديث الاستهلاك بنجاح.');
    }
}
