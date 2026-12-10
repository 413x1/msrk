<?php

namespace App\Support;

use App\Enums\TextFormat;
use App\Services\FileService;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * HTML from the question rich text editor ("editor biasa").
 *
 * Stored: an allowlist of formatting tags. Images are stored as
 * <img data-file="questions/inline/{uuid}.ext"> without a src, because files are private
 * (R2) and only reachable through short-lived signed URLs; the src is added on display.
 * LaTeX written as $...$ inside the text keeps working (rendered in the browser).
 */
class RichText
{
    public const IMAGE_DIRECTORY = 'questions/inline';

    private const MAX_LENGTH = 100_000;

    private const FILE_PATTERN = '~^questions/inline/[0-9a-f-]{36}\.(?:jpe?g|png|webp)$~';

    public static function sanitize(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('sub')
            ->allowElement('sup')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('img', ['data-file'])
            ->withMaxInputLength(self::MAX_LENGTH);

        $clean = (new HtmlSanitizer($config))->sanitize($html);

        // Keep only images that point at our own inline-image folder.
        $clean = (string) preg_replace_callback('~<img\b[^>]*>~i', function (array $m) {
            if (preg_match('~data-file="([^"]+)"~', $m[0], $file) && preg_match(self::FILE_PATTERN, html_entity_decode($file[1]))) {
                return '<img data-file="'.$file[1].'" />';
            }

            return '';
        }, $clean);

        return self::isEmpty($clean) ? null : $clean;
    }

    /** Add signed URLs to stored images, for sending to the browser. */
    public static function forDisplay(?string $html, FileService $files, int $minutes = 60): ?string
    {
        if ($html === null) {
            return null;
        }

        return (string) preg_replace_callback('~<img\b[^>]*data-file="([^"]+)"[^>]*>~i', function (array $m) use ($files, $minutes) {
            $path = html_entity_decode($m[1]);
            $url = preg_match(self::FILE_PATTERN, $path) ? $files->url($path, $minutes) : null;

            return $url === null
                ? ''
                : '<img src="'.e($url).'" data-file="'.e($path).'" alt="Gambar" />';
        }, $html);
    }

    /** Question text ready for the browser: rich HTML gets image URLs, LaTeX text is sent as typed. */
    public static function forQuestion(?string $value, TextFormat $format, FileService $files, int $minutes = 60): ?string
    {
        return $format === TextFormat::Rich ? self::forDisplay($value, $files, $minutes) : $value;
    }

    /** Sanitise question text according to its format. */
    public static function clean(?string $value, TextFormat $format): ?string
    {
        return $format === TextFormat::Rich ? self::sanitize($value) : ContentEditing::mathText($value);
    }

    /** Short preview for lists. */
    public static function excerpt(?string $value, TextFormat $format, int $width): string
    {
        return ContentEditing::mathExcerpt($format === TextFormat::Rich ? self::toText($value) : $value, $width);
    }

    /** Plain text (e.g. from Excel) to paragraphs; blank line = new paragraph. */
    public static function fromPlain(?string $text): ?string
    {
        $text = trim(str_replace("\r\n", "\n", (string) $text));
        if ($text === '') {
            return null;
        }

        return collect(preg_split("/\n\s*\n/", $text) ?: [])
            ->map(fn (string $p) => '<p>'.nl2br(e(trim($p)), false).'</p>')
            ->implode('');
    }

    /** Plain text for previews and search. */
    public static function toText(?string $html): string
    {
        $text = preg_replace('~<(?:/p|br\s*/?|/li|/blockquote)>~i', ' ', (string) $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function isEmpty(string $html): bool
    {
        return self::toText($html) === '' && ! str_contains($html, '<img');
    }
}
