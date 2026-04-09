<?php
/**
 * Plugin Name: Koabana - Admin Cleaner
 * Description: Masque certains menus de l’administration via une page de réglages.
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
 * Retourne la liste des menus pouvant être masqués.
 *
 * @return array<string, string>
 */
function koabana_admin_cleaner_get_menu_choices(): array
{
    return [
        'edit.php'                    => 'Articles',
        'upload.php'                  => 'Médias',
        'edit.php?post_type=page'     => 'Pages',
        'edit-comments.php'           => 'Commentaires',
        'elementor-home'              => 'Elementor',
        'wpseo_dashboard'             => 'Yoast SEO',
        'hello-elementor'             => 'Hello',
        'themes.php'                  => 'Apparence',
        'plugins.php'                 => 'Extensions',
        'users.php'                   => 'Utilisateurs',
        'tools.php'                   => 'Outils',
        'edit.php?post_type=acf-field-group' => 'ACF',
        'options-general.php'         => 'Réglages',
        'edit.php?post_type=faq'      => 'FAQ',
        'edit.php?post_type=slide'    => 'Slides',
        'edit.php?post_type=citation' => 'Citations',
        'options-general.php?page=koabana-images' => 'Koabana - Images',
        'options-general.php?page=koabana-contact' => 'Koabana - Contact',
        'options-general.php?page=koabana-premier-contact' => 'Koabana - Premier Contact',
    ];
}

/**
 * Enregistre les options du plugin.
 *
 * @return void
 */
function koabana_admin_cleaner_register_settings(): void
{
    register_setting(
        'koabana_admin_cleaner_settings_group',
        'koabana_admin_cleaner_hidden_menus',
        [
            'type'              => 'array',
            'sanitize_callback' => function ($value): array {
                if (!is_array($value)) {
                    return [];
                }

                return array_map('sanitize_text_field', $value);
            },
            'default' => [],
        ]
    );
}
add_action('admin_init', 'koabana_admin_cleaner_register_settings');

/**
 * Ajoute une page d'administration dédiée au plugin.
 *
 * @return void
 */
function koabana_admin_cleaner_add_admin_menu(): void
{
    add_menu_page(
        'Admin Cleaner',
        'Admin Cleaner',
        'manage_options',
        'koabana-admin-cleaner',
        'koabana_admin_cleaner_render_page',
        'dashicons-hidden',
        99
    );
}
add_action('admin_menu', 'koabana_admin_cleaner_add_admin_menu');

/**
 * Masque les menus cochés dans les réglages.
 *
 * @return void
 */
function koabana_admin_cleaner_hide_selected_menus(): void
{
    $hidden_menus = get_option('koabana_admin_cleaner_hidden_menus', []);

    if (!is_array($hidden_menus) || empty($hidden_menus)) {
        return;
    }

    foreach ($hidden_menus as $menu_slug) {
        if ($menu_slug === 'koabana-admin-cleaner') {
            continue;
        }

        if (preg_match('/^([^?]+)\?page=([^&]+)$/', $menu_slug, $matches) === 1) {
            remove_submenu_page($matches[1], $matches[2]);
            continue;
        }

        remove_menu_page($menu_slug);
    }
}
add_action('admin_menu', 'koabana_admin_cleaner_hide_selected_menus', 999);

/**
 * Affiche la page d'administration du plugin.
 *
 * @return void
 */
function koabana_admin_cleaner_render_page(): void
{
    if (!current_user_can('manage_options')) {
        wp_die('Vous n’avez pas l’autorisation d’accéder à cette page.');
    }

    $choices = koabana_admin_cleaner_get_menu_choices();
    $hidden_menus = get_option('koabana_admin_cleaner_hidden_menus', []);

    if (!is_array($hidden_menus)) {
        $hidden_menus = [];
    }

    echo '<div class="wrap">';
    echo '<h1>Îl’eau Chiens - Admin Cleaner</h1>';
    echo '<div class="notice notice-info"><p><strong>Info module :</strong> Permet de masquer des menus d\'administration WordPress selon vos besoins.</p></div>';

     koabana_admin_cleaner_render_plugin_updates();
    echo '<form method="post" action="options.php">';

    settings_fields('koabana_admin_cleaner_settings_group');

    echo '<table class="form-table" role="presentation">';
    echo '<tbody>';

    foreach ($choices as $slug => $label) {
        $checked = in_array($slug, $hidden_menus, true) ? 'checked="checked"' : '';

        echo '<tr>';
        echo '<th scope="row">' . esc_html($label) . '</th>';
        echo '<td>';
        echo '<label>';
        echo '<input type="checkbox" name="koabana_admin_cleaner_hidden_menus[]" value="' . esc_attr($slug) . '" ' . $checked . '>';
        echo ' Masquer ce menu';
        echo '</label>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';

    submit_button('Enregistrer');

    echo '</form>';

   
    echo '</div>';
}


/**
 * Affiche la liste des plugins ayant une mise à jour disponible.
 *
 * @return void
 */
function koabana_admin_cleaner_render_plugin_updates(): void
{
    require_once ABSPATH . 'wp-admin/includes/update.php';
    require_once ABSPATH . 'wp-admin/includes/plugin.php';

    wp_update_plugins();

    $updates = get_site_transient('update_plugins');

    echo '<h2>Mises à jour des extensions</h2>';

    if (
        !is_object($updates)
        || empty($updates->response)
        || !is_array($updates->response)
    ) {
        echo '<p>Aucune mise à jour d’extension disponible.</p>';
        return;
    }

    echo '<table class="widefat striped">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Extension</th>';
    echo '<th>Version actuelle</th>';
    echo '<th>Nouvelle version</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($updates->response as $plugin_file => $plugin_update) {
        $plugin_data = get_plugin_data(WP_PLUGIN_DIR . '/' . $plugin_file, false, false);

        echo '<tr>';
        echo '<td>' . esc_html($plugin_data['Name'] ?? $plugin_file) . '</td>';
        echo '<td>' . esc_html($plugin_data['Version'] ?? '-') . '</td>';
        echo '<td>' . esc_html($plugin_update->new_version ?? '-') . '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
}