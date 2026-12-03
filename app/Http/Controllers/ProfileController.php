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

        if ($user->profile && ! $user->profile->is_public && Auth::id() !== $user->id) {
            abort(404);
        }

        return view('profiles.show', [
            'user' => $user,
            'isOwner' => Auth::id() === $user->id,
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
            'levels' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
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

            $user->profile()->updateOrCreate([], [
                'bio' => $validated['bio'] ?? null,
                'location' => $validated['location'] ?? null,
                'level' => $validated['level'],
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
