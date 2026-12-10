<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\CompleteProfileController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Student;
use App\Http\Controllers\Teacher;
use Illuminate\Support\Facades\Route;

/*
| Publik
*/
Route::get('/', [Student\CatalogController::class, 'index'])->name('home');
Route::get('katalog/{product}', [Student\CatalogController::class, 'show'])->name('catalog.show');
Route::inertia('kebijakan-privasi', 'legal/Privacy')->name('legal.privacy');
Route::inertia('syarat-ketentuan', 'legal/Terms')->name('legal.terms');

Route::middleware('guest')->group(function () {
    Route::get('auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
});

Route::middleware('auth')->group(function () {
    Route::get('lengkapi-profil', [CompleteProfileController::class, 'edit'])->name('profile.complete');
    Route::put('lengkapi-profil', [CompleteProfileController::class, 'update'])->name('profile.complete.update');
});

/*
| Peserta (semua pengguna yang login)
*/
Route::middleware(['auth', 'profile.complete'])->group(function () {
    Route::get('dashboard', Student\DashboardController::class)->name('dashboard');

    Route::get('kursus', [Student\CourseController::class, 'index'])->name('courses.index');
    Route::get('kursus/{course}', [Student\CourseController::class, 'show'])->name('courses.show');
    Route::get('materi/{material}', [Student\CourseController::class, 'material'])->name('materials.show');
    Route::post('materi/{material}/selesai', [Student\CourseController::class, 'complete'])->name('materials.complete');
    Route::get('materi/{material}/file/{file}', [Student\CourseController::class, 'download'])->name('materials.download');

    Route::middleware('throttle:uploads')->group(function () {
        Route::post('diskusi', [Student\DiscussionController::class, 'store'])->name('discussions.store');
        Route::post('diskusi/{discussion}/balas', [Student\DiscussionController::class, 'reply'])->name('discussions.reply');
    });
    Route::post('diskusi/{discussion}/terbaik', [Student\DiscussionController::class, 'best'])->name('discussions.best');
    Route::post('diskusi/{discussion}/sembunyikan', [Student\DiscussionController::class, 'toggleHidden'])->name('discussions.hide');

    Route::get('test', [Student\TestSetController::class, 'index'])->name('tests.index');
    Route::get('test/{testSet}', [Student\TestSetController::class, 'show'])->name('tests.show');
    Route::post('test/{testSet}/mulai', [Student\TestSetController::class, 'start'])->name('tests.start');

    Route::get('pengerjaan/{attempt}', [Student\AttemptController::class, 'show'])->name('attempts.show');
    Route::post('pengerjaan/{attempt}/jawab', [Student\AttemptController::class, 'answer'])->middleware('throttle:answers')->name('attempts.answer');
    Route::post('pengerjaan/{attempt}/subtes/{subtest}', [Student\AttemptController::class, 'enterSubtest'])->name('attempts.subtest');
    Route::post('pengerjaan/{attempt}/pindah-tab', [Student\AttemptController::class, 'tabSwitch'])->name('attempts.tab');
    Route::post('pengerjaan/{attempt}/selesai', [Student\AttemptController::class, 'submit'])->name('attempts.submit');
    Route::get('pengerjaan/{attempt}/hasil', [Student\AttemptController::class, 'result'])->name('attempts.result');
    Route::get('riwayat-nilai', [Student\AttemptController::class, 'history'])->name('attempts.history');

    Route::get('pesanan', [Student\OrderController::class, 'index'])->name('orders.index');
    Route::post('pesanan', [Student\OrderController::class, 'store'])->middleware('verified')->name('orders.store'); // BR-06
    Route::get('pesanan/{order}', [Student\OrderController::class, 'show'])->name('orders.show');
    Route::post('pesanan/{order}/bukti', [Student\OrderController::class, 'uploadProof'])->middleware('throttle:uploads')->name('orders.proof');
    Route::get('pesanan/{order}/invoice', [Student\OrderController::class, 'invoice'])->name('orders.invoice');

    Route::get('notifikasi', [Student\NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifikasi/baca', [Student\NotificationController::class, 'markAllRead'])->name('notifications.read');

    Route::get('ajukan-guru', [Student\TeacherApplicationController::class, 'create'])->name('teacher-application.create');
    Route::post('ajukan-guru', [Student\TeacherApplicationController::class, 'store'])->name('teacher-application.store');
});

/*
| Guru (dan admin)
*/
Route::middleware(['auth', 'profile.complete', 'guru'])->prefix('guru')->name('teacher.')->group(function () {
    Route::get('kursus', [Teacher\CourseController::class, 'index'])->name('courses.index');
    Route::get('kursus/{course}', [Teacher\CourseController::class, 'show'])->name('courses.show');
    Route::post('kursus/{course}/subject', [Teacher\CourseController::class, 'storeSubject'])->name('subjects.store');
    Route::put('subject/{subject}', [Teacher\CourseController::class, 'updateSubject'])->name('subjects.update');
    Route::delete('subject/{subject}', [Teacher\CourseController::class, 'destroySubject'])->name('subjects.destroy');

    Route::get('subject/{subject}/materi/baru', [Teacher\MaterialController::class, 'create'])->name('materials.create');
    Route::post('subject/{subject}/materi', [Teacher\MaterialController::class, 'store'])->name('materials.store');
    Route::get('materi/{material}/edit', [Teacher\MaterialController::class, 'edit'])->name('materials.edit');
    Route::put('materi/{material}', [Teacher\MaterialController::class, 'update'])->name('materials.update');
    Route::delete('materi/{material}', [Teacher\MaterialController::class, 'destroy'])->name('materials.destroy');
    Route::post('materi/{material}/ajukan', [Teacher\MaterialController::class, 'submit'])->name('materials.submit');
    Route::post('materi/{material}/file', [Teacher\MaterialController::class, 'uploadFile'])->middleware('throttle:uploads')->name('materials.files.store');
    Route::delete('materi/{material}/file/{file}', [Teacher\MaterialController::class, 'destroyFile'])->name('materials.files.destroy');

    Route::get('soal', [Teacher\QuestionController::class, 'index'])->name('questions.index');
    Route::get('soal/baru', [Teacher\QuestionController::class, 'create'])->name('questions.create');
    Route::post('soal', [Teacher\QuestionController::class, 'store'])->name('questions.store');
    Route::get('soal/template', [Teacher\QuestionController::class, 'template'])->name('questions.template');
    Route::post('soal/import', [Teacher\QuestionController::class, 'import'])->middleware('throttle:uploads')->name('questions.import');
    Route::post('soal/gambar', [Teacher\QuestionController::class, 'uploadImage'])->middleware('throttle:uploads')->name('questions.image');
    Route::post('soal/ajukan-semua', [Teacher\QuestionController::class, 'submitAll'])->name('questions.submit-all');
    Route::post('soal/kelompok', [Teacher\QuestionController::class, 'storeGroup'])->name('questions.groups.store');
    Route::get('soal/{question}/edit', [Teacher\QuestionController::class, 'edit'])->name('questions.edit');
    Route::post('soal/{question}', [Teacher\QuestionController::class, 'update'])->name('questions.update'); // POST: multipart upload
    Route::delete('soal/{question}', [Teacher\QuestionController::class, 'destroy'])->name('questions.destroy');
    Route::post('soal/{question}/ajukan', [Teacher\QuestionController::class, 'submit'])->name('questions.submit');

    Route::get('test-set', [Teacher\TestSetController::class, 'index'])->name('test-sets.index');
    Route::get('test-set/baru', [Teacher\TestSetController::class, 'create'])->name('test-sets.create');
    Route::post('test-set', [Teacher\TestSetController::class, 'store'])->name('test-sets.store');
    Route::get('test-set/{testSet}/edit', [Teacher\TestSetController::class, 'edit'])->name('test-sets.edit');
    Route::put('test-set/{testSet}', [Teacher\TestSetController::class, 'update'])->name('test-sets.update');
    Route::delete('test-set/{testSet}', [Teacher\TestSetController::class, 'destroy'])->name('test-sets.destroy');
    Route::post('test-set/{testSet}/ajukan', [Teacher\TestSetController::class, 'submit'])->name('test-sets.submit');

    Route::get('produk', [Teacher\ProductController::class, 'index'])->name('products.index');
    Route::post('produk', [Teacher\ProductController::class, 'store'])->name('products.store');
    Route::put('produk/{product}', [Teacher\ProductController::class, 'update'])->name('products.update');

    Route::get('diskusi', [Teacher\DiscussionController::class, 'index'])->name('discussions.index');
    Route::get('nilai', [Teacher\ScoreController::class, 'index'])->name('scores.index');
});

/*
| Admin
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    Route::get('pengguna', [Admin\UserController::class, 'index'])->name('users.index');
    Route::get('pengguna/{user}', [Admin\UserController::class, 'show'])->name('users.show');
    Route::post('pengguna/{user}/guru', [Admin\UserController::class, 'toggleTeacher'])->name('users.teacher');
    Route::post('pengguna/{user}/akses', [Admin\UserController::class, 'grantAccess'])->name('users.grant');
    Route::post('akses/{entitlement}/perpanjang', [Admin\UserController::class, 'extend'])->name('entitlements.extend');
    Route::post('akses/{entitlement}/buka', [Admin\UserController::class, 'reopen'])->name('entitlements.reopen');
    Route::post('akses/{entitlement}/tutup', [Admin\UserController::class, 'close'])->name('entitlements.close');

    Route::get('pengajuan-guru', [Admin\TeacherApplicationController::class, 'index'])->name('applications.index');
    Route::post('pengajuan-guru/{application}/setujui', [Admin\TeacherApplicationController::class, 'approve'])->name('applications.approve');
    Route::post('pengajuan-guru/{application}/tolak', [Admin\TeacherApplicationController::class, 'reject'])->name('applications.reject');

    Route::get('kursus', [Admin\CourseController::class, 'index'])->name('courses.index');
    Route::post('kursus', [Admin\CourseController::class, 'store'])->name('courses.store');
    Route::put('kursus/{course}', [Admin\CourseController::class, 'update'])->name('courses.update');

    Route::get('persetujuan', [Admin\ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('persetujuan/{type}/{id}/setujui', [Admin\ApprovalController::class, 'approve'])->whereIn('type', ['material', 'question', 'test_set', 'price'])->name('approvals.approve');
    Route::post('persetujuan/{type}/{id}/tolak', [Admin\ApprovalController::class, 'reject'])->whereIn('type', ['material', 'question', 'test_set', 'price'])->name('approvals.reject');

    Route::get('pesanan', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::post('pesanan/{order}/verifikasi', [Admin\OrderController::class, 'verify'])->name('orders.verify');
    Route::post('pesanan/{order}/tolak', [Admin\OrderController::class, 'reject'])->name('orders.reject');

    Route::get('laporan/penjualan', [Admin\ReportController::class, 'sales'])->name('reports.sales');
    Route::get('laporan/penjualan/excel', [Admin\ReportController::class, 'salesExport'])->name('reports.sales.export');
    Route::get('laporan/akses', [Admin\ReportController::class, 'access'])->name('reports.access');
    Route::get('laporan/peserta', [Admin\ReportController::class, 'participants'])->name('reports.participants');
    Route::get('laporan/hasil-test', [Admin\ReportController::class, 'tests'])->name('reports.tests');
    Route::get('log-aktivitas', [Admin\ReportController::class, 'activity'])->name('reports.activity');

    Route::get('pengaturan', [Admin\MasterDataController::class, 'index'])->name('settings.index');
    Route::post('pengaturan/kategori', [Admin\MasterDataController::class, 'storeCategory'])->name('categories.store');
    Route::put('pengaturan/kategori/{category}', [Admin\MasterDataController::class, 'updateCategory'])->name('categories.update');
    Route::delete('pengaturan/kategori/{category}', [Admin\MasterDataController::class, 'destroyCategory'])->name('categories.destroy');
    Route::post('pengaturan/kesulitan', [Admin\MasterDataController::class, 'storeDifficulty'])->name('difficulties.store');
    Route::put('pengaturan/kesulitan/{difficulty}', [Admin\MasterDataController::class, 'updateDifficulty'])->name('difficulties.update');
    Route::delete('pengaturan/kesulitan/{difficulty}', [Admin\MasterDataController::class, 'destroyDifficulty'])->name('difficulties.destroy');
    Route::post('pengaturan/rekening', [Admin\MasterDataController::class, 'storeBank'])->name('banks.store');
    Route::put('pengaturan/rekening/{bank}', [Admin\MasterDataController::class, 'updateBank'])->name('banks.update');
});

require __DIR__.'/settings.php';
