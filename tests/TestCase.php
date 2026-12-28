<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * One test browser plays several people. Signing in for real starts a new session, actingAs() does not:
     * without this the next person would be signed out for not having the password of the previous one.
     */
    public function be(Authenticatable $user, $guard = null): static
    {
        $this->app['session']->forget('password_hash_web');

        return parent::be($user, $guard);
    }
}
