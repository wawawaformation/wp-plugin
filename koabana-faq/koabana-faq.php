<?php
/**
 * Plugin Name: Koabana - FAQ
 * Description: Gestion de la FAQ chiens et chats.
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
 * Enregistre le type de contenu personnalisé "faq".
 *
 * @return void
 */
function koabana_register_faq_cpt(): void
{
    $labels = [
        'name'               => 'FAQ',
        'singular_name'      => 'Question FAQ',
        'menu_name'          => 'FAQ',
        'name_admin_bar'     => 'FAQ',
        'add_new'            => 'Ajouter',
        'add_new_item'       => 'Ajouter une question',
        'new_item'           => 'Nouvelle question',
        'edit_item'          => 'Modifier la question',
        'view_item'          => 'Voir la question',
        'all_items'          => 'Toutes les questions',
        'search_items'       => 'Rechercher des questions',
        'not_found'          => 'Aucune question trouvée',
        'not_found_in_trash' => 'Aucune question dans la corbeille',
    ];

    register_post_type('faq', [
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_position'      => 26,
        'menu_icon'          => 'dashicons-editor-help',
        'supports'           => ['title', 'editor'],
        'has_archive'        => false,
        'rewrite'            => false,
        'show_in_rest'       => true,
    ]);
}

add_action('init', 'koabana_register_faq_cpt');


/**
 * Retourne la liste des questions/réponses de la FAQ.
 *
 * @param array<string, string> $atts Attributs du shortcode.
 * @return string
 */
function koabana_faq_shortcode(array $atts = []): string
{
    $faq_items = get_posts([
        'post_type'      => 'faq',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'menu_order',
        'order'          => 'ASC',
    ]);

    if (empty($faq_items)) {
        return '';
    }

    $output = '<div class="faq-list">';

    foreach ($faq_items as $faq_item) {
        $output .= sprintf(
            '<details class="faq-item"><summary class="faq-item__question">%s</summary><div class="faq-item__answer">%s</div></details>',
            esc_html($faq_item->post_title),
            apply_filters('the_content', $faq_item->post_content)
        );
    }

    $output .= '</div>';

    return $output;
}

add_shortcode('koabana_faq', 'koabana_faq_shortcode');

/**
 * Affiche un rappel du shortcode sur les écrans d'administration de la FAQ.
 *
 * @return void
 */
function koabana_faq_admin_shortcode_notice(): void
{
    if (!function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'faq') {
        return;
    }

    echo '<div class="notice notice-info"><p><strong>Info module :</strong> Gère une foire aux questions et affiche automatiquement les réponses publiées.</p><p><strong>Shortcode FAQ:</strong> <code>[koabana_faq]</code></p></div>';
}

add_action('admin_notices', 'koabana_faq_admin_shortcode_notice');

