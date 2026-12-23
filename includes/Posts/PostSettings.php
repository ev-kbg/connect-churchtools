<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Posts;

use ChurchToolsPlugin\Db\Installer;

/**
 * Die Einstellungen des Bereichs „Beiträge": ob Beitraege uebernommen werden
 * und wie oft.
 *
 * Eine eigene Option wie bei den Gruppen (siehe GroupSettings fuer die
 * Gruende). Der Schalter steht bewusst vor allem anderen: Ohne ihn fragt das
 * Plugin ChurchTools nicht nach Beitraegen, auch wenn die Verbindung steht.
 * ChurchTools bestimmt ueber die Rechte des API-Users, welche Gruppen
 * abgefragt werden; die Website zeigt die uebernommenen Beitraege
 * oeffentlich. Die Einbindung kann nach Gruppe filtern.
 */
final class PostSettings
{
    public const OPTION_KEY = 'ctp_post_settings';

    /** Die Optionsgruppe fuer settings_fields() im Formular des Reiters. */
    public const OPTION_GROUP = 'churchtools-plugin-posts';

    public const INTERVALS = Installer::SYNC_INTERVALS;

    /**
     * Stuendlich wie bei den Terminen, nicht taeglich wie bei den Gruppen:
     * Ein Beitrag ist eine Neuigkeit, und ein Lauf ist ein einziger Abruf.
     */
    public const DEFAULT_INTERVAL = 'hourly';

    public const DEFAULT_MAX_POSTS = 30;

    public const MAX_POSTS_LIMIT = 100;

    public static function defaults(): array
    {
        return [
            'enabled' => false,
            'sync_interval' => self::DEFAULT_INTERVAL,
            'max_posts' => self::DEFAULT_MAX_POSTS,
        ];
    }

    public static function get(): array
    {
        $stored = get_option(self::OPTION_KEY, []);
        $settings = wp_parse_args(is_array($stored) ? $stored : [], self::defaults());

        $settings['enabled'] = !empty($settings['enabled']);

        if (!in_array($settings['sync_interval'], self::INTERVALS, true)) {
            $settings['sync_interval'] = self::DEFAULT_INTERVAL;
        }

        $maxPosts = self::parseMaxPosts($settings['max_posts'] ?? null);

        return [
            'enabled' => $settings['enabled'],
            'sync_interval' => $settings['sync_interval'],
            'max_posts' => $maxPosts ?? self::DEFAULT_MAX_POSTS,
        ];
    }

    public static function isEnabled(?array $settings = null): bool
    {
        $settings ??= self::get();

        return !empty($settings['enabled']);
    }

    /**
     * Ein fehlender Schluessel heisst „nicht abgeschickt", nicht „leeren" -
     * dieselbe Regel wie in GroupSettings::sanitize(). Der Schalter kommt mit
     * einem versteckten `0`-Zwilling, damit „abgehakt" von „nicht auf dieser
     * Seite" unterscheidbar bleibt.
     */
    public static function sanitize(?array $input): array
    {
        $input ??= [];
        $existing = self::get();

        $interval = $existing['sync_interval'];
        if (array_key_exists('sync_interval', $input) && in_array($input['sync_interval'], self::INTERVALS, true)) {
            $interval = $input['sync_interval'];
        }

        $maxPosts = $existing['max_posts'];
        if (array_key_exists('max_posts', $input)) {
            $maxPosts = self::parseMaxPosts($input['max_posts']) ?? $maxPosts;
        }

        return [
            'enabled' => array_key_exists('enabled', $input) ? !empty($input['enabled']) : $existing['enabled'],
            'sync_interval' => $interval,
            'max_posts' => $maxPosts,
        ];
    }

    /** @param mixed $value */
    private static function parseMaxPosts($value): ?int
    {
        if (is_int($value)) {
            $maxPosts = $value;
        } elseif (is_string($value) && preg_match('/^\d+$/D', $value) === 1) {
            $maxPosts = (int) $value;
        } else {
            return null;
        }

        return $maxPosts >= 1 && $maxPosts <= self::MAX_POSTS_LIMIT ? $maxPosts : null;
    }
}
