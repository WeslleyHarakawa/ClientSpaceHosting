<?php

namespace App\Support;

/**
 * The text with every access of a hosting, ready to copy, in the language of the panel.
 * The layout belongs to the owner of the project: sections, order and lines stay as they are, only the words are translated.
 */
class AccessSheet
{
    /** Written where a value is not known: the line stays. */
    public const UNKNOWN = '—';

    /** The whole text, with {tokens} where the values go. The form of a new hosting fills the same one in the browser. */
    public static function template(): string
    {
        $title = mb_strtoupper(__('Accounts and credentials details'));
        $line = str_repeat('=', 34);
        $hosting = mb_strtoupper(__('Web hosting'));
        $by = __('Hosting provided by :server at :address via CloudPanel', ['server' => '{server}', 'address' => '{panel_host}']);
        $version = __(':language version', ['language' => '{language}']);
        $l = array_map(fn ($text) => __($text), ['project' => 'Project', 'platform' => 'Platform', 'domain' => 'Domain', 'cp' => 'CloudPanel access', 'user' => 'Username', 'password' => 'Password',
            'root' => 'Root Directory', 'app' => 'Application', 'name' => 'Domain name', 'site_user' => 'Site User', 'site_password' => 'Site Password', 'server' => 'Server',
            'port' => 'Port', 'home' => 'Home Directory', 'ssh' => 'SSH access', 'sql' => 'Database SQL', 'db' => 'Database']);

        return <<<TEXT
        {$l['project']}: {domain}
        {$l['platform']}: {platform}

        {$line}
        {$title}
        {$line}

        * {$hosting}
        ---------------
        > {$by}

        {$l['domain']}: {domain}
        IP: {ip}

        > {$l['cp']}
        --
        {panel}/login
        {$l['user']}: {cp_user}
        {$l['password']}: {cp_password}

        {$l['root']}:
        {root}

        {$l['app']}: {application}
        {$l['name']}: {domain}
        {$version}: {version}
        {$l['site_user']}: {user}
        {$l['site_password']}: {password}

        > sFTP
        --
        {$l['server']}: {ip}
        {$l['user']}: {user}
        {$l['password']}: {password}
        {$l['port']}: 22

        {$l['home']}:
        /home/{user}/htdocs/{root}

        > {$l['ssh']}
        --
        {$l['server']}: {ip}
        {$l['user']}: {user}
        {$l['password']}: {password}

        ssh {user}@{ip}
        {$l['password']}: {password}

        > {$l['sql']}
        --
        {$l['server']}: 127.0.0.1
        {$l['db']}: {db}
        {$l['user']}: {db_user}
        {$l['password']}: {db_password}

        > PHPMyAdmin
        --
        {panel}/phpmyadmin/index.php
        {$l['user']}: {db_user}
        {$l['password']}: {db_password}

        TEXT;
    }

    /** @param array<string, string|null> $values */
    public static function fill(array $values): string
    {
        $values['panel_host'] = preg_replace('#^https?://#', '', (string) ($values['panel'] ?? ''));

        return preg_replace_callback('/\{(\w+)\}/', fn ($m) => (string) ($values[$m[1]] ?? '') !== '' ? (string) $values[$m[1]] : self::UNKNOWN, self::template());
    }
}
