<?php
if (!defined('ABSPATH')) {
    exit;
}
$tabs = [
    'email'     => [
        'label' => __('Email Settings', 'just-contact-me'),
        'panel' => 'emailSettings',
        'view'  => 'emailSettings.php',
    ],
    'reCaptcha' => [
        'label' => __('reCAPTCHA Settings', 'just-contact-me'),
        'panel' => 'reCaptchaSettings',
        'view'  => 'recaptchaSettings.php',
    ],
    'contact'   => [
        'label' => __('Contact Form Settings', 'just-contact-me'),
        'panel' => 'contactSettings',
        'view'  => 'contactFormSettings.php',
    ],
    'log'       => [
        'label' => __('Mail Log / Blacklist', 'just-contact-me'),
        'panel' => 'logSettings',
        'view'  => 'logSettings.php',
    ],
];
?>
<div class="wrap">
    <h1><?php esc_html_e('Just Contact Me Settings', 'just-contact-me'); ?></h1>

    <div class="jcmAdminBody">
        <ul class="tab" role="tablist">
            <?php $is_first = true; ?>
            <?php foreach ($tabs as $tab_id => $tab) : ?>
                <li role="presentation">
                    <a href="#<?php echo esc_attr($tab['panel']); ?>"
                       class="tabLinks<?php echo $is_first ? ' active' : ''; ?>"
                       id="<?php echo esc_attr($tab_id); ?>"
                       role="tab"
                       aria-controls="<?php echo esc_attr($tab['panel']); ?>"
                       aria-selected="<?php echo $is_first ? 'true' : 'false'; ?>">
                        <?php echo esc_html($tab['label']); ?>
                    </a>
                </li>
                <?php $is_first = false; ?>
            <?php endforeach; ?>
        </ul>

        <div id="msg" role="status" aria-live="polite"></div>

        <?php $is_first = true; ?>
        <?php foreach ($tabs as $tab) : ?>
            <div id="<?php echo esc_attr($tab['panel']); ?>"
                 class="panelSection"
                 role="tabpanel"
                 <?php echo $is_first ? '' : 'hidden'; ?>>
                <?php
                $tab_file = JCM_PLUGIN_PATH . 'administrative/views/tabs/' . $tab['view'];
                if (file_exists($tab_file)) {
                    include $tab_file;
                }
                ?>
            </div>
            <?php $is_first = false; ?>
        <?php endforeach; ?>
    </div>
</div>