<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Posts;

final class PostGroupSettings
{
    public const OPTION_KEY = 'ctp_post_group_settings';
    public const OPTION_GROUP = 'churchtools-plugin-post-groups';

    /** @return array<int, array{alias: string, color: string}> */
    public static function get(): array
    {
        $stored = get_option(self::OPTION_KEY, []);

        return is_array($stored) ? self::sanitize($stored) : [];
    }

    /** @param mixed $input
     * @return array<int, array{alias: string, color: string}>
     */
    public static function sanitize($input): array
    {
        if (!is_array($input)) {
            return self::get();
        }

        $groups = [];
        foreach ($input as $id => $settings) {
            if (!is_numeric($id) || (int) $id <= 0 || !is_array($settings)) {
                continue;
            }

            $alias = sanitize_text_field(is_string($settings['alias'] ?? null) ? $settings['alias'] : '');
            $color = sanitize_hex_color(is_string($settings['color'] ?? null) ? $settings['color'] : '') ?: '';
            if (array_key_exists('color_enabled', $settings) && empty($settings['color_enabled'])) {
                $color = '';
            }
            if ($alias !== '' || $color !== '') {
                $groups[(int) $id] = ['alias' => $alias, 'color' => $color];
            }
        }

        return $groups;
    }

    public static function label(int $id, string $name, array $settings): string
    {
        $alias = $settings[$id]['alias'] ?? '';

        return $alias !== '' ? $alias : ($name !== '' ? $name : sprintf('#%d', $id));
    }
}
