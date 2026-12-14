<?php
if (!defined('ABSPATH')) {
    exit;
}

class EmailSettings
{
    public function __construct()
    {
    }

    public function setAddress($address, $setFrom, $fromName = 'wordpress')
    {
        $address = trim((string) $address);

        if ($setFrom) {
            update_option('fromName', !empty($fromName) ? $fromName : 'wordpress');
            update_option('fromAddress', empty($address) ? 'wordpress' : $address);
        } else {
            update_option('toAddress', empty($address) ? get_option('admin_email') : $address);
        }
    }

    public function setCopyAddress($type, $address)
    {
        if (empty($type) || empty($address)) {
            update_option('copyAddress', '');
            return;
        }
        $header = $type . $address;
        update_option('copyAddress', $header);
    }

    public function setAttachment($status)
    {
        update_option('attachment', (bool) $status);
    }

    public function setAttachmentOptions($type, $size)
    {
        update_option('attachmentType', $type);
        update_option('attachmentSize', absint($size));
    }

    public function setMessageBody($message)
    {
        if (empty(trim((string) $message))) {
            update_option('messageBody', '[senderMessage]');
        } else {
            update_option('messageBody', $message);
        }
    }

    public function getAttachmentInitialMsg()
    {
        $type = get_option('attachmentType');
        $size = get_option('attachmentSize');

        switch ($type) {
            case 'docs':
                return 'Attach a Document (max size: ' . $size . 'MB)';
            case 'photo':
                return 'Attach a Photo (max size: ' . $size . 'MB)';
            case 'zip':
                return 'Attach a Zip file (max size: ' . $size . 'MB)';
            case 'none':
                return 'Attach a File (max size: ' . $size . 'MB)';
            default:
                return 'Choose a File (max size: ' . $size . 'MB)';
        }
    }

    public function getAttachmentExtension()
    {
        $type = get_option('attachmentType');

        switch ($type) {
            case 'docs':
                return 'pdf|docx|pptx|doc|txt';
            case 'photo':
                return 'jpg|jpeg|bmp|gif|png';
            case 'zip':
                return 'zip';
            case 'none':
            default:
                return '';
        }
    }

    public function getAttachmentSizeLimit()
    {
        $size = (int) get_option('attachmentSize');

        switch ($size) {
            case 1:
                return 1048576;
            case 2:
                return 2097152;
            case 25:
                return 26214400;
            case 64:
                return 67108864;
            default:
                return 1048576; // Default 1MB fallback
        }
    }

    public function setReCaptcha($switch, $keys)
    {
        if ($switch === 'true' || $switch === true) {
            update_option('reCaptchaEnabled', true);
            if (is_array($keys)) {
                foreach ($keys as $key => $value) {
                    $this->setReCaptchaKeys($key, $value);
                }
            }
        } else {
            update_option('reCaptchaEnabled', false);
        }
    }

    // Backwards-compatible alias for existing callers
    public function setReCatcha($switch, $keys)
    {
        $this->setReCaptcha($switch, $keys);
    }

    public function setReCaptchaKeys($keyType, $value)
    {
        if (get_option('reCaptchaEnabled') && in_array($keyType, array('siteKey', 'secretKey'), true)) {
            update_option($keyType, $value);
        }
    }

    public function setReCaptchaAttributes($theme, $type, $size)
    {
        $config = array(
            'theme' => $theme,
            'type'  => $type,
            'size'  => $size,
        );
        update_option('reCaptchaConfig', $config);
    }
}