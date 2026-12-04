<?php

/**
 * @file classes/CampusFooter.php
 *
 * Copyright (c) 2026 Board of Trustees of the University of Illinois
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class CampusFooter
 *
 * @brief Server-side copy of the university footer links published at
 *  https://api.brand.illinois.edu/footer (the same feed the Toolkit's
 *  ilw-footer component fetches in the browser). Used for the hand-coded
 *  footer and the <noscript> fallback so the required university section
 *  is present without JavaScript.
 */

namespace APP\plugins\generic\iopnBranding\classes;

use APP\core\Application;
use Illuminate\Support\Facades\Cache;
use Throwable;

class CampusFooter
{
    public const API_URL = 'https://api.brand.illinois.edu/footer';

    private const CACHE_KEY = 'iopnBranding-campusFooter';
    private const CACHE_SECONDS = 86400;
    private const FAILURE_CACHE_SECONDS = 3600;

    /** Used when the API is unreachable; values as served by the API on 2026-12-04. */
    public const FALLBACK_LEGAL = [
        'privacy' => ['label' => 'Privacy Policy', 'href' => 'https://www.vpaa.uillinois.edu/resources/web_privacy'],
        'copyright' => ['label' => 'Copyright', 'href' => 'https://illinois.edu/copyright/'],
        'accessibility' => ['label' => 'Accessibility', 'href' => 'https://illinois.edu/about/accessibility/'],
    ];

    /**
     * @return array{sections: array, legal: array}
     */
    public static function get(): array
    {
        try {
            $cached = Cache::get(self::CACHE_KEY);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (Throwable $e) {
            error_log('iopnBranding: campus footer cache unavailable: ' . $e->getMessage());
        }

        $data = static::normalize(static::fetch());

        try {
            Cache::put(self::CACHE_KEY, $data, count($data['sections']) ? self::CACHE_SECONDS : self::FAILURE_CACHE_SECONDS);
        } catch (Throwable $e) {
            error_log('iopnBranding: unable to cache campus footer: ' . $e->getMessage());
        }

        return $data;
    }

    /**
     * Reduce the API response to the expected shape, discarding anything malformed.
     *
     * @return array{sections: array<int, array{label: string, links: array}>, legal: array<string, array{label: string, href: string}>}
     */
    public static function normalize(mixed $json): array
    {
        $illinois = is_array($json) && is_array($json['illinois'] ?? null) ? $json['illinois'] : [];

        $sections = [];
        foreach ((array) ($illinois['sections'] ?? []) as $section) {
            if (!is_array($section) || !is_string($section['label'] ?? null) || trim($section['label']) === '') {
                continue;
            }
            $links = [];
            foreach ((array) ($section['links'] ?? []) as $link) {
                if ($normalized = static::normalizeLink($link)) {
                    $links[] = $normalized;
                }
            }
            if ($links) {
                $sections[] = ['label' => trim($section['label']), 'links' => $links];
            }
        }

        $legal = [];
        foreach (self::FALLBACK_LEGAL as $key => $fallback) {
            $legal[$key] = static::normalizeLink($illinois[$key] ?? null) ?? $fallback;
        }

        return ['sections' => $sections, 'legal' => $legal];
    }

    /**
     * Append the brand's UTM parameters, as the Toolkit components do.
     */
    public static function withUtm(string $href, string $source, string $campaign): string
    {
        $query = http_build_query(['utm_source' => $source, 'utm_medium' => 'web', 'utm_campaign' => $campaign]);
        $fragment = '';
        if (($hashPos = strpos($href, '#')) !== false) {
            $fragment = substr($href, $hashPos);
            $href = substr($href, 0, $hashPos);
        }
        return $href . (str_contains($href, '?') ? '&' : '?') . $query . $fragment;
    }

    private static function normalizeLink(mixed $link): ?array
    {
        if (!is_array($link) || !is_string($link['label'] ?? null) || !is_string($link['href'] ?? null)) {
            return null;
        }
        $label = trim($link['label']);
        $href = trim($link['href']);
        if ($label === '' || !preg_match('#^https?://#i', $href)) {
            return null;
        }
        return ['label' => $label, 'href' => $href];
    }

    private static function fetch(): mixed
    {
        try {
            $response = Application::get()->getHttpClient()->request('GET', self::API_URL, [
                'connect_timeout' => 2,
                'timeout' => 3,
                'headers' => ['Accept' => 'application/json'],
            ]);
            return json_decode((string) $response->getBody(), true);
        } catch (Throwable $e) {
            error_log('iopnBranding: unable to fetch ' . self::API_URL . ': ' . $e->getMessage());
            return null;
        }
    }
}
