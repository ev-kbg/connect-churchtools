<?php

declare(strict_types=1);

namespace {
    if (!function_exists('has_shortcode')) {
        /** So weit wie WordPress' has_shortcode() fuer diese Tests reicht: der Tag in eckigen Klammern. */
        function has_shortcode(string $content, string $tag): bool
        {
            return (bool) preg_match('/\[' . preg_quote($tag, '/') . '(?=[\s\]\/])/', $content);
        }
    }

    if (!function_exists('did_action')) {
        function did_action(string $hook): int
        {
            return $GLOBALS['ctp_test_did_actions'][$hook] ?? 0;
        }
    }

    if (!function_exists('wp_enqueue_style')) {
        function wp_enqueue_style(string $handle): void
        {
            $GLOBALS['ctp_test_enqueued'][] = 'style:' . $handle;
        }
    }

    if (!function_exists('wp_enqueue_script')) {
        function wp_enqueue_script(string $handle): void
        {
            $GLOBALS['ctp_test_enqueued'][] = 'script:' . $handle;
        }
    }
}

namespace ChurchToolsPlugin\Tests\Frontend {

use ChurchToolsPlugin\Frontend\Assets;
use ChurchToolsPlugin\Frontend\Shortcode;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;

/**
 * Stylesheet und Skript laden nur auf Seiten, deren Inhalt einen Shortcode des
 * Plugins enthaelt. Beim Bau von [ctp_posts] fehlte der neue Shortcode in
 * dieser Liste: Kacheln ohne Stylesheet, und der Klick auf eine Kachel fuehrte
 * nach ChurchTools statt ins Popup (2026-10-07, erst im Browser gesehen).
 */
final class AssetsTest extends TestCase
{
    /** @dataProvider pagesProvider */
    public function testThePageDecidesWhetherTheAssetsLoad(string $content, bool $expected): void
    {
        $this->assertSame($expected, Assets::contentUsesShortcode($content));
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function pagesProvider(): array
    {
        return [
            'Termine' => ['[ctp_events layout="grid"]', true],
            'Gruppen' => ['<p>Text</p>[ctp_groups homepage="Kleingruppen"]', true],
            'Beitraege' => ["<!-- wp:shortcode -->\n[ctp_posts]\n<!-- /wp:shortcode -->", true],
            'ohne Shortcode' => ['<p>Nur Text über ctp_posts</p>', false],
        ];
    }

    public function testEveryShortcodeLoadsTheFrontendAssets(): void
    {
        $this->assertSame(Shortcode::TAGS, Assets::SHORTCODES);
        $this->assertContains('ctp_posts', Assets::SHORTCODES);
    }

    /** Jeder Shortcode hat eine Methode, die es auch gibt. */
    public function testEveryShortcodeHasARenderMethod(): void
    {
        $methods = (new ReflectionClassConstant(Shortcode::class, 'METHODS'))->getValue();

        $this->assertSame(Shortcode::TAGS, array_keys($methods));

        foreach ($methods as $method) {
            $this->assertTrue(method_exists(Shortcode::class, $method), $method);
        }
    }

    /** block.json names the handles, so they must exist before the blocks register on init (10). */
    public function testHandlesAreRegisteredBeforeTheBlocks(): void
    {
        ctp_test_reset_hooks();
        (new Assets())->register();

        $this->assertSame(5, ctp_test_hook_priority('init', [Assets::class, 'registerHandles']));
    }

    /** One handle for blocks and shortcodes: otherwise a mixed page runs frontend.js twice. */
    public function testBlocksShareTheShortcodeHandles(): void
    {
        foreach (['event-list', 'group-list', 'post-list'] as $block) {
            $json = json_decode((string) file_get_contents(CTP_PLUGIN_DIR . 'blocks/' . $block . '/block.json'), true);

            $this->assertSame(Assets::STYLE_HANDLE, $json['style'], $block);
            $this->assertSame(Assets::SCRIPT_HANDLE, $json['script'], $block);
        }
    }

    public function testFrontendScriptInitializesOnlyOnce(): void
    {
        $script = (string) file_get_contents(CTP_PLUGIN_DIR . 'assets/js/frontend.js');

        $this->assertStringContainsString('if (window.ctpFrontendInitialized) {', $script);
    }

    /** Avada's code block hides the shortcode from has_shortcode(); rendering it still loads the assets. */
    public function testARenderedShortcodeEnqueuesTheAssetsLate(): void
    {
        $GLOBALS['ctp_test_enqueued'] = [];
        $GLOBALS['ctp_test_did_actions'] = ['wp_enqueue_scripts' => 1];
        $assets = new Assets();

        $this->assertSame('<div>x</div>', $assets->enqueueForRenderedShortcode('<div>x</div>', 'ctp_events'));
        $this->assertSame(
            ['style:' . Assets::STYLE_HANDLE, 'script:' . Assets::SCRIPT_HANDLE],
            $GLOBALS['ctp_test_enqueued']
        );

        $GLOBALS['ctp_test_enqueued'] = [];
        $assets->enqueueForRenderedShortcode('<p>y</p>', 'gallery');
        $this->assertSame([], $GLOBALS['ctp_test_enqueued'], 'Fremde Shortcodes laden nichts.');
    }

    /** REST/AJAX renders (block editor preview) never reach wp_enqueue_scripts and must not enqueue. */
    public function testNothingIsEnqueuedOutsideAPageRequest(): void
    {
        $GLOBALS['ctp_test_enqueued'] = [];
        $GLOBALS['ctp_test_did_actions'] = [];

        (new Assets())->enqueueForRenderedShortcode('<div>x</div>', 'ctp_groups');

        $this->assertSame([], $GLOBALS['ctp_test_enqueued']);
    }
}
}
