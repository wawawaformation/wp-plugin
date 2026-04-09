<?php
/**
 * Plugin Name: Koabana - Premier Contact
 * Description: Formulaire de premier contact pour les clients de L'il'eau Chiens.
 * Version: 1.0.0
 * Author: Koabana
 * License: GPL v3
 * Contact: contact@david-legrand.fr
 * Text Domain: koabana-premier-contact
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

final class KoabanaPremierContact
{
    private const OPTION_KEY = 'koabana_premier_contact_settings';
    private const NONCE_ACTION = 'koabana_premier_contact_submit';
    private const NONCE_NAME = 'koabana_premier_contact_nonce';
    private const MAX_FILE_SIZE = 4_000_000;

    public static function init(): void
    {
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('admin_menu', [self::class, 'addSettingsPage']);
        add_shortcode('koabana_premier_contact', [self::class, 'renderShortcode']);
    }

    /**
     * @return array<string, string>
     */
    private static function getSettings(): array
    {
        $defaults = [
            'recipient_email' => (string) get_option('admin_email', ''),
            'email_subject' => 'Nouveau premier contact - L\'il’eau Chiens',
            'success_message' => 'Votre formulaire a bien été envoyé.',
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
            'koabana_premier_contact_settings_group',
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
            'Koabana - Premier Contact',
            'Koabana - Premier Contact',
            'manage_options',
            'koabana-premier-contact',
            [self::class, 'renderSettingsPage']
        );
    }

    public static function renderSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die('Vous n’avez pas l’autorisation d’accéder à cette page.');
        }

        $settings = self::getSettings();

        echo '<div class="wrap">';
        echo '<h1>Koabana - Premier Contact</h1>';
        echo '<p>Réglages du formulaire de premier contact.</p>';
        echo '<div class="notice notice-info"><p><strong>Info module :</strong> Formulaire de premier contact avancé avec champs détaillés et pièce jointe.</p><p><strong>Shortcode:</strong> <code>[koabana_premier_contact]</code></p></div>';
        echo '<form method="post" action="options.php">';

        settings_fields('koabana_premier_contact_settings_group');

        echo '<table class="form-table" role="presentation"><tbody>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-recipient-email">Email destinataire</label></th>';
        echo '<td><input type="email" id="koabana-recipient-email" name="' . esc_attr(self::OPTION_KEY) . '[recipient_email]" value="' . esc_attr($settings['recipient_email']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-email-subject">Objet du mail</label></th>';
        echo '<td><input type="text" id="koabana-email-subject" name="' . esc_attr(self::OPTION_KEY) . '[email_subject]" value="' . esc_attr($settings['email_subject']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '<tr>';
        echo '<th scope="row"><label for="koabana-success-message">Message de confirmation</label></th>';
        echo '<td><input type="text" id="koabana-success-message" name="' . esc_attr(self::OPTION_KEY) . '[success_message]" value="' . esc_attr($settings['success_message']) . '" class="regular-text"></td>';
        echo '</tr>';

        echo '</tbody></table>';

        submit_button('Enregistrer les réglages');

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
        <div class="koabana-premier-contact">
            <?php if ($success) : ?>
                <div class="koabana-premier-contact__notice koabana-premier-contact__notice--success">
                    <?php echo esc_html($settings['success_message']); ?>
                </div>
            <?php endif; ?>

            <?php if (!$success && $errors !== []) : ?>
                <div class="koabana-premier-contact__notice koabana-premier-contact__notice--error">
                    <strong>Le formulaire contient des erreurs :</strong>
                    <ul>
                        <?php foreach ($errors as $error) : ?>
                            <li><?php echo esc_html($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$success) : ?>
                <form method="post" enctype="multipart/form-data" novalidate>
                    <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>

                    <div class="koabana-premier-contact__grid">
                        <div class="field">
                            <label for="koabana_owner_first_name">Votre prénom (obligatoire)</label>
                            <input type="text" id="koabana_owner_first_name" name="koabana_owner_first_name" value="<?php echo esc_attr($values['owner_first_name']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_owner_last_name">Votre nom (obligatoire)</label>
                            <input type="text" id="koabana_owner_last_name" name="koabana_owner_last_name" value="<?php echo esc_attr($values['owner_last_name']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_animal_name">Prénom de l’animal (obligatoire)</label>
                            <input type="text" id="koabana_animal_name" name="koabana_animal_name" value="<?php echo esc_attr($values['animal_name']); ?>" required>
                        </div>

                        <div class="field">
                            <label>Type d’animal (obligatoire)</label>
                            <div>
                                <input type="radio" id="koabana_animal_type_dog" name="koabana_animal_type" value="Chien" <?php checked($values['animal_type'], 'Chien'); ?>>
                                <label for="koabana_animal_type_dog">Chien</label>
                                <input type="radio" id="koabana_animal_type_cat" name="koabana_animal_type" value="Chat" <?php checked($values['animal_type'], 'Chat'); ?>>
                                <label for="koabana_animal_type_cat">Chat</label>
                            </div>
                        </div>

                        <div class="field">
                            <label for="koabana_email">Email (obligatoire)</label>
                            <input type="email" id="koabana_email" name="koabana_email" value="<?php echo esc_attr($values['email']); ?>" required>
                        </div>

                        <div class="field">
                            <label for="koabana_phone">Téléphone (optionnel)</label>
                            <input type="tel" id="koabana_phone" name="koabana_phone" value="<?php echo esc_attr($values['phone']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_breed">Race (optionnel)</label>
                            <input type="text" id="koabana_breed" name="koabana_breed" value="<?php echo esc_attr($values['breed']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_size_weight">Taille ou poids (optionnel)</label>
                            <input type="text" id="koabana_size_weight" name="koabana_size_weight" value="<?php echo esc_attr($values['size_weight']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_hair_type">Type de poils (optionnel)</label>
                            <input type="text" id="koabana_hair_type" name="koabana_hair_type" value="<?php echo esc_attr($values['hair_type']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_character">Caractère (optionnel)</label>
                            <input type="text" id="koabana_character" name="koabana_character" value="<?php echo esc_attr($values['character']); ?>">
                        </div>

                        <div class="field">
                            <label for="koabana_message">Message (obligatoire)</label>
                            <textarea id="koabana_message" name="koabana_message" required><?php echo esc_textarea($values['message']); ?></textarea>
                        </div>

                        <div class="field">
                            <label for="koabana_image">Image en pièce jointe (optionnel)</label>
                            <input type="file" id="koabana_image" name="koabana_image" accept=".jpg,.jpeg,.png,.webp">
                            <small>Formats autorisés : jpg, jpeg, png, webp. Taille max : 4 Mo.</small>
                        </div>
                    </div>

                    <button type="submit" name="koabana_premier_contact_submit" value="1" class="koabana-premier-contact__submit">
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
            'owner_first_name' => '',
            'owner_last_name' => '',
            'animal_name' => '',
            'animal_type' => '',
            'email' => '',
            'phone' => '',
            'breed' => '',
            'size_weight' => '',
            'hair_type' => '',
            'character' => '',
            'message' => '',
        ];

        $errors = [];
        $success = false;

        if (!isset($_POST['koabana_premier_contact_submit'])) {
            return [
                'values' => $values,
                'errors' => $errors,
                'success' => $success,
            ];
        }

        if (!isset($_POST[self::NONCE_NAME]) || !wp_verify_nonce((string) $_POST[self::NONCE_NAME], self::NONCE_ACTION)) {
            $errors[] = 'La vérification de sécurité a échoué.';
            return [
                'values' => $values,
                'errors' => $errors,
                'success' => false,
            ];
        }

    $values['owner_first_name'] = isset($_POST['koabana_owner_first_name']) ? sanitize_text_field((string) $_POST['koabana_owner_first_name']) : '';
    $values['owner_last_name'] = isset($_POST['koabana_owner_last_name']) ? sanitize_text_field((string) $_POST['koabana_owner_last_name']) : '';
        $values['animal_name'] = isset($_POST['koabana_animal_name']) ? sanitize_text_field((string) $_POST['koabana_animal_name']) : '';
        $values['animal_type'] = isset($_POST['koabana_animal_type']) ? sanitize_text_field((string) $_POST['koabana_animal_type']) : '';
        $values['email'] = isset($_POST['koabana_email']) ? sanitize_email((string) $_POST['koabana_email']) : '';
        $values['phone'] = isset($_POST['koabana_phone']) ? sanitize_text_field((string) $_POST['koabana_phone']) : '';
        $values['breed'] = isset($_POST['koabana_breed']) ? sanitize_text_field((string) $_POST['koabana_breed']) : '';
        $values['size_weight'] = isset($_POST['koabana_size_weight']) ? sanitize_text_field((string) $_POST['koabana_size_weight']) : '';
        $values['hair_type'] = isset($_POST['koabana_hair_type']) ? sanitize_text_field((string) $_POST['koabana_hair_type']) : '';
        $values['character'] = isset($_POST['koabana_character']) ? sanitize_text_field((string) $_POST['koabana_character']) : '';
        $values['message'] = isset($_POST['koabana_message']) ? sanitize_textarea_field((string) $_POST['koabana_message']) : '';

        if ($values['owner_first_name'] === '') {
            $errors[] = 'Votre prénom est obligatoire.';
        }

        if ($values['owner_last_name'] === '') {
            $errors[] = 'Votre nom est obligatoire.';
        }

        if ($values['animal_name'] === '') {
            $errors[] = 'Le prénom de l’animal est obligatoire.';
        }

        if (!in_array($values['animal_type'], ['Chien', 'Chat'], true)) {
            $errors[] = 'Le type d’animal est obligatoire.';
        }

        if ($values['email'] === '' || !is_email($values['email'])) {
            $errors[] = 'L’email est obligatoire et doit être valide.';
        }

        if ($values['message'] === '') {
            $errors[] = 'Le message est obligatoire.';
        }

        $attachmentPath = null;

        if (isset($_FILES['koabana_image']) && is_array($_FILES['koabana_image'])) {
            $file = $_FILES['koabana_image'];

            if (
                isset($file['error']) &&
                (int) $file['error'] !== UPLOAD_ERR_NO_FILE
            ) {
                $uploadResult = self::handleUploadedFile($file);

                if (isset($uploadResult['error'])) {
                    $errors[] = $uploadResult['error'];
                } elseif (isset($uploadResult['file']) && is_string($uploadResult['file'])) {
                    $attachmentPath = $uploadResult['file'];
                }
            }
        }

        if ($errors !== []) {
            if ($attachmentPath !== null && file_exists($attachmentPath)) {
                wp_delete_file($attachmentPath);
            }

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

        $attachments = [];

        if ($attachmentPath !== null) {
            $attachments[] = $attachmentPath;
        }

        $sent = wp_mail($recipient, $subject, $body, $headers, $attachments);

        if ($attachmentPath !== null && file_exists($attachmentPath)) {
            wp_delete_file($attachmentPath);
        }

        if (!$sent) {
            return [
                'values' => $values,
                'errors' => ['L’envoi de l’email a échoué.'],
                'success' => false,
            ];
        }

        return [
            'values' => [
                'owner_first_name' => '',
                'owner_last_name' => '',
                'animal_name' => '',
                'animal_type' => '',
                'email' => '',
                'phone' => '',
                'breed' => '',
                'size_weight' => '',
                'hair_type' => '',
                'character' => '',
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
                return 'Non renseigné';
            }

            $trimmed = trim($value);

            return $trimmed !== '' ? $trimmed : 'Non renseigné';
        };

        $ownerFirstName = isset($values['owner_first_name']) && is_string($values['owner_first_name'])
            ? trim($values['owner_first_name'])
            : '';
        $ownerLastName = isset($values['owner_last_name']) && is_string($values['owner_last_name'])
            ? trim($values['owner_last_name'])
            : '';
        $animalName = isset($values['animal_name']) && is_string($values['animal_name'])
            ? trim($values['animal_name'])
            : '';
        $animalType = isset($values['animal_type']) && is_string($values['animal_type'])
            ? trim($values['animal_type'])
            : '';
        $email = isset($values['email']) && is_string($values['email'])
            ? trim($values['email'])
            : '';
        $message = isset($values['message']) && is_string($values['message'])
            ? trim($values['message'])
            : '';

        $lines = [
            'NOUVEAU PREMIER CONTACT',
            str_repeat('=', 24),
            '',
            'Date : ' . wp_date('d/m/Y H:i'),
            'Site : ' . home_url('/'),
            '',
            'PROPRIETAIRE',
            '------------',
            'Prenom : ' . ($ownerFirstName !== '' ? $ownerFirstName : 'Non renseigne'),
            'Nom : ' . ($ownerLastName !== '' ? $ownerLastName : 'Non renseigne'),
            'Email : ' . ($email !== '' ? $email : 'Non renseigne'),
            'Telephone : ' . $optional($values['phone'] ?? null),
            '',
            'ANIMAL',
            '------',
            'Prenom : ' . ($animalName !== '' ? $animalName : 'Non renseigne'),
            'Type : ' . ($animalType !== '' ? $animalType : 'Non renseigne'),
            'Race : ' . $optional($values['breed'] ?? null),
            'Taille ou poids : ' . $optional($values['size_weight'] ?? null),
            'Type de poils : ' . $optional($values['hair_type'] ?? null),
            'Caractere : ' . $optional($values['character'] ?? null),
            '',
            'Message :',
            '----------',
            $message !== '' ? $message : 'Non renseigne',
        ];

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $file
     * @return array<string, string>
     */
    private static function handleUploadedFile(array $file): array
    {
        if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            return [
                'error' => 'Le téléversement de l’image a échoué.',
            ];
        }

        if (!isset($file['size']) || (int) $file['size'] > self::MAX_FILE_SIZE) {
            return [
                'error' => 'L’image dépasse la taille maximale autorisée de 4 Mo.',
            ];
        }

        $fileName = isset($file['name']) && is_string($file['name']) ? $file['name'] : '';
        $tmpName = isset($file['tmp_name']) && is_string($file['tmp_name']) ? $file['tmp_name'] : '';

        if ($fileName === '' || $tmpName === '') {
            return [
                'error' => 'Le fichier image est invalide.',
            ];
        }

        $fileType = wp_check_filetype_and_ext($tmpName, $fileName);

        $allowedMimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        ];

        if (
            !isset($fileType['ext'], $fileType['type'])
            || !is_string($fileType['ext'])
            || !is_string($fileType['type'])
            || !isset($allowedMimeTypes[$fileType['ext']])
            || $allowedMimeTypes[$fileType['ext']] !== $fileType['type']
        ) {
            return [
                'error' => 'Le format de l’image n’est pas autorisé.',
            ];
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $uploaded = wp_handle_upload(
            $file,
            [
                'test_form' => false,
                'mimes' => $allowedMimeTypes,
            ]
        );

        if (!is_array($uploaded) || isset($uploaded['error'])) {
            return [
                'error' => isset($uploaded['error']) && is_string($uploaded['error'])
                    ? $uploaded['error']
                    : 'Le téléversement de l’image a échoué.',
            ];
        }

        return [
            'file' => isset($uploaded['file']) && is_string($uploaded['file']) ? $uploaded['file'] : '',
        ];
    }
}

KoabanaPremierContact::init();