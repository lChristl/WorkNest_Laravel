<?php

namespace App\Http\Controllers;

use App\Models\Group;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GroupController extends Controller
{
    // The list of my groups
    public function index(Request $request): View
    {
        $groups = $request->user()->groups()
            ->withCount([
                'members',
                'tasks',
                'tasks as approved_tasks_count' => fn ($query) => $query->where('status', 'approved'),
                'tasks as review_count' => fn ($query) => $query->where('status', 'submitted'),
            ])
            ->withSum('tasks as assigned_percent', 'contribution_percent')
            ->withSum(['tasks as approved_percent' => fn ($query) => $query->where('status', 'approved')], 'contribution_percent')
            ->with('owner')
            ->orderBy('groups.name')
            ->get();

        return view('groups.index', compact('groups'));
    }

    // Create a new group
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $group = DB::transaction(function () use ($request, $data) {
            $group = Group::create([
                'owner_id' => $request->user()->id,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            // The person who creates the group is also a member of it
            $group->members()->attach($request->user()->id);

            return $group;
        });

        return redirect()->route('groups.show', $group)->with('status', 'Group created!');
    }

    // One group's page
    public function show(Request $request, Group $group): View
    {
        $this->mustBeMember($request, $group);

        $group->load(['owner', 'members']);

        // Soonest deadline first, tasks without a deadline last
        $tasks = $group->tasks()
            ->with('assignee')
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->orderBy('id')
            ->get();

        $approved = $tasks->where('status', 'approved');

        // Contribution totals: what was given out, and what the lead has approved
        $assignedPercent = (int) $tasks->sum('contribution_percent');
        $approvedPercent = (int) $approved->sum('contribution_percent');
        $overall = $assignedPercent > 0 ? (int) round($approvedPercent / $assignedPercent * 100) : 0;
        $doneCount = $approved->count();

        // How many tasks are waiting for the lead
        $pendingCount = $tasks->where('status', 'submitted')->count();

        // Per-member numbers, based on the tasks assigned to each person
        $memberStats = $group->members->mapWithKeys(function ($member) use ($tasks) {
            $mine = $tasks->where('assigned_to', $member->id);

            return [$member->id => [
                'total' => $mine->count(),
                'done' => $mine->where('status', 'approved')->count(),
                'approved' => (int) $mine->where('status', 'approved')->sum('contribution_percent'),
                'waiting' => (int) $mine->where('status', 'submitted')->sum('contribution_percent'),
                'assigned' => (int) $mine->sum('contribution_percent'),
            ]];
        });

        return view('groups.show', compact(
            'group',
            'tasks',
            'overall',
            'assignedPercent',
            'approvedPercent',
            'doneCount',
            'pendingCount',
            'memberStats'
        ));
    }

    // Delete the whole group (owner only)
    public function destroy(Request $request, Group $group): RedirectResponse
    {
        $this->mustBeOwner($request, $group);

        $group->delete();

        return redirect()->route('groups.index')->with('status', 'Group deleted.');
    }
}
