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

    /**
     * Short preview of question text that never cuts a LaTeX formula in half
     * (a half formula would render as an error).
     */
    public static function mathExcerpt(?string $text, int $width): string
    {
        $text = (string) $text;
        if (mb_strlen($text) <= $width) {
            return $text;
        }
        $cut = mb_substr($text, 0, $width);

        // Find the start of a formula that is still open at the cut point.
        $open = null;
        $offset = 0;
        // Tokens: \$ (literal dollar), $$, $, \( \), \[ \].
        while (preg_match('~\\\\\$|\$\$|\$|\\\\\(|\\\\\)|\\\\\[|\\\\\]~', $cut, $m, PREG_OFFSET_CAPTURE, $offset)) {
            [$token, $pos] = $m[0];
            $offset = $pos + strlen($token);
            if ($token === '\\$') {
                continue;
            }
            $closing = ['$$' => '$$', '$' => '$', '\\(' => '\\)', '\\[' => '\\]'];
            if ($open === null && isset($closing[$token])) {
                $open = ['close' => $closing[$token], 'pos' => $pos];
            } elseif ($open !== null && $token === $open['close']) {
                $open = null;
            }
        }
        if ($open !== null) {
            $cut = substr($cut, 0, $open['pos']);
        }

        return rtrim($cut).'…';
    }

    /**
     * Question text that may contain LaTeX math (`$a<b$`, `\frac{1}{2}`).
     * strip_tags() would eat everything after "<", so the text is stored as typed
     * (trimmed, control characters removed). It is never output as raw HTML:
     * the frontend escapes plain text and renders math through KaTeX (trust off).
     */
    public static function mathText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $text = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text));

        return $text === '' ? null : $text;
    }
}
