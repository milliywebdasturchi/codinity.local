<?php

namespace App\Http\Controllers;

use App\Models\InterviewCategory;
use App\Models\InterviewQuestion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InterviewQuestionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:interview_categories,slug'],
            'difficulty' => ['nullable', 'in:beginner,junior,middle,senior,expert'],
        ]);
        $query = InterviewQuestion::published()
            ->with(['category', 'author'])
            ->whereHas('category', fn ($query) => $query->where('is_active', true));

        if (! empty($filters['q'])) {
            $query->where(function ($query) use ($filters) {
                $query->where('question', 'like', '%'.$filters['q'].'%')
                    ->orWhereJsonContains('tags', $filters['q']);
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($query) => $query->where('slug', $filters['category']));
        }

        if (! empty($filters['difficulty'])) {
            $query->where('difficulty', $filters['difficulty']);
        }

        return view('interview.index', [
            'questions' => $query->orderByDesc('published_at')->paginate(15)->withQueryString(),
            'categories' => InterviewCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'filters' => $filters,
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
        ]);
    }

    public function show(InterviewQuestion $question): View
    {
        abort_unless($question->status === 'published', 404);
        $question->load(['category', 'author']);
        $isBookmarked = auth()->user()?->bookmarks()
            ->where('bookmarkable_type', $question->getMorphClass())
            ->where('bookmarkable_id', $question->id)
            ->exists() ?? false;

        return view('interview.show', compact('question', 'isBookmarked'));
    }
}
