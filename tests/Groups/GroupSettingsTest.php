<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Tests\Groups;

use ChurchToolsPlugin\Api\Client;
use ChurchToolsPlugin\Db\Installer;
use ChurchToolsPlugin\Groups\GroupSettings;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class GroupSettingsTest extends TestCase
{
    private const HOMEPAGES = [
        9 => ['name' => 'Kleingruppen', 'hash' => 'AbC123', 'enabled' => false, 'detail_pages' => false, 'color' => ''],
        6 => ['name' => 'Mitarbeit', 'hash' => 'XyZ789', 'enabled' => true, 'detail_pages' => false, 'color' => ''],
    ];

    protected function setUp(): void
    {
        ctp_test_reset_options();
        ctp_test_reset_http();
        ctp_test_set_option(GroupSettings::OPTION_KEY, ['homepages' => self::HOMEPAGES, 'sync_interval' => 'daily']);
    }

    /** Aus dem Formular kommt nur der Haken - Name und Hash nie. */
    public function testSanitizeTakesOnlyTheTickFromTheForm(): void
    {
        $saved = GroupSettings::sanitize(['homepages' => [
            9 => ['enabled' => '1', 'hash' => '../../whoami', 'name' => 'Umbenannt'],
            6 => ['enabled' => '0'],
            77 => ['enabled' => '1'],
        ]]);

        $this->assertSame([
            9 => ['name' => 'Kleingruppen', 'hash' => 'AbC123', 'enabled' => true, 'detail_pages' => false, 'color' => ''],
            6 => ['name' => 'Mitarbeit', 'hash' => 'XyZ789', 'enabled' => false, 'detail_pages' => false, 'color' => ''],
        ], $saved['homepages']);
    }

    /** Wie die Kalenderfarbe: ein Hex-Wert, oder leer, wenn der Haken fehlt. */
    public function testAHomepageColorIsAValidHexOrEmpty(): void
    {
        $saved = GroupSettings::sanitize(['homepages' => [
            9 => ['enabled' => '1', 'color_enabled' => '1', 'color' => '#E3342F'],
            6 => ['enabled' => '1', 'color_enabled' => '0', 'color' => '#38c172'],
        ]]);

        $this->assertSame('#E3342F', $saved['homepages'][9]['color']);
        $this->assertSame('', $saved['homepages'][6]['color'], 'Ohne Haken keine Farbe, auch wenn der Waehler einen Wert schickt.');

        $invalid = GroupSettings::sanitize(['homepages' => [9 => ['color_enabled' => '1', 'color' => 'red;}']]]);
        $this->assertSame('', $invalid['homepages'][9]['color']);

        ctp_test_set_option(GroupSettings::OPTION_KEY, $saved);
        $this->assertSame($saved, GroupSettings::sanitize($saved), 'Der zweite Durchlauf beim ersten Speichern aendert nichts.');
        $this->assertSame('#E3342F', GroupSettings::sanitize(['sync_interval' => 'weekly'])['homepages'][9]['color']);
    }

    /** Ein fehlender Schluessel heisst „nicht abgeschickt", nicht „leeren". */
    public function testSanitizeKeepsWhatWasNotSubmitted(): void
    {
        $this->assertSame(
            ['homepages' => self::HOMEPAGES, 'sync_interval' => 'daily', 'show_cta' => true],
            GroupSettings::sanitize(null)
        );
    }

    public function testCtaIsShownByDefaultAndCanBeDisabled(): void
    {
        $this->assertTrue(GroupSettings::showCta());

        $saved = GroupSettings::sanitize(['show_cta' => '0']);
        $this->assertFalse($saved['show_cta']);

        ctp_test_set_option(GroupSettings::OPTION_KEY, $saved);
        $this->assertFalse(GroupSettings::showCta());
    }

    public function testGroupPagesAreOptInAndSurviveOtherSettingsChanges(): void
    {
        $this->assertSame([], GroupSettings::detailPageHomepages());
        $settings = GroupSettings::sanitize(['homepages' => [
            6 => ['enabled' => '1', 'detail_pages' => '1'],
        ]]);
        ctp_test_set_option(GroupSettings::OPTION_KEY, $settings);
        $this->assertArrayHasKey(6, GroupSettings::detailPageHomepages());
        $this->assertTrue(GroupSettings::sanitize(['sync_interval' => 'weekly'])['homepages'][6]['detail_pages']);
        $this->assertFalse(GroupSettings::sanitize(['homepages' => [6 => ['enabled' => '1', 'detail_pages' => '0']]])['homepages'][6]['detail_pages']);
    }

    public function testSavingOtherGroupSettingsPreservesCtaSetting(): void
    {
        ctp_test_set_option(GroupSettings::OPTION_KEY, [
            'homepages' => self::HOMEPAGES,
            'sync_interval' => 'daily',
            'show_cta' => false,
        ]);

        $this->assertFalse(GroupSettings::sanitize(['sync_interval' => 'weekly'])['show_cta']);
        $this->assertFalse(GroupSettings::sanitize(['homepages' => [6 => ['enabled' => '1']]])['show_cta']);
    }

    /**
     * „Homepages" und „Synchronisation" sind seit 2026-09-15 zwei Formulare
     * derselben Option. Das Speichern des einen darf den anderen nicht
     * zuruecksetzen.
     */
    public function testEachTabSavesOnlyItsOwnPartOfTheOption(): void
    {
        $afterSyncTab = GroupSettings::sanitize(['sync_interval' => 'weekly']);
        $this->assertSame(self::HOMEPAGES, $afterSyncTab['homepages']);

        ctp_test_set_option(GroupSettings::OPTION_KEY, $afterSyncTab);
        $afterHomepagesTab = GroupSettings::sanitize(['homepages' => [6 => ['enabled' => '1']]]);
        $this->assertSame('weekly', $afterHomepagesTab['sync_interval']);
    }

    /** Termine und Gruppen bieten dieselbe Auswahl, mit denselben Beschriftungen. */
    public function testGroupsOfferTheSameIntervalsAsEvents(): void
    {
        $this->assertSame(\ChurchToolsPlugin\Db\Installer::SYNC_INTERVALS, GroupSettings::INTERVALS);
        $this->assertSame(
            \ChurchToolsPlugin\Db\Installer::SYNC_INTERVALS,
            array_keys(\ChurchToolsPlugin\Admin\SettingsPage::syncIntervalLabels())
        );
    }

    public function testSanitizeAcceptsWeeklyAndRejectsUnknownIntervals(): void
    {
        $this->assertSame('weekly', GroupSettings::sanitize(['sync_interval' => 'weekly'])['sync_interval']);
        $this->assertSame('daily', GroupSettings::sanitize(['sync_interval' => 'monthly'])['sync_interval']);
    }

    /**
     * Beim ersten Speichern laeuft der Sanitizer zweimal, der zweite Durchlauf
     * bekommt die Ausgabe des ersten.
     */
    public function testSanitizeIsStableWhenRunOnItsOwnOutput(): void
    {
        $first = GroupSettings::sanitize(['homepages' => [9 => ['enabled' => '1']], 'sync_interval' => 'weekly']);
        ctp_test_set_option(GroupSettings::OPTION_KEY, $first);

        $this->assertSame($first, GroupSettings::sanitize($first));
    }

    /** Fremder Inhalt in der Option erreicht den Reiter nicht als halbe Eintraege. */
    public function testGetDropsMalformedHomepageEntries(): void
    {
        ctp_test_set_option(GroupSettings::OPTION_KEY, ['homepages' => [
            9 => ['enabled' => '1'],
            'x' => ['name' => 'Ohne ID', 'hash' => 'a'],
            6 => ['name' => 'Mitarbeit', 'hash' => 'XyZ789', 'enabled' => '1'],
        ], 'sync_interval' => 'minutely']);

        $settings = GroupSettings::get();

        $this->assertSame([6 => ['name' => 'Mitarbeit', 'hash' => 'XyZ789', 'enabled' => true, 'detail_pages' => false, 'color' => '']], $settings['homepages']);
        $this->assertSame('daily', $settings['sync_interval']);
    }

    public function testResolveHomepageByIdOrNameAmongEnabledOnly(): void
    {
        ctp_test_set_option(GroupSettings::OPTION_KEY, ['homepages' => [
            9 => ['name' => 'Kleingruppen', 'hash' => 'AbC123', 'enabled' => true],
            6 => ['name' => 'Mitarbeit', 'hash' => 'XyZ789', 'enabled' => true],
            1 => ['name' => 'Hauskreise', 'hash' => 'Hk1', 'enabled' => false],
        ]]);

        $this->assertSame(9, GroupSettings::resolveHomepageId('9'));
        $this->assertSame(6, GroupSettings::resolveHomepageId(' mitarbeit '));
        $this->assertNull(GroupSettings::resolveHomepageId('Hauskreise'), 'Eine abgewaehlte Homepage ist keine Hintertuer.');
        $this->assertNull(GroupSettings::resolveHomepageId('1'));
        $this->assertNull(GroupSettings::resolveHomepageId(''), 'Bei zwei angehakten waere jede Wahl geraten.');
    }

    public function testAHomepageNamedLikeANumberIsFoundByName(): void
    {
        ctp_test_set_option(GroupSettings::OPTION_KEY, ['homepages' => [
            9 => ['name' => '2026', 'hash' => 'AbC123', 'enabled' => true],
        ]]);

        $this->assertSame(9, GroupSettings::resolveHomepageId('2026'));
    }

    public function testWithoutAReferenceTheOnlyEnabledHomepageIsUsed(): void
    {
        $this->assertSame(6, GroupSettings::resolveHomepageId(''));
    }

    public function testTickingTheFirstHomepageReschedulesAndSyncsNow(): void
    {
        $this->assertSame(
            ['reschedule' => true, 'sync_now' => true],
            Installer::groupSettingsChange(null, ['homepages' => [9 => ['enabled' => true]], 'sync_interval' => 'daily'])
        );
    }

    /** Eine zweite Homepage aendert nichts am Zeitplan, braucht aber einen Lauf. */
    public function testTickingAnotherHomepageOnlySyncsNow(): void
    {
        $old = ['homepages' => [9 => ['enabled' => true], 6 => ['enabled' => false]], 'sync_interval' => 'daily'];
        $new = ['homepages' => [9 => ['enabled' => true], 6 => ['enabled' => true]], 'sync_interval' => 'daily'];

        $this->assertSame(['reschedule' => false, 'sync_now' => true], Installer::groupSettingsChange($old, $new));
    }

    public function testChangingTheIntervalOnlyReschedules(): void
    {
        $old = ['homepages' => [9 => ['enabled' => true]], 'sync_interval' => 'daily'];
        $new = ['homepages' => [9 => ['enabled' => true]], 'sync_interval' => 'weekly'];

        $this->assertSame(['reschedule' => true, 'sync_now' => false], Installer::groupSettingsChange($old, $new));
    }

    /** Die letzte abgewaehlt: kein Zeitplan mehr, aber ein Lauf, der aufraeumt. */
    public function testUntickingTheLastHomepageReschedulesAndSyncsNow(): void
    {
        $old = ['homepages' => [9 => ['enabled' => true]], 'sync_interval' => 'daily'];
        $new = ['homepages' => [9 => ['enabled' => false]], 'sync_interval' => 'daily'];

        $this->assertSame(['reschedule' => true, 'sync_now' => true], Installer::groupSettingsChange($old, $new));
    }

    /** Der Hash landet im Pfad; geprueft wird vor jedem Aufruf. */
    public function testClientRefusesAHashThatWouldLeaveThePath(): void
    {
        $this->expectException(RuntimeException::class);

        try {
            (new Client('https://musterkirche.church.tools', ''))->getGroupHomepage('../whoami');
        } finally {
            $this->assertSame([], ctp_test_http_calls());
        }
    }
}
