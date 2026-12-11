<?php
require_once 'db.php';
$page_title = '會員資料管理 - PawLink | 寵物認養平台';
$message = '';

// 刪除處理
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
        $stmt->execute([$id]);
        $message = "已刪除會員資料 (M" . str_pad($id, 3, '0', STR_PAD_LEFT) . ")。";
    } catch (PDOException $e) {
        $message = "無法刪除此會員（可能已有關聯的認養申請紀錄）。";
    }
}

// 新增或更新處理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member_id = $_POST['member_id'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');

    if ($full_name !== '' && $email !== '') {
        if ($member_id !== '') {
            $stmt = $pdo->prepare("UPDATE members SET full_name = ?, email = ?, phone = ? WHERE member_id = ?");
            $stmt->execute([$full_name, $email, $phone, (int)$member_id]);
            $message = "會員資料更新成功！";
        } else {
            $default_hash = password_hash('pawlink123', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO members (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)");
            $stmt->execute([$full_name, $email, $phone, $default_hash]);
            $message = "已成功新增會員資料！";
        }
    }
}

// 取得編輯目標
$edit_item = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_item = $stmt->fetch();
}

// 查詢所有會員
$members = $pdo->query("SELECT * FROM members ORDER BY member_id ASC")->fetchAll();

include 'includes/header.php';
?>

<section class="page-header">
  <div>
    <h1>會員資料管理</h1>
    <p>會員基本資料查詢與新增</p>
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
    <form method="POST" action="members.php">
      <input type="hidden" name="member_id" value="<?= htmlspecialchars($edit_item['member_id'] ?? '') ?>">
      <div class="form-group">
        <label for="full_name">姓名 *</label>
        <input type="text" id="full_name" name="full_name" class="form-control" required
               placeholder="例如：林怡安" value="<?= htmlspecialchars($edit_item['full_name'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="email">Email *</label>
        <input type="email" id="email" name="email" class="form-control" required
               placeholder="例如：a@example.com" value="<?= htmlspecialchars($edit_item['email'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label for="phone">電話</label>
        <input type="text" id="phone" name="phone" class="form-control"
               placeholder="例如：0912-000-111" value="<?= htmlspecialchars($edit_item['phone'] ?? '') ?>">
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $edit_item ? '儲存變更' : '送出新增' ?></button>
        <?php if ($edit_item): ?>
          <a href="members.php" class="btn btn-outline">取消編輯</a>
        <?php endif; ?>
      </div>
    </form>
  </aside>

  <!-- 右側：資料列表區 -->
  <section class="card">
    <div class="card-title">
      <span>會員資料列表</span>
    </div>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th>會員編號</th>
            <th>姓名</th>
            <th>Email</th>
            <th>電話</th>
            <th>註冊日期</th>
            <th>操作</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($members as $m): ?>
            <tr>
              <td><strong>M<?= str_pad($m['member_id'], 3, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= htmlspecialchars($m['full_name']) ?></td>
              <td><?= htmlspecialchars($m['email']) ?></td>
              <td><?= htmlspecialchars($m['phone'] ?? '-') ?></td>
              <td><?= date('Y/m/d', strtotime($m['created_at'])) ?></td>
              <td>
                <a href="members.php?edit=<?= $m['member_id'] ?>" class="btn btn-outline btn-sm">編輯</a>
                <a href="members.php?delete=<?= $m['member_id'] ?>" class="btn btn-danger-outline btn-sm"
                   onclick="return confirm('確定要刪除此會員嗎？');">刪除</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer">
      <a href="members.php" class="btn btn-primary" onclick="document.getElementById('full_name').focus(); return false;">+ 新增資料</a>
    </div>
  </section>
</div>

<?php include 'includes/footer.php'; ?>
