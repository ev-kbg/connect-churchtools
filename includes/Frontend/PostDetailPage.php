<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Frontend;

use ChurchToolsPlugin\Posts\PostSync;
use ChurchToolsPlugin\Settings;

final class PostDetailPage
{
    private const QUERY_VAR = 'ctp_post';
    private const SLUG = 'churchtools-beitrag';

    /** @var array<string, mixed>|null */
    private static ?array $post = null;

    public static function registerHooks(): void
    {
        add_filter('query_vars', [self::class, 'addQueryVar']);
        add_action('template_redirect', [self::class, 'maybeRender'], 9);
    }

    public static function registerRewriteRule(): void
    {
        add_rewrite_rule('^' . self::SLUG . '/([0-9]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
    }

    public static function addQueryVar(array $vars): array
    {
        $vars[] = self::QUERY_VAR;

        return $vars;
    }

    public static function url(int $id): string
    {
        if (get_option('permalink_structure') === '') {
            return add_query_arg(self::QUERY_VAR, $id, home_url('/'));
        }

        return home_url('/' . self::SLUG . '/' . $id . '/');
    }

    /** @return array<string, mixed>|null */
    public static function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        foreach (PostSync::visiblePosts() as $post) {
            if ((int) $post['id'] === $id) {
                return $post;
            }
        }

        return null;
    }

    public static function isDetailRequest(): bool
    {
        return self::$post !== null;
    }

    public static function maybeRender(): void
    {
        $rawId = get_query_var(self::QUERY_VAR, '');
        if ($rawId === '') {
            return;
        }

        $id = is_int($rawId) || (is_string($rawId) && ctype_digit($rawId)) ? (int) $rawId : 0;
        $post = self::find($id);
        if ($post === null) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            nocache_headers();
            include get_query_template('404');
            exit;
        }

        self::$post = $post;
        add_filter('pre_get_document_title', [self::class, 'title']);
        add_filter('wpseo_title', [self::class, 'title']);
        add_filter('rank_math/frontend/title', [self::class, 'title']);
        add_filter('wpseo_metadesc', [self::class, 'description']);
        add_filter('rank_math/frontend/description', [self::class, 'description']);
        add_filter('wpseo_canonical', [self::class, 'canonicalUrl']);
        add_filter('rank_math/frontend/canonical', [self::class, 'canonicalUrl']);
        add_action('wp_head', [self::class, 'renderMetaTags'], 1);
        add_action('wp_head', [EventDetailPage::class, 'maybeRenderViewportMetaTag'], 0);
        AvadaEventDetail::registerForEvent(['title' => (string) $post['title']]);

        status_header(200);
        get_header();
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() uses escaped plugin templates.
        echo self::render($post);
        get_footer();
        exit;
    }

    /** @param array<string, mixed> $post */
    public static function render(array $post): string
    {
        $args = EventListRenderer::designArgs(Settings::get());
        $ctpPost = PostListRenderer::preparePosts([$post], PostSync::imageMap(), $args['hidden_elements'])[0];
        $titleId = 'ctp-post-' . (int) $post['id'];
        $template = locate_template('churchtools-plugin/post-page.php');
        if ($template === '') {
            $template = CTP_PLUGIN_DIR . 'includes/Frontend/templates/post-page.php';
        }

        ob_start();
        include $template;

        return (string) ob_get_clean();
    }

    public static function title(string $title = ''): string
    {
        if (self::$post === null) {
            return $title;
        }
        $name = trim((string) get_bloginfo('name'));

        return $name === '' ? (string) self::$post['title'] : sprintf('%s – %s', self::$post['title'], $name);
    }

    public static function description(string $description = ''): string
    {
        if (self::$post === null) {
            return $description;
        }

        $text = EventFormatter::plainText((string) (self::$post['content'] ?? ''));

        return $text === '' ? $description : wp_html_excerpt($text, 160, '…');
    }

    public static function canonicalUrl(string $url = ''): string
    {
        return self::$post === null ? $url : self::url((int) self::$post['id']);
    }

    public static function renderMetaTags(): void
    {
        if (self::$post === null) {
            return;
        }

        $url = self::canonicalUrl();
        if (!DetailSeo::hasSupportedSeoPlugin()) {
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
        printf('<meta property="og:type" content="article" />' . "\n");
        printf('<meta property="og:url" content="%s" />' . "\n", esc_url($url));
    }
}
