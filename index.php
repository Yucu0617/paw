<?php
require_once 'db.php';
$page_title = '平台首頁 - PawLink | 寵物認養平台';

// 查詢可認養寵物列表
$stmt = $pdo->query("
    SELECT p.pet_id, p.pet_name, c.category_name, p.age_label, p.health_status, p.adoption_status
    FROM pets p
    LEFT JOIN pet_categories c ON p.category_id = c.category_id
    WHERE p.adoption_status = 'Available'
    ORDER BY p.pet_id ASC
");
$pets = $stmt->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>平台首頁</h1>
    <p>瀏覽可認養寵物，並快速查看申請與預約流程</p>
  </div>
  <div>
    <a href="applications.php" class="btn btn-outline">前往認養申請</a>
  </div>
</section>

<div class="layout-single">
  <section class="card">
    <div class="card-title">
      <span>可認養寵物一覽</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>寵物</th>
            <th>種類</th>
            <th>年齡</th>
            <th>健康摘要</th>
            <th>狀態</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($pets)): ?>
            <tr><td colspan="5">目前尚無待認養寵物資料。</td></tr>
          <?php else: ?>
            <?php foreach ($pets as $pet): ?>
              <tr>
                <td><strong><?= htmlspecialchars($pet['pet_name']) ?></strong></td>
                <td><?= htmlspecialchars($pet['category_name'] ?? '未分類') ?></td>
                <td><?= htmlspecialchars($pet['age_label'] ?? '-') ?></td>
                <td><?= htmlspecialchars($pet['health_status'] ?? '-') ?></td>
                <td><?= getStatusBadge($pet['adoption_status']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="pets.php" class="btn btn-primary">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
