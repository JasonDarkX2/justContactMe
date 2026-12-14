<?php
/*
  Plugin Name: Just Contact Me
  Plugin URI: https://jasondarkx2.com
  Description: Simply an AJAX Contact form plugin
  Author: JasonDarkX2
  Version: 1.0.0
  Author URI: https://jasondarkx2.com
 */

if (!defined('ABSPATH')) {
    exit;
}

define('JCM_VERSION', '1.0.0');
define('JCM_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('JCM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('JCM_MESSAGE_TAGS', [
    '[senderMessage]',
    '[senderName]',
    '[senderEmail]',
    '[senderSubject]',
    '[timeStamp]',
    '[sentFrom]',
]);

require_once JCM_PLUGIN_PATH . 'controller/email_controller.php';
require_once JCM_PLUGIN_PATH . 'administrative/model/settings.php';
require_once JCM_PLUGIN_PATH . 'administrative/scripts.php';
require_once JCM_PLUGIN_PATH . 'administrative/controller/logsetting_controller.php';

class JustContactMe
{
    public function __construct()
    {
        register_activation_hook(__FILE__, [$this, 'activate']);

        add_action('init', [$this, 'init']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_menu', 'createAdminMenu');
        add_action('admin_enqueue_scripts', 'addAdminScripts');
        add_action('wp_enqueue_scripts', [$this, 'registerFrontEndAssets']);

        // Admin AJAX Handlers
        add_action('wp_ajax_jcm_save_email_settings', [$this, 'saveEmailSettings']);
        add_action('wp_ajax_jcm_test_mail', [$this, 'handleTestMail']);
        add_action('wp_ajax_jcm_save_recaptcha_settings', [$this, 'saveRecaptchaSettings']);
        add_action('wp_ajax_jcm_save_contact_form_settings', [$this, 'saveContactFormSettings']);
    }

    /**
     * Runs once when the plugin is activated.
     */
    public function activate(): void
    {
        if (empty(get_option('reCaptchaConfig'))) {
            update_option('reCaptchaConfig', [
                'theme' => 'light',
                'type'  => 'image',
                'size'  => 'normal',
            ]);
        }

        if (empty(get_option('toAddress')) && empty(get_option('fromAddress'))) {
            $admin_email = get_option('admin_email');
            update_option('toAddress', $admin_email);
            update_option('fromAddress', $admin_email);
        }

        $logs = ['whiteListLog', 'blackListLog', 'errorLog', 'mailLog'];
        foreach ($logs as $log) {
            if (false === get_option($log)) {
                update_option($log, []);
            }
        }
    }

    public function init(): void
    {
        add_shortcode('JustContactMe', [$this, 'contactFormView']);
    }

    public function registerSettings(): void
    {
        $settings = [
            'reCaptchaEnabled',
            'secretKey',
            'siteKey',
            'reCaptchaConfig',
            'toAddress',
            'fromAddress',
            'ccbc-addresses',
            'attachment',
            'attachmentType',
            'attachmentSize',
            'formTheme',
            'formName',
            'customCSS',
            'messageBody',
            'whiteListLog',
            'blackListLog',
            'blackListMessage',
            'mailLog',
            'errorLog',
        ];

        foreach ($settings as $setting) {
            register_setting('jcm-setting', $setting);
        }
    }

    /**
     * Register assets early; enqueue them only when the shortcode renders.
     */
    public function registerFrontEndAssets(): void
    {
        wp_register_script(
            'jcm-validate',
            JCM_PLUGIN_URL . '_inc/min/JQueryResources.js',
            ['jquery'],
            '1.22.1',
            true
        );

        wp_register_script(
            'jcm-js',
            JCM_PLUGIN_URL . '_inc/justContactMe.js',
            ['jquery', 'jcm-validate'],
            JCM_VERSION,
            true
        );

        wp_localize_script('jcm-js', 'controller', [
            'emailController' => admin_url('admin-ajax.php'),
            'action'          => 'jcm_send_email',
            'extensions'      => get_option('attachmentType'),
            'sizeLimit'       => get_option('attachmentSize'),
            'nonce'           => wp_create_nonce('jcm_ajax_nonce'),
        ]);

        wp_register_style(
            'jcm-css',
            JCM_PLUGIN_URL . '_inc/min/justContactMe.min.css',
            [],
            JCM_VERSION
        );
    }

    public function contactFormView(): string
    {
        wp_enqueue_script('jcm-js');
        wp_enqueue_style('jcm-css');

        $custom_css = get_option('customCSS');
        if (!empty($custom_css)) {
            wp_add_inline_style('jcm-css', wp_strip_all_tags($custom_css));
        }

        if (function_exists('recaptchaScript') && get_option('reCaptchaEnabled')) {
            add_action('wp_footer', 'recaptchaScript');
        }

        ob_start();
        include JCM_PLUGIN_PATH . 'view/contactForm.php';
        return (string) ob_get_clean();
    }

    /**
     * Shared security check for all Admin AJAX endpoints.
     */
    private function verifyAdminAjaxRequest(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized access.'], 403);
        }

        if (!check_ajax_referer('jcm_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.'], 403);
        }
    }

    /**
     * Handles AJAX saving of admin email settings.
     */
    public function saveEmailSettings(): void
    {
        $this->verifyAdminAjaxRequest();

        require_once JCM_PLUGIN_PATH . 'administrative/model/emailSettings.php';
        require_once JCM_PLUGIN_PATH . 'model/email.php';

        $email_settings = new EmailSettings();

        // Validate & Sanitize To Address
        $to_address = sanitize_email(wp_unslash($_POST['toAddress'] ?? ''));
        if (!is_email($to_address)) {
            wp_send_json_error(['message' => 'Not a valid To Address.']);
        }
        $email_settings->setAddress($to_address, false);

        // Validate & Sanitize From Address
        $from_address = sanitize_email(wp_unslash($_POST['fromAddress'] ?? ''));
        $from_name    = sanitize_text_field(wp_unslash($_POST['fromName'] ?? ''));
        if (!is_email($from_address)) {
            wp_send_json_error(['message' => 'Not a valid From Address.']);
        }
        $email_settings->setAddress($from_address, true, $from_name);

        // Validate Copy Address (Cc/Bcc)
        $raw_copy = sanitize_text_field(wp_unslash($_POST['copyAddress'] ?? ''));
        if ($raw_copy !== '') {
            $parts       = explode(':', $raw_copy, 2);
            $copy_action = strtolower(trim($parts[0])) . ':';
            $copy_email  = sanitize_email($parts[1] ?? '');

            if (!in_array($copy_action, ['cc:', 'bcc:'], true) || !is_email($copy_email)) {
                wp_send_json_error([
                    'message' => 'Please use proper format for Cc/Bcc address, for example: Cc:email@example.com',
                ]);
            }
            $email_settings->setCopyAddress($copy_action, $copy_email);
        } else {
            $email_settings->setCopyAddress('', '');
        }

        // Handle Attachments
        $has_attachment = ($_POST['attachment'] ?? '') === 'true';
        if ($has_attachment) {
            $file_type = sanitize_text_field(wp_unslash($_POST['fileType'] ?? ''));
            $file_size = absint($_POST['fileSize'] ?? 0);

            $email_settings->setAttachment(true);
            $email_settings->setAttachmentOptions($file_type, $file_size);
        } else {
            $email_settings->setAttachment(false);
        }

        // Sanitize Message Body
        $message_body = wp_kses_post(wp_unslash($_POST['messageBody'] ?? ''));
        $email_settings->setMessageBody($message_body);

        wp_send_json_success(['message' => 'Settings Saved']);
    }

    /**
     * Handles AJAX requests for sending plain and attachment test emails.
     */
    public function handleTestMail(): void
    {
        $this->verifyAdminAjaxRequest();

        require_once JCM_PLUGIN_PATH . 'model/email.php';

        $send_test   = isset($_GET['sendTest']);
        $attach_test = isset($_GET['attachTest']);

        if (!$send_test && !$attach_test) {
            wp_send_json_error(['message' => 'Invalid test mail request.']);
        }

        $attachments = null;
        if ($attach_test) {
            $file = JCM_PLUGIN_PATH . 'administrative/controller/testfile/testfile.txt';
            if (!file_exists($file)) {
                wp_send_json_error(['message' => 'Test attachment file not found.']);
            }
            $attachments = [$file];
        }

        $admin_email = get_option('admin_email');
        $mail        = new Email();

        $mail->createEmail(
            get_option('toAddress', $admin_email),
            'Test Mail',
            get_option('fromAddress', $admin_email),
            'Test mail from JCM Plugin',
            'Simply a Test mail',
            ['placeholder'],
            $attachments
        );

        if ($mail->sendmail()) {
            $msg = $attach_test ? 'Attachment test mail sent succeeded' : 'Test mail sent succeeded';
            wp_send_json_success(['message' => $msg]);
        }

        $mail->createLogEntry(true);
        wp_send_json_error(['message' => 'Test mail sent failed']);
    }

    /**
     * Handles AJAX saving of reCAPTCHA settings.
     */
    public function saveRecaptchaSettings(): void
    {
        $this->verifyAdminAjaxRequest();

        require_once JCM_PLUGIN_PATH . 'administrative/model/emailSettings.php';
        $email_settings = new EmailSettings();

        $is_enabled = ($_POST['reCaptchaEnabled'] ?? '') === 'true';

        if ($is_enabled) {
            $site_key   = sanitize_text_field(wp_unslash($_POST['siteKey'] ?? ''));
            $secret_key = sanitize_text_field(wp_unslash($_POST['secretKey'] ?? ''));
            if ($site_key === '' || $secret_key === '') {
wp_send_json_error([
'message' => 'Please provide both a Site Key and Secret Key to enable reCAPTCHA.',
]);
}
$email_settings->setReCaptcha(true, [
'siteKey'   => $site_key,
'secretKey' => $secret_key,
]);
} else {
$email_settings->setReCaptcha(false, null);
}
$allowed_themes = ['light', 'dark'];
$allowed_types  = ['image', 'audio'];
$allowed_sizes  = ['normal', 'compact'];
$theme = sanitize_text_field(wp_unslash($_POST['theme'] ?? 'light'));
$type  = sanitize_text_field(wp_unslash($_POST['type'] ?? 'image'));
$size  = sanitize_text_field(wp_unslash($_POST['size'] ?? 'normal'));
$email_settings->setReCaptchaAttributes(
in_array($theme, $allowed_themes, true) ? $theme : 'light',
in_array($type, $allowed_types, true) ? $type : 'image',
in_array($size, $allowed_sizes, true) ? $size : 'normal'
);
wp_send_json_success(['message' => 'Settings Saved']);
}
/**
* Handles AJAX saving of Contact Form theme and custom CSS settings.
*/
public function saveContactFormSettings(): void
    {
        $this->verifyAdminAjaxRequest();

        // 1. Validate & Save Form Theme directly against allowlist
        $allowed_themes = ['', 'dark-theme', 'light-theme', 'trans-theme'];
        $form_theme     = sanitize_text_field(wp_unslash($_POST['formTheme'] ?? ''));

        if (!in_array($form_theme, $allowed_themes, true)) {
            $form_theme = '';
        }
        update_option('formTheme', $form_theme);

        // 2. Sanitize & Save Custom CSS
        $raw_css   = wp_unslash($_POST['customCSS'] ?? '');
        $clean_css = trim(wp_strip_all_tags($raw_css));

        if ($clean_css !== '') {
            update_option('customCSS', $clean_css);
        } else {
            delete_option('customCSS');
        }

        wp_send_json_success(['message' => 'Settings Saved']);
    }
}
new JustContactMe();