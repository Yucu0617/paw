# PawLink 寵物認養與管理平台

本專案依據《資料庫管理系統期末專題》第五章「系統開發環境與架構」及第六章「系統操作與功能畫面說明」建置。

## 目錄結構
```text
pawlink/
├── index.php              # 平台首頁（瀏覽可認養寵物）
├── members.php            # 會員資料管理
├── pets.php               # 寵物資料管理
├── applications.php       # 認養申請管理
├── appointments.php       # 預約看寵管理
├── records.php            # 認養紀錄管理
├── db.php                 # PDO 資料庫連線設定
├── includes/
│   ├── header.php         # 全站頂部標頭與導覽列
│   └── footer.php         # 全站頁尾
├── assets/
│   └── css/
│       └── style.css      # 全站排版與樣式表
└── sql/
    └── pawlink.sql        # 資料表建置與初始範例資料
```

## 安裝與執行步驟（XAMPP）
1. 將 `pawlink` 資料夾解壓縮至 XAMPP 的 `htdocs/` 目錄下（例如 `C:\xampp\htdocs\pawlink`）。
2. 開啟 XAMPP Control Panel，啟動 **Apache** 與 **MySQL**。
3. 進入 `http://localhost/phpmyadmin`，匯入 `sql/pawlink.sql`（會自動建立 `pet_adoption` 資料庫與範例資料）。
4. 若您的 MySQL 帳號密碼非預設（`root` / 空密碼），請修改 `db.php` 中的連線設定。
5. 開啟瀏覽器前往 `http://localhost/pawlink/index.php` 即可操作。
