<?php
if (!defined('POS_APP')) { http_response_code(403); exit('Forbidden'); }

// Database settings - defaults match a fresh XAMPP install.
return [
    'db_host'  => '127.0.0.1',
    'db_port'  => 3306,
    'db_name'  => 'asas_pos',
    'db_user'  => 'root',
    'db_pass'  => '',
    'timezone' => 'Asia/Manila',

    // Shown on the sign-in screen (and anywhere else the POS identifies itself)
    'pos_name'    => 'ASAS POS',
    'pos_version' => '1.0.0',

    // Sample store shown until a store name/address is saved under Settings > Store
    'sample_store_name'    => 'ASAS Coffee Shop',
    'sample_store_address' => 'Quezon City, Philippines',

    // Security layer
    'debug'          => false,            // true shows PHP errors on screen (development only)
    'session_idle'   => 8 * 3600,         // sign staff out after this many idle seconds
    'upload_max'     => 2 * 1024 * 1024,  // max product photo size in bytes
    'csp'            => true,             // Content-Security-Policy header (set false only to troubleshoot)
    'trust_proxy'    => false,            // true only behind a reverse proxy you control (reads X-Forwarded-Proto)
];
