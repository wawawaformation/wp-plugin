<?php
/**
 * Plugin Name: Koabana - Images
 * Description: Convertit automatiquement les images uploadées en WebP, limite la taille maximale et applique une qualité de compression configurable.
 * Version: 1.4.0
 * Author: Koabana
 * License: GPL v3
 * Contact: contact@david-legrand.fr
 * Text Domain: koabana-images
 */

if (!defined('ABSPATH')) {
    exit;
}

final class KoabanaImages
{
    private const OPTION_KEY = 'koabana_images_settings';
    private const DEFAULT_MAX_WIDTH = 1140;
    private const DEFAULT_MAX_HEIGHT = 600;
    private const DEFAULT_QUALITY = 40;

    public static function init(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_menu', [self::class, 'addSettingsPage']);

        add_filter('big_image_size_threshold', [self::class, 'filterBigImageThreshold'], 10, 4);
        add_filter('wp_editor_set_quality', [self::class, 'filterWebpQuality'], 10, 2);
        add_filter('image_editor_output_format', [self::class, 'forceWebpOutput']);
    }

    /**
     * @return array<string, int>
     */
    private static function getSettings(): array
    {
        $defaults = [
            'max_width' => self::DEFAULT_MAX_WIDTH,
            'max_height' => self::DEFAULT_MAX_HEIGHT,
            'quality' => self::DEFAULT_QUALITY,
        ];

        $settings = get_option(self::OPTION_KEY, []);

        if (!is_array($settings)) {
            return $defaults;
        }

        $maxWidth = isset($settings['max_width']) ? (int) $settings['max_width'] : self::DEFAULT_MAX_WIDTH;
        $maxHeight = isset($settings['max_height']) ? (int) $settings['max_height'] : self::DEFAULT_MAX_HEIGHT;
        $quality = isset($settings['quality']) ? (int) $settings['quality'] : self::DEFAULT_QUALITY;

        return [
            'max_width' => min(max($maxWidth, 100), 8000),
            'max_height' => min(max($maxHeight, 100), 8000),
            'quality' => min(max($quality, 10), 100),
        ];
    }

    /**
     * @param mixed $value
     * @return array<string, int>
     */
    public static function sanitizeSettings($value): array
    {
        $defaults = [
            'max_width' => self::DEFAULT_MAX_WIDTH,
            'max_height' => self::DEFAULT_MAX_HEIGHT,
            'quality' => self::DEFAULT_QUALITY,
        ];

        if (!is_array($value)) {
            return $defaults;
        }

        $maxWidth = isset($value['max_width']) ? (int) $value['max_width'] : $defaults['max_width'];
        $maxHeight = isset($value['max_height']) ? (int) $value['max_height'] : $defaults['max_height'];
        $quality = isset($value['quality']) ? (int) $value['quality'] : $defaults['quality'];

        return [
            'max_width' => min(max($maxWidth, 100), 8000),
            'max_height' => min(max($maxHeight, 100), 8000),
            'quality' => min(max($quality, 10), 100),
        ];
    }

    public static function registerSettings(): void
    {
        register_setting(
            'koabana_images_settings_group',
            self::OPTION_KEY,
            [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitizeSettings'],
                'default' => [
                    'max_width' => self::DEFAULT_MAX_WIDTH,
                    'max_height' => self::DEFAULT_MAX_HEIGHT,
                    'quality' => self::DEFAULT_QUALITY,
                ],
            ]
        );
    }

    public static function addSettingsPage(): void
    {
        add_options_page(
            'Îl\'eau Chiens - Images',
            'Îl\'eau Chiens - Images',
            'manage_options',
            'koabana-images',
            [self::class, 'renderSettingsPage']
        );
    }

    public static function renderSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas l\'autorisation d\'accéder à cette page.');
        }

        $settings = self::getSettings();

        echo '<div class="wrap">';
        echo '<h1>Îl\'eau Chiens - Images</h1>';
        echo '<p>Réglages de conversion automatique des images en WebP.</p>';
        echo '<div class="notice notice-info"><p><strong>Info module :</strong> Optimise automatiquement les images uploadées en WebP avec des limites de dimensions et un niveau de qualité configurable.</p></div>';
        echo '<form method="post" action="options.php">';

        settings_fields('koabana_images_settings_group');

        echo '<table class="form-table" role="presentation">';
        echo '<tbody>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-max-width">Largeur max (px)</label></th>';
        echo '<td>';
        echo '<input id="koabana-max-width" type="number" min="100" max="8000" name="' . esc_attr(self::OPTION_KEY) . '[max_width]" value="' . esc_attr((string) $settings['max_width']) . '" class="small-text">';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-max-height">Hauteur max (px)</label></th>';
        echo '<td>';
        echo '<input id="koabana-max-height" type="number" min="100" max="8000" name="' . esc_attr(self::OPTION_KEY) . '[max_height]" value="' . esc_attr((string) $settings['max_height']) . '" class="small-text">';
        echo '<p class="description">L’image garde ses proportions.</p>';
        echo '</td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-quality">Qualité WebP</label></th>';
        echo '<td>';
        echo '<input id="koabana-quality" type="number" min="10" max="100" name="' . esc_attr(self::OPTION_KEY) . '[quality]" value="' . esc_attr((string) $settings['quality']) . '" class="small-text">';
        echo '<p class="description">60 est un très bon compromis dans la plupart des cas.</p>';
        echo '</td>';
        echo '</tr>';

        echo '</tbody>';
        echo '</table>';

        submit_button('Enregistrer les réglages');

        echo '</form>';
        echo '</div>';
    }

    /**
     * Limite la taille des grandes images côté WordPress.
     *
     * @param int|false $threshold
     * @param array<string, mixed> $imagesize
     * @param string $file
     * @param int $attachmentId
     * @return int|false
     */
    public static function filterBigImageThreshold($threshold, array $imagesize, string $file, int $attachmentId)
    {
        $settings = self::getSettings();

        return max($settings['max_width'], $settings['max_height']);
    }

    /**
     * Force WordPress à enregistrer les images raster en WebP.
     *
     * @param array<string, string> $formats
     * @return array<string, string>
     */
    public static function forceWebpOutput(array $formats): array
    {
        $formats['image/jpeg'] = 'image/webp';
        $formats['image/png'] = 'image/webp';

        return $formats;
    }

    /**
     * Applique la qualité configurée pour les sorties WebP.
     *
     * @param int $quality
     * @param string $mimeType
     * @return int
     */
    public static function filterWebpQuality(int $quality, string $mimeType): int
    {
        if ($mimeType !== 'image/webp') {
            return $quality;
        }

        $settings = self::getSettings();

        return $settings['quality'];
    }
}

KoabanaImages::init();