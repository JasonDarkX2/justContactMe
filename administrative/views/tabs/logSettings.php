<?php
if (!defined('ABSPATH')) {
    exit;
}

$mail_log          = (array) get_option('mailLog', []);
$whitelist_log     = (array) get_option('whiteListLog', []);
$blacklist_log     = (array) get_option('blackListLog', []);
$blacklist_domains = (array) get_option('blackListDomain', []);
$blacklist_msg     = (string) get_option('blackListMessage', '');

$clear_mail_url = wp_nonce_url(
    admin_url('admin-ajax.php?action=jcm_clear_log&clearMailLog=1'),
    'jcm_admin_nonce',
    'nonce'
);
$clear_sender_url = wp_nonce_url(
    admin_url('admin-ajax.php?action=jcm_clear_log&clearSenderLog=1'),
    'jcm_admin_nonce',
    'nonce'
);
$clear_blacklist_url = wp_nonce_url(
    admin_url('admin-ajax.php?action=jcm_clear_log&clearBlacklist=1'),
    'jcm_admin_nonce',
    'nonce'
);
$clear_domain_url = wp_nonce_url(
    admin_url('admin-ajax.php?action=jcm_clear_log&clearBlackListDom=1'),
    'jcm_admin_nonce',
    'nonce'
);
?>
<h1><?php esc_html_e('Mail Log and Blacklist', 'just-contact-me'); ?></h1>

<div class="log">
    <table border="1px" id="mailLog">
        <caption><?php esc_html_e('Mail Log:', 'just-contact-me'); ?></caption>
        <thead>
            <tr>
                <th><?php esc_html_e('Latest attempt date', 'just-contact-me'); ?></th>
                <th><?php esc_html_e('Sender', 'just-contact-me'); ?></th>
                <th><?php esc_html_e('Status', 'just-contact-me'); ?></th>
                <th><?php esc_html_e('Attempts', 'just-contact-me'); ?></th>
                <th><?php esc_html_e('Options', 'just-contact-me'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($mail_log as $i => $entry) : ?>
                <?php
                $dates       = isset($entry['date']) && is_array($entry['date']) ? $entry['date'] : [];
                $latest_date = !empty($dates) ? end($dates) : '';
                $sender      = (string) ($entry['sender'] ?? '');
                $status      = (string) ($entry['status'] ?? '');
                $attempts    = (string) ($entry['attempts'] ?? '0');
                ?>
                <tr>
                    <td><?php echo esc_html((string) $latest_date); ?></td>
                    <td><?php echo esc_html($sender); ?>&nbsp;(<?php echo esc_html((string) $i); ?>)</td>
                    <td><?php echo esc_html($status); ?></td>
                    <td><?php echo esc_html($attempts); ?></td>
                    <td>
                        <div class="toolTip">
                            [MoreInfo]
                            <span class="toolTipText">
                                <section>
                                    <strong><?php esc_html_e('Dates of attempts:', 'just-contact-me'); ?></strong>
                                    <ul>
                                        <?php foreach ($dates as $d) : ?>
                                            <li><?php echo esc_html((string) $d); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </section>
                            </span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <a href="<?php echo esc_url($clear_mail_url); ?>"
       title="<?php esc_attr_e('Clear Mail Log', 'just-contact-me'); ?>"
       id="clearmaillog"
       class="actionLink">
        <?php esc_html_e('Clear Mail Log', 'just-contact-me'); ?>
    </a>
</div>

<hr/>

<div>
    <h2><?php esc_html_e('The Blacklist', 'just-contact-me'); ?></h2>
    <p><?php esc_html_e('Here you can view every sender who used your contact form. You can blacklist individual sender addresses or domains. Blacklisting will cause their message to be ignored.', 'just-contact-me'); ?></p>
    <hr/>

    <form method="POST"
          action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>"
          data-action="jcm_save_log_settings">

        <div class="halfPanel">
            <label for="whiteListedLog"><?php esc_html_e('Sender Address:', 'just-contact-me'); ?></label>
            <select id="whiteListedLog" name="whitelist[]" multiple>
                <?php foreach ($whitelist_log as $email => $name) : ?>
                    <option value="<?php echo esc_attr($name . ':' . $email); ?>">
                        <?php echo esc_html($name . ' (' . $email . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="<?php echo esc_url($clear_sender_url); ?>"
               title="<?php esc_attr_e('Clear Sender List', 'just-contact-me'); ?>"
               id="clearSenderLog"
               class="actionLinkSelect">
                <?php esc_html_e('Clear Sender List', 'just-contact-me'); ?>
            </a> |
            <a href="#" title="<?php esc_attr_e('Add sender to Blacklist', 'just-contact-me'); ?>" id="logRightBtn">
                <?php esc_html_e('Blacklist Sender >', 'just-contact-me'); ?>
            </a> |
            <a href="#" title="<?php esc_attr_e('Blacklist sender Domain', 'just-contact-me'); ?>" class="blackListDomain">
                <?php esc_html_e('Blacklist domain >', 'just-contact-me'); ?>
            </a> |<br/>
            <a href="#" title="<?php esc_attr_e('Delete entry from Whitelist', 'just-contact-me'); ?>" class="removeEntry">
                <?php esc_html_e('Delete Sender Entry', 'just-contact-me'); ?>
            </a> |
        </div>

        <div class="halfPanel">
            <label for="blackListedLog"><?php esc_html_e('Blacklisted Senders:', 'just-contact-me'); ?></label>
            <select id="blackListedLog" name="blacklist[]" multiple>
                <?php foreach ($blacklist_log as $bl => $name) : ?>
                    <option value="<?php echo esc_attr($name . ':' . $bl); ?>">
                        <?php echo esc_html($name . ' (' . $bl . ')'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="<?php echo esc_url($clear_blacklist_url); ?>"
               title="<?php esc_attr_e('Clear Blacklist', 'just-contact-me'); ?>"
               id="clearBlacklist"
               class="actionLinkSelect">
                <?php esc_html_e('Clear Blacklist', 'just-contact-me'); ?>
            </a> |
            <a href="#" title="<?php esc_attr_e('Remove Sender from Blacklist', 'just-contact-me'); ?>" id="logLeftBtn">
                <?php esc_html_e('< Whitelist Sender', 'just-contact-me'); ?>
            </a> |
            <a href="#" title="<?php esc_attr_e('Blacklist sender Domain', 'just-contact-me'); ?>" class="blackListDomain">
                <?php esc_html_e('Blacklist domain >', 'just-contact-me'); ?>
            </a> |<br/>
            <a href="#" title="<?php esc_attr_e('Delete entry from Blacklist', 'just-contact-me'); ?>" class="removeEntry">
                <?php esc_html_e('Delete Blacklist Entry', 'just-contact-me'); ?>
            </a> |<br/>
        </div>

        <div class="halfPanel">
            <label for="blackListedDomainLog"><?php esc_html_e('Blacklisted Domain:', 'just-contact-me'); ?></label>
            <select class="list" id="blackListedDomainLog" name="blacklistDom[]" multiple>
                <?php foreach ($blacklist_domains as $bl => $name) : ?>
                    <option value="<?php echo esc_attr((string) $name); ?>">
                        <?php echo esc_html((string) $name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <a href="<?php echo esc_url($clear_domain_url); ?>"
               title="<?php esc_attr_e('Clear Blacklist Domain', 'just-contact-me'); ?>"
               id="clearBlackListDom"
               class="actionLinkSelect">
                <?php esc_html_e('Clear Blacklist Domain', 'just-contact-me'); ?>
            </a> |
            <a href="#" title="<?php esc_attr_e('Remove domain entry from Blacklist', 'just-contact-me'); ?>" class="removeEntry">
                <?php esc_html_e('Delete Domain Entry', 'just-contact-me'); ?>
            </a> |
        </div>

        <hr/>

        <div>
            <label for="pin"><?php esc_html_e('Display Blacklisted error message (leave blank if wish to show nothing):', 'just-contact-me'); ?></label><br/>
            <input class="textInput" type="text" id="pin" name="blackListMsg" value="<?php echo esc_attr($blacklist_msg); ?>" maxlength="160" size="160">
        </div>

        <hr/>

        <div class="controlSection">
            <input type="submit" value="<?php esc_attr_e('Save Changes', 'just-contact-me'); ?>" id="submitbtn"/>
        </div>
    </form>
</div>