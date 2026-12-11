<?php
// Fallback only: if the web server did not route requests into /public via .htaccess, send the browser there.
header('Location: public/');
exit;
