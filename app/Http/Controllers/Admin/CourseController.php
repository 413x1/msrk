<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AccessCategory;
use App\Enums\ContentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamCategory;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Courses', [
            'courses' => Course::with('examCategory', 'teachers:id,name', 'accessCategories')->withCount('subjects')->orderBy('title')->get()
                ->map(fn (Course $c) => [
                    'id' => $c->id,
                    'title' => $c->title,
                    'description' => $c->description,
                    'exam_category_id' => $c->exam_category_id,
                    'category' => $c->examCategory->name,
                    'is_sequential' => $c->is_sequential,
                    'status' => $c->status->value,
                    'status_label' => $c->status->label(),
                    'teacher_ids' => $c->teachers->pluck('id'),
                    'teachers' => $c->teachers->pluck('name'),
                    'access_categories' => $c->accessCategoryValues(),
                    'subjects_count' => $c->subjects_count,
                ]),
            'categories' => ExamCategory::orderBy('sort_order')->get(['id', 'name']),
            'teachers' => User::whereHas('roles', fn ($q) => $q->where('role', UserRole::Guru->value))->orderBy('name')->get(['id', 'name']),
            'accessCategories' => AccessCategory::options(),
            'statuses' => ContentStatus::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $course = Course::create($data['attributes']);
        $course->teachers()->sync($data['teacher_ids']);
        $course->syncAccessCategories($data['access_categories']);
        $this->toast('Kursus dibuat.');

        return back();
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        $data = $this->validated($request);
        $course->update($data['attributes']);
        $course->teachers()->sync($data['teacher_ids']);
        $course->syncAccessCategories($data['access_categories']);
        $this->toast('Kursus diperbarui.');

        return back();
    }

    /**
     * @return array{attributes: array<string, mixed>, teacher_ids: array<int, int>, access_categories: array<int, string>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'exam_category_id' => ['required', 'exists:exam_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'is_sequential' => ['boolean'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'teacher_ids' => ['array'],
            'teacher_ids.*' => ['integer', 'exists:users,id'],
            'access_categories' => ['array'],
            'access_categories.*' => [Rule::enum(AccessCategory::class)],
        ]);

        return [
            'attributes' => [
                'exam_category_id' => $data['exam_category_id'],
                'title' => $data['title'],
                'description' => strip_tags($data['description']),
                'is_sequential' => (bool) ($data['is_sequential'] ?? false),
                'status' => $data['status'],
            ],
            'teacher_ids' => $data['teacher_ids'] ?? [],
            'access_categories' => $data['access_categories'] ?? [],
        ];
    }
}
