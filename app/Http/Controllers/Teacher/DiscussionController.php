<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Material;
use App\Models\Subject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Questions asked in the teacher's courses, newest first, for answering and moderation. */
class DiscussionController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $courseIds = $user->isAdmin() ? null : $user->taughtCourses()->pluck('courses.id');

        $subjectIds = Subject::query()->when($courseIds !== null, fn ($q) => $q->whereIn('course_id', $courseIds))->pluck('id');
        $materialIds = Material::query()->whereIn('subject_id', $subjectIds)->pluck('id');

        return Inertia::render('teacher/Discussions', [
            'threads' => Discussion::query()
                ->whereNull('parent_id')
                ->where(fn ($q) => $q
                    ->where(fn ($w) => $w->where('discussable_type', 'material')->whereIn('discussable_id', $materialIds))
                    ->orWhere(fn ($w) => $w->where('discussable_type', 'subject')->whereIn('discussable_id', $subjectIds)))
                ->with('user:id,name', 'discussable')
                ->withCount('replies')
                ->latest()->paginate(30)
                ->through(fn (Discussion $d) => [
                    'id' => $d->id,
                    'user' => $d->user->name,
                    'body' => mb_strimwidth($d->body, 0, 200, '…'),
                    'replies_count' => $d->replies_count,
                    'is_hidden' => $d->is_hidden,
                    'where' => $d->discussable?->getAttribute('title'),
                    'material_id' => $d->discussable_type === 'material' ? $d->discussable_id : null,
                    'created_at' => $d->created_at,
                ]),
        ]);
    }
}
