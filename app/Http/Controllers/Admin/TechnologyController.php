<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Technology;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TechnologyController extends Controller
{
    public function index(): View
    {
        return view('admin.technologies', [
            'technologies' => Technology::withCount(['users', 'challenges', 'projects'])
                ->orderBy('category')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        // "C++" and "C#" both slug to "c", so add a number when the slug is taken.
        $base = Str::slug($data['name']) ?: 'technology';
        for ($slug = $base, $number = 2; Technology::where('slug', $slug)->exists(); $number++) {
            $slug = $base.'-'.$number;
        }

        $technology = Technology::create($data + ['slug' => $slug]);
        AuditLog::record($request->user(), 'technology.create', $technology);

        return back()->with('status', __('ui.admin_saved'));
    }

    // The slug stays fixed so that existing filter links keep working.
    public function update(Request $request, Technology $technology): RedirectResponse
    {
        $technology->update($request->validate($this->rules($technology)));
        AuditLog::record($request->user(), 'technology.update', $technology);

        return back()->with('status', __('ui.admin_saved'));
    }

    /** Also removes the technology from profiles, challenges and projects (database cascade). */
    public function destroy(Request $request, Technology $technology): RedirectResponse
    {
        AuditLog::record($request->user(), 'technology.delete', $technology);
        $technology->delete();

        return back()->with('status', __('ui.technology_deleted'));
    }

    private function rules(?Technology $technology = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('technologies', 'name')->ignore($technology?->id)],
            'category' => ['required', Rule::in(Technology::CATEGORIES)],
        ];
    }
}
