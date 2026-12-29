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
use App\Services\StudyPlans\AiQuizDraftService;
use App\Services\StudyPlans\AiQuizGenerator;
use App\Services\StudyPlans\ManualQuizGenerator;
use App\Services\StudyPlans\SpacedRetrievalService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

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

    /**
     * Every limit belongs to an account, never to an IP address: a whole classroom shares one (ADR-023).
     */
    private function configureRateLimiters(): void
    {
        $oneEmailEvery30Minutes = static fn (): Limit => Limit::perMinutes(
            config()->integer('recapp.email_links.rate_limit_window_minutes'),
            config()->integer('recapp.email_links.max_requests_per_email'),
        );

        RateLimiter::for('identity.login', static fn (Request $request): Limit => self::perEmail($request, Limit::perMinute(5)));
        RateLimiter::for('identity.reset-password', static fn (Request $request): Limit => self::perEmail($request, $oneEmailEvery30Minutes()));

        // Only the forms that did send the email count: a typing mistake must not cost half an hour (ADR-016).
        RateLimiter::for('identity.register', static fn (Request $request): Limit => self::perEmail($request, $oneEmailEvery30Minutes())
            ->after(static fn (Response $response): bool => $response->isRedirect(route('identity.login'))));

        // A link sent by email belongs to one account, which only the server can read in it (ADR-007).
        RateLimiter::for('identity.email-verify', static function (Request $request): Limit {
            $token = $request->route('token') ?? $request->input('token');

            return Limit::perMinute(15)->by(is_string($token) ? hash('sha256', $token) : 'no-token');
        });

        foreach ([
            'study-plans.report' => 10,
            'study-plans.ai-quiz' => 5,
            'study-plans.review' => 20,
            'materials.upload' => 10,
            'materials.review' => 20,
        ] as $name => $perMinute) {
            RateLimiter::for($name, static fn (Request $request): Limit => Limit::perMinute($perMinute)->by('user:'.$request->user()?->id));
        }
    }

    /**
     * The limiters run before validation, so the field can hold anything, an array included. Without an address there
     * is no account to protect, and the form is refused anyway.
     */
    private static function perEmail(Request $request, Limit $limit): Limit
    {
        $email = $request->input('email');

        return is_string($email) && trim($email) !== '' ? $limit->by(strtolower(trim($email))) : Limit::none();
    }

    /**
     * Register all concrete cross-area contract bindings.
     */
    private function registerContractBindings(): void
    {
        $this->app->singleton(SystemParameterContract::class, SystemParameterService::class);
        $this->app->singleton(EnrollmentCheckerContract::class, EnrollmentService::class);
        $this->app->singleton(FileStorageContract::class, SiloFileStorageService::class);
        $this->app->singleton(SpacedRetrievalStrategyInterface::class, SpacedRetrievalService::class);

        $this->app->bind(AiQuizGenerator::class, static function (Application $app): AiQuizGenerator {
            $baseUrl = config('services.ai_quiz.base_url', 'https://api.openai.com/v1');
            $apiKey = config('services.ai_quiz.api_key');
            $model = config('services.ai_quiz.model', 'gpt-6-luna');
            $timeout = config('services.ai_quiz.timeout_seconds', 60);

            return new AiQuizGenerator(
                baseUrl: is_string($baseUrl) ? $baseUrl : 'https://api.openai.com/v1',
                apiKey: is_string($apiKey) ? $apiKey : null,
                model: is_string($model) ? $model : 'gpt-6-luna',
                timeoutSeconds: is_numeric($timeout) ? max(1, (int) $timeout) : 60,
                validator: $app->make(ManualQuizGenerator::class),
            );
        });

        $this->app->bind(AiQuizDraftService::class, static function (Application $app): AiQuizDraftService {
            return new AiQuizDraftService(
                generator: $app->make(AiQuizGenerator::class),
                fileStorage: $app->make(FileStorageContract::class),
                enabled: (bool) config('services.ai_quiz.enabled', false),
            );
        });

        $this->app->bind(QuizGeneratorInterface::class, static function (Application $app): QuizGeneratorInterface {
            $driver = config('services.ai_quiz.driver', 'manual');

            if (is_string($driver) && strtolower(trim($driver)) === 'ai') {
                return $app->make(AiQuizGenerator::class);
            }

            return $app->make(ManualQuizGenerator::class);
        });
    }
}
