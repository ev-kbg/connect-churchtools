<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Embed;

/**
 * Die iFrame-Seiten (Frontend\EmbedPage) und was fuer alle gilt: Schrift und
 * die Websites, die sie einbetten duerfen.
 *
 * Eigene Option wie bei Gruppen und Beitraegen, damit der Sanitizer von
 * `ctp_settings` keinen weiteren Schluessel kennen muss.
 */
final class EmbedSettings
{
    public const OPTION_KEY = 'ctp_embed_settings';
    public const OPTION_GROUP = 'churchtools-plugin-iframe';

    public const MAX_PAGES = 50;
    public const MAX_ORIGINS = 30;
    private const MAX_SLUG_LENGTH = 60;
    private const MAX_FONT_LENGTH = 200;

    public const DEFAULT_FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';

    /**
     * @return array{pages: list<array{slug: string, title: string, content: string}>, allowed_origins: list<string>, font_family: string}
     */
    public static function defaults(): array
    {
        return [
            'pages' => [],
            'allowed_origins' => [],
            'font_family' => '',
        ];
    }

    /**
     * @return array{pages: list<array{slug: string, title: string, content: string}>, allowed_origins: list<string>, font_family: string}
     */
    public static function get(): array
    {
        $stored = get_option(self::OPTION_KEY, []);

        return self::normalize(is_array($stored) ? $stored : []);
    }

    /**
     * Formular und gespeicherter Wert haben dieselbe Form - beim ersten
     * Speichern laeuft der Sanitizer zweimal, der zweite Lauf aendert nichts.
     *
     * @param mixed $input
     *
     * @return array{pages: list<array{slug: string, title: string, content: string}>, allowed_origins: list<string>, font_family: string}
     */
    public static function sanitize($input): array
    {
        return self::normalize(is_array($input) ? $input : []);
    }

    /**
     * @param array{pages?: list<array{slug: string, title: string, content: string}>}|null $settings
     *
     * @return array{slug: string, title: string, content: string}|null
     */
    public static function find(string $slug, ?array $settings = null): ?array
    {
        $settings ??= self::get();

        foreach ($settings['pages'] ?? [] as $page) {
            if ($page['slug'] === $slug) {
                return $page;
            }
        }

        return null;
    }

    /**
     * Der Wert des Headers `Content-Security-Policy`. Ohne Eintrag darf jede
     * Website einbetten - das ist der Zweck dieser Seiten.
     *
     * @param list<string> $origins
     */
    public static function frameAncestors(array $origins): string
    {
        return $origins === []
            ? 'frame-ancestors *'
            : "frame-ancestors 'self' " . implode(' ', $origins);
    }

    /**
     * @param array<mixed> $input
     *
     * @return array{pages: list<array{slug: string, title: string, content: string}>, allowed_origins: list<string>, font_family: string}
     */
    private static function normalize(array $input): array
    {
        $pages = [];

        foreach (is_array($input['pages'] ?? null) ? $input['pages'] : [] as $row) {
            if (!is_array($row) || !empty($row['delete'])) {
                continue;
            }

            $title = sanitize_text_field(self::text($row, 'title'));
            $content = trim(wp_kses_post(self::text($row, 'content')));
            $slug = self::slug(self::text($row, 'slug') !== '' ? self::text($row, 'slug') : $title);

            if ($content === '' || $slug === '') {
                continue;
            }

            $slug = self::uniqueSlug($slug, $pages);
            $pages[$slug] = [
                'slug' => $slug,
                'title' => $title !== '' ? $title : $slug,
                'content' => $content,
            ];

            if (count($pages) >= self::MAX_PAGES) {
                break;
            }
        }

        return [
            'pages' => array_values($pages),
            'allowed_origins' => self::origins($input['allowed_origins'] ?? []),
            'font_family' => self::fontFamily(self::text($input, 'font_family')),
        ];
    }

    /** @param array<mixed> $row */
    private static function text(array $row, string $key): string
    {
        return is_scalar($row[$key] ?? null) ? (string) $row[$key] : '';
    }

    private static function slug(string $raw): string
    {
        $slug = (string) preg_replace('/[^a-z0-9-]+/', '-', strtolower(sanitize_title($raw)));
        $slug = trim((string) preg_replace('/-+/', '-', $slug), '-');

        return trim(substr($slug, 0, self::MAX_SLUG_LENGTH), '-');
    }

    /** @param array<string, mixed> $taken */
    private static function uniqueSlug(string $slug, array $taken): string
    {
        $candidate = $slug;

        for ($n = 2; array_key_exists($candidate, $taken); $n++) {
            $suffix = '-' . $n;
            $candidate = rtrim(substr($slug, 0, self::MAX_SLUG_LENGTH - strlen($suffix)), '-') . $suffix;
        }

        return $candidate;
    }

    /**
     * Nur Schema, Host und Port - mehr kann `frame-ancestors` nicht pruefen.
     * `https://*.example.org` ist erlaubt, wie in CSP vorgesehen.
     *
     * @param mixed $raw Textfeld (eine Adresse pro Zeile) oder gespeicherte Liste
     *
     * @return list<string>
     */
    private static function origins($raw): array
    {
        $entries = is_array($raw) ? $raw : preg_split('/[\s,]+/', is_scalar($raw) ? (string) $raw : '');
        $origins = [];

        foreach (is_array($entries) ? $entries : [] as $entry) {
            if (!is_scalar($entry)) {
                continue;
            }

            $entry = trim((string) $entry);
            if ($entry === '') {
                continue;
            }

            if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $entry)) {
                $entry = 'https://' . $entry;
            }

            $parts = wp_parse_url($entry);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = strtolower((string) ($parts['host'] ?? ''));

            if (
                !in_array($scheme, ['http', 'https'], true)
                || !preg_match('/^(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)*$/', $host)
                || ($host !== 'localhost' && !str_contains($host, '.'))
            ) {
                continue;
            }

            $origin = $scheme . '://' . $host . (isset($parts['port']) ? ':' . (int) $parts['port'] : '');
            $origins[$origin] = $origin;

            if (count($origins) >= self::MAX_ORIGINS) {
                break;
            }
        }

        return array_values($origins);
    }

    /** Landet im style-Attribut des iFrames - nur Zeichen, die in einer Schriftliste vorkommen. */
    private static function fontFamily(string $raw): string
    {
        $font = trim((string) preg_replace('/[^A-Za-z0-9 ,\'"._-]/', '', $raw));

        return substr($font, 0, self::MAX_FONT_LENGTH);
    }
}
