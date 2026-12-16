<?php

namespace App\Http\Controllers;

use App\Http\Requests\InterviewQuestionDataRequest;
use App\Http\Requests\LearningMaterialDataRequest;
use App\Models\InterviewCategory;
use App\Models\InterviewQuestion;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentManagementController extends Controller
{
    public function academyIndex(Request $request): View
    {
        $this->authorize('viewAny', LearningMaterial::class);
        $query = LearningMaterial::with(['category', 'author']);
        if (! $request->user()->hasRole('administrator')) {
            $query->where('author_id', $request->user()->id);
        }

        return view('content-management.academy-index', [
            'materials' => $query->latest('updated_at')->paginate(15),
        ]);
    }

    public function academyCreate(): View
    {
        $this->authorize('create', LearningMaterial::class);

        return $this->academyForm(new LearningMaterial);
    }

    public function academyStore(LearningMaterialDataRequest $request): RedirectResponse
    {
        $this->authorize('create', LearningMaterial::class);
        $data = $request->validated();
        $data['author_id'] = $request->user()->id;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $material = LearningMaterial::create($data);

        return redirect()->route('academy-management.edit', $material)->with('status', __('ui.learning_material_saved'));
    }

    public function academyEdit(LearningMaterial $material): View
    {
        $this->authorize('update', $material);

        return $this->academyForm($material);
    }

    public function academyUpdate(LearningMaterialDataRequest $request, LearningMaterial $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $data = $request->validated();
        if ($data['status'] === 'published' && ! $material->published_at) {
            $data['published_at'] = now();
        }
        $material->update($data);

        return back()->with('status', __('ui.learning_material_saved'));
    }

    public function academyArchive(LearningMaterial $material): RedirectResponse
    {
        $this->authorize('update', $material);
        $material->update(['status' => 'archived']);
        \App\Models\AuditLog::record(request()->user(), 'material.archive', $material);

        return redirect()->route('academy-management.index')->with('status', __('ui.learning_material_archived'));
    }

    public function interviewIndex(Request $request): View
    {
        $this->authorize('viewAny', InterviewQuestion::class);
        $query = InterviewQuestion::with(['category', 'author']);
        if (! $request->user()->hasRole('administrator')) {
            $query->where('author_id', $request->user()->id);
        }

        return view('content-management.interview-index', [
            'questions' => $query->latest('updated_at')->paginate(15),
        ]);
    }

    public function interviewCreate(): View
    {
        $this->authorize('create', InterviewQuestion::class);

        return $this->interviewForm(new InterviewQuestion);
    }

    public function interviewStore(InterviewQuestionDataRequest $request): RedirectResponse
    {
        $this->authorize('create', InterviewQuestion::class);
        $data = $request->validated();
        $data['author_id'] = $request->user()->id;
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $question = InterviewQuestion::create($data);

        return redirect()->route('interview-management.edit', $question)->with('status', __('ui.interview_question_saved'));
    }

    public function interviewEdit(InterviewQuestion $question): View
    {
        $this->authorize('update', $question);

        return $this->interviewForm($question);
    }

    public function interviewUpdate(InterviewQuestionDataRequest $request, InterviewQuestion $question): RedirectResponse
    {
        $this->authorize('update', $question);
        $data = $request->validated();
        if ($data['status'] === 'published' && ! $question->published_at) {
            $data['published_at'] = now();
        }
        $question->update($data);

        return back()->with('status', __('ui.interview_question_saved'));
    }

    public function interviewArchive(InterviewQuestion $question): RedirectResponse
    {
        $this->authorize('update', $question);
        $question->update(['status' => 'archived']);
        \App\Models\AuditLog::record(request()->user(), 'question.archive', $question);

        return redirect()->route('interview-management.index')->with('status', __('ui.interview_question_archived'));
    }

    private function academyForm(LearningMaterial $material): View
    {
        return view('content-management.academy-form', [
            'material' => $material,
            'categories' => LearningCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'types' => ['article', 'video', 'guide', 'lesson', 'external_resource'],
            'languages' => ['uz', 'ru', 'en'],
            'levels' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'statuses' => ['draft', 'published', 'archived'],
        ]);
    }

    private function interviewForm(InterviewQuestion $question): View
    {
        return view('content-management.interview-form', [
            'question' => $question,
            'categories' => InterviewCategory::where('is_active', true)->orderBy('name_uz')->get(),
            'difficulties' => ['beginner', 'junior', 'middle', 'senior', 'expert'],
            'statuses' => ['draft', 'published', 'archived'],
        ]);
    }
}
