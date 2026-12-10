<?php
/**
 * "Text + Image" section layout: title across the top; below it the text on
 * the left and the photo on the right, both starting at the same line.
 * On phones only the first paragraph sits next to the photo and the rest of
 * the text runs full width under them, so the description is split into a
 * lead paragraph and the rest. Nothing is printed while both the title and
 * the description are empty.
 */
$ti_title = trim((string) wow_field('text_image_title', ''));
$ti_desc  = trim((string) wow_field('text_image_desc', ''));
$ti_image = (int) wow_field('text_image_image', 0);
if ($ti_title === '' && $ti_desc === '') return;

$ti_lead = $ti_desc;
$ti_rest = '';
if (preg_match('~^\s*(<p\b[^>]*>.*?</p>)(.*)$~s', $ti_desc, $m)) {
    $ti_lead = $m[1];
    $ti_rest = trim($m[2]);
}
?>
<section class="catalog-text-image<?php echo $ti_image ? '' : ' catalog-text-image--no-image'; ?>">
    <?php if ($ti_title !== '') : ?>
    <h2 class="catalog-text-image-title"><?php echo esc_html($ti_title); ?></h2>
    <?php endif; ?>
    <?php if ($ti_desc !== '' || $ti_image) : ?>
    <div class="catalog-text-image-row">
        <?php if ($ti_lead !== '') : ?>
        <div class="catalog-text-image-desc catalog-text-image-lead"><?php echo wp_kses_post($ti_lead); ?></div>
        <?php endif; ?>
        <?php if ($ti_rest !== '') : ?>
        <div class="catalog-text-image-desc catalog-text-image-rest"><?php echo wp_kses_post($ti_rest); ?></div>
        <?php endif; ?>
        <?php if ($ti_image) : ?>
        <div class="catalog-text-image-img">
            <?php echo wp_get_attachment_image($ti_image, 'large', false, [
                'loading' => 'lazy',
                'alt'     => wow_alt(get_post_meta($ti_image, '_wp_attachment_image_alt', true), $ti_title, get_the_title()),
            ]); ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</section>
