-- PawLink 寵物認養與管理平台資料庫建置腳本
CREATE DATABASE IF NOT EXISTS pet_adoption
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE pet_adoption;

-- 1. 會員資料表
CREATE TABLE IF NOT EXISTS members (
  member_id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(80) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  phone VARCHAR(20),
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. 寵物分類資料表
CREATE TABLE IF NOT EXISTS pet_categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(40) NOT NULL UNIQUE,
  description VARCHAR(255)
) ENGINE=InnoDB;

-- 3. 收容單位資料表
CREATE TABLE IF NOT EXISTS shelters (
  shelter_id INT AUTO_INCREMENT PRIMARY KEY,
  shelter_name VARCHAR(120) NOT NULL,
  address VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  contact_person VARCHAR(80)
) ENGINE=InnoDB;

-- 4. 寵物資料表
CREATE TABLE IF NOT EXISTS pets (
  pet_id INT AUTO_INCREMENT PRIMARY KEY,
  shelter_id INT NOT NULL DEFAULT 1,
  category_id INT NOT NULL,
  pet_name VARCHAR(80) NOT NULL,
  breed VARCHAR(80),
  sex ENUM('Male', 'Female', 'Unknown') NOT NULL DEFAULT 'Unknown',
  birth_date DATE,
  age_label VARCHAR(20) DEFAULT '1歲',
  color VARCHAR(50),
  description TEXT,
  health_status VARCHAR(120),
  photo_url VARCHAR(500),
  adoption_status ENUM('Available', 'Pending', 'Adopted') NOT NULL DEFAULT 'Available',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pets_shelter FOREIGN KEY (shelter_id) REFERENCES shelters(shelter_id),
  CONSTRAINT fk_pets_category FOREIGN KEY (category_id) REFERENCES pet_categories(category_id),
  INDEX idx_pet_status (adoption_status),
  INDEX idx_pet_category (category_id)
) ENGINE=InnoDB;

-- 5. 認養申請資料表
CREATE TABLE IF NOT EXISTS adoption_applications (
  application_id INT AUTO_INCREMENT PRIMARY KEY,
  member_id INT NOT NULL,
  pet_id INT NOT NULL,
  application_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  living_environment VARCHAR(255) NOT NULL DEFAULT '一般住宅',
  experience TEXT,
  reason TEXT NOT NULL,
  status ENUM('Pending', 'Reviewing', 'Approved', 'Rejected', 'Cancelled') NOT NULL DEFAULT 'Pending',
  reviewer_note TEXT,
  CONSTRAINT fk_application_member FOREIGN KEY (member_id) REFERENCES members(member_id),
  CONSTRAINT fk_application_pet FOREIGN KEY (pet_id) REFERENCES pets(pet_id),
  INDEX idx_application_status (status),
  INDEX idx_application_date (application_date)
) ENGINE=InnoDB;

-- 6. 預約看寵資料表
CREATE TABLE IF NOT EXISTS visit_appointments (
  appointment_id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  appointment_at DATETIME NOT NULL,
  location VARCHAR(120) NOT NULL DEFAULT '中途之家',
  visit_status ENUM('Pending', 'Confirmed', 'Completed', 'Cancelled', 'NoShow') NOT NULL DEFAULT 'Pending',
  note VARCHAR(255),
  CONSTRAINT fk_appointment_application FOREIGN KEY (application_id) REFERENCES adoption_applications(application_id) ON DELETE CASCADE,
  INDEX idx_appointment_time (appointment_at)
) ENGINE=InnoDB;

-- 7. 認養紀錄資料表
CREATE TABLE IF NOT EXISTS adoption_records (
  adoption_id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL UNIQUE,
  adoption_date DATE NOT NULL,
  contract_no VARCHAR(40) NOT NULL UNIQUE,
  followup_note TEXT,
  CONSTRAINT fk_adoption_application FOREIGN KEY (application_id) REFERENCES adoption_applications(application_id)
) ENGINE=InnoDB;

-- 預設測試資料（對齊報告第六章畫面範例）
INSERT INTO pet_categories (category_name, description) VALUES
('狗', '犬類'),
('貓', '貓類'),
('其他', '其他動物');

INSERT INTO shelters (shelter_name, address, phone, contact_person) VALUES
('中途之家', '臺北市中正區示範路100號', '02-23456789', '林小姐'),
('合作園區', '新北市板橋區示範街20號', '02-22345678', '張先生');

INSERT INTO members (full_name, email, phone, password_hash, created_at) VALUES
('林怡安', 'a@example.com', '0912-000-111', 'demo_hash_001', '2026-11-20 10:00:00'),
('陳柏宇', 'b@example.com', '0922-000-222', 'demo_hash_002', '2026-11-21 11:30:00');

INSERT INTO pets (shelter_id, category_id, pet_name, breed, sex, age_label, health_status, adoption_status) VALUES
(1, 1, '小白', '米克斯', 'Male', '2歲', '已疫苗', 'Available'),
(1, 2, '橘橘', '米克斯', 'Female', '1歲', '已除蟲', 'Available'),
(2, 1, '豆豆', '米克斯', 'Male', '5歲', '健康檢查', 'Pending');

INSERT INTO adoption_applications (member_id, pet_id, application_date, living_environment, reason, status) VALUES
(1, 1, '2026-11-22 09:00:00', '公寓有窗網', '喜歡狗狗，希望給予溫暖家庭', 'Reviewing'),
(2, 2, '2026-11-23 14:20:00', '透天住宅', '已有養貓經驗', 'Pending'),
(1, 3, '2026-11-24 16:45:00', '公寓', '想再認養一隻伴侶犬', 'Cancelled');

INSERT INTO visit_appointments (application_id, appointment_at, location, visit_status, note) VALUES
(1, '2026-11-28 14:00:00', '中途之家', 'Confirmed', '初訪互動'),
(2, '2026-11-29 10:30:00', '合作園區', 'Pending', '確認互動時間');

INSERT INTO adoption_records (application_id, adoption_date, contract_no, followup_note) VALUES
(1, '2026-11-30', 'CT-20261130-001', '簽署認養契約'),
(2, '2026-12-01', 'CT-20261201-002', '完成交接');
