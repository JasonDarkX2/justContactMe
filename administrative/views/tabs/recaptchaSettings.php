<?php
if (!defined('ABSPATH')) {
    exit;
}

$recaptcha_enabled = (bool) get_option('reCaptchaEnabled');
$default_config    = array(
    'theme' => 'light',
    'type'  => 'image',
    'size'  => 'normal',
);
$recaptcha_config = get_option('reCaptchaConfig', $default_config);
if (!is_array($recaptcha_config) || empty($recaptcha_config)) {
    $recaptcha_config = $default_config;
}
?>
<h1>Recaptcha Settings</h1>
<form method="POST" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-action="jcm_save_recaptcha_settings">
    <label for="reCaptchaEnabled">Enable reCaptcha:</label>
    <input type="checkbox" id="reCaptchaEnabled" name="reCaptchaEnabled" value="true" <?php checked($recaptcha_enabled, true); ?>/>
    <br/>

    <label for="siteKey">Site Key:</label><br/>
    <input type="text" id="siteKey" name="siteKey" value="<?php echo esc_attr(get_option('siteKey')); ?>" <?php disabled(!$recaptcha_enabled); ?> />
    <br/>

    <label for="secretKey">Secret Key:</label><br/>
    <input type="text" id="secretKey" name="secretKey" value="<?php echo esc_attr(get_option('secretKey')); ?>" <?php disabled(!$recaptcha_enabled); ?> />

    <label>
        <i>Need Keys
            <span class="toolTip">[?]
                <span class="toolTipText">To get your <b>site</b> and <b>secret</b> keys head over to
                    <a href="https://www.google.com/recaptcha/admin" target="_blank" rel="noopener noreferrer">https://www.google.com/recaptcha/admin</a>
                </span>
            </span>
        </i>
    </label>
    <br/>

    <div id="recatphaConfig">
        <?php foreach ($recaptcha_config as $i => $v) : ?>
            <?php switch ($i) :
                case 'theme': ?>
                    <label>reCaptcha Theme
                        <span class="toolTip">[?]<span class="toolTipText">The color theme of the widget.</span></span>:
                    </label>
                    <input name="theme" type="radio" value="light" <?php checked($v, 'light'); ?> <?php disabled(!$recaptcha_enabled); ?>> Light
                    <input name="theme" type="radio" value="dark" <?php checked($v, 'dark'); ?> <?php disabled(!$recaptcha_enabled); ?>> Dark
                    <br/>
                    <?php break;

                case 'type': ?>
                    <label>reCaptcha Type
                        <span class="toolTip">[?]<span class="toolTipText">The type of CAPTCHA to serve.</span></span>:
                    </label>
                    <input name="type" type="radio" value="image" <?php checked($v, 'image'); ?> <?php disabled(!$recaptcha_enabled); ?>> Image
                    <input name="type" type="radio" value="audio" <?php checked($v, 'audio'); ?> <?php disabled(!$recaptcha_enabled); ?>> Audio
                    <br/>
                    <?php break;

                case 'size': ?>
                    <label>reCaptcha Size
                        <span class="toolTip">[?]<span class="toolTipText">The size of the widget.</span></span>:
                    </label>
                    <input name="size" type="radio" value="normal" <?php checked($v, 'normal'); ?> <?php disabled(!$recaptcha_enabled); ?>> Normal
                    <input name="size" type="radio" value="compact" <?php checked($v, 'compact'); ?> <?php disabled(!$recaptcha_enabled); ?>> Compact
                    <br/>
                    <?php break;
            endswitch; ?>
        <?php endforeach; ?>
    </div>

    <div class="controlSection">
        <input type="submit" value="Save Changes"/>
    </div>
        </form>