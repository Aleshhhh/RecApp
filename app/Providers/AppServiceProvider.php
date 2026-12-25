<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\FileStorageContract;
use App\Contracts\QuizGeneratorInterface;
use App\Contracts\SpacedRetrievalStrategyInterface;
use App\Contracts\SystemParameterContract;
use App\Services\Admin\SystemParameterService;
use App\Services\Materials\EnrollmentService;
use App\Services\Materials\SiloFileStorageService;
use App\Services\StudyPlans\ManualQuizGenerator;
use App\Services\StudyPlans\SpacedRetrievalService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->registerContractBindings();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $shouldBeStrict = ! $this->app->isProduction();

        Model::preventLazyLoading($shouldBeStrict);
        Model::preventSilentlyDiscardingAttributes($shouldBeStrict);
        Model::preventAccessingMissingAttributes($shouldBeStrict);

        Blade::directive('script', static fn (): string => "<?php \$__env->startPush('scripts'); ?><script>");
        Blade::directive('endscript', static fn (): string => '</script><?php $__env->stopPush(); ?>');
        Blade::directive('css', static fn (): string => "<?php \$__env->startPush('styles'); ?><style>");
        Blade::directive('endcss', static fn (): string => '</style><?php $__env->stopPush(); ?>');

        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('identity.login', static function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email', '')));
            $key = $email.'|'.(string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('identity.register', static function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) $request->ip());
        });

        RateLimiter::for('study-plans.report', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('materials.upload', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('materials.review', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(20)->by($key);
        });
    }

    /**
     * Register all concrete cross-area contract bindings.
     */
    private function registerContractBindings(): void
    {
        $this->app->singleton(SystemParameterContract::class, SystemParameterService::class);
        $this->app->singleton(EnrollmentCheckerContract::class, EnrollmentService::class);
        $this->app->singleton(FileStorageContract::class, SiloFileStorageService::class);
        $this->app->singleton(QuizGeneratorInterface::class, ManualQuizGenerator::class);
        $this->app->singleton(SpacedRetrievalStrategyInterface::class, SpacedRetrievalService::class);
    }
}
