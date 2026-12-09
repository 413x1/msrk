<?php

namespace App\Http\Controllers\Student;

use App\Enums\ContentStatus;
use App\Enums\EntitlementStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Beranda peserta: lanjutkan belajar, akses aktif, test terakhir. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $lastProgress = $user->materialProgress()->with('material.subject.course')->latest('completed_at')->first();
        $continue = null;
        if ($lastProgress?->material) {
            $course = $lastProgress->material->subject->course;
            $ids = $course->orderedPublishedMaterialIds();
            $done = $user->materialProgress()->whereIn('material_id', $ids)->pluck('material_id')->all();
            $nextId = collect($ids)->first(fn ($id) => ! in_array($id, $done, true));
            $next = $nextId ? Material::find($nextId) : null;
            $continue = [
                'course' => ['id' => $course->id, 'title' => $course->title],
                'material' => $next ? ['id' => $next->id, 'title' => $next->title] : null,
                'progress' => count($ids) ? (int) round(count($done) / count($ids) * 100) : 0,
            ];
        }

        return Inertia::render('Dashboard', [
            'continue' => $continue,
            'entitlements' => $user->entitlements()->where('status', EntitlementStatus::Aktif)->where('ends_at', '>', now())
                ->with('item')->orderBy('ends_at')->get()->map(fn ($e) => [
                    'id' => $e->id,
                    'scope' => $e->scope->value,
                    'title' => $e->item?->getAttribute('title') ?? $e->scope->label(),
                    'item_type' => $e->item_type,
                    'item_id' => $e->item_id,
                    'ends_at' => $e->ends_at,
                ]),
            'recentAttempts' => $user->attempts()->whereNotNull('submitted_at')->with('testSet')->latest('submitted_at')->limit(5)->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'test_set' => $a->testSet->title,
                    'score' => (float) $a->score,
                    'submitted_at' => $a->submitted_at,
                ]),
            'openAttempts' => $user->attempts()->open()->where('deadline_at', '>', now())->with('testSet')->get()
                ->map(fn ($a) => ['id' => $a->id, 'test_set' => $a->testSet->title, 'deadline_at' => $a->deadline_at]),
            'pendingOrders' => $user->orders()->whereIn('status', ['menunggu_bukti', 'menunggu_verifikasi'])->count(),
            'isTeacher' => $user->isTeacher(),
            'hasPublishedContent' => Course::where('status', ContentStatus::Terbit)->exists(),
        ]);
    }
}
