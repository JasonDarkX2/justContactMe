<?php
if (!defined('ABSPATH')) {
    exit;
}

$admin_ajax_url  = admin_url('admin-ajax.php');
$test_mail_url   = wp_nonce_url(add_query_arg(array('action' => 'jcm_test_mail', 'sendTest' => 'true'), $admin_ajax_url), 'jcm_admin_nonce', 'nonce');
$attach_test_url = wp_nonce_url(add_query_arg(array('action' => 'jcm_test_mail', 'attachTest' => 'true'), $admin_ajax_url), 'jcm_admin_nonce', 'nonce');
$attachment_on   = (bool) get_option('attachment');
?>
<h1>E-mail Settings</h1>
<form id="activeForm" method="POST" action="<?php echo esc_url($admin_ajax_url); ?>">
    <label for="toAddress">Sent to E-mail Address
        <span class="toolTip">
            [?]<span class="toolTipText">Set the e-mail address that mail would be sent to. <strong>Default:</strong>
            <?php echo esc_html(get_option('admin_email')); ?></span>
        </span>:
    </label><br/>
    <input type="text" id="toAddress" name="toAddress" value="<?php echo esc_attr(get_option('toAddress')); ?>"/>
    <br/>

    <label for="fromName">From Name
        <span class="toolTip">
            [?]<span class="toolTipText">Use this field if you would like to change the name that appears on all outbound WordPress mail.<br/> <strong>Default:</strong>
            wordpress</span>
        </span>:
    </label><br/>
    <input type="text" id="fromName" name="fromName" value="<?php echo esc_attr(get_option('fromName')); ?>"/>
    <br/>

    <label for="fromAddress">From E-mail Address Name
        <span class="toolTip">
            [?]<span class="toolTipText">Use this field if you would like to change the default email address WordPress uses for sending mails.<br/> <strong>Default:</strong>
            <?php echo esc_html('wordpress@' . ($_SERVER['HTTP_HOST'] ?? 'localhost')); ?></span>
        </span>:
    </label><br/>
    <input type="text" id="fromAddress" name="fromAddress" value="<?php echo esc_attr(get_option('fromAddress')); ?>"/>
    <br/>

    <label for="copyAddress">Cc: and/or Bcc Address
        <span class="toolTip">
            [?]<span class="toolTipText">You can specify the Cc: and/or Bcc: recipients Addresses here.<br/> <strong>Default:</strong>
            None</span>
        </span>:
    </label><br/>
    <input type="text" id="copyAddress" name="copyAddress" value="<?php echo esc_attr(get_option('copyAddress')); ?>"/>
    <br/>

    <label>Allow Attachments?
        <span class="toolTip">
            [?]<span class="toolTipText">You can specify whether the contact form will allow sender to send attachments.<br/> <strong>Default:</strong>
            Disabled</span>
        </span>:
    </label>
    <input type="radio" name="attachment" value="true" <?php checked($attachment_on, true); ?>/>Enable
    <input type="radio" name="attachment" value="false" <?php checked($attachment_on, false); ?>/>Disabled

    <!-- attachment extra settings -->
    <div id="attachmentOpt" <?php echo $attachment_on ? '' : 'hidden'; ?>>
        <label for="fileType">Attachment file type restrictions:</label>
        <select id="fileType" name="fileType">
            <?php
            $fileTypes = array(
                'docs'  => 'Only Documents',
                'photo' => 'Only Photos',
                'zip'   => 'Only zip files',
                'none'  => 'No restrictions',
            );
            $currentType = get_option('attachmentType');
            foreach ($fileTypes as $i => $v) {
                printf(
                    '<option value="%s"%s>%s</option>',
                    esc_attr($i),
                    selected($currentType, $i, false),
                    esc_html($v)
                );
            }
            ?>
        </select>
        <br/>

        <label for="fileSize">Attachment file size restrictions:</label>
        <select id="fileSize" name="fileSize">
            <?php
            $fileSizes = array(
                '1'  => '1MB',
                '2'  => '2MB',
                '25' => '25MB',
                '64' => '64MB',
            );
            $currentSize = get_option('attachmentSize');
            foreach ($fileSizes as $i => $v) {
                printf(
                    '<option value="%s"%s>%s</option>',
                    esc_attr($i),
                    selected($currentSize, $i, false),
                    esc_html($v)
                );
            }
            ?>
        </select>
        <a href="<?php echo esc_url($attach_test_url); ?>"
           title="send test mail with attachment" id="AttachmentTest">Send Test mail with attachment file</a>
    </div>

    <div>
        <label for="msgBody" style="vertical-align: top;">Message Body
            <span class="toolTip" style="vertical-align: top;">
                [?]<span class="toolTipText">Here you can customize the message body with HTML and tags below.<br/> <strong>Default:</strong>
                [senderMessage]</span>
            </span>:
        </label>
        <textarea id="msgBody" name="messageBody" style="vertical-align: middle;" rows="10" cols="50"><?php echo esc_textarea(wp_unslash(get_option('messageBody'))); ?></textarea>
        <label>Message Tags: &nbsp;</label>
        <?php if (defined('JCM_MESSAGE_TAGS')) : ?>
            <?php foreach (JCM_MESSAGE_TAGS as $v) : ?>
                <a href="#" title="<?php echo esc_attr($v); ?>" class="TagClick"><?php echo esc_html($v); ?></a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <a href="<?php echo esc_url($test_mail_url); ?>"
       title="Send Test Mail" id="testMail">Send Test Mail</a>

    <div class="controlSection">
        <input type="submit" value="Save Changes"/>
    </div>
</form>