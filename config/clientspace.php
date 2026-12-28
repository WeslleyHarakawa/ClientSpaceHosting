<?php

return [

    // Installation notice to the project (see README). CLIENTSPACE_NO_PING=1 turns it off.
    'ping' => ! env('CLIENTSPACE_NO_PING', false),
    'ping_url' => env('CLIENTSPACE_PING_URL', 'https://clientspace.info/ping.php'),

    // ClientSpace Pro: where licences are checked, and the keys that prove the answers are genuine
    'license_url' => 'https://clientspace.info/license',
    'license_public_key' => '/96ZJeh4HmbaGJRYyY1yrYM63shaV470RYuw4DFg3BY=',
    'module_public_key' => '5OzFH8xcS4jEEHo+S/dYVInV8esDJ844DNPdcxU5HVw=',
    'pro_url' => 'https://clientspace.info/pro',
    // clientspace.info may switch a free Pro licence on here (see README). CLIENTSPACE_NO_GIFTS=1 refuses it.
    'gifts' => ! env('CLIENTSPACE_NO_GIFTS', false),

    // Languages of the panel (translations in lang/<code>.json)
    'locales' => [
        'en' => 'English', 'es' => 'Español', 'pt' => 'Português', 'pt_BR' => 'Português (Brasil)', 'fr' => 'Français',
        'de' => 'Deutsch', 'it' => 'Italiano', 'nl' => 'Nederlands', 'ru' => 'Русский', 'zh_CN' => '中文',
    ],
    // Sites can be offered as <name>.<base domain>. Comma separated in .env.
    'base_domains' => array_values(array_filter(array_map('trim', explode(',', (string) env('CLIENTSPACE_BASE_DOMAINS', ''))))),

    // Where clients and admins reach CloudPanel, e.g. https://cp.example.com
    'cloudpanel_url' => rtrim((string) env('CLOUDPANEL_URL', 'https://127.0.0.1:8443'), '/'),

    // Root-owned helper the web user may run with sudo (see scripts/clientspace-provision.sh)
    'provision_script' => env('CLIENTSPACE_PROVISION', '/usr/local/bin/clientspace-provision'),

    // This server's public IP: a server saved with it is handled locally, without SSH
    'server_ip' => env('CLIENTSPACE_SERVER_IP'),

    // Another key for the servers that ClientSpace Pro adds; empty: the panel creates its own
    'ssh_key' => env('CLIENTSPACE_SSH_KEY', ''),

    'cloudpanel_db' => '/home/clp/htdocs/app/data/db.sq3',
    // Versions CloudPanel offers when creating a site. Python depends on what the server has installed.
    'php_versions' => ['8.5', '8.4', '8.3', '8.2', '8.1', '8.0', '7.4', '7.3', '7.2', '7.1'],
    'nodejs_versions' => ['22', '20', '18', '16', '14', '12'],
    'python_versions' => array_values(array_unique(array_map(
        fn ($file) => substr(basename($file), 6),
        preg_grep('#/python3\.\d+$#', array_merge(glob('/usr/bin/python3.*') ?: [], glob('/usr/local/bin/python3.*') ?: []))
    ))) ?: ['3.12'],

    // PHP vhost templates, named exactly as CloudPanel names them (clpctl vhost-templates:list)
    'vhost_templates' => [
        'Generic',
        'CakePHP 5',
        'CodeIgniter 4',
        'Contao 4',
        'Drupal 10',
        'Drupal 11',
        'Joomla 6',
        'Laminas',
        'Laravel 12',
        'Laravel 13',
        'Magento 2',
        'Matomo 5',
        'Mautic 7',
        'Moodle 5',
        'Neos 9',
        'Nextcloud 34',
        'OwnCloud 12',
        'PrestaShop 1.7',
        'Shopware 6',
        'Slim 4',
        'Symfony 7',
        'Symfony 8',
        'TYPO3 14',
        'WHMCS',
        'WooCommerce',
        'WordPress',
        'Yii 2',
    ],
];
