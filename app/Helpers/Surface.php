<?php

namespace App\Helpers;

use Illuminate\Http\Request;

/**
 * Which side of the site a request is for, when the front office and the back office use different hosts.
 *
 * WEB_HOST and ADMIN_HOST in .env are the host (and port, when it is not the default one) the browser calls,
 * e.g. "www.egati.co.th", "egati.localhost:8000" or "192.168.1.10:8001". The split is on only when both are set
 * and different; otherwise every request can reach everything, as before.
 */
class Surface
{
    public const WEB = 'web';

    public const ADMIN = 'admin';

    /**
     * True when both hosts are set and different.
     */
    public static function isSplit(): bool
    {
        $web = self::configured('web_host', false);
        $admin = self::configured('admin_host', false);

        return $web !== '' && $admin !== '' && $web !== $admin;
    }

    /**
     * 'web' or 'admin' for the host of this request, null when the split is off or the host is neither.
     */
    public static function current(Request $request): ?string
    {
        if (! self::isSplit()) {
            return null;
        }

        $host = strtolower($request->getHttpHost());
        $secure = $request->isSecure();

        return match ($host) {
            self::configured('admin_host', $secure) => self::ADMIN,
            self::configured('web_host', $secure) => self::WEB,
            default => null,
        };
    }

    /**
     * True only when the split is on and this request is for the back office host.
     */
    public static function isAdmin(Request $request): bool
    {
        return self::current($request) === self::ADMIN;
    }

    /**
     * The configured host without a scheme, a trailing slash or the port the scheme already implies (:80 on http, :443 on https).
     */
    private static function configured(string $key, bool $secure): string
    {
        $value = strtolower(trim((string) config("surface.{$key}")));
        $value = rtrim((string) preg_replace('#^https?://#', '', $value), '/');

        return preg_replace('/:'.($secure ? '443' : '80').'$/', '', $value) ?? $value;
    }
}
