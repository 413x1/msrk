<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CourseController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $courses = ($user->isAdmin() ? Course::query() : $user->taughtCourses())
            ->with('examCategory')->withCount('subjects')->orderBy('title')->get();

        return Inertia::render('teacher/Courses', [
            'courses' => $courses->map(fn (Course $c) => [
                'id' => $c->id,
                'title' => $c->title,
                'category' => $c->examCategory->name,
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'subjects_count' => $c->subjects_count,
            ]),
        ]);
    }

    public function show(Request $request, Course $course): Response
    {
        $this->authorize('teach', $course);
        $user = $request->user();
        $course->load('subjects.materials.author:id,name', 'examCategory', 'teachers:id,name');

        return Inertia::render('teacher/Course', [
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'category' => $course->examCategory->name,
                'is_sequential' => $course->is_sequential,
                'teachers' => $course->teachers->pluck('name'),
            ],
            'subjects' => $course->subjects->map(fn (Subject $s) => [
                'id' => $s->id,
                'title' => $s->title,
                'sort_order' => $s->sort_order,
                'materials' => $s->materials->map(fn ($m) => [
                    'id' => $m->id,
                    'title' => $m->title,
                    'author' => $m->author->name,
                    'status' => $m->status->value,
                    'status_label' => $m->status->label(),
                    'review_note' => $m->review_note,
                    'can_edit' => $user->can('update', $m),
                ]),
            ]),
        ]);
    }

    public function storeSubject(Request $request, Course $course): RedirectResponse
    {
        $this->authorize('teach', $course);
        $data = $request->validate(['title' => ['required', 'string', 'max:255'], 'sort_order' => ['nullable', 'integer']]);
        $course->subjects()->create([
            'title' => $data['title'],
            'sort_order' => $data['sort_order'] ?? ((int) $course->subjects()->max('sort_order') + 1),
        ]);
        $this->toast('Subject ditambahkan.');

        return back();
    }

    public function updateSubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorize('teach', $subject->course);
        $subject->update($request->validate(['title' => ['required', 'string', 'max:255'], 'sort_order' => ['required', 'integer']]));
        $this->toast('Subject diperbarui.');

        return back();
    }

    public function destroySubject(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorize('teach', $subject->course);
        if ($subject->materials()->exists()) {
            $this->toast('Hapus materi di subject ini terlebih dulu.', 'error');

            return back();
        }
        $subject->delete();
        $this->toast('Subject dihapus.');

        return back();
    }
}
