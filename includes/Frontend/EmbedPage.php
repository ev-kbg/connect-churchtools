<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Frontend;

use ChurchToolsPlugin\Embed\EmbedSettings;

/**
 * iFrame-Seiten: `/churchtools-embed/<adresse>/` zeigt die Shortcodes einer
 * im Backend angelegten Seite in einem eigenen, schlanken Dokument - ohne
 * Theme, also ohne Kopf, Menue und Fusszeile -, damit andere Websites sie per
 * iFrame einbinden koennen.
 *
 * Die Hoehe gleicht ein eigener kleiner iFrame-Resizer ab: assets/js/embed.js
 * meldet die Hoehe des Inhalts per postMessage, assets/js/embed-parent.js auf
 * der einbettenden Seite setzt sie und meldet zurueck, welcher Teil des
 * iFrames gerade sichtbar ist - dort oeffnet sich das Popup.
 */
final class EmbedPage
{
    public const QUERY_VAR = 'ctp_embed';
    public const PATH = 'churchtools-embed';
    public const STYLE_HANDLE = 'ctp-embed';
    public const SCRIPT_HANDLE = 'ctp-embed';

    public static function registerHooks(): void
    {
        // Prioritaet 9 aus demselben Grund wie bei EventFeed: vor
        // EventDetailPage::registerRewriteRule() (10), das den Regelsatz neu schreibt.
        add_action('init', [self::class, 'registerRewriteRule'], 9);
        add_filter('query_vars', [self::class, 'addQueryVar']);
        add_action('template_redirect', [self::class, 'maybeRender'], 9);
    }

    public static function registerRewriteRule(): void
    {
        add_rewrite_rule('^' . self::PATH . '/([a-z0-9-]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top');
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

    public static function url(string $slug): string
    {
        return get_option('permalink_structure') === ''
            ? home_url('/?' . self::QUERY_VAR . '=' . rawurlencode($slug))
            : home_url('/' . self::PATH . '/' . rawurlencode($slug) . '/');
    }

    /** Ohne Versionsparameter: Die Adresse steht in fremden Seiten und soll sich nie aendern. */
    public static function parentScriptUrl(): string
    {
        return CTP_PLUGIN_URL . 'assets/js/embed-parent.js';
    }

    /**
     * Der Code fuer die einbettende Website. Die feste Hoehe gilt nur, bis das
     * Skript die echte meldet - oder dauerhaft, wenn es dort fehlt.
     *
     * @param array{slug: string, title: string} $page
     */
    public static function snippet(array $page): string
    {
        return sprintf(
            '<iframe src="%1$s" title="%2$s" loading="lazy" style="display:block;width:100%%;height:800px;border:0"></iframe>' . "\n"
            . '<script src="%3$s" async></script>',
            esc_url(self::url($page['slug'])),
            esc_attr($page['title']),
            esc_url(self::parentScriptUrl())
        );
    }

    public static function maybeRender(): void
    {
        $slug = sanitize_key((string) get_query_var(self::QUERY_VAR));

        if ($slug === '') {
            return;
        }

        $settings = EmbedSettings::get();
        $page = EmbedSettings::find($slug, $settings);

        // Sicherheits-Plugins setzen X-Frame-Options oft fuer jede Seite; hier
        // entscheidet allein frame-ancestors.
        header_remove('X-Frame-Options');
        header('Content-Security-Policy: ' . EmbedSettings::frameAncestors($settings['allowed_origins']), true);
        header('X-Robots-Tag: noindex, nofollow', true);
        header('Content-Type: text/html; charset=UTF-8');

        if ($page === null) {
            status_header(404);
            nocache_headers();
            echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="robots" content="noindex"></head><body></body></html>';
            exit;
        }

        status_header(200);

        $content = self::renderContent($page['content']);

        wp_register_style(self::STYLE_HANDLE, CTP_PLUGIN_URL . 'assets/css/embed.css', [Assets::STYLE_HANDLE], CTP_VERSION);
        wp_register_script(self::SCRIPT_HANDLE, CTP_PLUGIN_URL . 'assets/js/embed.js', [Assets::SCRIPT_HANDLE], CTP_VERSION, true);

        ob_start();
        wp_print_styles([self::STYLE_HANDLE]);
        $styles = (string) ob_get_clean();

        ob_start();
        wp_print_scripts([self::SCRIPT_HANDLE]);
        $scripts = (string) ob_get_clean();

        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- document() escapes its own values; content and asset tags come from WordPress' renderers.
        echo self::document($page, $content, $styles, $scripts, $settings['font_family']);
        exit;
    }

    /**
     * Fuehrt nur die Shortcodes dieses Plugins aus. Die Seite ist oeffentlich
     * und ohne Theme; fremde Shortcodes bleiben als Text stehen.
     */
    public static function renderContent(string $content): string
    {
        global $shortcode_tags;

        $all = is_array($shortcode_tags) ? $shortcode_tags : [];
        // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restored in finally below.
        $shortcode_tags = array_intersect_key($all, array_flip(Shortcode::TAGS));

        try {
            return do_shortcode($content);
        } finally {
            // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restores the original list.
            $shortcode_tags = $all;
        }
    }

    /**
     * Ein eigenes Dokument statt get_header()/get_footer(): Theme, Menue und
     * die Skripte anderer Plugins bleiben draussen. `<base target="_blank">`
     * oeffnet Links (Terminseite, Karte, ChurchTools) in einem neuen Tab statt
     * im iFrame; Popups oeffnet frontend.js ohnehin selbst.
     *
     * @param array{slug: string, title: string} $page
     */
    public static function document(array $page, string $content, string $styles, string $scripts, string $fontFamily): string
    {
        $siteName = get_bloginfo('name');
        $title = $siteName !== '' ? $page['title'] . ' – ' . $siteName : $page['title'];
        $language = get_bloginfo('language');

        return '<!DOCTYPE html>' . "\n"
            . '<html lang="' . esc_attr($language !== '' ? $language : 'de-DE') . '">' . "\n"
            . "<head>\n"
            . '<meta charset="UTF-8">' . "\n"
            . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
            . '<meta name="robots" content="noindex, nofollow">' . "\n"
            . '<title>' . esc_html($title) . "</title>\n"
            . '<base target="_blank">' . "\n"
            . $styles
            . "</head>\n"
            . '<body class="ctp-embed" style="font-family:' . esc_attr($fontFamily !== '' ? $fontFamily : EmbedSettings::DEFAULT_FONT) . '">' . "\n"
            . '<div id="ctp-embed" class="ctp-embed__content">' . "\n" . $content . "\n</div>\n"
            . $scripts
            . "</body>\n</html>\n";
    }
}
