<?php
if (!defined('ABSPATH')) {
    exit;
}

function addAdminScripts($hook)
{
    if (strpos($hook, 'jcmMenu') === false) {
        return;
    }

    $css_path     = JCM_PLUGIN_PATH . 'administrative/_inc/jcmAdmin.css';
    $js_path      = JCM_PLUGIN_PATH . 'administrative/_inc/jcmAdmin.js';
    $preview_path = JCM_PLUGIN_PATH . '_inc/min/justContactMe.min.css';

    wp_enqueue_style(
        'jcmAdmin-style',
        JCM_PLUGIN_URL . 'administrative/_inc/jcmAdmin.css',
        array(),
        file_exists($css_path) ? filemtime($css_path) : '1.0.0'
    );

    wp_enqueue_script(
        'jcmAdmin-script',
        JCM_PLUGIN_URL . 'administrative/_inc/jcmAdmin.js',
        array('jquery'),
        file_exists($js_path) ? filemtime($js_path) : '1.0.0',
        false // Keep in <head> so tabs initialize immediately
    );

    wp_localize_script('jcmAdmin-script', 'controller', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'action'  => 'jcm_save_email_settings',
        'nonce'   => wp_create_nonce('jcm_admin_nonce'),
    ));

    wp_enqueue_style(
        'jcm-form-preview-style',
        JCM_PLUGIN_URL . '_inc/min/justContactMe.min.css',
        array(),
        file_exists($preview_path) ? filemtime($preview_path) : '1.0.0'
    );
}

function createAdminMenu()
{
    add_options_page(
        'Just Contact Me Settings',
        'Just Contact Me',
        'manage_options',
        'jcmMenu',
        'adminView'
    );
}

function adminView()
{
    include JCM_PLUGIN_PATH . 'administrative/views/adminPage.php';
}