<?php

if (!defined('ABSPATH')) {
    exit;
}

class Email
{
    /** @var array<string, mixed> */
    private array $email = [];

    /** @var array<string, string> */
    private array $messageTags = [];

    /**
     * Prepares the email payload and headers safely.
     *
     * @param string               $to
     * @param string               $name
     * @param string               $from
     * @param string               $subject
     * @param string               $message
     * @param array<int, string>   $extraHeaders
     * @param array<int, string>   $attachments
     */
    public function createEmail(
        string $to,
        string $name,
        string $from,
        string $subject,
        string $message,
        array $extraHeaders = [],
        array $attachments = []
    ): void {
        // Strip CR/LF to prevent Email Header Injection
        $cleanName    = str_replace(["\r", "\n"], '', sanitize_text_field($name));
        $cleanFrom    = sanitize_email($from);
        $cleanTo      = sanitize_email($to);
        $cleanSubject = str_replace(["\r", "\n"], '', sanitize_text_field($subject));
        $relayAddress = sanitize_email((string) get_option('fromAddress'));

        $this->email = [
            'name'        => $cleanName,
            'to'          => $cleanTo,
            'from'        => $cleanFrom,
            'subject'     => $cleanSubject,
            'message'     => $this->messageParser($message),
            'headers'     => [],
            'attachments' => $attachments,
        ];

        $headers = [];
        if ($relayAddress !== '') {
            $headers[] = "From: {$cleanName} <{$relayAddress}>";
        }
        if ($cleanFrom !== '') {
            $headers[] = "Reply-To: {$cleanName} <{$cleanFrom}>";
        }

        foreach ($extraHeaders as $header) {
            $cleanHeader = str_replace(["\r", "\n"], '', trim((string) $header));
            if ($cleanHeader !== '' && $cleanHeader !== 'placeholder') {
                $headers[] = $cleanHeader;
            }
        }

        $this->email['headers'] = $headers;
    }

    /**
     * Logs the send attempt to mailLog and records new senders in whiteListLog.
     *
     * @return array<string, mixed>
     */
    public function createLogEntry(bool $isError): array
    {
        $today   = current_datetime()->format('m/d/Y');
        $mailLog = get_option('mailLog', []);
        if (!is_array($mailLog)) {
            $mailLog = [];
        }

        $from   = (string) ($this->email['from'] ?? '');
        $sender = (string) ($this->email['name'] ?? '');
        $status = $isError ? 'Send Failed' : 'Send Success';

        if (!isset($mailLog[$from]) || !is_array($mailLog[$from])) {
            $mailLog[$from] = [
                'sender'   => $sender,
                'address'  => $from,
                'status'   => $status,
                'attempts' => 1,
                'isError'  => $isError,
                'date'     => [$today],
            ];
        } else {
            $mailLog[$from]['attempts'] = (int) ($mailLog[$from]['attempts'] ?? 0) + 1;
            $mailLog[$from]['status']   = $status;
            $mailLog[$from]['isError']  = $isError;

            $dates = isset($mailLog[$from]['date']) && is_array($mailLog[$from]['date'])
                ? $mailLog[$from]['date']
                : [];
            if (end($dates) !== $today) {
                $dates[] = $today;
            }
            $mailLog[$from]['date'] = $dates;
        }

        update_option('mailLog', $mailLog);

        // Update whitelist log safely
        $whiteList = get_option('whiteListLog', []);
        if (!is_array($whiteList)) {
            $whiteList = [];
        }

        if ($from !== '' && !array_key_exists($from, $whiteList)) {
            $whiteList[$from] = $sender;
            update_option('whiteListLog', $whiteList);
        }

        return $mailLog[$from];
    }

    public function sendmail(): bool
    {
        return (bool) wp_mail(
            (string) ($this->email['to'] ?? ''),
            (string) ($this->email['subject'] ?? ''),
            (string) ($this->email['message'] ?? ''),
            (array) ($this->email['headers'] ?? []),
            (array) ($this->email['attachments'] ?? [])
        );
    }

    public function messageParser(string $message): string
    {
        $referer = isset($_SERVER['HTTP_REFERER'])
            ? esc_url_raw(wp_unslash($_SERVER['HTTP_REFERER']))
            : 'Direct / Unknown';

        $this->messageTags = [
            '[senderMessage]' => sanitize_textarea_field($message),
            '[senderName]'    => (string) ($this->email['name'] ?? ''),
            '[senderEmail]'   => (string) ($this->email['from'] ?? ''),
            '[senderSubject]' => (string) ($this->email['subject'] ?? ''),
            '[timeStamp]'     => current_datetime()->format('l, F d, Y g:ia'),
            '[sentFrom]'      => $referer,
        ];

        $template = (string) get_option('messageBody', '[senderMessage]');
        if ($template === '') {
            $template = '[senderMessage]';
        }

        // Single-pass replacement prevents user input from expanding other tags
        return strtr(wp_unslash($template), $this->messageTags);
    }

    /**
     * Returns true if the email address and domain are allowed to send,
     * or false if either is blacklisted.
     */
    public function blackListCheck(string $email): bool
    {
        $email = strtolower(sanitize_email($email));
        if ($email === '' || strpos($email, '@') === false) {
            return false;
        }

        // 1. Check exact email address blacklist (case-insensitive)
        $blackListLog = get_option('blackListLog', []);
        if (is_array($blackListLog)) {
            $blacklistedEmails = array_map('strtolower', array_keys($blackListLog));
            if (in_array($email, $blacklistedEmails, true)) {
                return false;
            }
        }

        // 2. Check domain blacklist strictly against the domain part after '@'
        [, $senderDomain] = explode('@', $email, 2);
        $domains = get_option('blackListDomain', []);

        if (is_array($domains) && !empty($domains)) {
            foreach ($domains as $blockedDomain) {
                $blockedDomain = strtolower(trim((string) $blockedDomain));
                if ($blockedDomain === '') {
                    continue;
                }

                // Match exact domain (e.g., localhost.com) or subdomain (e.g., https://localhost.com)
                if (
                    $senderDomain === $blockedDomain ||
                    substr($senderDomain, -strlen('.' . $blockedDomain)) === '.' . $blockedDomain
                ) {
                    return false;
                }
            }
        }

        return true;
    }
}