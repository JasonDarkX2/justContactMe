<?php

if (!defined('ABSPATH')) {
    exit;
}

class JCM_Log_Settings_Controller
{
    public function __construct()
    {
        add_action('wp_ajax_jcm_save_log_settings', [$this, 'saveLogSettings']);
        add_action('wp_ajax_jcm_clear_log', [$this, 'handleClearLog']);
    }

    /**
     * Shared security check for admin AJAX actions.
     */
    private function verifyRequest(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized access.'], 403);
        }

        if (!check_ajax_referer('jcm_admin_nonce', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.'], 403);
        }

        require_once JCM_PLUGIN_PATH . 'administrative/model/maillog.php';
    }

    /**
     * Handles AJAX GET requests to clear mail, sender, or blacklist logs.
     */
    public function handleClearLog(): void
    {
        $this->verifyRequest();

        if (isset($_GET['clearMailLog'])) {
            clearMailLog();
            wp_send_json_success(['message' => 'Log cleared']);
        }

        if (isset($_GET['clearSenderLog'])) {
            clearSenderLog();
            wp_send_json_success(['message' => 'Sender List cleared']);
        }

        if (isset($_GET['clearBlacklist'])) {
            clearBlacklist();
            wp_send_json_success(['message' => 'Blacklist cleared']);
        }

        if (isset($_GET['clearBlackListDom'])) {
            setDomainBlackList([]);
            wp_send_json_success(['message' => 'Blacklist Domain cleared']);
        }

        wp_send_json_error(['message' => 'Invalid clear log request.']);
    }

    /**
     * Sanitizes "Name:email@example.com" entries submitted by the multi-select boxes.
     *
     * @param array<int, mixed> $raw_entries
     * @return array<int, string>
     */
    private function sanitizeContactEntries(array $raw_entries): array
    {
        $cleaned = [];

        foreach ($raw_entries as $entry) {
            $entry = (string) $entry;

            if (strpos($entry, ':') !== false) {
                [$raw_name, $raw_email] = explode(':', $entry, 2);
                $name  = sanitize_text_field(trim($raw_name));
                $email = sanitize_email(trim($raw_email));

                if (is_email($email)) {
                    $cleaned[] = $name . ':' . $email;
                }
            } else {
                $email = sanitize_email(trim($entry));
                if (is_email($email)) {
                    $cleaned[] = $email;
                }
            }
        }

        return $cleaned;
    }

    /**
     * Handles AJAX POST requests to save whitelist, blacklist, domains, and message.
     */
    public function saveLogSettings(): void
    {
        $this->verifyRequest();

        // 1. Sanitize & save Whitelist contacts ("Name:email")
        $raw_whitelist = isset($_POST['whitelist']) && is_array($_POST['whitelist'])
            ? wp_unslash($_POST['whitelist'])
            : [];
        setWhiteListContact($this->sanitizeContactEntries($raw_whitelist));

        // 2. Sanitize & save Blacklist contacts ("Name:email")
        $raw_blacklist = isset($_POST['blacklist']) && is_array($_POST['blacklist'])
            ? wp_unslash($_POST['blacklist'])
            : [];
        setBlackListContact($this->sanitizeContactEntries($raw_blacklist));

        // 3. Sanitize & save Blacklisted domains
        $raw_domains = isset($_POST['blacklistDom']) && is_array($_POST['blacklistDom'])
            ? wp_unslash($_POST['blacklistDom'])
            : [];
        $domains = array_values(array_filter(array_map(function ($domain) {
            return strtolower(trim(sanitize_text_field((string) $domain)));
        }, $raw_domains)));
        setDomainBlackList($domains);

        // 4. Sanitize & save Blacklist rejection message
        if (isset($_POST['blackListMsg'])) {
            $blacklist_msg = sanitize_textarea_field(wp_unslash($_POST['blackListMsg']));
            setBlackListMsg($blacklist_msg);
        }

        wp_send_json_success(['message' => 'Settings Saved']);
    }
}

new JCM_Log_Settings_Controller();