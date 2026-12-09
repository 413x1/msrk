<?php

namespace App\Http\Controllers\Student;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** FR-AUTH-06: peserta mengajukan diri sebagai guru. */
class TeacherApplicationController extends Controller
{
    public function create(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('student/TeacherApplication', [
            'isTeacher' => $user->isTeacher(),
            'applications' => $user->teacherApplications()->latest()->get()->map(fn ($a) => [
                'id' => $a->id,
                'profile' => $a->profile,
                'status' => $a->status->value,
                'status_label' => $a->status->label(),
                'note' => $a->note,
                'created_at' => $a->created_at,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->isTeacher()) {
            $this->toast('Anda sudah menjadi guru.', 'info');

            return back();
        }
        if ($user->teacherApplications()->where('status', ApplicationStatus::Menunggu)->exists()) {
            $this->toast('Pengajuan Anda masih menunggu persetujuan admin.', 'info');

            return back();
        }

        $data = $request->validate(['profile' => ['required', 'string', 'min:30', 'max:5000']], [
            'profile.min' => 'Ceritakan profil pengajar minimal 30 karakter.',
        ]);
        $user->teacherApplications()->create(['profile' => $data['profile'], 'status' => ApplicationStatus::Menunggu]);

        $this->toast('Pengajuan terkirim. Admin akan meninjau pengajuan Anda.');

        return back();
    }
}
