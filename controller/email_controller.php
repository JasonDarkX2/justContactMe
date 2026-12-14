<?php

if (!defined('ABSPATH')) {
    exit;
}

require_once JCM_PLUGIN_PATH . 'model/email.php';

class JCM_Email_Controller
{
    public function __construct()
    {
        add_action('wp_ajax_jcm_send_email', [$this, 'handleAjaxContactForm']);
        add_action('wp_ajax_nopriv_jcm_send_email', [$this, 'handleAjaxContactForm']);
    }

    public function handleAjaxContactForm(): void
    {
        // 1. Verify AJAX Nonce
        $nonce = isset($_POST['nonce']) ? sanitize_text_field(wp_unslash($_POST['nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'jcm_ajax_nonce')) {
            $this->sendResponse('Security check failed. Please refresh the page and try again.', false);
        }

        // 2. Verify Google reCAPTCHA if enabled
        if (get_option('reCaptchaEnabled')) {
            $this->verifyRecaptcha();
        }

        // 3. Sanitize & validate form inputs
        $to      = sanitize_email((string) get_option('toAddress'));
        $name    = isset($_POST['cname']) ? sanitize_text_field(wp_unslash($_POST['cname'])) : '';
        $email   = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        $subject = isset($_POST['subject']) ? sanitize_text_field(wp_unslash($_POST['subject'])) : '';
        $message = isset($_POST['message']) ? sanitize_textarea_field(wp_unslash($_POST['message'])) : '';

        if ($name === '' || !is_email($email) || $subject === '' || $message === '') {
            $this->sendResponse('Please fill out all required fields with valid information.', false);
        }

        // 4. Blacklist check
        $mail = new Email();
        if (!$mail->blackListCheck($email)) {
            $blackListMsg = (string) get_option('blackListMessage');
            if ($blackListMsg !== '') {
                echo '<span class="error">' . esc_html($blackListMsg) . '</span>';
            }
            wp_die();
        }

        // 5. Parse & format Cc / Bcc header properly
        $headers   = [];
        $rawCopy   = trim((string) get_option('ccbc-addresses'));
        if ($rawCopy !== '') {
            if (preg_match('/^(cc|bcc):\s*(.+)$/i', $rawCopy, $matches)) {
                $prefix    = ucfirst(strtolower($matches[1])); // 'Cc' or 'Bcc'
                $copyEmail = sanitize_email($matches[2]);
                if (is_email($copyEmail)) {
                    $headers[] = $prefix . ': ' . $copyEmail;
                }
            } elseif (is_email(sanitize_email($rawCopy))) {
                $headers[] = 'Bcc: ' . sanitize_email($rawCopy);
            }
        }

        // 6. Handle file attachment safely
        $attachments      = [];
        $tempFileToDelete = '';

        if (get_option('attachment') && !empty($_FILES['mailAttachment']['name'])) {
            $destPath = $this->processAttachment($_FILES['mailAttachment']);
            if ($destPath !== '') {
                $attachments[]    = $destPath;
                $tempFileToDelete = $destPath;
            }
        }

        // 7. Create & send email
        $mail->createEmail($to, $name, $email, $subject, $message, $headers, $attachments);
        $sent = $mail->sendmail();

        // Always clean up temporary uploaded attachment
        if ($tempFileToDelete !== '' && file_exists($tempFileToDelete)) {
            wp_delete_file($tempFileToDelete);
        }

        if ($sent) {
            $mail->createLogEntry(false);
            $this->sendResponse('Message Successfully Sent', true);
        }

        $mail->createLogEntry(true);
        $this->sendResponse('Unable to Send Message, please try again later.', false);
    }

    private function verifyRecaptcha(): void
    {
        $recaptchaResponse = isset($_POST['g-recaptcha-response'])
            ? sanitize_text_field(wp_unslash($_POST['g-recaptcha-response']))
            : '';

        if ($recaptchaResponse === '') {
            $this->sendResponse('Please complete the reCAPTCHA verification.', false);
        }

        $verify = wp_remote_post('https://www.google.com/recaptcha/api/siteverify', [
            'timeout' => 10,
            'body'    => [
                'secret'   => (string) get_option('secretKey'),
                'response' => $recaptchaResponse,
                'remoteip' => isset($_SERVER['REMOTE_ADDR'])
                    ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']))
                    : '',
            ],
        ]);

        if (is_wp_error($verify) || wp_remote_retrieve_response_code($verify) !== 200) {
            $this->sendResponse('Unable to verify reCAPTCHA. Please try again later.', false);
        }

        $data = json_decode(wp_remote_retrieve_body($verify));
        if (empty($data->success)) {
            $this->sendResponse('Robot in disguise eh? Please complete reCAPTCHA verification.', false);
        }
    }

    private function processAttachment(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->sendResponse('File upload error. Please try again.', false);
        }

        $sizeLimit = (int) get_option('attachmentSize');
        if ($sizeLimit > 0 && ($file['size'] ?? 0) > $sizeLimit) {
            $limitMB = round($sizeLimit / (1024 * 1024), 2);
            $this->sendResponse('Unable to send: attached file was larger than ' . $limitMB . 'MB.', false);
        }

        $allowedExtRaw = trim((string) get_option('attachmentType'));
        $allowedExts   = array_filter(array_map('strtolower', explode('|', $allowedExtRaw)));
        $fileName      = sanitize_file_name((string) ($file['name'] ?? ''));
        $fileExt       = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!empty($allowedExts) && !in_array($fileExt, $allowedExts, true)) {
            $formatted = '.' . implode(', .', $allowedExts);
            $this->sendResponse('Invalid file type. Only attach ' . $formatted . ' files.', false);
        }

        // Verify actual file MIME type matches extension (blocks spoofed extensions)
        $checked = wp_check_filetype_and_ext($file['tmp_name'], $fileName);
        if (empty($checked['ext']) || empty($checked['type'])) {
            $this->sendResponse('Invalid or unsupported file format.', false);
        }

        $uploadDir = wp_upload_dir();
        $safeName  = wp_unique_filename($uploadDir['path'], $fileName);
        $destPath  = trailingslashit($uploadDir['path']) . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            $this->sendResponse('Failed to process uploaded attachment.', false);
        }

        return $destPath;
    }

    private function sendResponse(string $message, bool $isSuccess): void
    {
        $class = $isSuccess ? 'successmsg' : 'failedmsg';
        echo '<label id="success" class="' . esc_attr($class) . '">' . esc_html($message) . '</label>';
        wp_die();
    }
}

new JCM_Email_Controller();