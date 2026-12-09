<?php

namespace App\Support;

use App\Enums\ContentStatus;
use App\Models\User;

class ContentEditing
{
    /**
     * Status after an edit. Admin edits stay published (BR-11). A teacher editing
     * published or pending content sends it back for review; drafts stay drafts.
     */
    public static function statusAfterEdit(User $editor, ContentStatus $current): ContentStatus
    {
        if ($editor->isAdmin()) {
            return ContentStatus::Terbit;
        }

        return match ($current) {
            ContentStatus::Terbit, ContentStatus::Menunggu => ContentStatus::Menunggu,
            default => ContentStatus::Draf,
        };
    }

    /** Plain text only: rich text is stored without HTML (SECURITY.md sanitising). */
    public static function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $text = trim(strip_tags($text));

        return $text === '' ? null : $text;
    }
}
