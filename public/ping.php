<?php
// Tiny heartbeat for the sign-in screen: proves the POS server is reachable and
// returns the server's clock (ms since epoch) so the screen shows server time,
// not whatever the device's clock says. No session, no database, no user data.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
echo json_encode(['ok' => true, 't' => (int)round(microtime(true) * 1000)]);
