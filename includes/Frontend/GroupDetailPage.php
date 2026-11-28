<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Frontend;

use ChurchToolsPlugin\Groups\GroupSettings;
use ChurchToolsPlugin\Groups\GroupSync;
use ChurchToolsPlugin\Settings;

/**
 * Eine eigene Adresse je Gruppe: /churchtools-gruppe/<gruppenname>/ - fuer die
 * Gruppen der Homepages, bei denen im Reiter „Homepages" „Eigene Seiten"
 * angehakt ist.
 *
 * Gebaut wie die Terminseite ohne Elternseite (EventDetailPage): eine virtuelle
 * Route ohne WP_Post, ausgegeben auf `template_redirect` zwischen get_header()
 * und get_footer(). Der Slug ist der Gruppenname; tragen zwei Gruppen
 * denselben, bekommen beide ihre ID angehaengt, damit keine die andere
 * verdeckt.
 */
final class GroupDetailPage
{
    public const QUERY_VAR = 'ctp_group';
    private const SLUG = 'churchtools-gruppe';

    /** @var array<string, mixed>|null */
    private static ?array $group = null;

    public static function registerHooks(): void
    {
        add_filter('query_vars', [self::class, 'addQueryVar']);
        add_action('template_redirect', [self::class, 'maybeRender'], 9);
    }

    /** Aufgerufen aus EventDetailPage::registerRewriteRule(), damit die Regel im selben Flush steht. */
    public static function registerRewriteRule(): void
    {
        add_rewrite_rule('^' . self::SLUG . '/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
    }

    /**
     * @param array<int, string> $vars
     *
     * @return array<int, string>
     */
    public static function addQueryVar(array $vars): array
    {
        $vars[] = self::QUERY_VAR;

        return $vars;
    }

    /**
     * Alle Gruppen mit eigener Seite, nach Slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function pagedGroups(): array
    {
        $homepageIds = array_map('intval', array_keys(GroupSettings::detailPageHomepages()));
        if ($homepageIds === []) {
            return [];
        }

        $bySlug = [];
        foreach (GroupSync::groupsForHomepages($homepageIds) as $group) {
            $bySlug[self::baseSlug($group)][] = $group;
        }

        $paged = [];
        $reserved = array_fill_keys(array_keys($bySlug), true);
        foreach ($bySlug as $slug => $groups) {
            foreach ($groups as $group) {
                $candidate = count($groups) > 1 ? $slug . '-' . (int) $group['id'] : (string) $slug;
                if (count($groups) > 1) {
                    while (isset($reserved[$candidate]) || isset($paged[$candidate])) {
                        $candidate .= '-' . (int) $group['id'];
                    }
                }
                $paged[$candidate] = $group;
            }
        }

        return $paged;
    }

    /**
     * Die Adressen aller Gruppen mit eigener Seite, nach Gruppen-ID - einmal
     * je Liste statt einmal je Kachel.
     *
     * @return array<int, string>
     */
    public static function urlsById(): array
    {
        $urls = [];
        foreach (self::pagedGroups() as $slug => $group) {
            $urls[(int) $group['id']] = self::url((string) $slug);
        }

        return $urls;
    }

    /** Ohne sprechende Permalinks die Query-String-Form, wie EventDetailPage::url(). */
    public static function url(string $slug): string
    {
        if (get_option('permalink_structure') === '') {
            return add_query_arg(self::QUERY_VAR, $slug, home_url('/'));
        }

        return home_url('/' . self::SLUG . '/' . $slug . '/');
    }

    /** @return array<string, mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        $paged = self::pagedGroups();

        return $paged[$slug] ?? $paged[sanitize_title($slug)] ?? null;
    }

    public static function isDetailRequest(): bool
    {
        return self::$group !== null;
    }

    /** Nur für Tests. */
    public static function reset(): void
    {
        self::$group = null;
    }

    public static function maybeRender(): void
    {
        $slug = (string) get_query_var(self::QUERY_VAR);
        if ($slug === '') {
            return;
        }

        $group = self::findBySlug($slug);
        if ($group === null) {
            global $wp_query;

            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            include get_query_template('404');
            exit;
        }

        self::$group = $group;

        add_filter('pre_get_document_title', [self::class, 'title']);
        add_filter('wpseo_title', [self::class, 'title']);
        add_filter('rank_math/frontend/title', [self::class, 'title']);
        add_filter('wpseo_metadesc', [self::class, 'description']);
        add_filter('rank_math/frontend/description', [self::class, 'description']);
        add_filter('wpseo_canonical', [self::class, 'canonicalUrl']);
        add_filter('rank_math/frontend/canonical', [self::class, 'canonicalUrl']);
        add_action('wp_head', [self::class, 'renderMetaTags'], 1);
        add_action('wp_head', [EventDetailPage::class, 'maybeRenderViewportMetaTag'], 0);
        AvadaEventDetail::registerForEvent(['title' => (string) $group['name']]);

        status_header(200);
        get_header();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() escapes every field in its templates (group-page.php, partials/group-detail.php).
        echo self::render($group);
        get_footer();
        exit;
    }

    /** @param array<string, mixed> $group */
    public static function render(array $group, string $backUrl = ''): string
    {
        $args = array_merge(
            ['show_cta' => GroupSettings::showCta()],
            EventListRenderer::designArgs(Settings::get())
        );
        $group = GroupListRenderer::prepareGroups([$group], GroupSync::imageMap(), $args['hidden_elements'], true)[0];

        if ($backUrl === '') {
            $referer = function_exists('wp_get_referer') ? wp_get_referer() : false;
            $backUrl = is_string($referer) && $referer !== '' ? $referer : home_url('/');
        }

        $template = locate_template('churchtools-plugin/group-page.php');
        if ($template === '') {
            $template = CTP_PLUGIN_DIR . 'includes/Frontend/templates/group-page.php';
        }

        ob_start();
        include $template;

        return (string) ob_get_clean();
    }

    public static function title(string $title = ''): string
    {
        if (self::$group === null) {
            return $title;
        }

        $siteName = trim((string) get_bloginfo('name'));
        $name = (string) self::$group['name'];

        return $siteName === '' ? $name : sprintf('%s – %s', $name, $siteName);
    }

    public static function description(string $description = ''): string
    {
        if (self::$group === null) {
            return $description;
        }

        $text = EventFormatter::plainText((string) (self::$group['note'] ?? ''));

        return $text === '' ? $description : wp_html_excerpt($text, 160, '…');
    }

    public static function canonicalUrl(string $url = ''): string
    {
        if (self::$group === null) {
            return $url;
        }

        return self::urlsById()[(int) self::$group['id']] ?? $url;
    }

    /** Wie DetailSeo::renderMetaTags(): Canonical nur ohne Yoast/Rank Math, der Rest nur ohne jedes SEO-Plugin. */
    public static function renderMetaTags(): void
    {
        if (self::$group === null) {
            return;
        }

        $url = self::canonicalUrl();
        if ($url !== '' && !DetailSeo::hasSupportedSeoPlugin()) {
            printf('<link rel="canonical" href="%s" />' . "\n", esc_url($url));
        }

        if (DetailSeo::hasSeoPlugin()) {
            return;
        }

        $description = self::description();
        if ($description !== '') {
            printf('<meta name="description" content="%s" />' . "\n", EventFormatter::safeAttr($description)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() plus antispambot().
            printf('<meta property="og:description" content="%s" />' . "\n", EventFormatter::safeAttr($description)); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- esc_attr() plus antispambot().
        }

        printf('<meta property="og:title" content="%s" />' . "\n", esc_attr(self::title()));
        printf('<meta property="og:type" content="website" />' . "\n");

        if ($url !== '') {
            printf('<meta property="og:url" content="%s" />' . "\n", esc_url($url));
        }
    }

    /** @param array<string, mixed> $group */
    private static function baseSlug(array $group): string
    {
        $slug = sanitize_title((string) ($group['name'] ?? ''));

        return $slug !== '' ? $slug : 'gruppe-' . (int) ($group['id'] ?? 0);
    }
}
