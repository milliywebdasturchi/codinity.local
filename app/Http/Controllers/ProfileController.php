<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Technology;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(string $username): View
    {
        $user = User::with(['profile', 'technologies'])
            ->where('username', $username)
            ->firstOrFail();

        // Administrators and moderators run the platform; they have no public developer profile.
        abort_if($user->isStaff(), 404);

        if ($user->profile && ! $user->profile->is_public && Auth::id() !== $user->id) {
            abort(404);
        }

        $isOwner = Auth::id() === $user->id;
        $user->load(['achievements', 'certificates']);

        // Activity calendar: one dot per day, built from what the person actually did that year.
        $firstYear = (int) $user->created_at->year;
        $year = min(max((int) request('year', now()->year), $firstYear), (int) now()->year);
        $from = \Illuminate\Support\Carbon::create($year, 1, 1)->startOfDay();
        $to = $from->copy()->endOfYear();
        // Counted: finished tasks, joining a project, and answers given in the community.
        $activity = collect([
            $user->challengeParticipations()->whereIn('status', ['accepted', 'completed'])->get(['completed_at', 'created_at'])
                ->map(fn ($p) => $p->completed_at ?? $p->created_at),
            DB::table('project_members')->where('user_id', $user->id)->pluck('joined_at')
                ->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)),
            \App\Models\ForumReply::where('author_id', $user->id)->pluck('created_at'),
        ])->flatten(1)
            ->filter(fn ($date) => $date && $date->betweenIncluded($from, $to))
            ->countBy(fn ($date) => $date->format('Y-m-d'));

        return view('profiles.show', [
            'user' => $user,
            'isOwner' => $isOwner,
            'activity' => $activity,
            'year' => $year,
            'years' => range((int) now()->year, $firstYear),
            // Visitors see finished work only; unfinished and rejected attempts stay private.
            'participations' => $user->challengeParticipations()
                ->when(! $isOwner, fn ($query) => $query->whereIn('status', ['accepted', 'completed']))
                ->whereHas('challenge', fn ($query) => $query->where('status', 'published'))
                ->with('challenge')->latest('id')->limit(20)->get(),
            'projects' => \App\Models\Project::discoverable()
                ->where(fn ($query) => $query->where('author_id', $user->id)
                    ->orWhereHas('members', fn ($members) => $members->where('users.id', $user->id)))
                ->latest('id')->limit(20)->get(),
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $request->user()->load(['profile', 'technologies']);

        return view('profiles.edit', [
            'user' => $user,
            'technologyGroups' => Technology::query()
                ->orderBy('name')
                ->get()
                ->groupBy('category'),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $technologyIds = $validated['technology_ids'] ?? [];

        DB::transaction(function () use ($user, $validated, $technologyIds) {
            $user->fill([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'username' => $validated['username'],
            ])->save();

            if ($user->isStaff()) {
                return;
            }

            $user->profile()->updateOrCreate([], [
                'bio' => $validated['bio'] ?? null,
                'location' => $validated['location'] ?? null,
                'github_url' => $validated['github_url'] ?? null,
                'gitlab_url' => $validated['gitlab_url'] ?? null,
                'linkedin_url' => $validated['linkedin_url'] ?? null,
                'portfolio_url' => $validated['portfolio_url'] ?? null,
                'is_public' => $validated['is_public'],
            ]);

            $user->technologies()->sync($technologyIds);
        });

        return back()->with('status', __('ui.profile_saved'));
    }
}
