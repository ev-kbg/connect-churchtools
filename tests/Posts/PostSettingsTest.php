<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Tests\Posts;

use ChurchToolsPlugin\Db\Installer;
use ChurchToolsPlugin\Posts\PostSettings;
use ChurchToolsPlugin\Posts\PostGroupSettings;
use PHPUnit\Framework\TestCase;

final class PostSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        ctp_test_reset_options();
    }

    /** Ohne ausdrueckliches Einschalten fragt das Plugin ChurchTools nicht nach Beitraegen. */
    public function testSwitchedOffByDefault(): void
    {
        $this->assertFalse(PostSettings::isEnabled());
        $this->assertSame([
            'enabled' => false,
            'sync_interval' => 'hourly',
            'max_posts' => PostSettings::DEFAULT_MAX_POSTS,
        ], PostSettings::get());
    }

    /** Das versteckte Feld vor dem Kaestchen: „0" allein heisst aus, „0" und „1" heisst an. */
    public function testTheCheckboxAndItsHiddenTwin(): void
    {
        $this->assertTrue(PostSettings::sanitize(['enabled' => '1'])['enabled']);

        ctp_test_set_option(PostSettings::OPTION_KEY, ['enabled' => true]);
        $this->assertFalse(PostSettings::sanitize(['enabled' => '0'])['enabled']);
    }

    /** Ein fehlender Schluessel heisst „nicht abgeschickt", nicht „leeren". */
    public function testMissingKeysKeepTheStoredValue(): void
    {
        ctp_test_set_option(PostSettings::OPTION_KEY, ['enabled' => true, 'sync_interval' => 'daily', 'max_posts' => 80]);

        $this->assertSame(['enabled' => true, 'sync_interval' => 'daily', 'max_posts' => 80], PostSettings::sanitize([]));
        $this->assertSame(['enabled' => true, 'sync_interval' => 'daily', 'max_posts' => 80], PostSettings::sanitize(['sync_interval' => 'minutely']));
    }

    public function testAnUnknownStoredIntervalFallsBackToTheDefault(): void
    {
        ctp_test_set_option(PostSettings::OPTION_KEY, ['enabled' => '1', 'sync_interval' => 'yearly', 'max_posts' => 101, 'fremd' => 'x']);

        $this->assertSame([
            'enabled' => true,
            'sync_interval' => 'hourly',
            'max_posts' => PostSettings::DEFAULT_MAX_POSTS,
        ], PostSettings::get());
    }

    public function testMaxPostsCanBeSetFromOneToOneHundred(): void
    {
        $this->assertSame(1, PostSettings::sanitize(['max_posts' => '1'])['max_posts']);
        $this->assertSame(100, PostSettings::sanitize(['max_posts' => '100'])['max_posts']);

        ctp_test_set_option(PostSettings::OPTION_KEY, ['max_posts' => 70]);
        $this->assertSame(70, PostSettings::sanitize(['max_posts' => '101'])['max_posts']);
        $this->assertSame(70, PostSettings::sanitize(['max_posts' => '30.5'])['max_posts']);
    }

    /** Ein- und Ausschalten plant neu und laeuft sofort - beim Ausschalten raeumt der Lauf ab. */
    public function testSwitchingPlansAndRunsAtOnce(): void
    {
        $this->assertSame(
            ['reschedule' => true, 'sync_now' => true],
            Installer::postSettingsChange(['enabled' => false, 'sync_interval' => 'hourly'], ['enabled' => true, 'sync_interval' => 'hourly'])
        );
        $this->assertSame(
            ['reschedule' => true, 'sync_now' => true],
            Installer::postSettingsChange(['enabled' => true, 'sync_interval' => 'hourly'], ['enabled' => false, 'sync_interval' => 'hourly'])
        );
        $this->assertSame(
            ['reschedule' => true, 'sync_now' => true],
            Installer::postSettingsChange(null, ['enabled' => true, 'sync_interval' => 'hourly']),
            'Beim allerersten Speichern gibt es noch keinen alten Wert.'
        );
    }

    public function testChangingTheIntervalPlansAnewWithoutAnExtraRun(): void
    {
        $this->assertSame(
            ['reschedule' => true, 'sync_now' => false],
            Installer::postSettingsChange(['enabled' => true, 'sync_interval' => 'hourly'], ['enabled' => true, 'sync_interval' => 'daily'])
        );
        $this->assertSame(
            ['reschedule' => false, 'sync_now' => false],
            Installer::postSettingsChange(['enabled' => true, 'sync_interval' => 'daily'], ['enabled' => true, 'sync_interval' => 'daily'])
        );
    }

    public function testChangingTheMaxPostsLimitRunsSyncWhenEnabled(): void
    {
        $this->assertSame(
            ['reschedule' => false, 'sync_now' => true],
            Installer::postSettingsChange(
                ['enabled' => true, 'sync_interval' => 'hourly', 'max_posts' => 30],
                ['enabled' => true, 'sync_interval' => 'hourly', 'max_posts' => 100]
            )
        );
    }

    public function testGroupSettingsSanitizeAliasesColorsAndDisabledColors(): void
    {
        $this->assertSame([
            44 => ['alias' => 'Aktuelles', 'color' => '#123456'],
            31 => ['alias' => 'Jugend', 'color' => ''],
        ], PostGroupSettings::sanitize([
            44 => ['alias' => ' <b>Aktuelles</b> ', 'color' => '#123456', 'color_enabled' => '1'],
            31 => ['alias' => 'Jugend', 'color' => '#abcdef', 'color_enabled' => '0'],
            22 => ['alias' => '', 'color' => 'red'],
            'bad' => ['alias' => 'Ignoriert', 'color' => '#123456'],
        ]));
    }
}
