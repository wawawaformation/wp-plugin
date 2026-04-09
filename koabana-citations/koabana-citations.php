<?php
/**
 * Plugin Name: Koabana - Citations
 * Description: Gestion des citations chiens et chats.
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
 * Enregistre le type de contenu personnalisé "citation".
 *
 * @return void
 */
function koabana_register_citation_cpt(): void
{
    $labels = [
        'name'               => 'Citations',
        'singular_name'      => 'Citation',
        'menu_name'          => 'Citations',
        'name_admin_bar'     => 'Citation',
        'add_new'            => 'Ajouter',
        'add_new_item'       => 'Ajouter une citation',
        'new_item'           => 'Nouvelle citation',
        'edit_item'          => 'Modifier la citation',
        'view_item'          => 'Voir la citation',
        'all_items'          => 'Toutes les citations',
        'search_items'       => 'Rechercher des citations',
        'not_found'          => 'Aucune citation trouvée',
        'not_found_in_trash' => 'Aucune citation dans la corbeille',
    ];

    register_post_type('citation', [
        'labels'             => $labels,
        'public'             => false,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'menu_position'      => 25,
        'menu_icon'          => 'dashicons-format-quote',
        'supports'           => ['title', 'editor'],
        'has_archive'        => false,
        'rewrite'            => false,
        'show_in_rest'       => true,
    ]);
}

add_action('init', 'koabana_register_citation_cpt');

/**
 * Enregistre la taxonomie "animal_type".
 *
 * @return void
 */
function koabana_register_animal_taxonomy(): void
{
    $labels = [
        'name'              => 'Types d’animal',
        'singular_name'     => 'Type d’animal',
        'search_items'      => 'Rechercher',
        'all_items'         => 'Tous les types',
        'edit_item'         => 'Modifier',
        'update_item'       => 'Mettre à jour',
        'add_new_item'      => 'Ajouter',
        'new_item_name'     => 'Nouveau type',
        'menu_name'         => 'Type d’animal',
    ];

    register_taxonomy('animal_type', ['citation'], [
        'labels'        => $labels,
        'hierarchical'  => false,
        'show_ui'       => true,
        'show_in_menu'  => true,
        'show_in_rest'  => true,
        'rewrite'       => false,
    ]);
}

add_action('init', 'koabana_register_animal_taxonomy');



/**
 * Retourne une citation aléatoire selon le type d'animal.
 *
 * @param array<string, string> $atts Attributs du shortcode.
 * @return string
 */
function koabana_random_quote_shortcode(array $atts = []): string
{
    $atts = shortcode_atts([
        'type' => 'random',
    ], $atts, 'animal_quote');

    $type = sanitize_title($atts['type']);
    $tax_query = [];

    if ($type !== '' && $type !== 'random') {
        $tax_query[] = [
            'taxonomy' => 'animal_type',
            'field'    => 'slug',
            'terms'    => $type,
        ];
    }

    $query_args = [
        'post_type'      => 'citation',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
    ];

    if (!empty($tax_query)) {
        $query_args['tax_query'] = $tax_query;
    }

    $quotes = get_posts($query_args);

    if (empty($quotes)) {
        return '';
    }

    $random_quote = $quotes[array_rand($quotes)];
    $excerpt = !empty($random_quote->post_excerpt) 
        ? $random_quote->post_excerpt 
        : wp_trim_words($random_quote->post_content, 30);

    return sprintf(
        '<div class="quote-block"><div class="quote-block__content">%s</div></div>',
        wp_kses_post($excerpt)
    );
}

add_shortcode('animal_quote', 'koabana_random_quote_shortcode');

/**
 * Affiche un rappel des shortcodes sur les écrans Citations.
 *
 * @return void
 */
function koabana_citations_admin_shortcode_notice(): void
{
    if (!function_exists('get_current_screen')) {
        return;
    }

    $screen = get_current_screen();

    if (!$screen || $screen->post_type !== 'citation') {
        return;
    }

    echo '<div class="notice notice-info"><p><strong>Info module :</strong> Gère des citations et permet d\'afficher une citation aléatoire selon le type d\'animal.</p><p><strong>Shortcodes:</strong> <code>[animal_quote]</code> (aléatoire) - <code>[animal_quote type="chien"]</code> ou <code>[animal_quote type="chat"]</code>.</p></div>';
}

add_action('admin_notices', 'koabana_citations_admin_shortcode_notice');