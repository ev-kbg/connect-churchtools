<?php

declare(strict_types=1);

namespace {
    if (!function_exists('do_shortcode')) {
        /** Nur so weit wie EmbedPage::renderContent(): `[tag]` ohne Attribute ueber die registrierten Rueckrufe. */
        function do_shortcode(string $content): string
        {
            return (string) preg_replace_callback('/\[([a-z_]+)\]/', static function (array $m): string {
                $callback = $GLOBALS['shortcode_tags'][$m[1]] ?? null;

                return is_callable($callback) ? (string) $callback([], '', $m[1]) : $m[0];
            }, $content);
        }
    }
}

namespace ChurchToolsPlugin\Tests\Frontend {

use ChurchToolsPlugin\Frontend\EmbedPage;
use PHPUnit\Framework\TestCase;

final class EmbedPageTest extends TestCase
{
    protected function setUp(): void
    {
        ctp_test_reset_options();
        ctp_test_reset_hooks();
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['shortcode_tags']);
    }

    /** Vor `redirect_canonical` (10) und vor dem Neuschreiben des Regelsatzes in EventDetailPage (10). */
    public function testRouteAndRenderingRunBeforeWordPressRedirects(): void
    {
        EmbedPage::registerHooks();

        $this->assertSame(9, ctp_test_hook_priority('init', [EmbedPage::class, 'registerRewriteRule']));
        $this->assertSame(9, ctp_test_hook_priority('template_redirect', [EmbedPage::class, 'maybeRender']));
        $this->assertSame(['ctp_embed'], EmbedPage::addQueryVar([]));
    }

    public function testTheAddressFollowsThePermalinkSetting(): void
    {
        ctp_test_set_option('permalink_structure', '/%postname%/');
        $this->assertSame('https://beispiel.test/churchtools-embed/termine/', EmbedPage::url('termine'));

        ctp_test_set_option('permalink_structure', '');
        $this->assertSame('https://beispiel.test/?ctp_embed=termine', EmbedPage::url('termine'));
    }

    public function testOnlyThePluginsShortcodesRun(): void
    {
        $GLOBALS['shortcode_tags'] = [
            'ctp_events' => static fn (): string => '<div class="ctp-events"></div>',
            'gallery' => static fn (): string => '<div class="gallery"></div>',
        ];

        $html = EmbedPage::renderContent('[ctp_events][gallery]');

        $this->assertSame('<div class="ctp-events"></div>[gallery]', $html);
        $this->assertArrayHasKey('gallery', $GLOBALS['shortcode_tags'], 'Nach der Seite gelten wieder alle Shortcodes.');
    }

    public function testTheSnippetLoadsTheFrameAndTheResizer(): void
    {
        ctp_test_set_option('permalink_structure', '/%postname%/');

        $snippet = EmbedPage::snippet(['slug' => 'termine', 'title' => 'Termine & Gruppen']);

        $this->assertStringContainsString('<iframe src="https://beispiel.test/churchtools-embed/termine/"', $snippet);
        $this->assertStringContainsString('title="Termine &amp; Gruppen"', $snippet);
        $this->assertStringContainsString('<script src="https://beispiel.test/wp-content/plugins/churchtools-plugin/assets/js/embed-parent.js" async></script>', $snippet);
    }

    public function testTheDocumentHasNoThemeAndOpensLinksOutsideTheFrame(): void
    {
        ctp_test_set_option('blogname', 'Kirchengemeinde');

        $html = EmbedPage::document(
            ['slug' => 'termine', 'title' => 'Termine'],
            '<div class="ctp-events"></div>',
            '<link rel="stylesheet" id="ctp-embed-css">',
            '<script id="ctp-embed-js"></script>',
            '"Open Sans", sans-serif'
        );

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('<title>Termine – Kirchengemeinde</title>', $html);
        $this->assertStringContainsString('<base target="_blank">', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html);
        $this->assertStringContainsString('style="font-family:&quot;Open Sans&quot;, sans-serif"', $html);
        $this->assertStringContainsString('<div id="ctp-embed" class="ctp-embed__content">' . "\n" . '<div class="ctp-events"></div>', $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'ctp-embed-css'));
        $this->assertGreaterThan(strpos($html, 'id="ctp-embed"'), strpos($html, 'ctp-embed-js'));
    }

    /** Die Bildregel der iFrame-Seite darf das Zuschneiden der Kachelbilder (object-fit) nicht ueberstimmen. */
    public function testTheEmbedImageRuleHasNoWeightAgainstThePluginStyles(): void
    {
        $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(CTP_PLUGIN_DIR . 'assets/css/embed.css'));

        $this->assertStringContainsString(':where(.ctp-embed img)', $css);
        $this->assertDoesNotMatchRegularExpression('/(^|[\s,}])\.ctp-embed\s+img\b/', $css);
    }

    /** Die Nachrichten sind eine Zusage an fremde Seiten - Kind und Eltern muessen dieselben Namen sprechen. */
    public function testChildAndParentScriptSpeakTheSameMessages(): void
    {
        $child = (string) file_get_contents(CTP_PLUGIN_DIR . 'assets/js/embed.js');
        $parent = (string) file_get_contents(CTP_PLUGIN_DIR . 'assets/js/embed-parent.js');

        foreach (['ctp-embed:height', 'ctp-embed:viewport'] as $type) {
            $this->assertStringContainsString("'" . $type . "'", $child);
            $this->assertStringContainsString("'" . $type . "'", $parent);
        }

        $this->assertStringContainsString('originOf(frame) !== event.origin', $parent, 'Nur Nachrichten vom Ursprung des eigenen iFrames.');
        $this->assertStringContainsString('event.source !== window.parent', $child, 'Den Sichtbereich nur von der Elternseite annehmen.');
    }
}
}
