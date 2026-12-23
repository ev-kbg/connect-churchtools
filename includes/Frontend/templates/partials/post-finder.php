<?php

/** @var array $args */

if (!defined('ABSPATH')) {
    exit;
}

?>
<div class="ctp-events__toolbar ctp-events__eventfinder">
    <div class="ctp-events__finder-row">
        <div class="ctp-events__finder-strip">
            <div class="ctp-events__finder-group" role="group" aria-label="<?php esc_attr_e('Gruppe', 'churchtools-plugin'); ?>">
                <button type="button" class="ctp-events__finder-btn ctp-events__finder-btn--active" data-ctp-post-group="" aria-pressed="true"><?php esc_html_e('Alle', 'churchtools-plugin'); ?></button>
                <?php foreach ($args['post_groups'] as $groupId => $group) : ?>
                    <button type="button" class="ctp-events__finder-btn<?php echo $group['color'] !== '' ? ' ctp-events__finder-btn--colored' : ''; ?>" data-ctp-post-group="<?php echo (int) $groupId; ?>" aria-pressed="false"
                        <?php if ($group['color'] !== '') : ?>
                            style="--ctp-accent:<?php echo esc_attr($group['color']); ?>;"
                        <?php endif; ?>
                    ><?php echo esc_html($group['name']); ?></button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="ctp-events__finder-scroll ctp-events__finder-scroll--prev" aria-label="<?php esc_attr_e('Vorherige Gruppen anzeigen', 'churchtools-plugin'); ?>" hidden><span aria-hidden="true">&lsaquo;</span></button>
            <button type="button" class="ctp-events__finder-scroll ctp-events__finder-scroll--next" aria-label="<?php esc_attr_e('Weitere Gruppen anzeigen', 'churchtools-plugin'); ?>" hidden><span aria-hidden="true">&rsaquo;</span></button>
        </div>
    </div>
</div>
