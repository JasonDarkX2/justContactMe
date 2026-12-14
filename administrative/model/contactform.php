<?php

if (!defined('ABSPATH')) {
    exit;
}

class ContactFormSettings
{
    public function __construct()
    {
    }

    public function setTheme($theme)
    {
        $cleanTheme = sanitize_text_field($theme);
        update_option('formTheme', $cleanTheme);
    }

    public function setCustomCSS($CSS)
    {
        // Unslash WP POST data and strip any HTML/script tags to prevent XSS
        $cleanCSS = wp_strip_all_tags(wp_unslash($CSS));

        // Matches the exact option name registered in register_setting()
        update_option('customCSS', $cleanCSS);
    }
}