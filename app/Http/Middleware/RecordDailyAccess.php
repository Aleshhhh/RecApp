<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Events\UserLoggedIn;
use App\Listeners\Gamification\ProcessUserLoggedInGamification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A student who stays signed in (session or "Ricordami") never logs in again: the first page
 * visit of a Europe/Rome day counts as that day's access (GDD §3).
 */
final class RecordDailyAccess
{
    public function __construct(private readonly ProcessUserLoggedInGamification $gamification) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        $countsNow = $user instanceof User
            && $request->isMethod('GET')
            && ! $request->ajax()
            && in_array('text/html', $request->getAcceptableContentTypes(), true)
            && $user->isStudent()
            && $user->is_active
            && $user->last_login_date?->toDateString() !== CarbonImmutable::now('Europe/Rome')->toDateString();

        if ($countsNow) {
            // Called directly, not dispatched: the other UserLoggedIn listeners record a real login.
            $this->gamification->handle(new UserLoggedIn($user->id, now()->toDateTimeImmutable(), $request->ip()));
            $user->refresh();
        }

        $response = $next($request);

        // A badge flashed now is already on this page: don't show it again on the next one.
        if ($countsNow && $response->isSuccessful()) {
            $request->session()->forget('badge_unlocked');
        }

        return $response;
    }
}
