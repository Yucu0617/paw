<?php
require_once 'db.php';
$page_title = '預約看寵管理 - PawLink | 寵物認養平台';
$message = '';

// 刪除處理
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM visit_appointments WHERE appointment_id = ?");
    $stmt->execute([$id]);
    $message = "已刪除看寵預約 (V" . str_pad($id, 3, '0', STR_PAD_LEFT) . ")。";
}

// 新增或更新處理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $application_id = (int)($_POST['application_id'] ?? 0);
    $appointment_at = $_POST['appointment_at'] ?? '';
    $location       = trim($_POST['location'] ?? '中途之家');
    $visit_status   = $_POST['visit_status'] ?? 'Pending';

    if ($application_id > 0 && $appointment_at !== '') {
        $formatted_dt = str_replace('T', ' ', $appointment_at);
        if (strlen($formatted_dt) === 16) {
            $formatted_dt .= ':00';
        }

        if ($appointment_id !== '') {
            $stmt = $pdo->prepare("UPDATE visit_appointments SET application_id = ?, appointment_at = ?, location = ?, visit_status = ? WHERE appointment_id = ?");
            $stmt->execute([$application_id, $formatted_dt, $location, $visit_status, (int)$appointment_id]);
            $message = "預約資料更新成功！";
        } else {
            $stmt = $pdo->prepare("INSERT INTO visit_appointments (application_id, appointment_at, location, visit_status) VALUES (?, ?, ?, ?)");
            $stmt->execute([$application_id, $formatted_dt, $location, $visit_status]);
            $message = "已成功安排看寵預約！";
        }
    }
}

$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM visit_appointments WHERE appointment_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

$applications = $pdo->query("
    SELECT a.application_id, m.full_name, p.pet_name
    FROM adoption_applications a
    JOIN members m ON a.member_id = m.member_id
    JOIN pets p ON a.pet_id = p.pet_id
    ORDER BY a.application_id ASC
")->fetchAll();

$appointments = $pdo->query("
    SELECT v.*, a.application_id
    FROM visit_appointments v
    JOIN adoption_applications a ON v.application_id = a.application_id
    ORDER BY v.appointment_id ASC
")->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>預約看寵管理</h1>
    <p>安排看寵時間，並追蹤預約狀態</p>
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
    <form method="POST" action="appointments.php">
      <input type="hidden" name="appointment_id" value="<?= htmlspecialchars($edit_item['appointment_id'] ?? '') ?>">
      <div class="form-group">
        <label for="application_id">申請案件 *</label>
        <select id="application_id" name="application_id" class="form-control" required>
          <?php foreach ($applications as $app): ?>
            <option value="<?= $app['application_id'] ?>"
              <?= (isset($edit_item['application_id']) && $edit_item['application_id'] == $app['application_id']) ? 'selected' : '' ?>>
              A<?= str_pad($app['application_id'], 3, '0', STR_PAD_LEFT) ?> (<?= htmlspecialchars($app['full_name']) ?> - <?= htmlspecialchars($app['pet_name']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="appointment_at">日期時間 *</label>
        <?php
          $dt_val = $edit_item ? date('Y-m-d\TH:i', strtotime($edit_item['appointment_at'])) : '2026-12-15T14:00';
        ?>
        <input type="datetime-local" id="appointment_at" name="appointment_at" class="form-control" required
               value="<?= htmlspecialchars($dt_val) ?>">
      </div>
      <div class="form-group">
        <label for="location">地點 *</label>
        <input type="text" id="location" name="location" class="form-control" required
               placeholder="例如：中途之家" value="<?= htmlspecialchars($edit_item['location'] ?? '中途之家') ?>">
      </div>
      <div class="form-group">
        <label for="visit_status">狀態</label>
        <select id="visit_status" name="visit_status" class="form-control">
          <option value="Pending" <?= ($edit_item['visit_status'] ?? '') === 'Pending' ? 'selected' : '' ?>>待確認</option>
          <option value="Confirmed" <?= ($edit_item['visit_status'] ?? '') === 'Confirmed' ? 'selected' : '' ?>>已確認</option>
          <option value="Completed" <?= ($edit_item['visit_status'] ?? '') === 'Completed' ? 'selected' : '' ?>>已完成</option>
          <option value="Cancelled" <?= ($edit_item['visit_status'] ?? '') === 'Cancelled' ? 'selected' : '' ?>>已取消</option>
        </select>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $edit_item ? '儲存變更' : '送出新增' ?></button>
        <?php if ($edit_item): ?>
          <a href="appointments.php" class="btn btn-outline">取消編輯</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>

  <!-- 右側：資料列表區 -->
  <section class="card">
    <div class="card-title">
      <span>預約看寵列表</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>預約編號</th>
            <th>申請</th>
            <th>日期時間</th>
            <th>地點</th>
            <th>狀態</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($appointments as $v): ?>
            <tr>
              <td><strong>V<?= str_pad($v['appointment_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
              <td>A<?= str_pad($v['application_id'], 3, '0', STR_PAD_LEFT) ?></td>
              <td><?= date('m/d H:i', strtotime($v['appointment_at'])) ?></td>
              <td><?= htmlspecialchars($v['location']) ?></td>
              <td><?= getStatusBadge($v['visit_status']) ?></td>
              <td>
                <a href="appointments.php?edit=<?= $v['appointment_id'] ?>" class="btn btn-outline btn-sm">編輯</a>
                <a href="appointments.php?delete=<?= $v['appointment_id'] ?>" class="btn btn-danger-outline btn-sm"
                   onclick="return confirm('確定要刪除此預約嗎？');">刪除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="appointments.php" class="btn btn-primary" onclick="document.getElementById('application_id').focus(); return false;">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
