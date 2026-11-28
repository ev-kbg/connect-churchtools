<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Tests\Frontend;

use ChurchToolsPlugin\Frontend\EventListRenderer;
use ChurchToolsPlugin\Frontend\EventDetailPage;
use ChurchToolsPlugin\Frontend\EventIcs;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

final class EventListRendererTest extends TestCase
{
    protected function setUp(): void
    {
        ctp_test_reset_options();
    }

    public function testCalendarPageSettingPreservesPopupAndIcs(): void
    {
        ctp_test_set_option('permalink_structure', '/%postname%/');
        ctp_test_set_option('date_format', 'j. F Y');
        ctp_test_set_option('time_format', 'H:i');
        ctp_test_set_option('ctp_settings', ['calendars' => [
            7 => ['enabled' => true],
            8 => ['enabled' => true, 'detail_pages' => false],
        ]]);
        $event = [
            'id' => 42, 'ct_event_id' => 23, 'ct_calendar_id' => 8,
            'title' => 'Treffen', 'subtitle' => '', 'description' => 'Beschreibung',
            'start_date' => '2026-09-06 10:30:00', 'end_date' => '2026-09-06 12:00:00',
            'all_day' => 0, 'location' => '', 'image_url' => '', 'attachment_id' => 0,
        ];
        $method = new ReflectionMethod(EventListRenderer::class, 'withCalendarMeta');
        $rendered = $method->invoke(new EventListRenderer(), [$event], 'page', [])[0];

        $this->assertSame('', $rendered['detail_url']);
        $this->assertSame('popup', $rendered['click_behavior']);
        $this->assertStringContainsString('Beschreibung', $rendered['detail_html']);
        $this->assertSame('https://beispiel.test/churchtools-termin/42/?ctp_ics=1', EventIcs::urlForEvent($event));
        $this->assertFalse(EventDetailPage::hasPage($event));
        $this->assertTrue(EventDetailPage::hasPage(array_merge($event, ['ct_calendar_id' => 7])));
    }

    /**
     * primeAttachmentCache() holt die Bilder einer Seite in einem Zug in den
     * Objekt-Cache und spart damit zwei Abfragen je Bild (55 auf 5 bei 26
     * Bildern, gemessen gegen die Testumgebung). Dafuer ruft es
     * _prime_post_caches() auf - eine Kernfunktion, die WordPress zwar in jeder
     * WP_Query selbst benutzt, deren fuehrender Unterstrich aber sagt: nicht
     * Teil der oeffentlichen API.
     *
     * Faellt sie irgendwann weg, darf daraus kein Fatal Error auf jeder Seite
     * mit Terminen werden - ohne sie werden die Bilder eben wieder einzeln
     * nachgeschlagen. Dieser Bootstrap definiert sie nicht (er stubbt nur, was
     * die getesteten Klassen wirklich brauchen), der Test laeuft hier also
     * genau in dem Zustand, gegen den die Absicherung schuetzt.
     */
    public function testAttachmentPrimingSurvivesAMissingCoreHelper(): void
    {
        $this->assertFalse(
            function_exists('_prime_post_caches'),
            'Sobald der Bootstrap diese Funktion stubbt, prueft dieser Test nicht mehr, was er pruefen soll.'
        );

        $method = new ReflectionMethod(EventListRenderer::class, 'primeAttachmentCache');

        $method->invoke(null, [
            ['ct_calendar_id' => 7, 'attachment_id' => 42],
            ['ct_calendar_id' => 7, 'attachment_id' => 0],
        ], [
            7 => ['default_image_id' => 99],
        ]);

        // Kein Fatal Error bis hierher ist das Ergebnis.
        $this->addToAssertionCount(1);
    }

    /**
     * Ohne importierten Anhang darf die ChurchTools-Adresse nicht ersatzweise
     * ausgeliefert werden: Der Import laedt mit download_url() und damit ohne
     * Anmeldung, genau wie der Browser eines Besuchers. Was dort scheiterte,
     * scheitert auch dort. Der frueher hier stehende Rueckfall lieferte ein
     * garantiert kaputtes Bild und verhinderte zugleich das Standardbild des
     * Kalenders - und selbst eine ladende Adresse hiesse, dass Besucher von
     * der ChurchTools-Domain laden.
     */
    public function testDropsTheRemoteImageUrlWhenNothingWasImported(): void
    {
        $method = new ReflectionMethod(EventListRenderer::class, 'withCalendarMeta');
        $renderer = new EventListRenderer();

        $events = $method->invoke($renderer, [[
            'id' => 1,
            'ct_event_id' => 6781,
            'ct_calendar_id' => 32,
            'title' => 'Kindergottesdienst',
            'subtitle' => '',
            'description' => '',
            'start_date' => '2026-09-06 10:30:00',
            'end_date' => '2026-09-06 12:00:00',
            'all_day' => 0,
            'location' => '',
            'image_url' => 'https://musterkirche.church.tools/images/9244/abc?w=1600&h=1600&fit=max',
            'attachment_id' => 0,
        ]], 'none', []);

        $this->assertSame('', $events[0]['image_url']);
        $this->assertSame('', $events[0]['image_srcset']);
    }

    public function testResolvesTheChurchToolsLinkOnlyForAbsoluteHttpUrls(): void
    {
        $method = new ReflectionMethod(EventListRenderer::class, 'resolveExternalUrl');
        $valid = $method->invoke(null, [
            'raw_data' => wp_json_encode([
                'appointment' => [
                    'base' => ['link' => ' https://example.test/info?a=1&b=2 '],
                ],
            ]),
        ]);
        $unsafe = $method->invoke(null, [
            'raw_data' => wp_json_encode([
                'appointment' => [
                    'base' => ['link' => 'javascript:alert(1)'],
                ],
            ]),
        ]);
        $missing = $method->invoke(null, ['raw_data' => '{"appointment":{"base":{}}}']);

        $this->assertSame('https://example.test/info?a=1&b=2', $valid);
        $this->assertSame('', $unsafe);
        $this->assertSame('', $missing);
    }

    public function testCalendarNameVisibilityIsPreservedInBothAjaxConfigs(): void
    {
        $renderer = new EventListRenderer();
        $prepareArgs = new ReflectionMethod(EventListRenderer::class, 'prepareArgs');
        $shown = $prepareArgs->invoke($renderer, []);
        $hidden = $prepareArgs->invoke($renderer, ['show_calendar_name' => false]);

        $this->assertNotContains('calendar', $shown['hidden_elements']);
        $this->assertContains('calendar', $hidden['hidden_elements']);
        $this->assertSame(
            count($hidden['hidden_elements']),
            count(array_unique($hidden['hidden_elements'])),
            'The instance option must not duplicate a globally hidden calendar field.'
        );

        $configArgs = array_merge($hidden, [
            'calendar_ids' => [7],
            'layout' => 'list',
            'click_behavior' => 'none',
            'month_dividers' => false,
            'months' => 2,
            'limit' => 0,
            'next_page' => 1,
            'next_offset' => 0,
        ]);
        $pagingConfig = new ReflectionMethod(EventListRenderer::class, 'pagingConfig');
        $resultsConfig = new ReflectionMethod(EventListRenderer::class, 'resultsConfig');

        $this->assertSame(0, $pagingConfig->invoke($renderer, $configArgs)['show_calendar_name']);
        $this->assertSame(0, $resultsConfig->invoke($renderer, $configArgs)['show_calendar_name']);
    }

    public function testLoadMoreRequestForwardsCalendarNameVisibility(): void
    {
        $frontendScript = (string) file_get_contents(CTP_PLUGIN_DIR . 'assets/js/frontend.js');

        $this->assertStringContainsString(
            'show_calendar_name: config.show_calendar_name === undefined || config.show_calendar_name ? 1 : 0,',
            $frontendScript,
            'Load-more requests must preserve the instance setting instead of showing calendar names by default.'
        );
    }

    public function testEventLocationDataBuildsGoogleMapsLinkForPopup(): void
    {
        $method = new ReflectionMethod(EventListRenderer::class, 'withCalendarMeta');
        $events = $method->invoke(new EventListRenderer(), [[
            'id' => 1,
            'ct_event_id' => 6781,
            'ct_calendar_id' => 32,
            'title' => 'Gottesdienst',
            'subtitle' => '',
            'description' => '',
            'start_date' => '2026-09-06 10:30:00',
            'end_date' => '2026-09-06 12:00:00',
            'all_day' => 0,
            'location' => 'Gemeindehaus, Hauptstraße 12, 71737 Kirchberg an der Murr',
            'location_data' => wp_json_encode([
                'name' => 'Evangelisches Gemeindehaus',
                'street' => 'Hauptstraße 12',
                'zip' => '71737',
                'city' => 'Kirchberg an der Murr',
            ]),
            'attachment_id' => 0,
        ]], 'none', []);

        $this->assertSame(
            'https://www.google.com/maps/search/?api=1&query=Evangelisches%20Gemeindehaus%2C%20Hauptstra%C3%9Fe%2012%2C%2071737%20Kirchberg%20an%20der%20Murr',
            $events[0]['location_maps_url']
        );
        $this->assertSame('Evangelisches Gemeindehaus', $events[0]['location_label']);
    }
}