<?php


if (!defined('ABSPATH')) {
    exit;
}

class AdminSettings
{
    public function getFormPreview(): void
    {
        $view_file = JCM_PLUGIN_PATH . 'view/contactForm.php';
        if (!file_exists($view_file)) {
            return;
        }

        ob_start();
        include $view_file;
        $output = (string) ob_get_clean();

        // Strip <form> and <script> so the preview doesn't collide with the settings <form>
        $allowed_tags = '<fieldset><legend><label><br><input><span><textarea><div><button><p><h1><h2><h3><h4><i><strong><em>';
        $preview_html = strip_tags($output, $allowed_tags);

        echo '<div class="jcm-preview-form">' . $preview_html . '</div>';
    }
}