<?php
require_once 'db.php';
$page_title = '認養紀錄 - PawLink | 寵物認養平台';
$message = '';

// 刪除處理
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM adoption_records WHERE adoption_id = ?");
    $stmt->execute([$id]);
    $message = "已刪除認養紀錄 (R" . str_pad($id, 3, '0', STR_PAD_LEFT) . ")。";
}

// 新增或更新處理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $adoption_id    = $_POST['adoption_id'] ?? '';
    $application_id = (int)($_POST['application_id'] ?? 0);
    $adoption_date  = $_POST['adoption_date'] ?? date('Y-m-d');
    $followup_note  = trim($_POST['followup_note'] ?? '');

    if ($application_id > 0) {
        try {
            if ($adoption_id !== '') {
                $stmt = $pdo->prepare("UPDATE adoption_records SET application_id = ?, adoption_date = ?, followup_note = ? WHERE adoption_id = ?");
                $stmt->execute([$application_id, $adoption_date, $followup_note, (int)$adoption_id]);
                $message = "認養紀錄更新成功！";
            } else {
                $contract_no = 'CT-' . date('Ymd') . '-' . str_pad($application_id, 3, '0', STR_PAD_LEFT) . '-' . rand(10, 99);
                $stmt = $pdo->prepare("INSERT INTO adoption_records (application_id, adoption_date, contract_no, followup_note) VALUES (?, ?, ?, ?)");
                $stmt->execute([$application_id, $adoption_date, $contract_no, $followup_note]);

                // 同步更新申請與寵物狀態為已核准/已認養
                $pdo->prepare("UPDATE adoption_applications SET status = 'Approved' WHERE application_id = ?")->execute([$application_id]);
                $pdo->prepare("UPDATE pets SET adoption_status = 'Adopted' WHERE pet_id = (SELECT pet_id FROM adoption_applications WHERE application_id = ?)")->execute([$application_id]);

                $message = "已成功建立正式認養紀錄！";
            }
        } catch (PDOException $e) {
            $message = "建立失敗：該申請案件可能已存在正式認養紀錄（每件申請僅能建立一筆認養紀錄）。";
        }
    }
}

$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM adoption_records WHERE adoption_id = ?");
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

$records = $pdo->query("
    SELECT r.adoption_id, r.adoption_date, r.followup_note, m.full_name, p.pet_name
    FROM adoption_records r
    JOIN adoption_applications a ON r.application_id = a.application_id
    JOIN members m ON a.member_id = m.member_id
    JOIN pets p ON a.pet_id = p.pet_id
    ORDER BY r.adoption_id ASC
")->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>認養紀錄</h1>
    <p>申請完成後建立正式認養紀錄</p>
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
    <form method="POST" action="records.php">
      <input type="hidden" name="adoption_id" value="<?= htmlspecialchars($edit_item['adoption_id'] ?? '') ?>">
      <div class="form-group">
        <label for="application_id">完成之認養申請 *</label>
        <select id="application_id" name="application_id" class="form-control" required>
          <?php foreach ($applications as $app): ?>
            <option value="<?= $app['application_id'] ?>"
              <?= (isset($edit_item['application_id']) && $edit_item['application_id'] == $app['application_id']) ? 'selected' : '' ?>>
              A<?= str_pad($app['application_id'], 3, '0', STR_PAD_LEFT) ?> - <?= htmlspecialchars($app['full_name']) ?>（<?= htmlspecialchars($app['pet_name']) ?>）
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label for="adoption_date">認養日期 *</label>
        <input type="date" id="adoption_date" name="adoption_date" class="form-control" required
               value="<?= htmlspecialchars($edit_item['adoption_date'] ?? date('Y-m-d')) ?>">
      </div>
      <div class="form-group">
        <label for="followup_note">備註</label>
        <input type="text" id="followup_note" name="followup_note" class="form-control"
               placeholder="例如：簽署認養契約、完成交接" value="<?= htmlspecialchars($edit_item['followup_note'] ?? '') ?>">
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $edit_item ? '儲存變更' : '送出新增' ?></button>
        <?php if ($edit_item): ?>
          <a href="records.php" class="btn btn-outline">取消編輯</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>

  <!-- 右側：資料列表區 -->
  <section class="card">
    <div class="card-title">
      <span>正式認養紀錄列表</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>紀錄編號</th>
            <th>會員</th>
            <th>寵物</th>
            <th>認養日期</th>
            <th>備註</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($records as $r): ?>
            <tr>
              <td><strong>R<?= str_pad($r['adoption_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($r['full_name']) ?></td>
              <td><?= htmlspecialchars($r['pet_name']) ?></td>
              <td><?= date('m/d', strtotime($r['adoption_date'])) ?></td>
              <td><?= htmlspecialchars($r['followup_note'] ?? '-') ?></td>
              <td>
                <a href="records.php?edit=<?= $r['adoption_id'] ?>" class="btn btn-outline btn-sm">編輯</a>
                <a href="records.php?delete=<?= $r['adoption_id'] ?>" class="btn btn-danger-outline btn-sm"
                   onclick="return confirm('確定要刪除此認養紀錄嗎？');">刪除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="records.php" class="btn btn-primary" onclick="document.getElementById('application_id').focus(); return false;">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
