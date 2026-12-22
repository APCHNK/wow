<?php
/**
 * Posts -> Post Settings: everything that is the same in all blog articles.
 *
 * The article itself is plain text (paragraphs, headings, lists, quotes). The
 * site adds the service card, the video and the photo between the paragraphs
 * (wow_blog_place_blocks in inc/blog.php); what they show and after which
 * paragraph they stand is set here.
 */

add_action('acf/init', function () {
    if (!function_exists('acf_add_options_sub_page') || !function_exists('acf_add_local_field_group')) return;

    acf_add_options_sub_page([
        'page_title'      => 'Post Settings',
        'menu_title'      => 'Post Settings',
        'menu_slug'       => 'post-settings',
        'parent_slug'     => 'edit.php',
        'capability'      => 'edit_others_posts',
        'updated_message' => 'Post settings saved.',
    ]);

    $field = function ($name, $label, $type, $args = []) {
        return array_merge(['key' => 'field_blogset_' . $name, 'label' => $label, 'name' => 'blogset_' . $name, 'type' => $type], $args);
    };
    $tab = function ($name, $label) use ($field) {
        return $field('tab_' . $name, $label, 'tab', ['placement' => 'top']);
    };
    $show = function ($name) use ($field) {
        return $field($name . '_show', 'Show in articles', 'true_false', ['default_value' => 1, 'ui' => 1, 'wrapper' => ['width' => 50]]);
    };
    $after = function ($name, $number) use ($field) {
        return $field($name . '_after', 'After paragraph No.', 'number', ['default_value' => $number, 'min' => 1, 'step' => 1, 'wrapper' => ['width' => 50]]);
    };
    // the same text in both languages, side by side; an emptied field returns to the default text
    $text = function ($name, $label, $en, $ru, $args = []) use ($field) {
        return [
            $field($name . '_en', $label . ' (EN)', 'text', array_merge(['default_value' => $en, 'placeholder' => $en, 'wrapper' => ['width' => 50]], $args)),
            $field($name . '_ru', $label . ' (RU)', 'text', array_merge(['default_value' => $ru, 'placeholder' => $ru, 'wrapper' => ['width' => 50]], $args)),
        ];
    };

    acf_add_local_field_group([
        'key'    => 'group_blog_settings',
        'title'  => 'The same in every article',
        'fields' => array_merge(
            [
                $tab('card', 'Service card'),
                $field('card_note', '', 'message', ['message' => 'These blocks are added to every article by themselves. Only text paragraphs are counted: headings, lists and quotes are not. If an article has fewer paragraphs, the block goes after the last one.']),
                $show('card'),
                $after('card', 1),
                $field('card_page', 'Service page', 'post_object', [
                    'post_type' => ['project_catalog'], 'return_format' => 'id', 'allow_null' => 1, 'ui' => 1, 'wrapper' => ['width' => 50],
                    'instructions' => 'For articles that have no service page of their own. Empty: the card leads to WhatsApp.',
                ]),
                $field('card_tags', 'Tags', 'text', [
                    'wrapper' => ['width' => 50],
                    'instructions' => 'Comma separated, e.g. Weddings, Private, Corporate. For articles that have no tags of their own.',
                ]),
            ],
            $text('card_caption', 'Small line above the name', 'Planning a similar event?', 'Планируете похожее мероприятие?'),
            [
                $tab('video', 'Video'),
                $show('video'),
                $after('video', 3),
                $field('video_source', 'Which video', 'radio', [
                    'choices' => ['home' => 'The video of the home page ("Video Section" block)', 'own' => 'Another video'],
                    'default_value' => 'home', 'layout' => 'vertical',
                ]),
                $field('video_link', 'Another video', 'text', [
                    'instructions' => 'A YouTube or Vimeo link, or a Mux Playback ID.',
                    'conditional_logic' => [[['field' => 'field_blogset_video_source', 'operator' => '==', 'value' => 'own']]],
                ]),
                $tab('photo', 'Photo'),
                $show('photo'),
                $after('photo', 5),
                $field('photo_image', 'Photo', 'image', [
                    'return_format' => 'id', 'preview_size' => 'medium', 'mime_types' => 'jpg, jpeg, png, webp',
                    'instructions' => 'The same photo in every article. A horizontal one, at least 1600 px wide, looks best. Empty: no photo in the articles.',
                ]),
                $tab('texts', 'Byline and contacts'),
                $field('byline_name', 'Name under the title', 'text', ['default_value' => 'Golden5Event', 'placeholder' => 'Golden5Event', 'wrapper' => ['width' => 50]]),
                $field('whatsapp', 'WhatsApp number', 'text', [
                    'default_value' => '+34658574201', 'placeholder' => '+34658574201', 'wrapper' => ['width' => 50],
                    'instructions' => 'E-mail and phone are taken from the Footer settings.',
                ]),
            ],
            $text('byline_role', 'Line under the name', 'Luxury event planning & artist booking', 'Организация мероприятий и букинг артистов'),
            $text('contacts_service', 'Contacts title, article with a service page', '{service}: plan it with Golden5Event', '{service}: организуем вместе с Golden5Event', ['instructions' => '{service} is replaced with the name of the service page.']),
            $text('contacts_general', 'Contacts title, article without one', 'Plan your event with Golden5Event | Weddings, Private & Corporate Events in Europe', 'Организуйте мероприятие с Golden5Event | Свадьбы, частные и корпоративные события в Европе'),
            [
                $tab('list', 'Blog page'),
                $field('list_note', '', 'message', ['message' => 'Texts of the page with all articles (/blog/ and /ru/blog/). An emptied field returns to its default text.']),
            ],
            $text('list_title', 'Page title', 'Blog', 'Блог'),
            $text('list_lead', 'Line under the title', 'News, ideas and stories from the events we plan across Europe.', 'Новости, идеи и истории о мероприятиях, которые мы организуем по Европе.'),
            $text('list_read', 'Button of the newest article', 'Read', 'Читать'),
            $text('list_heading', 'Title above the other articles', 'Stay up to date', 'Будьте в курсе'),
            $text('list_subheading', 'Line under that title', 'The latest articles', 'Самые свежие статьи'),
            $text('list_count', 'Counter', 'Showing {shown} of {total} articles', 'Показано статей: {shown} из {total}', ['instructions' => '{shown} and {total} are replaced with the numbers. The counter and the button below appear from the 8th article.']),
            $text('list_more', 'Button that adds articles', 'Load more', 'Показать ещё'),
            $text('list_empty', 'When there are no articles', 'No articles yet.', 'Статей пока нет.')
        ),
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'post-settings']]],
    ]);
});

/** A value from Post Settings; the default of the field when nothing is saved or the field was emptied. */
function wow_blog_setting($name) {
    $field = function_exists('acf_get_field') ? acf_get_field('field_blogset_' . $name) : null;
    if (!$field) return '';
    $value = get_field($field['key'], 'option');
    return ($value === null || $value === '') ? ($field['default_value'] ?? '') : $value;
}

/** A text from Post Settings in the current language. */
function wow_blog_setting_text($name) {
    return (string) wow_blog_setting($name . wow_blog_t('_en', '_ru'));
}
