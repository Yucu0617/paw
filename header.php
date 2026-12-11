<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title ?? 'PawLink | 寵物認養平台') ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="header-inner">
      <a href="index.php" class="brand">
        <span>PawLink</span>
        <span class="divider">|</span>
        <span class="sub">寵物認養平台</span>
      </a>
      <nav class="main-nav" aria-label="主導覽列">
        <a href="index.php" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">首頁</a>
        <a href="pets.php" class="<?= $current_page === 'pets.php' ? 'active' : '' ?>">寵物列表</a>
        <a href="applications.php" class="<?= $current_page === 'applications.php' ? 'active' : '' ?>">申請管理</a>
        <a href="appointments.php" class="<?= $current_page === 'appointments.php' ? 'active' : '' ?>">預約</a>
        <a href="records.php" class="<?= $current_page === 'records.php' ? 'active' : '' ?>">認養紀錄</a>
        <a href="members.php" class="<?= $current_page === 'members.php' ? 'active' : '' ?>">會員管理</a>
      </nav>
    </div>
  </header>
  <main class="container">
