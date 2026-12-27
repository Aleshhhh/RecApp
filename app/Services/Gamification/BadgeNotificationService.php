<?php

declare(strict_types=1);

namespace App\Services\Gamification;

use App\Models\UserBadge;
use Illuminate\Support\Facades\Auth;

final class BadgeNotificationService
{
    public function notifyIfCurrentSession(int $userId, GamificationResult $result): void
    {
        if ($result->unlockedBadges === []) {
            return;
        }

        if (! Auth::check() || Auth::id() !== $userId) {
            return;
        }

        if (! app()->bound('session.store') || ! session()->isStarted()) {
            return;
        }

        session()->flash('badge_unlocked', [...session()->get('badge_unlocked', []), ...$result->unlockedBadges]);

        $badgeIds = array_column($result->unlockedBadges, 'badge_id');

        UserBadge::query()
            ->where('user_id', $userId)
            ->whereIn('badge_id', $badgeIds)
            ->whereNull('notified_at')
            ->update(['notified_at' => now()]);
    }
}
