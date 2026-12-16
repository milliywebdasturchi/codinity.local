<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ChallengeCategory;
use App\Models\ForumCategory;
use App\Models\InterviewCategory;
use App\Models\LearningCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const TYPES = [
        'challenge' => ChallengeCategory::class,
        'learning' => LearningCategory::class,
        'interview' => InterviewCategory::class,
        'forum' => ForumCategory::class,
    ];

    public function index(string $type): View
    {
        $model = $this->model($type);

        return view('admin.categories', [
            'type' => $type,
            'types' => array_keys(self::TYPES),
            'categories' => $model::orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $model = $this->model($type);
        $data = $request->validate($this->rules() + [
            'slug' => ['required', 'string', 'alpha_dash', 'max:100', 'unique:'.(new $model)->getTable().',slug'],
        ]);

        $category = $model::create($data + ['is_active' => true]);
        AuditLog::record($request->user(), 'category.create', $category);

        return back()->with('status', __('ui.admin_saved'));
    }

    // The slug stays fixed so that existing filter links keep working.
    public function update(Request $request, string $type, int $category): RedirectResponse
    {
        $category = $this->model($type)::findOrFail($category);
        $category->update($request->validate($this->rules() + ['is_active' => ['required', 'boolean']]));
        AuditLog::record($request->user(), 'category.update', $category);

        return back()->with('status', __('ui.admin_saved'));
    }

    private function model(string $type): string
    {
        return self::TYPES[$type] ?? abort(404);
    }

    private function rules(): array
    {
        return [
            'name_uz' => ['required', 'string', 'max:100'],
            'name_ru' => ['required', 'string', 'max:100'],
        ];
    }
}
