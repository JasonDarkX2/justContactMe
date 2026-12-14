<?php
if (!defined('ABSPATH')) {
    exit;
}

$form_theme        = (string) get_option('formTheme', '');
$attachment_active = (bool) get_option('attachment', false);
$recaptcha_active  = (bool) get_option('reCaptchaEnabled', false);
$site_key          = (string) get_option('siteKey', '');
$recaptcha_config  = (array) get_option('reCaptchaConfig', []);
?>
<div id="contactSection" class="<?php echo esc_attr($form_theme); ?>">
    <form id="contactForm" method="post" action="<?php echo esc_url((string) get_permalink()); ?>" enctype="multipart/form-data">
        <label class="field" for="jcm_cname"><span class="noti">*</span><?php esc_html_e('Name:', 'just-contact-me'); ?></label>
        <input type="text" id="jcm_cname" name="cname" class="ifield" maxlength="75" required /><br/>

        <label class="field" for="jcm_email"><span class="noti">*</span><?php esc_html_e('E-mail:', 'just-contact-me'); ?></label>
        <input type="email" id="jcm_email" name="email" class="ifield" maxlength="75" required /><br/>

        <label class="field" for="jcm_subject"><span class="noti">*</span><?php esc_html_e('Subject:', 'just-contact-me'); ?></label>
        <input type="text" id="jcm_subject" name="subject" class="ifield" maxlength="75" required /><br/>

        <?php if ($attachment_active) : ?>
            <label class="field" for="jcmAttachment"><?php esc_html_e('Attachment:', 'just-contact-me'); ?></label>
            <input id="jcmAttachment" type="text" value="" placeholder="<?php esc_attr_e('Click to choose a file...', 'just-contact-me'); ?>" class="ifield" readonly />
        <?php endif; ?>

        <label class="field" for="message"><span class="noti">*</span><?php esc_html_e('Message:', 'just-contact-me'); ?></label><br/>
        <textarea id="message" class="ifield" name="message" rows="15" cols="250" required></textarea>

        <div id="success"><span class="noti">*</span><span><?php esc_html_e('Required fields', 'just-contact-me'); ?></span></div>

        <?php if ($attachment_active) : ?>
            <input id="file" type="file" style="display:none;" name="mailAttachment" />
        <?php endif; ?>

        <?php if ($recaptcha_active && $site_key !== '') : ?>
            <div class="g-recaptcha"
                 data-sitekey="<?php echo esc_attr($site_key); ?>"
                 <?php
                 foreach ($recaptcha_config as $attr_key => $attr_val) {
                     $clean_key = preg_replace('/[^a-z0-9_-]/i', '', (string) $attr_key);
                     if ($clean_key !== '') {
                         printf(' data-%s="%s"', esc_attr($clean_key), esc_attr((string) $attr_val));
                     }
                 }
                 ?>></div>
        <?php endif; ?>

        <span class="sbuttons">
            <input type="submit" id="submit" value="<?php esc_attr_e('Send Message', 'just-contact-me'); ?>" />
            <input type="reset" id="clear" value="<?php esc_attr_e('Clear', 'just-contact-me'); ?>" />
        </span>
    </form>
</div>