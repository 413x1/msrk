<?php

namespace App\Providers;

use App\Listeners\TrackDeviceSession;
use App\Models\Course;
use App\Models\Discussion;
use App\Models\Entitlement;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\Question;
use App\Models\Subject;
use App\Models\TeacherApplication;
use App\Models\TestSet;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureDefaults();

        // Short, stable names in polymorphic columns.
        Relation::enforceMorphMap([
            'user' => User::class,
            'course' => Course::class,
            'subject' => Subject::class,
            'material' => Material::class,
            'test_set' => TestSet::class,
            'question' => Question::class,
            'product' => Product::class,
            'order' => Order::class,
            'entitlement' => Entitlement::class,
            'discussion' => Discussion::class,
            'teacher_application' => TeacherApplication::class,
        ]);

        Event::listen(Login::class, [TrackDeviceSession::class, 'handleLogin']);
        Event::listen(Logout::class, [TrackDeviceSession::class, 'handleLogout']);

        // SECURITY.md: register, reset password and uploads are limited per IP.
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('answers', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // SECURITY.md: minimal 8 karakter.
        Password::defaults(fn (): Password => Password::min(8));
    }
}
