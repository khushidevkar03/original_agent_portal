<?php
// Upload this file to your server root (e.g. demo.taxivaxi.com/check_pdf_tools.php)
// Open it in browser, then DELETE it after checking

echo '<pre>';

// 1. Imagick
if (class_exists('Imagick')) {
    echo "Imagick: YES\n";
    $v = Imagick::getVersion();
    echo "  Version: " . $v['versionString'] . "\n";
} else {
    echo "Imagick: NO\n";
}

// 2. GhostScript
$gs_cmds = array('gs', 'gswin64c', 'gswin32c');
$gs_found = false;
foreach ($gs_cmds as $gs) {
    $out = array(); $ret = -1;
    @exec($gs . ' --version 2>&1', $out, $ret);
    if ($ret === 0) {
        echo "GhostScript ($gs): YES — version " . implode('', $out) . "\n";
        $gs_found = true;
        break;
    }
}
if (!$gs_found) {
    echo "GhostScript: NO (tried gs, gswin64c, gswin32c)\n";
}

// 3. exec() available?
if (function_exists('exec')) {
    $disabled = explode(',', ini_get('disable_functions'));
    if (in_array('exec', array_map('trim', $disabled))) {
        echo "exec(): DISABLED via disable_functions\n";
    } else {
        echo "exec(): available\n";
    }
} else {
    echo "exec(): NOT available\n";
}

// 4. cURL
echo "cURL: " . (function_exists('curl_init') ? 'YES' : 'NO') . "\n";

// 5. sys_get_temp_dir writable?
$tmp = sys_get_temp_dir();
echo "sys_get_temp_dir: $tmp\n";
echo "  Writable: " . (is_writable($tmp) ? 'YES' : 'NO') . "\n";

// 6. images/flight_qr dir
$qr_dir = $_SERVER['DOCUMENT_ROOT'] . '/images/flight_qr/';
echo "images/flight_qr/ exists: " . (is_dir($qr_dir) ? 'YES' : 'NO') . "\n";
if (is_dir($qr_dir)) {
    echo "  Writable: " . (is_writable($qr_dir) ? 'YES' : 'NO') . "\n";
} else {
    // try to create
    if (@mkdir($qr_dir, 0777, true)) {
        echo "  Created successfully, writable: YES\n";
    } else {
        echo "  Could not create — create it manually with 755/777 permissions\n";
    }
}

echo '</pre>';
