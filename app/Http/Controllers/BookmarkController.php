<?php

namespace App\Http\Controllers;

use App\Models\InterviewQuestion;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    public function index(Request $request): View
    {
        $bookmarks = $request->user()->bookmarks()
            ->whereHasMorph('bookmarkable', [LearningMaterial::class, InterviewQuestion::class], fn ($query) => $query->where('status', 'published'))
            ->with('bookmarkable')
            ->latest()
            ->paginate(15);

        return view('bookmarks.index', compact('bookmarks'));
    }

    public function storeMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        abort_unless($material->status === 'published', 404);
        $material->bookmarks()->firstOrCreate(['user_id' => $request->user()->id]);

        return back()->with('status', __('ui.bookmark_saved'));
    }

    public function destroyMaterial(Request $request, LearningMaterial $material): RedirectResponse
    {
        $material->bookmarks()->where('user_id', $request->user()->id)->delete();

        return back()->with('status', __('ui.bookmark_removed'));
    }

    public function storeQuestion(Request $request, InterviewQuestion $question): RedirectResponse
    {
        abort_unless($question->status === 'published', 404);
        $question->bookmarks()->firstOrCreate(['user_id' => $request->user()->id]);

        return back()->with('status', __('ui.bookmark_saved'));
    }

    public function destroyQuestion(Request $request, InterviewQuestion $question): RedirectResponse
    {
        $question->bookmarks()->where('user_id', $request->user()->id)->delete();

        return back()->with('status', __('ui.bookmark_removed'));
    }
}
