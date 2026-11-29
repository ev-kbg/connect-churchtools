<?php

declare(strict_types=1);

namespace ChurchToolsPlugin\Admin;

use ChurchToolsPlugin\Embed\EmbedSettings;
use ChurchToolsPlugin\Frontend\EmbedPage;

/**
 * Der Reiter „iFrame" unter „Einstellungen": iFrame-Seiten anlegen
 * und den Code zum Einbetten kopieren.
 */
final class EmbedTab
{
    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSetting']);
    }

    public function registerSetting(): void
    {
        register_setting(EmbedSettings::OPTION_GROUP, EmbedSettings::OPTION_KEY, [
            'type' => 'array',
            'sanitize_callback' => [EmbedSettings::class, 'sanitize'],
            'default' => EmbedSettings::defaults(),
        ]);
    }

    public static function render(): void
    {
        $settings = EmbedSettings::get();
        $rows = $settings['pages'];
        // Eine leere Zeile fuer die naechste Seite - so geht es ohne Skript.
        $rows[] = ['slug' => '', 'title' => '', 'content' => ''];
        $name = EmbedSettings::OPTION_KEY;
        ?>
        <form method="post" action="options.php" class="ctp-settings-form">
            <?php settings_fields(EmbedSettings::OPTION_GROUP); ?>
            <div class="ctp-panel">
                <h2><?php esc_html_e('iFrame-Seiten', 'churchtools-plugin'); ?></h2>
                <p class="description">
                    <?php esc_html_e('Eine iFrame-Seite zeigt nur die Elemente des Plugins – ohne Kopfbereich, Menü und Fußzeile des Themes. So lassen sich Termine, Gruppen und Beiträge per iFrame auf anderen Websites einbinden. Die Höhe des iFrames passt sich automatisch dem Inhalt an, wenn das Skript aus dem Einbettungscode mit eingebunden ist.', 'churchtools-plugin'); ?>
                </p>
                <table class="widefat striped ctp-borderless">
                    <thead>
                        <tr>
                            <th><?php esc_html_e('Titel', 'churchtools-plugin'); ?></th>
                            <th><?php esc_html_e('Adresse', 'churchtools-plugin'); ?></th>
                            <th><?php esc_html_e('Inhalt (Shortcodes)', 'churchtools-plugin'); ?></th>
                            <th><?php esc_html_e('Löschen', 'churchtools-plugin'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $row) : ?>
                            <?php $field = $name . '[pages][' . (int) $index . ']'; ?>
                            <tr>
                                <td>
                                    <input type="text" class="regular-text" name="<?php echo esc_attr($field . '[title]'); ?>" value="<?php echo esc_attr($row['title']); ?>" placeholder="<?php esc_attr_e('z. B. Termine', 'churchtools-plugin'); ?>" aria-label="<?php esc_attr_e('Titel', 'churchtools-plugin'); ?>">
                                </td>
                                <td>
                                    <code>/<?php echo esc_html(EmbedPage::PATH); ?>/</code>
                                    <input type="text" class="small-text" style="width:12em" name="<?php echo esc_attr($field . '[slug]'); ?>" value="<?php echo esc_attr($row['slug']); ?>" pattern="[a-z0-9\-]*" placeholder="<?php esc_attr_e('termine', 'churchtools-plugin'); ?>" aria-label="<?php esc_attr_e('Adresse', 'churchtools-plugin'); ?>">
                                </td>
                                <td>
                                    <textarea class="large-text code" rows="3" name="<?php echo esc_attr($field . '[content]'); ?>" placeholder="[ctp_events layout=&quot;grid&quot; columns=&quot;3&quot;]" aria-label="<?php esc_attr_e('Inhalt (Shortcodes)', 'churchtools-plugin'); ?>"><?php echo esc_textarea($row['content']); ?></textarea>
                                </td>
                                <td>
                                    <?php if ($row['slug'] !== '') : ?>
                                        <input type="checkbox" name="<?php echo esc_attr($field . '[delete]'); ?>" value="1" aria-label="<?php esc_attr_e('Löschen', 'churchtools-plugin'); ?>">
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="description">
                    <?php esc_html_e('Erlaubt sind die Shortcodes [ctp_events], [ctp_groups] und [ctp_posts] mit allen Attributen, auch mehrere untereinander. Andere Shortcodes werden auf iFrame-Seiten nicht ausgeführt. Ohne Adresse wird sie aus dem Titel gebildet. Für eine weitere Seite die leere Zeile ausfüllen und speichern.', 'churchtools-plugin'); ?>
                </p>
            </div>

            <?php if ($settings['pages'] !== []) : ?>
                <div class="ctp-panel">
                    <h2><?php esc_html_e('Einbettungscode', 'churchtools-plugin'); ?></h2>
                    <p class="description">
                        <?php esc_html_e('Diesen Code auf der anderen Website einfügen. Das Skript wird nur einmal pro Seite gebraucht, auch bei mehreren iFrames.', 'churchtools-plugin'); ?>
                    </p>
                    <ul class="ctp-shortcode-examples">
                        <?php foreach ($settings['pages'] as $page) : ?>
                            <?php $snippet = EmbedPage::snippet($page); ?>
                            <li>
                                <span class="ctp-shortcode-label">
                                    <?php echo esc_html($page['title']); ?>
                                    – <a href="<?php echo esc_url(EmbedPage::url($page['slug'])); ?>" target="_blank" rel="noopener"><?php esc_html_e('Seite öffnen', 'churchtools-plugin'); ?></a>
                                </span>
                                <code><?php echo esc_html($snippet); ?></code>
                                <button type="button" class="button button-small ctp-copy-shortcode" data-shortcode="<?php echo esc_attr($snippet); ?>">
                                    <?php esc_html_e('Kopieren', 'churchtools-plugin'); ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="ctp-panel">
                <h2><?php esc_html_e('Darstellung und Sicherheit', 'churchtools-plugin'); ?></h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ctp-embed-font"><?php esc_html_e('Schriftart', 'churchtools-plugin'); ?></label></th>
                        <td>
                            <input type="text" id="ctp-embed-font" class="large-text" name="<?php echo esc_attr($name . '[font_family]'); ?>" value="<?php echo esc_attr($settings['font_family']); ?>" placeholder="<?php echo esc_attr(EmbedSettings::DEFAULT_FONT); ?>">
                            <p class="description">
                                <?php esc_html_e('Ein iFrame erbt die Schrift der einbettenden Website nicht. Hier dieselbe Schriftliste wie dort eintragen, etwa „Open Sans, sans-serif“; die Schrift muss auf dem Gerät vorhanden sein. Leer = Systemschrift.', 'churchtools-plugin'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ctp-embed-origins"><?php esc_html_e('Erlaubte Websites', 'churchtools-plugin'); ?></label></th>
                        <td>
                            <textarea id="ctp-embed-origins" class="large-text code" rows="4" name="<?php echo esc_attr($name . '[allowed_origins]'); ?>" placeholder="https://www.example.org"><?php echo esc_textarea(implode("\n", $settings['allowed_origins'])); ?></textarea>
                            <p class="description">
                                <?php esc_html_e('Eine Adresse pro Zeile, etwa https://www.example.org oder https://*.example.org. Nur diese Websites dürfen die iFrame-Seiten einbetten. Leer = jede Website.', 'churchtools-plugin'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </div>
            <?php SettingsPage::renderSaveBar(); ?>
        </form>
        <?php
    }
}
