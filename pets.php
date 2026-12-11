<?php
require_once 'db.php';
$page_title = '寵物資料管理 - PawLink | 寵物認養平台';
$message = '';

// 刪除處理
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM pets WHERE pet_id = ?");
        $stmt->execute([$id]);
        $message = "已刪除寵物資料 (P" . str_pad($id, 3, '0', STR_PAD_LEFT) . ")。";
    } catch (PDOException $e) {
        $message = "無法刪除此寵物（可能已有關聯的認養申請紀錄）。";
    }
}

// 新增或更新處理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_id          = $_POST['pet_id'] ?? '';
    $pet_name        = trim($_POST['pet_name'] ?? '');
    $category_id     = (int)($_POST['category_id'] ?? 1);
    $age_label       = trim($_POST['age_label'] ?? '');
    $health_status   = trim($_POST['health_status'] ?? '');
    $adoption_status = $_POST['adoption_status'] ?? 'Available';

    if ($pet_name !== '') {
        if ($pet_id !== '') {
            $stmt = $pdo->prepare("UPDATE pets SET pet_name = ?, category_id = ?, age_label = ?, health_status = ?, adoption_status = ? WHERE pet_id = ?");
            $stmt->execute([$pet_name, $category_id, $age_label, $health_status, $adoption_status, (int)$pet_id]);
            $message = "寵物資料更新成功！";
        } else {
            $stmt = $pdo->prepare("INSERT INTO pets (shelter_id, category_id, pet_name, age_label, health_status, adoption_status) VALUES (1, ?, ?, ?, ?, ?)");
            $stmt->execute([$category_id, $pet_name, $age_label, $health_status, $adoption_status]);
            $message = "已成功新增寵物資料！";
        }
    }
}

// 取得編輯目標
$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM pets WHERE pet_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

$categories = $pdo->query("SELECT * FROM pet_categories ORDER BY category_id ASC")->fetchAll();
$pets = $pdo->query("
    SELECT p.*, c.category_name
    FROM pets p
    LEFT JOIN pet_categories c ON p.category_id = c.category_id
    ORDER BY p.pet_id ASC
")->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>寵物資料管理</h1>
    <p>建立寵物資料並管理可認養狀態</p>
  </div>
</section>

<?php if ($message): ?>
  <div class="alert"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div class="layout-split">
  <!-- 左側：資料新增/編輯區 -->
  <aside class="card">
    <div class="card-title">
      <span>資料新增/編輯區</span>
    </div>
    <form method="POST" action="pets.php">
      <input type="hidden" name="pet_id" value="<?= htmlspecialchars($edit_item['pet_id'] ?? '') ?>">
      <div class="form-group">
        <label for="pet_name">名稱 *</label>
        <input type="text" id="pet_name" name="pet_name" class="form-control" required
               placeholder="例如：小白" value="<?= htmlspecialchars($edit_item['pet_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="category_id">種類 *</label>
        <select id="category_id" name="category_id" class="form-control">
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>"
              <?= (isset($edit_item['category_id']) && $edit_item['category_id'] == $cat['category_id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="age_label">年齡</label>
        <input type="text" id="age_label" name="age_label" class="form-control"
               placeholder="例如：2歲" value="<?= htmlspecialchars($edit_item['age_label'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="health_status">健康摘要</label>
        <input type="text" id="health_status" name="health_status" class="form-control"
               placeholder="例如：已疫苗、已除蟲" value="<?= htmlspecialchars($edit_item['health_status'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="adoption_status">狀態</label>
        <select id="adoption_status" name="adoption_status" class="form-control">
          <option value="Available" <?= ($edit_item['adoption_status'] ?? '') === 'Available' ? 'selected' : '' ?>>待認養</option>
          <option value="Pending" <?= ($edit_item['adoption_status'] ?? '') === 'Pending' ? 'selected' : '' ?>>申請中</option>
          <option value="Adopted" <?= ($edit_item['adoption_status'] ?? '') === 'Adopted' ? 'selected' : '' ?>>已認養</option>
        </select>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $edit_item ? '儲存變更' : '送出新增' ?></button>
        <?php if ($edit_item): ?>
          <a href="pets.php" class="btn btn-outline">取消編輯</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>

  <!-- 右側：資料列表區 -->
  <section class="card">
    <div class="card-title">
      <span>寵物資料列表</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>寵物編號</th>
            <th>名稱</th>
            <th>種類</th>
            <th>年齡</th>
            <th>狀態</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pets as $p): ?>
            <tr>
              <td><strong>P<?= str_pad($p['pet_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($p['pet_name']) ?></td>
              <td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
              <td><?= htmlspecialchars($p['age_label'] ?? '-') ?></td>
              <td><?= getStatusBadge($p['adoption_status'] === 'Pending' ? 'Pending_Pet' : $p['adoption_status']) ?></td>
              <td>
                <a href="pets.php?edit=<?= $p['pet_id'] ?>" class="btn btn-outline btn-sm">編輯</a>
                <a href="pets.php?delete=<?= $p['pet_id'] ?>" class="btn btn-danger-outline btn-sm"
                   onclick="return confirm('確定要刪除此寵物資料嗎？');">刪除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="pets.php" class="btn btn-primary" onclick="document.getElementById('pet_name').focus(); return false;">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
