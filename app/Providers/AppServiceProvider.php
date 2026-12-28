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

    private function configureRateLimiters(): void
    {
        RateLimiter::for('identity.login', static function (Request $request): Limit {
            $email = self::submittedEmail($request);
            $key = $email.'|'.(string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('identity.register', static function (Request $request): array {
            $rawWindow = config('recapp.email_links.rate_limit_window_minutes', 30);
            $rawMaxPerIp = config('recapp.email_links.max_requests_per_ip', 10);
            $rawMaxPerEmail = config('recapp.email_links.max_requests_per_email', 1);
            $windowMinutes = is_numeric($rawWindow) ? max(1, (int) $rawWindow) : 30;
            $maxPerIp = is_numeric($rawMaxPerIp) ? max(1, (int) $rawMaxPerIp) : 10;
            $maxPerEmail = is_numeric($rawMaxPerEmail) ? max(1, (int) $rawMaxPerEmail) : 1;
            $email = self::submittedEmail($request);

            $limits = [
                Limit::perMinutes($windowMinutes, $maxPerIp)->by('register:ip:'.(string) $request->ip()),
            ];

            if ($email !== '') {
                // Only the forms that did send the email count: a typing mistake must not cost half an hour (ADR-016).
                $limits[] = Limit::perMinutes($windowMinutes, $maxPerEmail)->by('register:email:'.$email)
                    ->after(static fn (Response $response): bool => $response->isRedirect(route('identity.login')));
            }

            return $limits;
        });

        RateLimiter::for('identity.reset-password', static function (Request $request): array {
            $rawWindow = config('recapp.email_links.rate_limit_window_minutes', 30);
            $rawMaxPerIp = config('recapp.email_links.max_requests_per_ip', 10);
            $rawMaxPerEmail = config('recapp.email_links.max_requests_per_email', 1);
            $windowMinutes = is_numeric($rawWindow) ? max(1, (int) $rawWindow) : 30;
            $maxPerIp = is_numeric($rawMaxPerIp) ? max(1, (int) $rawMaxPerIp) : 10;
            $maxPerEmail = is_numeric($rawMaxPerEmail) ? max(1, (int) $rawMaxPerEmail) : 1;
            $email = self::submittedEmail($request);

            $limits = [
                Limit::perMinutes($windowMinutes, $maxPerIp)->by('reset-password:ip:'.(string) $request->ip()),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinutes($windowMinutes, $maxPerEmail)->by('reset-password:email:'.$email);
            }

            return $limits;
        });

        RateLimiter::for('identity.email-verify', static function (Request $request): Limit {
            return Limit::perMinute(15)->by('email-verify:ip:'.(string) $request->ip());
        });

        RateLimiter::for('study-plans.report', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('study-plans.ai-quiz', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('study-plans.review', static function (Request $request): Limit {
            $key = $request->user() !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.(string) $request->ip();

            return Limit::perMinute(20)->by($key);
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
     * The limiters run before validation, so the field can hold anything, an array included.
     */
    private static function submittedEmail(Request $request): string
    {
        $email = $request->input('email');

        return is_string($email) ? strtolower(trim($email)) : '';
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
            $model = config('services.ai_quiz.model', 'gpt-4o-mini');
            $timeout = config('services.ai_quiz.timeout_seconds', 30);

            return new AiQuizGenerator(
                baseUrl: is_string($baseUrl) ? $baseUrl : 'https://api.openai.com/v1',
                apiKey: is_string($apiKey) ? $apiKey : null,
                model: is_string($model) ? $model : 'gpt-4o-mini',
                timeoutSeconds: is_numeric($timeout) ? max(1, (int) $timeout) : 30,
                validator: $app->make(ManualQuizGenerator::class),
            );
        });

        $this->app->bind(AiQuizDraftService::class, static function (Application $app): AiQuizDraftService {
            return new AiQuizDraftService(
                generator: $app->make(AiQuizGenerator::class),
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
