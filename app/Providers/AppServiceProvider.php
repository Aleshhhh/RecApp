<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\EnrollmentCheckerContract;
use App\Contracts\FileStorageContract;
use App\Contracts\QuizGeneratorInterface;
use App\Contracts\SpacedRetrievalStrategyInterface;
use App\Contracts\SystemParameterContract;
use Illuminate\Database\Eloquent\Model;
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
    }

    /**
     * Base fail-fast contract bindings replaced by concrete implementations in Fase 1.
     */
    private function registerContractBindings(): void
    {
        $unimplemented = [
            SystemParameterContract::class => 'App\Services\Admin\SystemParameterService (Fase 1 - Track A)',
            EnrollmentCheckerContract::class => 'App\Services\Materials\EnrollmentService (Fase 1 - Track B)',
            FileStorageContract::class => 'App\Services\Materials\SiloFileStorageService (Fase 1 - Track B)',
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
