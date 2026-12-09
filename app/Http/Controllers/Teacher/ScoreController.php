<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\TestAttempt;
use App\Models\TestSet;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-12: teachers see participant scores for their test sets and for test sets linked
 * to courses they teach (including other teachers' test sets in shared courses).
 */
class ScoreController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $testSetIds = $user->isAdmin() ? TestSet::pluck('id') : $this->visibleTestSetIds($user->id, $user->taughtCourses()->with('subjects.materials')->get());

        $selected = $request->integer('test_set') ?: null;

        return Inertia::render('teacher/Scores', [
            'testSets' => TestSet::whereIn('id', $testSetIds)->orderBy('title')->get(['id', 'title']),
            'selected' => $selected,
            'attempts' => TestAttempt::query()
                ->whereIn('test_set_id', $testSetIds)
                ->when($selected, fn ($q) => $q->where('test_set_id', $selected))
                ->whereNotNull('submitted_at')
                ->with('user:id,name,username', 'testSet:id,title')
                ->latest('submitted_at')
                ->paginate(30)->withQueryString()
                ->through(fn (TestAttempt $a) => [
                    'id' => $a->id,
                    'user' => $a->user->name,
                    'username' => $a->user->username,
                    'test_set' => $a->testSet->title,
                    'score' => (float) $a->score,
                    'submitted_at' => $a->submitted_at,
                    'tab_switch_count' => $a->tab_switch_count,
                    'reason' => $a->submit_reason?->label(),
                ]),
        ]);
    }

    /**
     * @param  Collection<int, Course>  $courses
     * @return Collection<int, int>
     */
    private function visibleTestSetIds(int $userId, $courses)
    {
        $links = collect();
        foreach ($courses as $c) {
            $links->push(['course', $c->id]);
            foreach ($c->subjects as $s) {
                $links->push(['subject', $s->id]);
                foreach ($s->materials as $m) {
                    $links->push(['material', $m->id]);
                }
            }
        }

        return TestSet::query()
            ->where('owner_id', $userId)
            ->orWhere(function ($q) use ($links) {
                $q->whereRaw('1=0');
                foreach ($links->groupBy(fn (array $link): string => $link[0]) as $type => $rows) {
                    $q->orWhere(fn ($w) => $w->where('linkable_type', $type)->whereIn('linkable_id', $rows->pluck(1)));
                }
            })
            ->pluck('id');
    }
}
