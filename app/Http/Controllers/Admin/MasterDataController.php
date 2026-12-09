<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\DifficultyLevel;
use App\Models\ExamCategory;
use App\Services\AdminActivityLogger;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan: exam categories (FR-KONTEN-01), difficulty labels (FR-TEST-05),
 * bank accounts (FR-ADMIN-08).
 */
class MasterDataController extends Controller
{
    public function __construct(private AdminActivityLogger $logger) {}

    public function index(): Response
    {
        return Inertia::render('admin/Settings', [
            'categories' => ExamCategory::orderBy('sort_order')->get(),
            'difficulties' => DifficultyLevel::orderBy('sort_order')->get(),
            'banks' => BankAccount::orderBy('id')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        ExamCategory::create($this->categoryData($request));
        $this->toast('Kategori ujian ditambahkan.');

        return back();
    }

    public function updateCategory(Request $request, ExamCategory $category): RedirectResponse
    {
        $category->update($this->categoryData($request));
        $this->toast('Kategori ujian diperbarui.');

        return back();
    }

    public function destroyCategory(ExamCategory $category): RedirectResponse
    {
        return $this->safeDelete(fn () => $category->delete(), 'Kategori ujian dihapus.');
    }

    public function storeDifficulty(Request $request): RedirectResponse
    {
        DifficultyLevel::create($request->validate(['name' => ['required', 'string', 'max:50'], 'sort_order' => ['required', 'integer']]));
        $this->toast('Label kesulitan ditambahkan.');

        return back();
    }

    public function updateDifficulty(Request $request, DifficultyLevel $difficulty): RedirectResponse
    {
        $difficulty->update($request->validate(['name' => ['required', 'string', 'max:50'], 'sort_order' => ['required', 'integer']]));
        $this->toast('Label kesulitan diperbarui.');

        return back();
    }

    public function destroyDifficulty(DifficultyLevel $difficulty): RedirectResponse
    {
        return $this->safeDelete(fn () => $difficulty->delete(), 'Label kesulitan dihapus.');
    }

    public function storeBank(Request $request): RedirectResponse
    {
        $bank = BankAccount::create($this->bankData($request));
        $this->logger->log($request->user(), 'bank_account.create', null, $bank->toArray());
        $this->toast('Rekening ditambahkan.');

        return back();
    }

    public function updateBank(Request $request, BankAccount $bank): RedirectResponse
    {
        $before = $bank->toArray();
        $bank->update($this->bankData($request));
        $this->logger->log($request->user(), 'bank_account.update', null, ['before' => $before, 'after' => $bank->toArray()]);
        $this->toast('Rekening diperbarui.');

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['required', 'integer'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bankData(Request $request): array
    {
        return $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50'],
            'holder_name' => ['required', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ]);
    }

    private function safeDelete(callable $delete, string $message): RedirectResponse
    {
        try {
            $delete();
            $this->toast($message);
        } catch (QueryException) {
            $this->toast('Data masih dipakai dan tidak bisa dihapus.', 'error');
        }

        return back();
    }
}
