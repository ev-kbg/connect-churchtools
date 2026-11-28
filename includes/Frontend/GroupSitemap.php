<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Frontend;

final class GroupSitemap
{
    private const QUERY_VAR = 'ctp_group_sitemap';
    private const PATH = 'churchtools-gruppen-sitemap.xml';

    public static function registerHooks(): void
    {
        add_action('init', [self::class, 'registerRewriteRule'], 9);
        add_filter('query_vars', [self::class, 'addQueryVar']);
        add_action('template_redirect', [self::class, 'maybeRenderSitemap'], 9);
        add_filter('robots_txt', [self::class, 'announceInRobotsTxt'], 10, 2);
    }

    public static function registerRewriteRule(): void
    {
        add_rewrite_rule('^' . preg_quote(self::PATH, '/') . '$', 'index.php?' . self::QUERY_VAR . '=1', 'top');
    }

    public static function addQueryVar(array $vars): array
    {
        $vars[] = self::QUERY_VAR;

        return $vars;
    }

    public static function url(): string
    {
        return get_option('permalink_structure') === ''
            ? home_url('/?' . self::QUERY_VAR . '=1')
            : home_url('/' . self::PATH);
    }

    public static function announceInRobotsTxt(string $output, $public): string
    {
        return $public ? rtrim($output, "\n") . "\n\nSitemap: " . self::url() . "\n" : $output;
    }

    /** @return array<int, array{loc: string, lastmod: string}> */
    public static function entries(): array
    {
        return array_map(
            static fn (string $url): array => ['loc' => $url, 'lastmod' => ''],
            array_values(GroupDetailPage::urlsById())
        );
    }

    public static function maybeRenderSitemap(): void
    {
        if ((string) get_query_var(self::QUERY_VAR) !== '1') {
            return;
        }

        status_header(200);
        header('Content-Type: application/xml; charset=UTF-8');
        header('X-Robots-Tag: noindex, follow', true);
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- EventSitemap::renderXml() escapes URLs and XML.
        echo EventSitemap::renderXml(self::entries());
        exit;
    }
}
