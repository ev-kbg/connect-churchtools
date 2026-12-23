<?php

/** @var array $args
 * @var array $ctpPost
 */

if (!defined('ABSPATH')) {
    exit;
}
$detailContext = 'page';
?>
<div class="ctp-events ctp-events--detail ctp-groups ctp-posts <?php echo esc_attr($args['design_class']); ?>"
    style="<?php echo esc_attr($args['design_style']); ?><?php echo $ctpPost['group_color'] !== '' ? '--ctp-accent:' . esc_attr($ctpPost['group_color']) . ';' : ''; ?>">
    <a class="ctp-events__back ctp-button" href="<?php echo esc_url(home_url('/')); ?>">&larr; <?php esc_html_e('Zur Startseite', 'churchtools-plugin'); ?></a>
    <?php require CTP_PLUGIN_DIR . 'includes/Frontend/templates/partials/post-detail.php'; ?>
</div>
