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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use LogicException;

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
    }

    /**
     * Register concrete contract bindings (with fail-fast guards for pending Fase 1 tracks).
     */
    private function registerContractBindings(): void
    {
        $this->app->singleton(SystemParameterContract::class, SystemParameterService::class);
        $this->app->singleton(EnrollmentCheckerContract::class, EnrollmentService::class);
        $this->app->singleton(FileStorageContract::class, SiloFileStorageService::class);

        $unimplemented = [
            QuizGeneratorInterface::class => 'App\Services\StudyPlans\ManualQuizGenerator (Fase 1 - Track C)',
            SpacedRetrievalStrategyInterface::class => 'App\Services\StudyPlans\SpacedRetrievalService (Fase 1 - Track C)',
        ];

        foreach ($unimplemented as $contract => $plannedImplementation) {
            $this->app->bind($contract, static function () use ($contract, $plannedImplementation): never {
                throw new LogicException(
                    sprintf(
                        'Il contratto [%s] non ha ancora un\'implementazione concreta bindata (prevista: %s).',
                        $contract,
                        $plannedImplementation,
                    )
                );
            });
        }
    }
}
