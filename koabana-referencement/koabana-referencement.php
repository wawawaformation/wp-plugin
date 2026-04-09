<?php
/**
 * Plugin Name: Koabana - Référencement
 * Description: Champs simples de référencement pour pages et articles.
 * Version: 1.0.2
 * Author: Koabana
 * License: GPL v3
 * Contact: contact@david-legrand.fr
 * Text Domain: koabana-referencement
 */

if (!defined('ABSPATH')) {
    exit;
}

define('KOABANA_META_GOOGLE_DESCRIPTION', '_koabana_google_description');
define('KOABANA_META_SOCIAL_TITLE', '_koabana_social_title');
define('KOABANA_META_SOCIAL_IMAGE', '_koabana_social_image');
define('KOABANA_META_SOCIAL_DESCRIPTION', '_koabana_social_description');

function koabana_referencement_is_supported_post_type(string $post_type) : bool
{
    return in_array($post_type, ['page', 'post'], true);
}

function koabana_referencement_get_meta_values(int $post_id) : array
{
    return [
        'google_description' => (string) get_post_meta($post_id, KOABANA_META_GOOGLE_DESCRIPTION, true),
        'social_title' => (string) get_post_meta($post_id, KOABANA_META_SOCIAL_TITLE, true),
        'social_image' => (string) get_post_meta($post_id, KOABANA_META_SOCIAL_IMAGE, true),
        'social_description' => (string) get_post_meta($post_id, KOABANA_META_SOCIAL_DESCRIPTION, true),
    ];
}

function koabana_referencement_update_meta_values(int $post_id, array $values) : void
{
    if (array_key_exists('google_description', $values)) {
        update_post_meta($post_id, KOABANA_META_GOOGLE_DESCRIPTION, sanitize_textarea_field((string) $values['google_description']));
    }

    if (array_key_exists('social_title', $values)) {
        update_post_meta($post_id, KOABANA_META_SOCIAL_TITLE, sanitize_text_field((string) $values['social_title']));
    }

    if (array_key_exists('social_description', $values)) {
        update_post_meta($post_id, KOABANA_META_SOCIAL_DESCRIPTION, sanitize_textarea_field((string) $values['social_description']));
    }

    if (array_key_exists('social_image', $values)) {
        $social_image = $values['social_image'];

        if (is_array($social_image)) {
            $social_image = isset($social_image['url']) ? (string) $social_image['url'] : '';
        }

        update_post_meta($post_id, KOABANA_META_SOCIAL_IMAGE, esc_url_raw((string) $social_image));
    }
}

function koabana_referencement_add_metabox() : void
{
    add_meta_box(
        'il\'eauchiens_referencement',
        'Référencement',
        'koabana_referencement_render_metabox',
        'page',
        'normal',
        'high'
    );

    add_meta_box(
        'il\'eauchiens_referencement',
        'Référencement',
        'koabana_referencement_render_metabox',
        'post',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes', 'koabana_referencement_add_metabox');

function koabana_referencement_enqueue_media($hook) : void
{
    if ($hook !== 'post.php' && $hook !== 'post-new.php') {
        return;
    }

    wp_enqueue_media();
}
add_action('admin_enqueue_scripts', 'koabana_referencement_enqueue_media');

function koabana_referencement_render_metabox($post) : void
{
    wp_nonce_field('koabana_referencement_save', 'koabana_referencement_nonce');

    $meta_values = koabana_referencement_get_meta_values((int) $post->ID);
    $google_description = $meta_values['google_description'];
    $social_title = $meta_values['social_title'];
    $social_image = $meta_values['social_image'];
    $social_description = $meta_values['social_description'];
    ?>
    <p>
        <label for="koabana_google_description"><strong>Description Google</strong></label><br>
        <textarea id="koabana_google_description" name="koabana_google_description" rows="4" style="width:100%;"><?php echo esc_textarea($google_description); ?></textarea>
    </p>

    <p>
        <label for="koabana_social_title"><strong>Titre pour les réseaux sociaux</strong></label><br>
        <input type="text" id="koabana_social_title" name="koabana_social_title" value="<?php echo esc_attr($social_title); ?>" style="width:100%;">
    </p>

    <p>
        <label for="koabana_social_description"><strong>Description pour les réseaux sociaux</strong></label><br>
        <textarea id="koabana_social_description" name="koabana_social_description" rows="4" style="width:100%;"><?php echo esc_textarea($social_description); ?></textarea>
    </p>

    <p>
        <label for="koabana_social_image"><strong>Image pour les réseaux sociaux</strong></label><br>
        <input type="text" id="koabana_social_image" name="koabana_social_image" value="<?php echo esc_attr($social_image); ?>" style="width:100%;">
    </p>

    <p>
        <button type="button" class="button" id="koabana_choose_image">Choisir une image</button>
        <button type="button" class="button" id="koabana_remove_image">Retirer l’image</button>
    </p>

    <div id="koabana_image_preview">
        <?php if (!empty($social_image)) : ?>
            <img src="<?php echo esc_url($social_image); ?>" alt="" style="max-width:300px;height:auto;">
        <?php endif; ?>
    </div>

    <script>
        jQuery(document).ready(function($) {
            var frame;

            $('#koabana_choose_image').on('click', function(e) {
                e.preventDefault();

                if (frame) {
                    frame.open();
                    return;
                }

                frame = wp.media({
                    title: 'Choisir une image',
                    button: {
                        text: 'Utiliser cette image'
                    },
                    multiple: false
                });

                frame.on('select', function() {
                    var attachment = frame.state().get('selection').first().toJSON();
                    $('#koabana_social_image').val(attachment.url);
                    $('#koabana_image_preview').html('<img src="' + attachment.url + '" alt="" style="max-width:300px;height:auto;">');
                });

                frame.open();
            });

            $('#koabana_remove_image').on('click', function(e) {
                e.preventDefault();
                $('#koabana_social_image').val('');
                $('#koabana_image_preview').html('');
            });
        });
    </script>
    <?php
}

function koabana_referencement_save_metabox($post_id) : void
{
    if (!isset($_POST['koabana_referencement_nonce'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['koabana_referencement_nonce'], 'koabana_referencement_save')) {
        return;
    }

    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $post_type = get_post_type($post_id);

    if (!is_string($post_type) || !koabana_referencement_is_supported_post_type($post_type)) {
        return;
    }

    koabana_referencement_update_meta_values(
        $post_id,
        [
            'google_description' => $_POST['koabana_google_description'] ?? '',
            'social_title' => $_POST['koabana_social_title'] ?? '',
            'social_description' => $_POST['koabana_social_description'] ?? '',
            'social_image' => $_POST['koabana_social_image'] ?? '',
        ]
    );
}
add_action('save_post', 'koabana_referencement_save_metabox');

function koabana_referencement_register_elementor_controls($document) : void
{
    if (!class_exists('\Elementor\Controls_Manager') || !method_exists($document, 'get_main_id')) {
        return;
    }

    $post_id = (int) $document->get_main_id();

    if ($post_id <= 0) {
        return;
    }

    $post_type = get_post_type($post_id);

    if (!is_string($post_type) || !koabana_referencement_is_supported_post_type($post_type)) {
        return;
    }

    $meta_values = koabana_referencement_get_meta_values($post_id);

    $document->start_controls_section(
        'koabana_referencement_settings',
        [
            'label' => 'Référencement',
            'tab' => \Elementor\Controls_Manager::TAB_SETTINGS,
        ]
    );

    $document->add_control(
        'koabana_google_description',
        [
            'label' => 'Description Google',
            'description' => 'Conseil: visez environ 140 a 160 caracteres.',
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'default' => $meta_values['google_description'],
           
        ]
    );

    $document->add_control(
        'koabana_social_title',
        [
            'label' => 'Titre pour les réseaux sociaux',
            'type' => \Elementor\Controls_Manager::TEXT,
            'default' => $meta_values['social_title'],
            'label_block' => true,
            'description' => 'Conseil: vise environ 50 a 60 caracteres.',
        ]
    );

    $document->add_control(
        'koabana_social_description',
        [
            'label' => 'Description pour les réseaux sociaux',
            'type' => \Elementor\Controls_Manager::TEXTAREA,
            'default' => $meta_values['social_description'],
            'description' => 'Conseil: visez environ 120 a 200 caracteres.',
        ]
    );

    $document->add_control(
        'koabana_social_image',
        [
            'label' => 'Image pour les réseaux sociaux',
            'type' => \Elementor\Controls_Manager::MEDIA,
            'media_types' => ['image'],
            'default' => [
                'url' => $meta_values['social_image'],
            ],
        ]
    );

    $document->end_controls_section();
}
add_action('elementor/documents/register_controls', 'koabana_referencement_register_elementor_controls');

function koabana_referencement_save_elementor_controls($document, array $data) : void
{
    if (!method_exists($document, 'get_main_id') || empty($data['settings']) || !is_array($data['settings'])) {
        return;
    }

    $post_id = (int) $document->get_main_id();

    if ($post_id <= 0) {
        return;
    }

    $post_type = get_post_type($post_id);

    if (!is_string($post_type) || !koabana_referencement_is_supported_post_type($post_type)) {
        return;
    }

    $settings = $data['settings'];
    $meta_values = [];

    if (array_key_exists('koabana_google_description', $settings)) {
        $meta_values['google_description'] = $settings['koabana_google_description'];
    }

    if (array_key_exists('koabana_social_title', $settings)) {
        $meta_values['social_title'] = $settings['koabana_social_title'];
    }

    if (array_key_exists('koabana_social_description', $settings)) {
        $meta_values['social_description'] = $settings['koabana_social_description'];
    }

    if (array_key_exists('koabana_social_image', $settings)) {
        $meta_values['social_image'] = $settings['koabana_social_image'];
    }

    if (empty($meta_values)) {
        return;
    }

    koabana_referencement_update_meta_values($post_id, $meta_values);
}
add_action('elementor/document/after_save', 'koabana_referencement_save_elementor_controls', 10, 2);

function koabana_referencement_get_excerpt($post_id) : string
{
    $excerpt = get_the_excerpt($post_id);

    if (!empty($excerpt)) {
        return wp_trim_words(wp_strip_all_tags($excerpt), 30, '...');
    }

    $post = get_post($post_id);

    if (!$post) {
        return '';
    }

    return wp_trim_words(wp_strip_all_tags($post->post_content), 30, '...');
}

function koabana_referencement_output_meta_tags() : void
{
    if (!is_singular()) {
        return;
    }

    global $post;

    if (!$post) {
        return;
    }

    $post_id = $post->ID;

    $meta_values = koabana_referencement_get_meta_values($post_id);
    $google_description = $meta_values['google_description'];
    $social_title = $meta_values['social_title'];
    $social_image = $meta_values['social_image'];
    $social_description = $meta_values['social_description'];

    if (empty($google_description)) {
        $google_description = koabana_referencement_get_excerpt($post_id);
    }

    if (empty($social_title)) {
        $social_title = get_the_title($post_id);
    }

    if (empty($social_description)) {
        $social_description = !empty($google_description) ? $google_description : koabana_referencement_get_excerpt($post_id);
    }

    if (empty($social_image)) {
        $social_image = get_the_post_thumbnail_url($post_id, 'full');
    }

    $url = get_permalink($post_id);

    echo "\n<!-- Koabana - Référencement -->\n";

    if (!empty($google_description)) {
        echo '<meta name="description" content="' . esc_attr($google_description) . '">' . "\n";
    }

    if (!empty($social_title)) {
        echo '<meta property="og:title" content="' . esc_attr($social_title) . '">' . "\n";
        echo '<meta name="twitter:title" content="' . esc_attr($social_title) . '">' . "\n";
    }

    if (!empty($social_description)) {
        echo '<meta property="og:description" content="' . esc_attr($social_description) . '">' . "\n";
        echo '<meta name="twitter:description" content="' . esc_attr($social_description) . '">' . "\n";
    }

    if (!empty($social_image)) {
        echo '<meta property="og:image" content="' . esc_url($social_image) . '">' . "\n";
        echo '<meta name="twitter:image" content="' . esc_url($social_image) . '">' . "\n";
    }

    if (!empty($url)) {
        echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    }

    echo '<meta property="og:type" content="article">' . "\n";
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
}
add_action('wp_head', 'koabana_referencement_output_meta_tags', 1);