<?php

namespace Athphane\FilamentSupport\Support;

/** @internal Accept HTTP(S) and root-relative destinations for package links. */
final class SafeUrl
{
    public static function resolve(?string $url): ?string
    {
        if ($url === null || str_contains($url, '\\') || preg_match('/[[:cntrl:]]/', $url)) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }

        return preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }
}
