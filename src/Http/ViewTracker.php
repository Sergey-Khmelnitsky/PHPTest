<?php

declare(strict_types=1);

namespace App\Http;

final class ViewTracker
{
    private const SESSION_KEY = 'viewed_articles';
    private const MAX_TRACKED = 100;

    /**
     * Increment once per browser session per article.
     *
     * @param callable():void $increment
     */
    public static function trackOnce(int $articleId, callable $increment): bool
    {
        self::ensureSession();

        /** @var array<int|string, int> $viewed */
        $viewed = $_SESSION[self::SESSION_KEY] ?? [];
        if (isset($viewed[$articleId])) {
            return false;
        }

        $increment();
        $viewed[$articleId] = time();

        if (count($viewed) > self::MAX_TRACKED) {
            asort($viewed);
            $viewed = array_slice($viewed, -self::MAX_TRACKED, null, true);
        }

        $_SESSION[self::SESSION_KEY] = $viewed;

        return true;
    }

    private static function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}
