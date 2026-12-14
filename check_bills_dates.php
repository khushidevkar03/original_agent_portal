<?php
require_once "public_html/api/db.php";
$conn = mysqli_connect(DB_SERVER, DB_USER, DB_PASSWORD, DB);

echo "=== YEARS & MONTHS IN bills_offline ===\n";
$res = mysqli_query($conn, "SELECT 
    YEAR(created) as yr, 
    MONTH(created) as mo, 
    COUNT(*) as cnt,
    SUM(bill_amount) as tot_amt,
    SUM(CASE WHEN payment_status = 0 THEN 1 ELSE 0 END) as unpaid_cnt
    FROM bills_offline 
    WHERE is_deleted = 0
    GROUP BY YEAR(created), MONTH(created)
    ORDER BY yr DESC, mo DESC");

while ($r = mysqli_fetch_assoc($res)) {
    echo "Year: {$r['yr']} | Month: {$r['mo']} | Total Bills: {$r['cnt']} | Unpaid: {$r['unpaid_cnt']} | Total Amount: ₹ " . number_format($r['tot_amt'], 2) . "\n";
}

echo "\n=== BILLING PERIOD YEARS IN bills_offline ===\n";
$res = mysqli_query($conn, "SELECT 
    SUBSTRING(billing_period, 1, 7) as period_ym,
    COUNT(*) as cnt,
    SUM(CASE WHEN payment_status = 0 THEN 1 ELSE 0 END) as unpaid_cnt,
    SUM(bill_amount) as tot_amt
    FROM bills_offline
    WHERE is_deleted = 0
    GROUP BY SUBSTRING(billing_period, 1, 7)
    ORDER BY period_ym DESC");

while ($r = mysqli_fetch_assoc($res)) {
    echo "Period YM: {$r['period_ym']} | Count: {$r['cnt']} | Unpaid: {$r['unpaid_cnt']} | Total Amount: ₹ " . number_format($r['tot_amt'], 2) . "\n";
}

