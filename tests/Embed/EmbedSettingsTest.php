<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Tests\Embed;

use ChurchToolsPlugin\Embed\EmbedSettings;
use PHPUnit\Framework\TestCase;

final class EmbedSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        ctp_test_reset_options();
    }

    public function testAPageNeedsContentAndGetsItsAddressFromTheTitle(): void
    {
        $settings = EmbedSettings::sanitize(['pages' => [
            ['title' => 'Termine Jugend', 'slug' => '', 'content' => '[ctp_events layout="grid"]'],
            ['title' => 'Leer', 'slug' => 'leer', 'content' => '   '],
            ['title' => '', 'slug' => '', 'content' => ''],
        ]]);

        $this->assertSame(
            [['slug' => 'termine-jugend', 'title' => 'Termine Jugend', 'content' => '[ctp_events layout="grid"]']],
            $settings['pages']
        );
    }

    public function testAddressesAreNormalizedAndUnique(): void
    {
        $settings = EmbedSettings::sanitize(['pages' => [
            ['title' => 'A', 'slug' => 'Gruppen/../Übersicht!', 'content' => '[ctp_groups]'],
            ['title' => 'B', 'slug' => 'gruppen-bersicht', 'content' => '[ctp_groups]'],
        ]]);

        $slugs = array_column($settings['pages'], 'slug');
        $this->assertSame(['gruppen-bersicht', 'gruppen-bersicht-2'], $slugs);

        foreach ($slugs as $slug) {
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $slug);
        }
    }

    public function testDeletedRowsDisappear(): void
    {
        $settings = EmbedSettings::sanitize(['pages' => [
            ['title' => 'Alt', 'slug' => 'alt', 'content' => '[ctp_posts]', 'delete' => '1'],
            ['title' => 'Neu', 'slug' => 'neu', 'content' => '[ctp_posts]'],
        ]]);

        $this->assertSame(['neu'], array_column($settings['pages'], 'slug'));
    }

    /** Beim ersten Speichern laeuft der Sanitizer zweimal hintereinander. */
    public function testASecondPassChangesNothing(): void
    {
        $once = EmbedSettings::sanitize([
            'pages' => [['title' => 'Termine', 'slug' => 'termine', 'content' => '[ctp_events]']],
            'allowed_origins' => "https://www.example.org\nexample.com",
            'font_family' => '"Open Sans", sans-serif',
        ]);

        $this->assertSame($once, EmbedSettings::sanitize($once));
    }

    public function testScriptsAreRemovedFromTheContent(): void
    {
        $settings = EmbedSettings::sanitize(['pages' => [
            ['title' => 'X', 'slug' => 'x', 'content' => '<script>alert(1)</script>[ctp_events]'],
        ]]);

        $this->assertSame('[ctp_events]', $settings['pages'][0]['content']);
    }

    public function testFieldsThatAreNotTextAreIgnored(): void
    {
        $settings = EmbedSettings::sanitize(['pages' => [
            ['title' => ['x'], 'slug' => ['y'], 'content' => ['z']],
        ], 'font_family' => ['a']]);

        $this->assertSame([], $settings['pages']);
        $this->assertSame('', $settings['font_family']);
    }

    public function testOnlySchemeHostAndPortOfAllowedWebsitesAreKept(): void
    {
        $settings = EmbedSettings::sanitize(['allowed_origins' => implode("\n", [
            'https://www.Example.org/pfad?x=1',
            'example.com',
            'http://localhost:8080',
            'https://*.kirche.de',
            'ftp://example.net',
            'https://www.example.org',
        ])]);

        $this->assertSame(
            ['https://www.example.org', 'https://example.com', 'http://localhost:8080', 'https://*.kirche.de'],
            $settings['allowed_origins']
        );
    }

    /** Die Liste landet im CSP-Header: kein Eintrag darf eine weitere Anweisung anhaengen. */
    public function testAllowedWebsitesCannotInjectIntoTheHeader(): void
    {
        $settings = EmbedSettings::sanitize(['allowed_origins' => "https://evil.org; script-src 'unsafe-inline'\njavascript:alert(1)\r\nX-Header: y"]);

        $this->assertSame([], $settings['allowed_origins'], 'Kein Bruchstueck wird zur Adresse.');

        foreach ($settings['allowed_origins'] as $origin) {
            $this->assertMatchesRegularExpression('#^https?://(\*\.)?[a-z0-9.-]+(:\d+)?$#', $origin);
        }
    }

    public function testFrameAncestorsAllowsEveryoneWithoutAList(): void
    {
        $this->assertSame('frame-ancestors *', EmbedSettings::frameAncestors([]));
        $this->assertSame(
            "frame-ancestors 'self' https://a.de https://b.de",
            EmbedSettings::frameAncestors(['https://a.de', 'https://b.de'])
        );
    }

    /** Die Schrift landet in einem style-Attribut - nichts, was es verlassen koennte. */
    public function testTheFontKeepsOnlyCharactersOfAFontList(): void
    {
        $settings = EmbedSettings::sanitize(['font_family' => '"Open Sans", sans-serif; } body { background:url(x) </style>']);

        $this->assertSame('"Open Sans", sans-serif  body  backgroundurlx style', $settings['font_family']);
    }

    public function testFindReturnsTheStoredPage(): void
    {
        ctp_test_set_option(EmbedSettings::OPTION_KEY, [
            'pages' => [['slug' => 'termine', 'title' => 'Termine', 'content' => '[ctp_events]']],
        ]);

        $this->assertSame('Termine', EmbedSettings::find('termine')['title'] ?? null);
        $this->assertNull(EmbedSettings::find('unbekannt'));
    }
}
