<?php

return [

    // Visitors request a name under this domain, for example "ali" for ali.hiringpost.site.
    'root_domain' => env('SITES_ROOT_DOMAIN', 'hiringpost.site'),

    // Days and times on the analytics and order pages. The database keeps UTC.
    'time_zone' => env('SITES_TIME_ZONE', 'Asia/Karachi'),

    'min_length' => 3,
    'max_length' => 30,

    // Names nobody can request: already used on the server, or needed for services and staff.
    'reserved' => [
        'pay', 'www', 'admin', 'administrator', 'root', 'api', 'app', 'panel', 'dashboard',
        'login', 'account', 'accounts', 'auth', 'secure', 'security', 'billing', 'payment', 'payments',
        'mail', 'email', 'webmail', 'smtp', 'imap', 'pop', 'pop3', 'mx', 'ftp', 'sftp', 'ssh',
        'cpanel', 'whm', 'autoconfig', 'autodiscover', 'dns', 'ns1', 'ns2', 'ns3', 'ns4',
        'cdn', 'static', 'assets', 'media', 'files', 'images', 'uploads',
        'blog', 'help', 'support', 'status', 'docs', 'about', 'contact', 'hiringpost',
        'dev', 'test', 'staging', 'demo', 'preview', 'builder', 'localhost',
    ],

];
