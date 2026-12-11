<?php
// Server settings. Keep this file outside the public web folder and never share it.
return [
    'site_url'  => 'https://authorcolmbenedict.com',      // live domain, no trailing slash
    'mail_from' => 'info@authorcolmbenedict.com',          // sender for notification emails (use a domain you own)
    // Temporary code for the web setup page (public/admin/setup.php). Set a long random code,
    // create your admin login, then clear this value again.
    // Currency for prices, shipping and the payment. Must match a currency your Worldpay account accepts.
    'currency'        => 'USD',
    'currency_symbol' => '$',
    'setup_code' => '',
    'worldpay'  => [
        'api_base'        => 'https://try.access.worldpay.com', // test. Use https://access.worldpay.com when going live
        'api_user'        => '',                                // from Worldpay dashboard
        'api_password'    => '',
        'merchant_entity' => '',                                // Worldpay dashboard, Developer Tools
    ],
];
