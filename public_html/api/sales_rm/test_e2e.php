<?php
chdir(__DIR__);
require_once __DIR__ . '/sales_rm.php';

$rm = new SALESRM();

echo "Testing getRedFlagBills(2025, 7):\n";
$bills = $rm->getRedFlagBills(2025, 7, 'a.is_deleted = 0');
echo "Count: " . count($bills) . "\n";
if (count($bills) > 0) {
    print_r($bills[0]);
}

echo "\nTesting getRedFlagBills(2025, 'all'):\n";
$billsAll = $rm->getRedFlagBills(2025, 'all', 'a.is_deleted = 0');
echo "Count for 2025 all: " . count($billsAll) . "\n";

echo "\nTesting getRedFlagBills(2026, 11):\n";
$bills2026 = $rm->getRedFlagBills(2026, 11, 'a.is_deleted = 0');
echo "Count for 2026-11: " . count($bills2026) . "\n";

unlink(__FILE__);

