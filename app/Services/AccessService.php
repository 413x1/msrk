<?php

namespace App\Services;

use App\Enums\AccessCategory;
use App\Enums\ContentStatus;
use App\Enums\EntitlementScope;
use App\Models\Course;
use App\Models\Entitlement;
use App\Models\Material;
use App\Models\MaterialProgress;
use App\Models\Subject;
use App\Models\TestSet;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Single source of truth for content access (SECURITY.md, BR-40..BR-54).
 */
class AccessService
{
    /**
     * Can the user open this content (course, subject, material, test set)?
     */
    public function canAccess(?User $user, Model $content): bool
    {
        if ($user === null) {
            return false; // D-018: even free content requires login.
        }

        if ($this->canManage($user, $content)) {
            return true;
        }

        return match (true) {
            $content instanceof Course => $this->isPublished($content) && $this->hasPurchaseAccess($user, $content),
            $content instanceof Subject => $this->canAccess($user, $content->course),
            $content instanceof Material => $content->status === ContentStatus::Terbit
                && $this->canAccess($user, $content->subject->course),
            $content instanceof TestSet => $this->canAccessTestSet($user, $content),
            default => false,
        };
    }

    /**
     * Admin, or the teacher who owns / teaches the content, can always open it.
     */
    public function canManage(User $user, Model $content): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        if (! $user->isTeacher()) {
            return false;
        }

        return match (true) {
            $content instanceof Course => $content->hasTeacher($user),
            $content instanceof Subject => $content->course->hasTeacher($user),
            $content instanceof Material => $content->subject->course->hasTeacher($user),
            $content instanceof TestSet => $content->owner_id === $user->id,
            default => false,
        };
    }

    private function canAccessTestSet(User $user, TestSet $testSet): bool
    {
        if (! $this->isPublished($testSet)) {
            return false;
        }

        // A test set without its own access categories inherits from the course it is linked to.
        if ($testSet->accessCategories()->doesntExist() && $testSet->linkable) {
            $course = $this->courseOf($testSet->linkable);

            return $course !== null && $this->canAccess($user, $course);
        }

        return $this->hasPurchaseAccess($user, $testSet);
    }

    private function courseOf(Model $linkable): ?Course
    {
        return match (true) {
            $linkable instanceof Course => $linkable,
            $linkable instanceof Subject => $linkable->course,
            $linkable instanceof Material => $linkable->subject->course,
            default => null,
        };
    }

    private function isPublished(Course|TestSet $content): bool
    {
        return $content->status === ContentStatus::Terbit;
    }

    /**
     * Checks access categories against the user's active entitlements.
     */
    public function hasPurchaseAccess(User $user, Course|TestSet $content): bool
    {
        $categories = $content->accessCategories()->pluck('category')
            ->map(fn ($c) => $c instanceof AccessCategory ? $c : AccessCategory::from($c));

        if ($categories->contains(AccessCategory::Gratis)) {
            return true; // BR-41
        }

        $active = Entitlement::query()->where('user_id', $user->id)->active();

        // BR-42: monthly opens `bulanan` content, yearly opens `tahunan` content, no cross-over.
        if ($categories->contains(AccessCategory::Bulanan)
            && (clone $active)->where('scope', EntitlementScope::Monthly)->exists()) {
            return true;
        }
        if ($categories->contains(AccessCategory::Tahunan)
            && (clone $active)->where('scope', EntitlementScope::Yearly)->exists()) {
            return true;
        }

        if ($categories->contains(AccessCategory::Satuan) || $categories->contains(AccessCategory::Bundling)) {
            return (clone $active)
                ->where('scope', EntitlementScope::Item)
                ->where('item_type', $content->getMorphClass())
                ->where('item_id', $content->getKey())
                ->exists();
        }

        return false;
    }

    /**
     * BR-15: in a sequential course, a material opens once the previous one is completed.
     */
    public function isMaterialLocked(User $user, Material $material): bool
    {
        $course = $material->subject->course;
        if (! $course->is_sequential || $this->canManage($user, $material)) {
            return false;
        }

        $ids = $course->orderedPublishedMaterialIds();
        $index = array_search($material->id, $ids, true);
        if ($index === false || $index === 0) {
            return false;
        }

        return ! MaterialProgress::query()
            ->where('user_id', $user->id)
            ->where('material_id', $ids[$index - 1])
            ->exists();
    }
}
