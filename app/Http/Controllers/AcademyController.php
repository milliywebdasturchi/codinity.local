<?php

namespace App\Http\Controllers;

use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:learning_categories,slug'],
            'language' => ['nullable', 'in:uz,ru,en'],
            'level' => ['nullable', 'in:beginner,junior,middle,senior,expert'],
            'type' => ['nullable', 'in:article,video,guide,lesson,external_resource'],
        ]);
        $query = LearningMaterial::published()
            ->with(['category', 'author'])
            ->whereHas('category', fn ($query) => $query->where('is_active', true));

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['q'].'%')
                    ->orWhere('summary', 'like', '%'.$filters['q'].'%')
                    ->orWhereJsonContains('tags', $filters['q']);
            });
        }

        foreach (['language', 'level', 'type'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($query) => $query->where('slug', $filters['category']));
        }

        return view('academy.index', [
            'materials' => $query->orderByDesc('published_at')->paginate(12)->withQueryString(),
            'categories' => LearningCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'filters' => $filters,
            'types' => ['article', 'video', 'guide', 'lesson', 'external_resource'],
            'languages' => ['uz', 'ru', 'en'],
            'levels' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
        ]);
    }

    public function show(LearningMaterial $material): View
    {
        abort_unless($material->status === 'published', 404);
        $material->load(['category', 'author']);
        $isBookmarked = auth()->user()?->bookmarks()
            ->where('bookmarkable_type', $material->getMorphClass())
            ->where('bookmarkable_id', $material->id)
            ->exists() ?? false;

        return view('academy.show', compact('material', 'isBookmarked'));
    }
}
