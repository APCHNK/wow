<?php
/**
 * 404: real "not found" status with a way back into the site's services.
 */
get_header();
$is_ru = function_exists('pll_current_language') && pll_current_language() === 'ru';
$services = get_posts([
    'post_type'   => 'project_catalog',
    'post_status' => 'publish',
    'post_parent' => 0,
    'numberposts' => -1,
    'orderby'     => 'menu_order title',
    'order'       => 'ASC',
    'lang'        => $is_ru ? 'ru' : 'en',
]);
?>
<main class="page-content not-found">
    <div class="not-found-inner">
        <h1><?php echo $is_ru ? 'Страница не найдена' : 'Page not found'; ?></h1>
        <p><?php echo $is_ru
            ? 'Такой страницы нет или она была перемещена. Выберите услугу или вернитесь на главную.'
            : 'This page does not exist or has moved. Choose a service below or go back to the home page.'; ?></p>
        <?php if ($services) : ?>
            <ul class="not-found-links">
                <?php foreach ($services as $s) : ?>
                    <li><a href="<?php echo esc_url(get_permalink($s)); ?>"><?php echo esc_html(get_the_title($s)); ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p><a class="not-found-home" href="<?php echo esc_url(function_exists('pll_home_url') ? pll_home_url() : home_url('/')); ?>"><?php echo $is_ru ? 'На главную' : 'Home page'; ?></a></p>
    </div>
</main>
<?php
get_footer();
