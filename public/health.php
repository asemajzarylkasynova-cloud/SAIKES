<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/core.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
try {db()->query('SELECT id FROM jobs LIMIT 1');echo "ok\n";}
catch(Throwable) {http_response_code(503);echo "unavailable\n";}

