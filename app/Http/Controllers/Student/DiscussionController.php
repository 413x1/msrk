<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Material;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\DiscussionAnswered;
use App\Services\AccessService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** FR-DISKUSI-01..04 */
class DiscussionController extends Controller
{
    public function __construct(private AccessService $access, private FileService $files) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'discussable_type' => ['required', 'in:material,subject'],
            'discussable_id' => ['required', 'integer'],
            'body' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
        ]);

        $discussable = $data['discussable_type'] === 'material'
            ? Material::findOrFail($request->integer('discussable_id'))
            : Subject::findOrFail($request->integer('discussable_id'));

        Discussion::create([
            'user_id' => $request->user()->id,
            'discussable_type' => $discussable->getMorphClass(),
            'discussable_id' => $discussable->getKey(),
            'body' => strip_tags($data['body']),
            'image_path' => $request->hasFile('image') ? $this->files->store($request->file('image'), 'discussions') : null,
        ]);

        $this->toast('Pertanyaan terkirim.');

        return back();
    }

    public function reply(Request $request, Discussion $discussion): RedirectResponse
    {
        abort_if($discussion->parent_id !== null, 422);
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:'.FileService::IMAGE_MIMES, 'max:'.FileService::MAX_KB],
        ]);

        $reply = Discussion::create([
            'user_id' => $request->user()->id,
            'discussable_type' => $discussion->discussable_type,
            'discussable_id' => $discussion->discussable_id,
            'parent_id' => $discussion->id,
            'body' => strip_tags($data['body']),
            'image_path' => $request->hasFile('image') ? $this->files->store($request->file('image'), 'discussions') : null,
        ]);

        if ($discussion->user_id !== $request->user()->id) {
            $material = $discussion->discussable instanceof Material ? $discussion->discussable : null;
            $discussion->user->notify(new DiscussionAnswered($reply->load('user'), $material ? route('materials.show', $material, false) : null));
        }

        $this->toast('Balasan terkirim.');

        return back();
    }

    /** Teacher of the course (or admin) marks the best answer. */
    public function best(Request $request, Discussion $discussion): RedirectResponse
    {
        abort_if($discussion->parent_id === null, 422);
        $this->authorizeModeration($request->user(), $discussion);

        Discussion::where('parent_id', $discussion->parent_id)->update(['is_best_answer' => false]);
        $discussion->update(['is_best_answer' => true]);
        $this->toast('Ditandai sebagai jawaban terbaik.');

        return back();
    }

    public function toggleHidden(Request $request, Discussion $discussion): RedirectResponse
    {
        $this->authorizeModeration($request->user(), $discussion);
        $discussion->update(['is_hidden' => ! $discussion->is_hidden]);
        $this->toast($discussion->is_hidden ? 'Postingan disembunyikan.' : 'Postingan ditampilkan kembali.');

        return back();
    }

    private function authorizeModeration(User $user, Discussion $discussion): void
    {
        $course = $discussion->course();
        abort_unless($user->isAdmin() || ($course && $this->access->canManage($user, $course)), 403);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function threadsFor(Material|Subject $discussable, User $viewer, bool $canModerate, FileService $files): array
    {
        $visible = fn ($q) => $canModerate ? $q : $q->where('is_hidden', false);

        return $discussable->discussions()
            ->whereNull('parent_id')
            ->tap($visible)
            ->with(['user:id,name', 'replies' => $visible, 'replies.user:id,name'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Discussion $d) => [
                ...self::post($d, $files),
                'replies' => $d->replies->map(fn ($r) => self::post($r, $files))->values(),
            ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private static function post(Discussion $d, FileService $files): array
    {
        return [
            'id' => $d->id,
            'user' => $d->user->name,
            'body' => $d->body,
            'image_url' => $files->url($d->image_path),
            'is_best_answer' => $d->is_best_answer,
            'is_hidden' => $d->is_hidden,
            'created_at' => $d->created_at,
        ];
    }
}
