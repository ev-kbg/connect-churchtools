<?php

/**
 * Eigene Gruppenseite (GroupDetailPage). Ueberschreibbar durch eine Kopie
 * unter yourtheme/churchtools-plugin/group-page.php.
 *
 * @var array $group
 * @var array $args
 * @var string $backUrl
 */

if (!defined('ABSPATH')) {
    exit;
}

$titleId = 'ctp-group-' . (int) $group['id'];
$detailContext = 'page';
?>
<div class="ctp-events ctp-events--detail ctp-groups <?php echo esc_attr($args['design_class']); ?>" style="<?php echo esc_attr($args['design_style']); ?>">
    <a class="ctp-events__back ctp-button" href="<?php echo esc_url($backUrl); ?>">&larr; <?php esc_html_e('Zurück', 'churchtools-plugin'); ?></a>
    <?php require CTP_PLUGIN_DIR . 'includes/Frontend/templates/partials/group-detail.php'; ?>
</div>
