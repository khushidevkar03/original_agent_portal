<?php

// Resolve the shared MICE API's relative includes against the active portal API.
chdir(__DIR__);
$_REQUEST['request'] = 'portal';
require __DIR__ . '/mice.php';
