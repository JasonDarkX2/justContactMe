<?php

if (!defined('ABSPATH')) {
    exit;
}

function clearMailLog(): void
{
    update_option('mailLog', []);
}

function clearSenderLog(): void
{
    update_option('whiteListLog', []);
}

function clearBlackList(): void
{
    update_option('blackListLog', []);
}

function clearDomainBlackList(): void
{
    update_option('blackListDomain', []);
}

/**
 * Converts an array of "Name:email@example.com" strings into an
 * associative array keyed by email => name.
 *
 * @param array<int, string> $list
 * @return array<string, string>
 */
function jcm_parse_contact_list(array $list): array
{
    $parsed = [];

    foreach ($list as $contact) {
        $contact = (string) $contact;
        if (strpos($contact, ':') === false) {
            continue;
        }

        [$name, $email] = explode(':', $contact, 2);
        $email = sanitize_email(trim($email));

        if ($email !== '') {
            $parsed[$email] = sanitize_text_field(trim($name));
        }
    }

    return $parsed;
}

/**
 * @param array<int, string> $list
 */
function setWhiteListContact(array $list): void
{
    update_option('whiteListLog', !empty($list) ? jcm_parse_contact_list($list) : []);
}

/**
 * @param array<int, string> $list
 */
function setBlackListContact(array $list): void
{
    update_option('blackListLog', !empty($list) ? jcm_parse_contact_list($list) : []);
}

/**
 * @param array<int, string> $list
 */
function setDomainBlackList(array $list): void
{
    update_option('blackListDomain', array_values($list));
}

function setBlackListMsg(string $message): void
{
    update_option('blackListMessage', $message);
}