<?php
/**
 * Plugin Name: Koabana - Contact
 * Description: Formulaire de contact simple pour Koabana.
 * Version: 1.0.0
 * Author: Koabana
 * License: GPL v3
 * Contact: contact@david-legrand.fr
 * Text Domain: koabana-contact
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class KoabanaContact
{
    private const OPTION_KEY = 'koabana_contact_settings';
    private const NONCE_ACTION = 'koabana_contact_submit';
    private const NONCE_NAME = 'koabana_contact_nonce';

    public static function init(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_menu', [self::class, 'addSettingsPage']);
        add_shortcode('koabana_contact', [self::class, 'renderShortcode']);
    }

    /**
     * @return array<string, string>
     */
    private static function getSettings(): array
    {
        $defaults = [
            'recipient_email' => (string) get_option('admin_email', ''),
            'email_subject' => 'Nouveau message de contact - Koabana',
            'success_message' => 'Votre message a bien ete envoye.',
        ];

        $settings = get_option(self::OPTION_KEY, []);

        if (!is_array($settings)) {
            return $defaults;
        }

        return [
            'recipient_email' => isset($settings['recipient_email']) && is_string($settings['recipient_email'])
                ? sanitize_email($settings['recipient_email'])
                : $defaults['recipient_email'],
            'email_subject' => isset($settings['email_subject']) && is_string($settings['email_subject'])
                ? sanitize_text_field($settings['email_subject'])
                : $defaults['email_subject'],
            'success_message' => isset($settings['success_message']) && is_string($settings['success_message'])
                ? sanitize_text_field($settings['success_message'])
                : $defaults['success_message'],
        ];
    }

    /**
     * @param mixed $value
     * @return array<string, string>
     */
    public static function sanitizeSettings($value): array
    {
        $defaults = self::getSettings();

        if (!is_array($value)) {
            return $defaults;
        }

        return [
            'recipient_email' => isset($value['recipient_email']) && is_string($value['recipient_email'])
                ? sanitize_email($value['recipient_email'])
                : $defaults['recipient_email'],
            'email_subject' => isset($value['email_subject']) && is_string($value['email_subject'])
                ? sanitize_text_field($value['email_subject'])
                : $defaults['email_subject'],
            'success_message' => isset($value['success_message']) && is_string($value['success_message'])
                ? sanitize_text_field($value['success_message'])
                : $defaults['success_message'],
        ];
    }

    public static function registerSettings(): void
    {
        register_setting(
            'koabana_contact_settings_group',
            self::OPTION_KEY,
            [
                'type' => 'array',
                'sanitize_callback' => [self::class, 'sanitizeSettings'],
                'default' => self::getSettings(),
            ]
        );
    }

    public static function addSettingsPage(): void
    {
        add_options_page(
            'Koabana - Contact',
            'Koabana - Contact',
            'manage_options',
            'koabana-contact',
            [self::class, 'renderSettingsPage']
        );
    }

    public static function renderSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n\'avez pas l\'autorisation d\'acceder a cette page.');
        }

        $settings = self::getSettings();

        echo '<div class="wrap">';
        echo '<h1>Koabana - Contact</h1>';
        echo '<p>Reglages du formulaire de contact.</p>';
        echo '<div class="notice notice-info"><p><strong>Info module :</strong> Formulaire de contact simple avec envoi email et message de confirmation.</p><p><strong>Shortcode:</strong> <code>[koabana_contact]</code></p></div>';
        echo '<form method="post" action="options.php">';

        settings_fields('koabana_contact_settings_group');

        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-contact-recipient-email">Email destinataire</label></th>';
        echo '<td><input type="email" id="koabana-contact-recipient-email" name="' . esc_attr(self::OPTION_KEY) . '[recipient_email]" value="' . esc_attr($settings['recipient_email']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-contact-email-subject">Objet du mail</label></th>';
        echo '<td><input type="text" id="koabana-contact-email-subject" name="' . esc_attr(self::OPTION_KEY) . '[email_subject]" value="' . esc_attr($settings['email_subject']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-contact-success-message">Message de confirmation</label></th>';
        echo '<td><input type="text" id="koabana-contact-success-message" name="' . esc_attr(self::OPTION_KEY) . '[success_message]" value="' . esc_attr($settings['success_message']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '</tbody></table>';

        submit_button('Enregistrer les reglages');

        echo '</form>';
        echo '</div>';
    }

    /**
     * @param array<string, mixed> $atts
     */
    public static function renderShortcode(array $atts = []): string
    {
        $settings = self::getSettings();

        $result = self::handleSubmission($settings);

        $values = $result['values'];
        $errors = $result['errors'];
        $success = $result['success'];

        ob_start();
        ?>
        <div class="koabana-contact">
            <?php if ($success) : ?>
                <div class="koabana-contact__notice koabana-contact__notice--success">
                    <?php echo esc_html($settings['success_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (!$success && $errors !== []) : ?>
                <div class="koabana-contact__notice koabana-contact__notice--error">
                    <strong>Le formulaire contient des erreurs :</strong>
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?php echo esc_html($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$success) : ?>
                <form method="post" novalidate>
                    <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>

                    <div class="koabana-contact__grid">
                        <div class="field">
                            <label for="koabana_contact_last_name">Nom (obligatoire)</label>
                            <input type="text" id="koabana_contact_last_name" name="koabana_contact_last_name" value="<?php echo esc_attr($values['last_name']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_contact_first_name">Prenom (obligatoire)</label>
                            <input type="text" id="koabana_contact_first_name" name="koabana_contact_first_name" value="<?php echo esc_attr($values['first_name']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_contact_email">Mail (obligatoire)</label>
                            <input type="email" id="koabana_contact_email" name="koabana_contact_email" value="<?php echo esc_attr($values['email']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_contact_phone">Tel (optionnel)</label>
                            <input type="tel" id="koabana_contact_phone" name="koabana_contact_phone" value="<?php echo esc_attr($values['phone']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_contact_message">Message (obligatoire)</label>
                            <textarea id="koabana_contact_message" name="koabana_contact_message" required><?php echo esc_textarea($values['message']); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" name="koabana_contact_submit" value="1" class="koabana-contact__submit">
                        Envoyer
                    </button>
                </form>
            <?php endif; ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }

    /**
     * @param array<string, string> $settings
     * @return array{
     *     values: array<string, string>,
     *     errors: array<int, string>,
     *     success: bool
     * }
     */
    private static function handleSubmission(array $settings): array
    {
        $values = [
            'last_name' => '',
            'first_name' => '',
            'email' => '',
            'phone' => '',
            'message' => '',
        ];

        $errors = [];
        $success = false;

        if (!isset($_POST['koabana_contact_submit'])) {
            return [
                'values' => $values,
                'errors' => $errors,
                'success' => $success,
            ];
        }

        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce((string) $_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            $errors[] = 'La verification de securite a echoue.';

            return [
                'values' => $values,
                'errors' => $errors,
                'success' => false,
            ];
        }

        $values['last_name'] = isset($_POST['koabana_contact_last_name']) ? sanitize_text_field((string) $_POST['koabana_contact_last_name']) : '';
        $values['first_name'] = isset($_POST['koabana_contact_first_name']) ? sanitize_text_field((string) $_POST['koabana_contact_first_name']) : '';
        $values['email'] = isset($_POST['koabana_contact_email']) ? sanitize_email((string) $_POST['koabana_contact_email']) : '';
        $values['phone'] = isset($_POST['koabana_contact_phone']) ? sanitize_text_field((string) $_POST['koabana_contact_phone']) : '';
        $values['message'] = isset($_POST['koabana_contact_message']) ? sanitize_textarea_field((string) $_POST['koabana_contact_message']) : '';

        if ($values['last_name'] === '') {
            $errors[] = 'Le nom est obligatoire.';
        }

        if ($values['first_name'] === '') {
            $errors[] = 'Le prenom est obligatoire.';
        }

        if ($values['email'] === '' || !is_email($values['email'])) {
            $errors[] = 'Le mail est obligatoire et doit etre valide.';
        }

        if ($values['message'] === '') {
            $errors[] = 'Le message est obligatoire.';
        }

        if ($errors !== []) {
            return [
                'values' => $values,
                'errors' => $errors,
                'success' => false,
            ];
        }

        $recipient = $settings['recipient_email'] !== '' ? $settings['recipient_email'] : (string) get_option('admin_email', '');
        $subject = $settings['email_subject'];

        $body = self::buildEmailBody($values);

        $headers = [
            'Content-Type: text/plain; charset=UTF-8',
            'Reply-To: ' . $values['email'],
        ];

        $sent = wp_mail($recipient, $subject, $body, $headers);

        if (!$sent) {
            return [
                'values' => $values,
                'errors' => ['L\'envoi de l\'email a echoue.'],
                'success' => false,
            ];
        }

        return [
            'values' => [
                'last_name' => '',
                'first_name' => '',
                'email' => '',
                'phone' => '',
                'message' => '',
            ],
            'errors' => [],
            'success' => true,
        ];
    }

    /**
     * @param array<string, mixed> $values
     */
    private static function buildEmailBody(array $values): string
    {
        $optional = static function (mixed $value): string {
            if (!is_string($value)) {
                return 'Non renseigne';
            }

            $trimmed = trim($value);

            return $trimmed !== '' ? $trimmed : 'Non renseigne';
        };

        $lastName = isset($values['last_name']) && is_string($values['last_name']) ? trim($values['last_name']) : '';
        $firstName = isset($values['first_name']) && is_string($values['first_name']) ? trim($values['first_name']) : '';
        $email = isset($values['email']) && is_string($values['email']) ? trim($values['email']) : '';
        $message = isset($values['message']) && is_string($values['message']) ? trim($values['message']) : '';

        $lines = [
            'NOUVEAU CONTACT',
            str_repeat('=', 15),
            '',
            'Date : ' . wp_date('d/m/Y H:i'),
            'Site : ' . home_url('/'),
            '',
            'Nom : ' . ($lastName !== '' ? $lastName : 'Non renseigne'),
            'Prenom : ' . ($firstName !== '' ? $firstName : 'Non renseigne'),
            'Mail : ' . ($email !== '' ? $email : 'Non renseigne'),
            'Tel : ' . $optional($values['phone'] ?? null),
            '',
            'Message :',
            '----------',
            $message !== '' ? $message : 'Non renseigne',
        ];

        return implode("\n", $lines);
    }
}

KoabanaContact::init();
