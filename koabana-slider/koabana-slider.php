<?php
/**
 * Plugin Name: Koabana - Sliders
 * Description: Gestion des sliders du site.
 * Version: 1.0.0
 * Author: David
 * License: GPL v3
 * Contact: contact@david-legrand.fr
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enregistre le type de contenu personnalisé "slider".
 *
 * @return void
 */



/*
function koabana_register_slider_cpt(): void
{
    $labels = [
        'name'               => 'Sliders',
        'singular_name'      => 'Slider',
        'menu_name'          => 'Sliders',
        'name_admin_bar'     => 'Slider',
        'add_new'            => 'Ajouter',
        'add_new_item'       => 'Ajouter un slider',
        'new_item'           => 'Nouveau slider',
        'edit_item'          => 'Modifier le slider',
        'view_item'          => 'Voir le slider',
        'all_items'          => 'Tous les sliders',
        'search_items'       => 'Rechercher des sliders',
        'not_found'          => 'Aucun slider trouvé',
        'not_found_in_trash' => 'Aucun slider dans la corbeille',
    ];

    register_post_type('slider', [
        'labels'        => $labels,
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_position' => 27,
        'menu_icon'     => 'dashicons-images-alt2',
        'supports'      => ['title'],
        'has_archive'   => false,
        'rewrite'       => false,
        'show_in_rest'  => true,
    ]);
}

add_action('init', 'koabana_register_slider_cpt');
*/

/**
 * Enregistre le type de contenu personnalisé "slide".
 *
 * @return void
 */
function koabana_register_slide_cpt(): void
{
    $labels = [
        'name'               => 'Slides',
        'singular_name'      => 'Slide',
        'menu_name'          => 'Slides',
        'name_admin_bar'     => 'Slide',
        'add_new'            => 'Ajouter',
        'add_new_item'       => 'Ajouter une slide',
        'new_item'           => 'Nouvelle slide',
        'edit_item'          => 'Modifier la slide',
        'view_item'          => 'Voir la slide',
        'all_items'          => 'Toutes les slides',
        'search_items'       => 'Rechercher des slides',
        'not_found'          => 'Aucune slide trouvée',
        'not_found_in_trash' => 'Aucune slide dans la corbeille',
    ];

    register_post_type('slide', [
        'labels'        => $labels,
        'public'        => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'menu_position' => 28,
        'menu_icon'     => 'dashicons-format-gallery',
        'supports'      => ['title', 'thumbnail'],
        'has_archive'   => false,
        'rewrite'       => false,
        'show_in_rest'  => true,
    ]);
}

add_action('init', 'koabana_register_slide_cpt');

/**
 * Enregistre la taxonomie de liaison entre les slides et les sliders.
 *
 * @return void
 */
function koabana_register_slider_taxonomy(): void
{
    $labels = [
        'name'              => 'Groupes de sliders',
        'singular_name'     => 'Groupe de slider',
        'search_items'      => 'Rechercher un groupe',
        'all_items'         => 'Tous les groupes',
        'edit_item'         => 'Modifier le groupe',
        'update_item'       => 'Mettre à jour le groupe',
        'add_new_item'      => 'Ajouter un groupe',
        'new_item_name'     => 'Nom du nouveau groupe',
        'menu_name'         => 'Groupes de sliders',
    ];

    register_taxonomy('slider_group', ['slide'], [
        'labels'        => $labels,
        'public'        => false,
        'show_ui'       => true,
        'show_admin_column' => true,
        'hierarchical'  => false,
        'show_in_rest'  => true,
        'rewrite'       => false,
    ]);
}

add_action('init', 'koabana_register_slider_taxonomy');


/**
 * Affiche un slider selon un groupe.
 *
 * @param array<string, string> $atts
 * @return string
 */
function koabana_slider_shortcode(array $atts = []): string
{
    $atts = shortcode_atts([
        'group' => '',
    ], $atts, 'koabana_slider');

    if (empty($atts['group'])) {
        return '';
    }

    $slides = get_posts([
        'post_type'      => 'slide',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'tax_query'      => [
            [
                'taxonomy' => 'slider_group',
                'field'    => 'slug',
                'terms'    => sanitize_title($atts['group']),
            ]
        ],
    ]);

    if (empty($slides)) {
        return '';
    }

    ob_start();
    ?>

    <div class="slider" data-slider>
        <div class="slider__track">

            <?php foreach ($slides as $slide) : ?>

                <?php
                $image_id = get_post_thumbnail_id($slide->ID);
                $image_url = wp_get_attachment_image_url($image_id, 'large');
                $alt = get_post_meta($image_id, '_wp_attachment_image_alt', true);
                ?>

                <div class="slider__slide">
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($alt); ?>">
                    <p class="slider__caption"><?php echo esc_html($slide->post_title); ?></p>
                </div>

            <?php endforeach; ?>

        </div>
    </div>

    <?php

    return ob_get_clean();
}

add_shortcode('koabana_slider', 'koabana_slider_shortcode');

/**
 * Affiche un rappel du shortcode sur les écrans Slides.
 *
 * @return void
 */
function koabana_slider_admin_shortcode_notice(): void
{
    if (!function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'slide') {
        return;
    }

    echo '<div class="notice notice-info"><p><strong>Info module :</strong> Gère des slides par groupe pour afficher des sliders sur le site.</p><p><strong>Shortcode:</strong> <code>[koabana_slider group="nom-du-groupe"]</code></p></div>';
}

add_action('admin_notices', 'koabana_slider_admin_shortcode_notice');