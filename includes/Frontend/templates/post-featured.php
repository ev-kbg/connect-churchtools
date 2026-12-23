<?php

/**
 * Hervorgehobene Beitraege ([ctp_posts layout="featured"]): je Beitrag eine
 * grosse Kachel, Bild neben dem Text - aufgebaut wie group-featured.php, mit
 * denselben Klassen. Gedacht fuer die neuesten ein, zwei Beitraege oben auf
 * einer Startseite. Ueberschreibbar durch eine Kopie unter
 * yourtheme/churchtools-plugin/post-featured.php.
 *
 * @var array $posts
 * @var array $args
 */

use ChurchToolsPlugin\Frontend\Icons;
use ChurchToolsPlugin\Frontend\PostDetailPage;

if (!defined('ABSPATH')) {
    exit;
}
?>
<div
    class="ctp-events ctp-groups ctp-groups--featured ctp-posts ctp-posts--featured <?php echo esc_attr($args['design_class']); ?>"
    style="<?php echo esc_attr($args['design_style']); ?>"
    data-ctp-post-limit="<?php echo (int) $args['limit']; ?>"
    data-ctp-post-paging="<?php echo $args['paging'] ? '1' : '0'; ?>"
>
    <?php if (empty($posts)) : ?>
        <p class="ctp-events__empty"><?php esc_html_e('Zurzeit gibt es keine Beiträge.', 'churchtools-plugin'); ?></p>
    <?php else : ?>
        <?php if ($args['finder']) : ?>
            <?php require CTP_PLUGIN_DIR . 'includes/Frontend/templates/partials/post-finder.php'; ?>
        <?php endif; ?>
        <div class="ctp-groups__features" role="list">
            <?php foreach ($posts as $index => $ctpPost) : ?>
                <?php $titleId = $args['instance'] . '-' . (int) $index; ?>
                <div class="ctp-events__cell" role="listitem" data-ctp-post-id="<?php echo (int) $ctpPost['group_id']; ?>">
                <article class="ctp-events__card<?php echo $args['click'] !== 'none' ? ' ctp-events__hero--clickable' : ''; ?> ctp-groups__feature ctp-posts__feature<?php echo $ctpPost['image_src'] === '' ? ' ctp-groups__feature--no-media' : ''; ?>"
                    <?php if ($ctpPost['group_color'] !== '') : ?>
                        style="--ctp-accent:<?php echo esc_attr($ctpPost['group_color']); ?>;"
                    <?php endif; ?>
                >
                    <?php if ($ctpPost['image_src'] !== '') : ?>
                        <div class="ctp-events__media ctp-groups__feature-media">
                            <img
                                src="<?php echo esc_url($ctpPost['image_src']); ?>"
                                <?php if ($ctpPost['image_srcset'] !== '') : ?>
                                    srcset="<?php echo esc_attr($ctpPost['image_srcset']); ?>"
                                    sizes="(min-width: 46rem) 40vw, 100vw"
                                <?php endif; ?>
                                alt=""
                                loading="lazy"
                                decoding="async"
                            />
                        </div>
                    <?php endif; ?>
                    <div class="ctp-events__content ctp-groups__feature-content">
                        <h3 class="ctp-events__title ctp-groups__feature-title">
                            <?php if ($args['click'] !== 'none') : ?>
                                <a class="ctp-events__card-trigger"
                                    <?php if ($args['click'] === 'popup') : ?>
                                        data-ctp-modal="1"
                                    <?php endif; ?>
                                    href="<?php echo esc_url($args['click'] === 'page' ? PostDetailPage::url((int) $ctpPost['id']) : $ctpPost['group_url']); ?>">
                            <?php endif; ?>
                            <span id="<?php echo esc_attr($titleId); ?>"><?php echo esc_html($ctpPost['title']); ?></span>
                            <?php if ($args['click'] !== 'none') : ?>
                                </a>
                            <?php endif; ?>
                        </h3>
                        <?php if ($ctpPost['date_label'] !== '') : ?>
                            <span class="ctp-events__meta-item ctp-events__meta-item--date">
                                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Icons:: returns fixed, hard-coded SVG markup with no request input (see Icons.php docblock). ?>
                                <?php echo Icons::calendar(); ?>
                                <?php echo esc_html($ctpPost['date_label']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($ctpPost['group_label'] !== '') : ?>
                            <span class="ctp-events__meta-item ctp-events__meta-item--group">
                                <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- see above. ?>
                                <?php echo Icons::person(); ?>
                                <?php echo esc_html($ctpPost['group_label']); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($ctpPost['feature_excerpt_html'] !== '') : ?>
                            <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- GroupListRenderer::featureExcerptHtml() runs the text through EventFormatter::descriptionHtml() (wp_kses() with its own allowlist, obfuscated mail addresses). ?>
                            <p class="ctp-events__excerpt"><?php echo $ctpPost['feature_excerpt_html']; ?></p>
                        <?php endif; ?>
                    </div>
                </article>
                <?php if ($args['click'] === 'popup') : ?>
                    <template class="ctp-events__detail-template"><?php require CTP_PLUGIN_DIR . 'includes/Frontend/templates/partials/post-detail.php'; ?></template>
                <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($args['paging']) : ?>
            <div class="ctp-events__more" hidden>
                <button type="button" class="ctp-events__load-more ctp-button" data-ctp-post-more hidden><?php esc_html_e('Weitere Beiträge laden', 'churchtools-plugin'); ?></button>
            </div>
        <?php endif; ?>
        <?php if ($args['click'] === 'popup') : ?>
            <?php require CTP_PLUGIN_DIR . 'includes/Frontend/templates/partials/modal.php'; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
