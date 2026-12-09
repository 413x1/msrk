<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\TeacherApplication;
use App\Notifications\TeacherApplicationReviewed;
use App\Services\AdminActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherApplicationController extends Controller
{
    public function __construct(private AdminActivityLogger $logger) {}

    public function index(Request $request): Response
    {
        $status = $request->input('status', 'menunggu');

        return Inertia::render('admin/TeacherApplications', [
            'status' => $status,
            'applications' => TeacherApplication::query()->with('user:id,name,email,username')
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                ->latest()->paginate(25)->withQueryString()
                ->through(fn ($a) => [
                    'id' => $a->id,
                    'user' => $a->user->only('id', 'name', 'email', 'username'),
                    'profile' => $a->profile,
                    'status' => $a->status->value,
                    'status_label' => $a->status->label(),
                    'note' => $a->note,
                    'created_at' => $a->created_at,
                ]),
        ]);
    }

    public function approve(Request $request, TeacherApplication $application): RedirectResponse
    {
        return $this->review($request, $application, ApplicationStatus::Disetujui);
    }

    public function reject(Request $request, TeacherApplication $application): RedirectResponse
    {
        return $this->review($request, $application, ApplicationStatus::Ditolak);
    }

    private function review(Request $request, TeacherApplication $application, ApplicationStatus $status): RedirectResponse
    {
        $data = $request->validate(['note' => [$status === ApplicationStatus::Ditolak ? 'required' : 'nullable', 'string', 'max:2000']]);
        abort_unless($application->status === ApplicationStatus::Menunggu, 422, 'Pengajuan sudah ditinjau.');

        $application->update([
            'status' => $status,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'note' => $data['note'] ?? null,
        ]);
        if ($status === ApplicationStatus::Disetujui) {
            $application->user->grantRole(UserRole::Guru);
        }
        $this->logger->log($request->user(), 'teacher_application.'.($status === ApplicationStatus::Disetujui ? 'approve' : 'reject'), $application, ['note' => $data['note'] ?? null]);
        $application->user->notify(new TeacherApplicationReviewed($application));

        $this->toast($status === ApplicationStatus::Disetujui ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.');

        return back();
    }
}
