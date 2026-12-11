<?php
// Single source of truth for every folder the app touches.
// Nothing outside /public is ever reachable from the browser.
if (!defined('POS_APP')) { http_response_code(403); exit('Forbidden'); }

define('APP_PATH',     __DIR__);                      // code, config, views   (private)
define('ROOT_PATH',    dirname(__DIR__));             // project root
define('PUBLIC_PATH',  ROOT_PATH . '/public');        // the only web-facing folder
define('DB_PATH',      ROOT_PATH . '/database');      // schema files          (private)
define('STORAGE_PATH', ROOT_PATH . '/storage');       // runtime data          (private)
define('UPLOAD_PATH',  STORAGE_PATH . '/uploads');    // product photos        (served by media.php only)
define('LOG_PATH',     STORAGE_PATH . '/logs');       // audit + PHP error log (private)
define('QUARANTINE_PATH', STORAGE_PATH . '/quarantine'); // suspicious files moved here (private)
define('INSTALL_LOCK', STORAGE_PATH . '/installed.lock');
