-- =====================================================
-- HỆ THỐNG QUẢN LÝ NGHIÊN CỨU KHOA HỌC - TGU
-- =====================================================

CREATE DATABASE IF NOT EXISTS nckh_tgu CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nckh_tgu;

DROP TABLE IF EXISTS cong_trinh;
DROP TABLE IF EXISTS nam_hoc;
DROP TABLE IF EXISTS nguoi_dung;
DROP TABLE IF EXISTS don_vi;

-- -----------------------------------------------------
-- Bảng: don_vi (Khoa/Phòng ban)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS don_vi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_don_vi VARCHAR(255) NOT NULL,
    ma_don_vi VARCHAR(50) UNIQUE NOT NULL,
    mo_ta TEXT,
    trang_thai TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Bảng: nguoi_dung
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS nguoi_dung (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ho_ten VARCHAR(255) NOT NULL,
    ten_dang_nhap VARCHAR(100) UNIQUE NOT NULL,
    mat_khau VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    so_dien_thoai VARCHAR(20),
    chuc_vu VARCHAR(100),
    hoc_ham VARCHAR(100),
    hoc_vi VARCHAR(100),
    don_vi_id INT,
    quyen ENUM('admin','giaovien') NOT NULL DEFAULT 'giaovien',
    avatar VARCHAR(500) DEFAULT NULL,
    trang_thai ENUM('active','locked') DEFAULT 'active',
    lan_cuoi_dang_nhap DATETIME,
    ghi_chu TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (don_vi_id) REFERENCES don_vi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Bảng: nam_hoc
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS nam_hoc (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_nam_hoc VARCHAR(20) NOT NULL,
    ngay_bat_dau DATE NOT NULL,
    ngay_ket_thuc DATE NOT NULL,
    dot_ke_khai VARCHAR(100),
    trang_thai ENUM('dang_thuc_hien','da_dong_so') DEFAULT 'dang_thuc_hien',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Bảng: cong_trinh
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS cong_trinh (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nguoi_dung_id INT NOT NULL,
    nam_hoc_id INT,
    ten_cong_trinh TEXT NOT NULL,
    loai_san_pham VARCHAR(150),
    cap_quan_ly VARCHAR(150),
    ngay_cong_bo DATE,
    don_vi_cong_nhan VARCHAR(255),
    xe_p_loai VARCHAR(20),
    chi_so_issn VARCHAR(100),
    thuoc_isi TINYINT(1) DEFAULT 0,
    thuoc_scopus TINYINT(1) DEFAULT 0,
    vai_tro VARCHAR(100),
    danh_muc_hdgsnn ENUM('tinh_diem','khong_tinh_diem','chua_xac_dinh') DEFAULT 'chua_xac_dinh',
    so_cong_trinh DECIMAL(5,2) DEFAULT 0,
    cong_trinh_thua DECIMAL(5,2) DEFAULT 0,
    cong_trinh_tich_luy DECIMAL(5,2) DEFAULT 0,
    dinh_muc DECIMAL(5,2) DEFAULT 0,
    tong_cong_trinh DECIMAL(5,2) DEFAULT 0,
    ghi_chu TEXT,
    trang_thai ENUM('da_gui','da_duyet','tu_choi') DEFAULT 'da_gui',
    ly_do_tu_choi TEXT,
    admin_ghi_chu TEXT,
    admin_duyet_id INT,
    ngay_duyet DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE,
    FOREIGN KEY (nam_hoc_id) REFERENCES nam_hoc(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_duyet_id) REFERENCES nguoi_dung(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------
-- Bảng: trang_thai_gv
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS trang_thai_gv (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nguoi_dung_id INT NOT NULL,
    nam_hoc_id INT NOT NULL,
    loai_trang_thai ENUM(
        'nghi_thai_san',        
        'nuoi_con_nho',         
        'di_hoc_mien_nckh',     
        'hoan_thanh_dinh_muc', 
        'khac'                  
    ) NOT NULL,
    mo_ta TEXT,                 
    ngay_bat_dau DATE,
    ngay_ket_thuc DATE,
    duoc_mien_nckh TINYINT(1) DEFAULT 0, 
    ghi_chu TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nguoi_dung_id) REFERENCES nguoi_dung(id) ON DELETE CASCADE,
    FOREIGN KEY (nam_hoc_id) REFERENCES nam_hoc(id) ON DELETE CASCADE,
    UNIQUE KEY uk_gv_namhoc_loai (nguoi_dung_id, nam_hoc_id, loai_trang_thai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- DỮ LIỆU MẪU
-- =====================================================

INSERT INTO don_vi (ten_don_vi, ma_don_vi) VALUES
('Phòng Quản lý KH&CN - HTQT', 'PHONG_KH'),
('Khoa Kỹ thuật & Công nghệ', 'KHOA_KT');

-- Tài khoản (mật khẩu 123456)
INSERT INTO nguoi_dung (ho_ten, ten_dang_nhap, mat_khau, email, chuc_vu, hoc_vi, don_vi_id, quyen, trang_thai) VALUES
('Ngô Thị Huỳnh Như', 'admin', MD5('123456'), 'nhu@tgu.edu.vn', 'Quản trị viên', 'ThS.', 1, 'admin', 'active'),
('Nguyễn Văn An', 'gv001', MD5('123456'), 'nva@tgu.edu.vn', 'Giảng viên', 'ThS.', 2, 'giaovien', 'active'),
('Trần Thị Bình', 'gv002', MD5('123456'), 'ttb@tgu.edu.vn', 'Giảng viên', 'TS.', 2, 'giaovien', 'active'),
('Lê Văn Cường', 'gv003', MD5('123456'), 'lvc@tgu.edu.vn', 'Trưởng bộ môn', 'TS.', 2, 'giaovien', 'active'),
('Phạm Thị Dung', 'gv004', MD5('123456'), 'ptd@tgu.edu.vn', 'Giảng viên', 'ThS.', 2, 'giaovien', 'locked'),
('Cao Nguyễn Thị Hoa', 'gv005', MD5('123456'), 'cnthoa@tgu.edu.vn', 'Giảng viên', 'ThS.', 2, 'giaovien', 'active');

-- Năm học
INSERT INTO nam_hoc (ten_nam_hoc, ngay_bat_dau, ngay_ket_thuc, dot_ke_khai, trang_thai) VALUES
('2025-2026', '2025-08-01', '2026-07-31', 'Đợt 1 (Học kỳ I)', 'dang_thuc_hien'),
('2024-2025', '2024-08-01', '2025-07-31', 'Tổng kết năm', 'da_dong_so'),
('2023-2024', '2023-08-01', '2024-07-31', 'Tổng kết năm', 'da_dong_so');

-- Công trình mẫu (nguoi_dung_id: admin=1, gv001=2, gv002=3, gv003=4, gv004=5, gv005=6)
-- nam_hoc_id: 1=2025-2026, 2=2024-2025, 3=2023-2024
INSERT INTO cong_trinh (nguoi_dung_id, nam_hoc_id, ten_cong_trinh, loai_san_pham, cap_quan_ly,
  ngay_cong_bo, don_vi_cong_nhan, xe_p_loai, chi_so_issn, thuoc_isi, thuoc_scopus, vai_tro,
  danh_muc_hdgsnn, so_cong_trinh, cong_trinh_thua, cong_trinh_tich_luy, dinh_muc, tong_cong_trinh,
  ghi_chu, trang_thai, admin_ghi_chu) VALUES
(2,1,'Ứng dụng trí tuệ nhân tạo trong giảng dạy lập trình tại trường đại học',
 'Bài báo khoa học (Tạp chí)','Cấp Trường (TGU)','2026-01-15',
 'Tạp chí Khoa học TGU','A','ISSN 1859-4921',0,0,'Tác giả chính',
 'tinh_diem',1.0,0.0,1.0,1.0,1.0,'Đã nộp bản in','da_duyet','Bài báo đạt yêu cầu, phê duyệt.'),

(2,1,'Nghiên cứu phương pháp học tăng cường trong bài toán điều khiển robot',
 'Bài báo khoa học (Tạp chí)','Quốc tế','2026-02-20',
 'IEEE Access','A+','ISSN 2169-3536',1,1,'Thành viên',
 'tinh_diem',0.5,0.0,0.5,1.0,0.5,'Bài báo Q1 ISI','da_gui',NULL),

(2,2,'Xây dựng hệ thống nhận diện khuôn mặt ứng dụng Deep Learning',
 'Đề tài/Dự án KH&CN','Cấp Trường (TGU)','2025-05-10',
 'Trường ĐH Tiền Giang','A','',0,0,'Chủ nhiệm đề tài',
 'khong_tinh_diem',1.0,0.5,1.5,1.0,1.5,'Đề tài nghiệm thu xuất sắc','da_duyet','Đề tài xuất sắc, phê duyệt.'),

(4,1,'Thiết kế và xử lý lưới GNSS độ chính xác cao cho khu vực TP. Mỹ Tho',
 'Tham luận hội thảo','Quốc gia','2026-03-15',
 'Hội thảo KH Trắc địa toàn quốc','B','ISBN 978-604-9900',0,0,'Tác giả chính',
 'tinh_diem',0.5,0.0,0.5,1.0,0.5,'Đã tham dự và trình bày','da_duyet','Tham luận đạt yêu cầu.'),

(4,1,'Ứng dụng GIS trong quản lý hạ tầng kỹ thuật đô thị tỉnh Tiền Giang',
 'Bài báo khoa học (Tạp chí)','Cấp Bộ/Tỉnh','2026-04-01',
 'Tạp chí Địa chính Việt Nam','B','ISSN 1859-4100',0,0,'Tác giả chính',
 'tinh_diem',1.0,0.0,1.0,1.0,1.0,'','da_gui',NULL),

(4,2,'Sustainable Prospect for Entire Replacement of River Sand with Recycled Glass Aggregate in 3D Printing Concrete',
 'Bài báo khoa học (Tạp chí)','Quốc tế','2025-04-15',
 'Construction and Building Materials (Elsevier)','A+','ISSN 0950-0618',1,1,'Tác giả chính',
 'tinh_diem',1.0,0.0,1.0,1.0,1.0,'Bài báo Q1 SCOPUS','da_duyet','Bài báo quốc tế Q1 xuất sắc.'),

(6,1,'Nghiên cứu ảnh hưởng của phụ gia tro bay đến cường độ và độ bền bê tông',
 'Bài báo khoa học (Tạp chí)','Cấp Trường (TGU)','2026-01-20',
 'Tạp chí Xây dựng','B','ISSN 0866-0762',0,0,'Tác giả chính',
 'tinh_diem',1.0,0.0,1.0,1.0,1.0,'','da_duyet','Đạt yêu cầu.'),

(6,1,'Ứng dụng BIM trong quản lý dự án xây dựng tại Tiền Giang',
 'Tham luận hội thảo','Cấp Trường (TGU)','2026-03-20',
 'Hội thảo KH Trường ĐHTG','B','',0,0,'Tác giả chính',
 'khong_tinh_diem',0.5,0.0,0.5,1.0,0.5,'Đã trình bày','tu_choi','Cần bổ sung tài liệu minh chứng.'),

(3,1,'Phân tích các nhân tố ảnh hưởng đến hiệu quả kinh doanh DNNVV tại Tiền Giang',
 'Tham luận hội thảo','Cấp Bộ/Tỉnh','2025-12-10',
 'Hội thảo Kinh tế ĐBSCL','B','',0,0,'Tác giả chính',
 'tinh_diem',0.5,0.0,0.5,1.0,0.5,'','da_duyet',NULL);
