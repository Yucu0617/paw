<?php
// db.php - 資料庫連線設定 (PDO)
$host = '127.0.0.1';
$dbname = 'pet_adoption';
$username = 'root';
$password = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    die("資料庫連線失敗，請確認 MySQL 已啟動並匯入 sql/pawlink.sql。錯誤訊息：" . htmlspecialchars($e->getMessage()));
}

// 輔助函式：狀態英文轉中文與標籤樣式
function getStatusBadge($status) {
    $map = [
        'Available' => ['label' => '待認養', 'class' => 'badge-available'],
        'Pending'   => ['label' => '待確認', 'class' => 'badge-pending'],
        'Reviewing' => ['label' => '審核中', 'class' => 'badge-reviewing'],
        'Approved'  => ['label' => '已核准', 'class' => 'badge-confirmed'],
        'Confirmed' => ['label' => '已確認', 'class' => 'badge-confirmed'],
        'Completed' => ['label' => '已完成', 'class' => 'badge-confirmed'],
        'Adopted'   => ['label' => '已認養', 'class' => 'badge-confirmed'],
        'Cancelled' => ['label' => '已取消', 'class' => 'badge-cancelled'],
        'Rejected'  => ['label' => '已婉拒', 'class' => 'badge-cancelled'],
        'NoShow'    => ['label' => '未出席', 'class' => 'badge-cancelled'],
    ];
    if ($status === 'Pending_Pet') {
        return '<span class="badge badge-reviewing">申請中</span>';
    }
    $item = $map[$status] ?? ['label' => htmlspecialchars($status), 'class' => 'badge-default'];
    return '<span class="badge ' . $item['class'] . '">' . $item['label'] . '</span>';
}
?>
