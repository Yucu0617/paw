<?php
require_once 'db.php';
$page_title = '認養申請管理 - PawLink | 寵物認養平台';
$message = '';

// 刪除處理
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM adoption_applications WHERE application_id = ?");
    $stmt->execute([$id]);
    $message = "已刪除認養申請 (A" . str_pad($id, 3, '0', STR_PAD_LEFT) . ")。";
}

// 新增或更新處理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $application_id = $_POST['application_id'] ?? '';
    $member_id      = (int)($_POST['member_id'] ?? 0);
    $pet_id         = (int)($_POST['pet_id'] ?? 0);
    $status         = $_POST['status'] ?? 'Pending';
    $reason         = trim($_POST['reason'] ?? '線上提出認養申請');

    if ($member_id > 0 && $pet_id > 0) {
        if ($application_id !== '') {
            $stmt = $pdo->prepare("UPDATE adoption_applications SET member_id = ?, pet_id = ?, status = ?, reason = ? WHERE application_id = ?");
            $stmt->execute([$member_id, $pet_id, $status, $reason, (int)$application_id]);
            $message = "認養申請狀態更新成功！";
        } else {
            $stmt = $pdo->prepare("INSERT INTO adoption_applications (member_id, pet_id, living_environment, reason, status) VALUES (?, ?, '一般住宅', ?, ?)");
            $stmt->execute([$member_id, $pet_id, $reason, $status]);
            $message = "已成功建立認養申請！";
        }
    }
}

$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM adoption_applications WHERE application_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

$members = $pdo->query("SELECT member_id, full_name FROM members ORDER BY member_id ASC")->fetchAll();
$pets    = $pdo->query("SELECT pet_id, pet_name FROM pets ORDER BY pet_id ASC")->fetchAll();

$applications = $pdo->query("
    SELECT a.application_id, a.application_date, a.status, m.full_name, p.pet_name
    FROM adoption_applications a
    JOIN members m ON a.member_id = m.member_id
    JOIN pets p ON a.pet_id = p.pet_id
    ORDER BY a.application_id ASC
")->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>認養申請管理</h1>
    <p>記錄申請、審核進度與申請人</p>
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
    <form method="POST" action="applications.php">
      <input type="hidden" name="application_id" value="<?= htmlspecialchars($edit_item['application_id'] ?? '') ?>">
      <div class="form-group">
        <label for="member_id">會員 *</label>
        <select id="member_id" name="member_id" class="form-control" required>
          <?php foreach ($members as $m): ?>
            <option value="<?= $m['member_id'] ?>"
              <?= (isset($edit_item['member_id']) && $edit_item['member_id'] == $m['member_id']) ? 'selected' : '' ?>>
              M<?= str_pad($m['member_id'], 3, '0', STR_PAD_LEFT) ?> - <?= htmlspecialchars($m['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="pet_id">寵物 *</label>
        <select id="pet_id" name="pet_id" class="form-control" required>
          <?php foreach ($pets as $p): ?>
            <option value="<?= $p['pet_id'] ?>"
              <?= (isset($edit_item['pet_id']) && $edit_item['pet_id'] == $p['pet_id']) ? 'selected' : '' ?>>
              P<?= str_pad($p['pet_id'], 3, '0', STR_PAD_LEFT) ?> - <?= htmlspecialchars($p['pet_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="status">狀態</label>
        <select id="status" name="status" class="form-control">
          <option value="Pending" <?= ($edit_item['status'] ?? '') === 'Pending' ? 'selected' : '' ?>>待確認</option>
          <option value="Reviewing" <?= ($edit_item['status'] ?? '') === 'Reviewing' ? 'selected' : '' ?>>審核中</option>
          <option value="Approved" <?= ($edit_item['status'] ?? '') === 'Approved' ? 'selected' : '' ?>>已核准</option>
          <option value="Cancelled" <?= ($edit_item['status'] ?? '') === 'Cancelled' ? 'selected' : '' ?>>已取消</option>
        </select>
      </div>
      <div class="form-group">
        <label for="reason">申請說明 / 備註</label>
        <input type="text" id="reason" name="reason" class="form-control"
               placeholder="例如：公寓有安全防護網" value="<?= htmlspecialchars($edit_item['reason'] ?? '') ?>">
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $edit_item ? '儲存變更' : '送出新增' ?></button>
        <?php if ($edit_item): ?>
          <a href="applications.php" class="btn btn-outline">取消編輯</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>

  <!-- 右側：資料列表區 -->
  <section class="card">
    <div class="card-title">
      <span>認養申請列表</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>申請編號</th>
            <th>會員</th>
            <th>寵物</th>
            <th>申請日期</th>
            <th>狀態</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($applications as $app): ?>
            <tr>
              <td><strong>A<?= str_pad($app['application_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($app['full_name']) ?></td>
              <td><?= htmlspecialchars($app['pet_name']) ?></td>
              <td><?= date('m/d', strtotime($app['application_date'])) ?></td>
              <td><?= getStatusBadge($app['status']) ?></td>
              <td>
                <a href="applications.php?edit=<?= $app['application_id'] ?>" class="btn btn-outline btn-sm">編輯</a>
                <a href="applications.php?delete=<?= $app['application_id'] ?>" class="btn btn-danger-outline btn-sm"
                   onclick="return confirm('確定要刪除此申請紀錄嗎？');">刪除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="applications.php" class="btn btn-primary" onclick="document.getElementById('member_id').focus(); return false;">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
