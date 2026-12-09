<?php

namespace App\Services;

use App\Enums\ContentStatus;
use App\Enums\PriceStatus;
use App\Exceptions\DomainException;
use App\Models\Course;
use App\Models\Material;
use App\Models\Product;
use App\Models\Question;
use App\Models\TestSet;
use App\Models\User;
use App\Notifications\ContentReviewed;

/**
 * Teacher content needs admin approval; admin content publishes directly (BR-11, BR-43).
 */
class ApprovalService
{
    public function __construct(private AdminActivityLogger $logger) {}

    /** Initial status for newly created content. */
    public function initialStatus(User $author): ContentStatus
    {
        return $author->isAdmin() ? ContentStatus::Terbit : ContentStatus::Draf;
    }

    public function submit(Material|Question|TestSet|Course $content): void
    {
        if (! in_array($content->status, [ContentStatus::Draf, ContentStatus::Ditolak], true)) {
            throw new DomainException('Konten ini sudah diajukan atau sudah terbit.');
        }
        $content->update(['status' => ContentStatus::Menunggu]);
    }

    public function approve(User $admin, Material|Question|TestSet|Course $content): void
    {
        $content->update(['status' => ContentStatus::Terbit, ...($content instanceof Course ? [] : ['review_note' => null])]);
        $this->logger->log($admin, 'content.approve', $content);
        $this->notifyAuthor($content, true, null);
    }

    public function reject(User $admin, Material|Question|TestSet|Course $content, string $note): void
    {
        $content->update(['status' => ContentStatus::Ditolak, ...($content instanceof Course ? [] : ['review_note' => $note])]);
        $this->logger->log($admin, 'content.reject', $content, ['note' => $note]);
        $this->notifyAuthor($content, false, $note);
    }

    /**
     * Teacher proposes a price (pending until approved); admin sets the price directly.
     */
    public function setPrice(User $actor, Product $product, int $price): void
    {
        if ($actor->isAdmin()) {
            $before = $product->price;
            $product->update(['price' => $price, 'proposed_price' => null, 'price_status' => PriceStatus::Disetujui]);
            $this->logger->log($actor, 'price.set', $product, ['price' => ['before' => $before, 'after' => $price]]);

            return;
        }

        $product->update(['proposed_price' => $price, 'price_status' => PriceStatus::Menunggu]);
    }

    public function approvePrice(User $admin, Product $product): void
    {
        if ($product->proposed_price === null) {
            throw new DomainException('Tidak ada harga yang diajukan.');
        }
        $before = $product->price;
        $product->update(['price' => $product->proposed_price, 'proposed_price' => null, 'price_status' => PriceStatus::Disetujui]);
        $this->logger->log($admin, 'price.approve', $product, ['price' => ['before' => $before, 'after' => $product->price]]);
        $product->creator->notify(new ContentReviewed('Harga produk "'.$product->title.'"', true, null));
    }

    public function rejectPrice(User $admin, Product $product, string $note): void
    {
        $product->update(['proposed_price' => null, 'price_status' => PriceStatus::Ditolak]);
        $this->logger->log($admin, 'price.reject', $product, ['note' => $note]);
        $product->creator->notify(new ContentReviewed('Harga produk "'.$product->title.'"', false, $note));
    }

    private function notifyAuthor(Material|Question|TestSet|Course $content, bool $approved, ?string $note): void
    {
        $author = match (true) {
            $content instanceof Material => $content->author,
            $content instanceof Question, $content instanceof TestSet => $content->owner,
            default => null,
        };
        if ($author === null || $author->isAdmin()) {
            return;
        }
        $label = match (true) {
            $content instanceof Material => 'Materi "'.$content->title.'"',
            $content instanceof TestSet => 'Test set "'.$content->title.'"',
            default => 'Soal #'.$content->id,
        };
        $author->notify(new ContentReviewed($label, $approved, $note));
    }
}
