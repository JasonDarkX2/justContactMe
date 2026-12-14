<?php
if (!defined('ABSPATH')) {
    exit;
}

$themes = [
    'Dark'        => 'dark-theme',
    'Light'       => 'light-theme',
    'Transparent' => 'trans-theme',
    'None'        => '',
];
$current_theme = (string) get_option('formTheme', '');
$custom_css    = wp_unslash((string) get_option('customCSS', ''));
?>
<h1><?php esc_html_e('ContactForm Settings', 'just-contact-me'); ?></h1>

<div class="flex-container">
    <div class="flex">
        <form method="POST" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-action="jcm_save_contact_form_settings">
            <label for="formTheme"><?php esc_html_e('Themes', 'just-contact-me'); ?>
                <span class="toolTip">[?]<span class="toolTipText">Set the preferred contact Form theme.<strong> Default:</strong> &nbsp;None</span></span>:
            </label>
            <select id="formTheme" name="formTheme">
                <?php foreach ($themes as $label => $val) : ?>
                    <option value="<?php echo esc_attr($val); ?>" <?php selected($current_theme, $val); ?>>
                        <?php echo esc_html($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <br/>

            <label for="customCSS"><?php esc_html_e('Custom CSS', 'just-contact-me'); ?>
                <span class="toolTip">[?]<span class="toolTipText">Use this field for your custom CSS styling for the contact Form.</span></span>:
            </label>
            <br/>
            <textarea id="customCSS" name="customCSS" rows="20" cols="10"><?php echo esc_textarea($custom_css); ?></textarea>

            <div class="controlSection">
                <input type="submit" value="<?php esc_attr_e('Save Changes', 'just-contact-me'); ?>" id="submitbtn"/>
            </div>
        </form>
    </div>

    <div class="flex">
        <div class="previewBox">
            <strong><?php esc_html_e('Contact form Preview', 'just-contact-me'); ?></strong>
            <style id="jcmLivePreviewCSS"><?php echo wp_strip_all_tags($custom_css); ?></style>
            <div id="jcmPreviewContainer" class="<?php echo esc_attr($current_theme); ?>">
                <?php
                if (class_exists('AdminSettings')) {
                    (new AdminSettings())->getFormPreview();
                }
                ?>
            </div>
        </div>
    </div>
</div>