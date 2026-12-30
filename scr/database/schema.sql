-- ====================================================================
-- HỆ THỐNG CƠ SỞ DỮ LIỆU LƯU TRỮ VÀ BẢO TỒN TƯ LIỆU VĂN HÓA TRUYỀN THỐNG 54 DÂN TỘC VIỆT NAM
-- Tên CSDL: heritage_archive_db (Chuẩn Dublin Core & UNESCO FPIC)
-- Chuẩn mã hóa: utf8mb4 / utf8mb4_unicode_ci
-- Tương thích: MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+ (phpMyAdmin XAMPP)
-- ====================================================================

CREATE DATABASE IF NOT EXISTS `heritage_archive_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `heritage_archive_db`;

-- Tắt kiểm tra khóa ngoại tạm thời khi khởi tạo cấu trúc
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- ====================================================================
-- 1. BẢNG: dan_toc (54 Thành phần Dân tộc Việt Nam)
-- Đối chiếu: dan-toc.php, them-tu-lieu.php, kho-tu-lieu.php, admin/index.php
-- ====================================================================
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `dan_toc`;
CREATE TABLE `dan_toc` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_dan_toc` VARCHAR(50) NOT NULL COMMENT 'Mã định danh (slug): hmong, dao, tay, thai, cham, ede...',
  `ten_dan_toc` VARCHAR(100) NOT NULL COMMENT 'Tên gọi chính thức theo danh mục 54 dân tộc',
  `ten_goi_khac` VARCHAR(255) DEFAULT NULL COMMENT 'Tên gọi khác/tự gọi: Mèo, Miêu, Tày Đăm, Kìm Miền...',
  `nhom_ngu_he` VARCHAR(100) NOT NULL COMMENT 'Ngữ hệ: Việt - Mường, Tày - Thái, Môn - Khmer, Mông - Dao, Kađai, Nam Đảo, Hán - Tạng...',
  `dia_ban_cu_tru` VARCHAR(255) NOT NULL COMMENT 'Vùng miền: Tây Bắc, Đông Bắc, Tây Nguyên, Bắc Trung Bộ, Nam Bộ...',
  `dan_so_uoc_tinh` INT UNSIGNED DEFAULT NULL COMMENT 'Dân số ước tính theo điều tra nhân chủng học',
  `dac_diem_van_hoa` TEXT DEFAULT NULL COMMENT 'Tổng quan văn hóa, tập quán cư trú, tín ngưỡng',
  `anh_dai_dien` VARCHAR(500) DEFAULT NULL COMMENT 'Ảnh tiêu biểu đại diện trang phục/văn hóa dân tộc',
  `thu_tu` SMALLINT UNSIGNED DEFAULT 0 COMMENT 'Thứ tự hiển thị',
  `trang_thai` TINYINT(1) DEFAULT 1 COMMENT '1: Hoạt động, 0: Tạm ẩn',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_dan_toc_ma` (`ma_dan_toc`),
  KEY `idx_dan_toc_ngu_he` (`nhom_ngu_he`),
  KEY `idx_dan_toc_dia_ban` (`dia_ban_cu_tru`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục 54 dân tộc và phân nhóm ngữ hệ nhân chủng học';
SET FOREIGN_KEY_CHECKS = 1;
-- ====================================================================
-- 2. BẢNG: chu_de (Chủ đề & Lĩnh vực Di sản Văn hóa)
-- Đối chiếu: chu-de.php, them-tu-lieu.php, kho-tu-lieu.php
-- ====================================================================
DROP TABLE IF EXISTS `chu_de`;
CREATE TABLE `chu_de` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_chu_de` VARCHAR(50) NOT NULL COMMENT 'Mã định danh slug: le-hoi-nghi-le, trang-phuc-tho-cam, su-thi-truyen-ke...',
  `ten_chu_de` VARCHAR(150) NOT NULL COMMENT 'Tên chủ đề: Lễ hội, Trang phục, Sử thi, Âm nhạc...',
  `loai_hinh` ENUM('phi_vat_the', 'vat_the', 'tri_thuc') NOT NULL DEFAULT 'phi_vat_the' COMMENT 'Phân loại UNESCO & Luật Di sản',
  `mo_ta` TEXT DEFAULT NULL COMMENT 'Mô tả khái quát phạm vi di sản trong chủ đề',
  `icon` VARCHAR(50) DEFAULT 'category' COMMENT 'Mã icon Google Material Symbols',
  `anh_dai_dien` VARCHAR(500) DEFAULT NULL COMMENT 'Ảnh minh họa chủ đề',
  `thu_tu` SMALLINT UNSIGNED DEFAULT 0,
  `trang_thai` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_chu_de_ma` (`ma_chu_de`),
  KEY `idx_chu_de_loai_hinh` (`loai_hinh`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Phân loại chủ đề di sản vật thể, phi vật thể và tri thức bản địa';

-- ====================================================================
-- 3. BẢNG: nguoi_dung (Tài khoản Người dùng, Học giả & Quản trị)
-- Đối chiếu: dang-nhap.php, dang-ky.php, ho-so.php, admin/quan-ly-nguoi-dung.php
-- ====================================================================
DROP TABLE IF EXISTS `nguoi_dung`;
CREATE TABLE `nguoi_dung` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL COMMENT 'Email học thuật / định danh đăng nhập',
  `mat_khau_hash` VARCHAR(255) NOT NULL COMMENT 'Mật khẩu băm (bcrypt/argon2/sha256)',
  `google_sub` VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL COMMENT 'Định danh sub của Google; NULL khi chưa liên kết',
  `ho_ten` VARCHAR(150) NOT NULL COMMENT 'Họ và tên đầy đủ',
  `hoc_ham_hoc_vi` VARCHAR(50) DEFAULT NULL COMMENT 'Học hàm/học vị: GS, PGS, TS, ThS, NCS, NNND, NNUT...',
  `don_vi_cong_tac` VARCHAR(255) DEFAULT NULL COMMENT 'Viện Dân tộc học, Đại học Quốc gia, Bảo tàng...',
  `khoa_ban_chuyen_mon` VARCHAR(150) DEFAULT NULL COMMENT 'Bộ môn Nhân học Văn hóa, Phòng Di sản...',
  `ma_orcid` VARCHAR(50) DEFAULT NULL COMMENT 'Mã định danh học giả quốc tế: 0000-0002-1823-4491',
  `anh_dai_dien` VARCHAR(500) DEFAULT NULL COMMENT 'Ảnh chân dung học giả/quản trị',
  `vai_tro` ENUM('admin', 'reviewer', 'scholar', 'reader') NOT NULL DEFAULT 'reader' COMMENT 'Super Admin, Hội đồng Thẩm định, Nhà nghiên cứu, Độc giả',
  `cap_fpic_duoc_phep` ENUM('level_1_open', 'level_2_academic', 'level_3_sacred') NOT NULL DEFAULT 'level_1_open' COMMENT 'Hạn mức tiếp cận tài liệu tâm linh FPIC',
  `linh_vuc_chuyen_mon` TEXT DEFAULT NULL COMMENT 'Lĩnh vực quan tâm (Dân tộc học, Ngôn ngữ cổ, Âm nhạc, Thổ cẩm...)',
  `cam_ket_fpic` TINYINT(1) DEFAULT 0 COMMENT 'Đã ký cam kết đạo đức nghiên cứu dân tộc học FPIC',
  `api_token` VARCHAR(100) DEFAULT NULL COMMENT 'Khóa truy cập API OAI-PMH / Dublin Core Harvester',
  `token_het_han` DATETIME DEFAULT NULL,
  `xac_thuc_2fa` TINYINT(1) DEFAULT 0 COMMENT '1: Đã bật xác thực 2 bước FIDO2/TOTP',
  `trang_thai` ENUM('active', 'pending', 'locked') NOT NULL DEFAULT 'pending' COMMENT 'Đang hoạt động, Chờ duyệt ORCID, Tạm khóa',
  `ngay_kich_hoat` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_nguoi_dung_email` (`email`),
  UNIQUE KEY `uk_nguoi_dung_google_sub` (`google_sub`),
  UNIQUE KEY `uk_nguoi_dung_orcid` (`ma_orcid`),
  UNIQUE KEY `uk_nguoi_dung_token` (`api_token`),
  KEY `idx_nguoi_dung_vai_tro` (`vai_tro`),
  KEY `idx_nguoi_dung_trang_thai` (`trang_thai`),
  KEY `idx_nguoi_dung_fpic` (`cap_fpic_duoc_phep`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hồ sơ người dùng, học giả nghiên cứu và phân quyền RBAC';

-- ====================================================================
-- 4. BẢNG: phan_quyen_he_thong (Ma trận phân quyền chi tiết RBAC)
-- Đối chiếu: admin/quan-ly-nguoi-dung.php (RBAC Drawer Matrix)
-- ====================================================================
DROP TABLE IF EXISTS `phan_quyen_he_thong`;
CREATE TABLE `phan_quyen_he_thong` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `phan_he` ENUM('audio_video', 'han_nom_ancient_script', 'qr_code_management', 'fpic_sacred_level3', 'dublin_core_export') NOT NULL COMMENT 'Phân hệ nghiệp vụ trong ma trận RBAC',
  `quyen_xem` TINYINT(1) DEFAULT 1 COMMENT 'Quyền tra cứu / xem chi tiết',
  `quyen_bien_tap` TINYINT(1) DEFAULT 0 COMMENT 'Quyền thêm/sửa hồ sơ',
  `quyen_duyet` TINYINT(1) DEFAULT 0 COMMENT 'Quyền thẩm định/blind-peer review',
  `quyen_xuat_ban` TINYINT(1) DEFAULT 0 COMMENT 'Quyền công bố lên CSDL quốc gia',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rbac_user_feature` (`nguoi_dung_id`, `phan_he`),
  CONSTRAINT `fk_rbac_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ma trận đặc quyền RBAC chi tiết theo từng phân hệ chức năng';

-- ====================================================================
-- 5. BẢNG: tu_lieu (Hồ sơ Tư liệu Di sản Văn hóa - Chuẩn Dublin Core 15 Elements)
-- Đối chiếu: them-tu-lieu.php, chi-tiet-tu-lieu.php, kho-tu-lieu.php, tim-kiem.php, tra-cuu-qr.php
-- ====================================================================
DROP TABLE IF EXISTS `tu_lieu`;
CREATE TABLE `tu_lieu` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_tiep_nhan` VARCHAR(50) NOT NULL COMMENT 'Mã tiếp nhận tự động (Accession No.): VN-HM-2025-0142, TL-HM-2024-089',
  `ten_tu_lieu` VARCHAR(255) NOT NULL COMMENT 'dc:title - Tên phổ thông tiếng Việt của tư liệu',
  `ten_ban_dia` VARCHAR(255) DEFAULT NULL COMMENT 'Tên bản địa / Ký âm ngữ tộc (Đing Năm, Kềnh, Hơmon, Khan, Then...)',
  `dan_toc_id` INT UNSIGNED NOT NULL COMMENT 'Cộng đồng dân tộc chủ thể',
  `chu_de_id` INT UNSIGNED NOT NULL COMMENT 'Phân loại chủ đề di sản',
  `loai_dinh_dang` ENUM('audio_lossless', 'scan_8k', 'doc_manuscript', 'video_field_4k', '3d_mesh', 'hinh_anh') NOT NULL DEFAULT 'audio_lossless' COMMENT 'Định dạng vật lý / lưu trữ master',
  
  -- 15 Trường chuẩn Dublin Core Metadata Schema
  `dc_title` VARCHAR(255) DEFAULT NULL COMMENT 'dc:title - Tiêu đề học thuật',
  `dc_creator` VARCHAR(255) DEFAULT NULL COMMENT 'dc:creator - Nghệ nhân chủ thể / Người thực hành di sản',
  `dc_contributor` VARCHAR(255) DEFAULT NULL COMMENT 'dc:contributor - Cán bộ điền dã / Nhóm nghiên cứu',
  `dc_publisher` VARCHAR(255) DEFAULT 'Hệ thống Di Sản Số Việt Nam' COMMENT 'dc:publisher - Cơ quan xuất bản số',
  `dc_date` VARCHAR(50) DEFAULT NULL COMMENT 'dc:date - Niên đại / Thời gian thu thập điền dã (YYYY-MM)',
  `dc_format` VARCHAR(100) DEFAULT NULL COMMENT 'dc:format - MIME Type & Codec (audio/x-flac 24bit/96kHz, image/tiff 16bit...)',
  `dc_identifier` VARCHAR(255) DEFAULT NULL COMMENT 'dc:identifier - URI định danh vĩnh viễn (ARK / Handle / URN)',
  `dc_language` VARCHAR(100) DEFAULT 'vie' COMMENT 'dc:language - Mã ngôn ngữ ISO 639-3 (vie, hmn, tay, rad...)',
  `dc_coverage_spatial` VARCHAR(255) DEFAULT NULL COMMENT 'dc:coverage.spatial - Địa bàn thu thập thực địa (Thôn/Xã/Huyện/Tỉnh)',
  `dc_rights` VARCHAR(255) DEFAULT 'CC BY-NC-ND 4.0' COMMENT 'dc:rights - Giấy phép bản quyền & Quyền sở hữu tri thức bản địa',
  `dc_subject` VARCHAR(500) DEFAULT NULL COMMENT 'dc:subject - Từ khóa định danh phân tách bằng dấu chấm phẩy',
  `dc_source` VARCHAR(255) DEFAULT NULL COMMENT 'dc:source - Nguồn thu thập gốc / Tên dự án điền dã',
  `dc_description` TEXT DEFAULT NULL COMMENT 'dc:description - Tóm tắt thư mục, kỹ thuật chế tác và bối cảnh trình diễn',
  `gioi_thieu_en` TEXT DEFAULT NULL COMMENT 'Bản giới thiệu tiếng Anh để đọc cho khách tham quan',
  `ten_tu_lieu_en` VARCHAR(255) DEFAULT NULL COMMENT 'Tiêu đề tiếng Anh trên QR',
  `qr_metadata_en` JSON DEFAULT NULL COMMENT 'Thông tin bổ sung tiếng Anh trên QR',
  `dc_type` VARCHAR(100) DEFAULT 'PhysicalObject' COMMENT 'dc:type - Phân loại tài nguyên DCMI Type Vocabulary',
  `dc_relation` VARCHAR(255) DEFAULT NULL COMMENT 'dc:relation - Liên kết bộ sưu tập liên quan',

  -- Dữ liệu khảo sát thực địa & Nghiên cứu sâu
  `toa_do_gps` VARCHAR(100) DEFAULT NULL COMMENT 'Tọa độ GPS điền dã: 22°21\'48.2"N 103°50\'12.4"E',
  `thiet_bi_so_hoa` VARCHAR(255) DEFAULT NULL COMMENT 'Hasselblad H6D-100c, Sony PCM-D100 Hi-Res, 3D Scanner...',
  `don_vi_luu_tru_goc` VARCHAR(255) DEFAULT NULL COMMENT 'Kho bảo quản cổ vật, Bảo tàng Dân tộc học...',
  `trich_loi_nghe_nhan` TEXT DEFAULT NULL COMMENT 'Trích dẫn điền dã, phỏng vấn nghệ nhân cao tuổi',
  `y_nghia_nghe_thuat` MEDIUMTEXT DEFAULT NULL COMMENT 'Phân tích nhân chủng học, kỹ thuật tạo hình, triết lý dân gian',

  -- Phân cấp bảo mật & Kiểm soát FPIC (UNESCO)
  `cap_do_truy_cap` ENUM('open_access', 'academic_only', 'sacred_restricted') NOT NULL DEFAULT 'open_access' COMMENT 'Cấp 1: Công khai, Cấp 2: Nghiên cứu, Cấp 3: Tâm linh bảo mật',
  
  -- File đa phương tiện hiển thị nhanh
  `anh_chinh` VARCHAR(500) DEFAULT NULL COMMENT 'URL ảnh đại diện chính của tư liệu',
  `audio_preview` VARCHAR(500) DEFAULT NULL COMMENT 'URL file âm thanh nghe thử / audio player',
  `thuyet_minh_vi` VARCHAR(500) DEFAULT NULL COMMENT 'MP3 giới thiệu tiếng Việt; tách khỏi audio_preview',
  `thuyet_minh_en` VARCHAR(500) DEFAULT NULL COMMENT 'MP3 giới thiệu tiếng Anh; tách khỏi audio_preview',
  `mo_hinh_3d_url` VARCHAR(500) DEFAULT NULL COMMENT 'URL mô hình phục dựng 3D / Photogrammetry',
  
  -- Số liệu tương tác & Trạng thái thẩm định
  `luot_xem` INT UNSIGNED DEFAULT 0 COMMENT 'Số lượt xem chi tiết',
  `luot_tai` INT UNSIGNED DEFAULT 0 COMMENT 'Số lượt tải xuống file tài liệu',
  `nguoi_tao_id` INT UNSIGNED DEFAULT NULL COMMENT 'Tài khoản cán bộ/học giả tạo hồ sơ',
  `nguoi_duyet_id` INT UNSIGNED DEFAULT NULL COMMENT 'Tài khoản thành viên Hội đồng thẩm định duyệt',
  `trang_thai` ENUM('nhap', 'cho_duyet', 'da_xuat_ban', 'tu_choi') NOT NULL DEFAULT 'nhap' COMMENT 'Quy trình thẩm định hồ sơ',
  `ly_do_tu_choi` TEXT DEFAULT NULL,
  `ngay_xuat_ban` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tu_lieu_ma` (`ma_tiep_nhan`),
  KEY `idx_tu_lieu_dan_toc` (`dan_toc_id`),
  KEY `idx_tu_lieu_chu_de` (`chu_de_id`),
  KEY `idx_tu_lieu_cap_do` (`cap_do_truy_cap`),
  KEY `idx_tu_lieu_trang_thai` (`trang_thai`),
  KEY `idx_tu_lieu_loai_dinh_dang` (`loai_dinh_dang`),
  FULLTEXT KEY `ft_tu_lieu_tim_kiem` (`ten_tu_lieu`, `ten_ban_dia`, `dc_title`, `dc_subject`, `dc_description`, `dc_creator`),
  CONSTRAINT `fk_tu_lieu_dan_toc` FOREIGN KEY (`dan_toc_id`) REFERENCES `dan_toc` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tu_lieu_chu_de` FOREIGN KEY (`chu_de_id`) REFERENCES `chu_de` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_tu_lieu_nguoi_tao` FOREIGN KEY (`nguoi_tao_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_tu_lieu_nguoi_duyet` FOREIGN KEY (`nguoi_duyet_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hồ sơ tư liệu di sản chuẩn Dublin Core 15 siêu dữ liệu';

-- ====================================================================
-- 6. BẢNG: tep_dinh_kem (Tập tin đính kèm Master Lossless, Scan 8K, PDF-A, 3D)
-- Đối chiếu: them-tu-lieu.php (Mục 04), chi-tiet-tu-lieu.php
-- ====================================================================
DROP TABLE IF EXISTS `tep_dinh_kem`;
CREATE TABLE `tep_dinh_kem` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tu_lieu_id` INT UNSIGNED NOT NULL,
  `ten_file_goc` VARCHAR(255) NOT NULL COMMENT 'Tên file gốc: VN_HG_DongVan_KhenMong_Master_96k24b.wav',
  `duong_dan_luu_tru` VARCHAR(500) NOT NULL COMMENT 'Đường dẫn vật lý / URL lưu trữ đám mây',
  `loai_file` ENUM('audio', 'image', 'video', 'document', 'model_3d') NOT NULL COMMENT 'Phân loại đa phương tiện',
  `dinh_dang_mime` VARCHAR(100) NOT NULL COMMENT 'MIME Type: audio/flac, audio/wav, image/tiff, application/pdf, model/gltf-binary',
  `dung_luong_bytes` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Dung lượng file tính bằng bytes',
  `checksum_sha256` VARCHAR(64) DEFAULT NULL COMMENT 'Mã băm kiểm toàn vẹn dữ liệu SHA-256',
  `la_master_file` TINYINT(1) DEFAULT 0 COMMENT '1: Master lossless nguyên bản, 0: Bản nén xem trước preview',
  `chu_thich_file` VARCHAR(255) DEFAULT NULL COMMENT 'Góc chụp, kênh thu âm, số trang bản thảo...',
  `thu_tu` SMALLINT UNSIGNED DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tep_tu_lieu` (`tu_lieu_id`),
  KEY `idx_tep_loai_file` (`loai_file`),
  CONSTRAINT `fk_tep_tu_lieu` FOREIGN KEY (`tu_lieu_id`) REFERENCES `tu_lieu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tập tin số hóa lưu trữ nguyên bản và dẫn xuất đa định dạng';

-- ====================================================================
-- 7. BẢNG: qr_registry (Sổ đăng ký & Quản lý Mã QR Code Di sản Động)
-- Đối chiếu: admin/quan-ly-qr.php, them-tu-lieu.php, tra-cuu-qr.php
-- ====================================================================
DROP TABLE IF EXISTS `qr_registry`;
CREATE TABLE `qr_registry` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tu_lieu_id` INT UNSIGNED NOT NULL,
  `ma_accession` VARCHAR(50) NOT NULL COMMENT 'Mã Accession đồng bộ: VN-HM-2025-0142',
  `ma_qr_token` VARCHAR(64) NOT NULL COMMENT 'Token định danh động duy nhất để quét QR',
  `kieu_tem` ENUM('tem_bao_tang', 'the_thuyet_minh', 'sach_so', 'bang_di_tich') NOT NULL DEFAULT 'tem_bao_tang' COMMENT 'Chuẩn kích thước và vị trí ứng dụng',
  `duong_dan_dich` VARCHAR(500) NOT NULL COMMENT 'URL điều hướng khi quét: tra-cuu-qr.php?token=...',
  `file_svg_qr` MEDIUMTEXT DEFAULT NULL COMMENT 'Mã nguồn SVG của QR Code phục vụ in ấn chất lượng cao',
  `kich_thuoc_tem` VARCHAR(50) DEFAULT '60x90mm' COMMENT 'Kích cỡ vật lý chuẩn in nhũ/decal',
  `trang_thai_in` ENUM('chua_in', 'da_in_tem', 'da_dan_hien_truong') NOT NULL DEFAULT 'chua_in' COMMENT 'Trạng thái phát hành ngoài đời thực',
  `luot_quet` INT UNSIGNED DEFAULT 0 COMMENT 'Tổng số lượt quét mã QR thực địa',
  `ngay_quet_cuoi` DATETIME DEFAULT NULL COMMENT 'Thời điểm quét mã gần nhất',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_qr_token` (`ma_qr_token`),
  KEY `idx_qr_tu_lieu` (`tu_lieu_id`),
  KEY `idx_qr_accession` (`ma_accession`),
  KEY `idx_qr_trang_thai_in` (`trang_thai_in`),
  CONSTRAINT `fk_qr_tu_lieu` FOREIGN KEY (`tu_lieu_id`) REFERENCES `tu_lieu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hệ thống cấp phát và quản lý vòng đời mã QR Code hiện vật bảo tàng';

-- ====================================================================
-- 8. BẢNG: nhat_ky_quet_qr (Audit Log & Thống kê Quét QR Thực địa)
-- Đối chiếu: admin/quan-ly-qr.php (Lượt quét 30 ngày, phân tích thiết bị)
-- ====================================================================
DROP TABLE IF EXISTS `nhat_ky_quet_qr`;
CREATE TABLE `nhat_ky_quet_qr` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `qr_id` INT UNSIGNED NOT NULL,
  `dia_chi_ip` VARCHAR(45) DEFAULT NULL COMMENT 'Địa chỉ IP thiết bị quét (IPv4/IPv6)',
  `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Thông tin trình duyệt/điện thoại di động',
  `thiet_bi` VARCHAR(50) DEFAULT 'Mobile' COMMENT 'Mobile, Tablet, Desktop, Kiosk',
  `ngon_ngu_trinh_duyet` VARCHAR(20) DEFAULT 'vi',
  `vi_tri_uoc_tinh` VARCHAR(100) DEFAULT NULL COMMENT 'Địa điểm quét (Bảo tàng Dân tộc học, Hà Giang...)',
  `thoi_gian_quet` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_qr` (`qr_id`),
  KEY `idx_log_thoi_gian` (`thoi_gian_quet`),
  CONSTRAINT `fk_log_qr` FOREIGN KEY (`qr_id`) REFERENCES `qr_registry` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký chi tiết các phiên quét mã QR thực địa phục vụ thống kê';

-- ====================================================================
-- 9. BẢNG: tu_lieu_yeu_thich (Bộ sưu tập & Đánh dấu Nghiên cứu của Học giả)
-- Đối chiếu: ho-so.php (Tư liệu đã lưu trữ, Đề tài của tôi)
-- ====================================================================
DROP TABLE IF EXISTS `tu_lieu_yeu_thich`;
CREATE TABLE `tu_lieu_yeu_thich` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nguoi_dung_id` INT UNSIGNED NOT NULL,
  `tu_lieu_id` INT UNSIGNED NOT NULL,
  `ten_bo_suu_tap` VARCHAR(100) DEFAULT 'Mặc định' COMMENT 'Tên thư mục lưu trữ cá nhân',
  `ghi_chu_hoc_thuat` TEXT DEFAULT NULL COMMENT 'Ghi chú nghiên cứu riêng của học giả',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bookmark_user_item` (`nguoi_dung_id`, `tu_lieu_id`),
  KEY `idx_bookmark_user` (`nguoi_dung_id`),
  KEY `idx_bookmark_item` (`tu_lieu_id`),
  CONSTRAINT `fk_bm_nguoi_dung` FOREIGN KEY (`nguoi_dung_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bm_tu_lieu` FOREIGN KEY (`tu_lieu_id`) REFERENCES `tu_lieu` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Đánh dấu tài liệu và sổ tay ghi chép điền dã cá nhân của học giả';

-- ====================================================================
-- 10. BẢNG: nhat_ky_kiem_duyet (Lịch sử Giám định & Thẩm định Hồ sơ)
-- Đối chiếu: admin/index.php, admin/them-tu-lieu.php, ho-so.php
-- ====================================================================
DROP TABLE IF EXISTS `nhat_ky_kiem_duyet`;
CREATE TABLE `nhat_ky_kiem_duyet` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `tu_lieu_id` INT UNSIGNED NOT NULL,
  `nguoi_thuc_hien_id` INT UNSIGNED NOT NULL,
  `hanh_dong` ENUM('tao_moi', 'sua_doi', 'gui_tham_dinh', 'phe_duyet', 'tu_choi', 'xuat_ban', 'giai_mat_fpic') NOT NULL,
  `ghi_chu_bien_ban` TEXT DEFAULT NULL COMMENT 'Biên bản nhận xét của Hội đồng Thẩm định',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_tu_lieu` (`tu_lieu_id`),
  KEY `idx_audit_user` (`nguoi_thuc_hien_id`),
  CONSTRAINT `fk_audit_tu_lieu` FOREIGN KEY (`tu_lieu_id`) REFERENCES `tu_lieu` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`nguoi_thuc_hien_id`) REFERENCES `nguoi_dung` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Nhật ký quy trình giám định học thuật và kiểm duyệt xuất bản';

-- ====================================================================
-- DỮ LIỆU MẪU CHUẨN (SEEDS DATA)
-- ====================================================================

-- 1. Thêm dữ liệu mẫu Dân tộc (54 Dân tộc đại diện 8 ngữ hệ chính)
INSERT INTO `dan_toc` (`id`, `ma_dan_toc`, `ten_dan_toc`, `ten_goi_khac`, `nhom_ngu_he`, `dia_ban_cu_tru`, `dan_so_uoc_tinh`, `dac_diem_van_hoa`, `anh_dai_dien`, `thu_tu`, `trang_thai`) VALUES
(1, 'hmong', 'H\'Mông', 'Mèo, Miêu, Mông Trắng, Mông Đen, Mông Hoa', 'Mông - Dao', 'Tây Bắc & Đông Bắc (Hà Giang, Lào Cai, Lai Châu, Sơn La)', 1393547, 'Kỹ nghệ dệt lanh vẽ sáp ong batik, chế tác khèn 6 ống nứa, lễ hội Gầu Tào, kiến trúc nhà trình tường đá.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuC90DRnlyq6o7O-HHRowG785LQWr20Aa0ht1rkIfmM4X4QjF_D41xh0xxLQcLEcseguIqaH_i2qTF_OfB2nK9eqx1ngoSOmUykrz_Ok7Bzv0B_r1ym-Ou2JjA5c5TIXitxr0vtBPSDE5nFyNb6wRLpV-CpXEf5o7x6vAkahGT_HiifN1z6nlqoAnF2KbF3PQplz3kRR3VoZTY60Ro-mICH9LX-NpbvR3yNQeS2_HDNqxuJGmIBfmDhT', 1, 1),
(2, 'thai', 'Thái', 'Tày Đăm (Thái Đen), Tày Khao (Thái Trắng)', 'Tày - Thái', 'Tây Bắc (Sơn La, Điện Biên, Lai Châu, Nghệ An)', 1820950, 'Nghệ thuật Xòe Thái (Di sản UNESCO), chữ Thái cổ Lai Tay, kiến trúc nhà sàn mái rùa và điệu khèn bè Mường Lò.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDyM8pEmPS53WumVBnQWVSOk5HuPTXJGKgLiZXZsE7SyAjVBvCmERUdZnY0fvmIad0HNAgcjCId20z5rl8vLIE1kplbvLIACJZ5_YDngMvJBNPyULNaSYX3N4hX3917Jd2szZ8HKBVfmgiLtX_QMTIkiHcv1LzCXtl5XSh7QqwquQh1ONxur5YL2Wh4YlTNTgQV9RsK5Jgr000EVVV40NmzgILDyWJ0-hrWP9guyivwwoTabnfK_w0E', 2, 1),
(3, 'dao', 'Dao', 'Kìm Miền, Dao Đỏ, Dao Tiền, Dao Quần Chẹt', 'Mông - Dao', 'Miền núi phía Bắc (Tuyên Quang, Hà Giang, Quảng Ninh)', 891151, 'Nghi lễ Cấp sắc (vòng đời nam giới), lễ Nhảy lửa bí truyền, sách cổ chữ Nôm Dao và bài thuốc tắm lá thảo dược.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuB2d8qZn_GDRM7MdTTVeEmvOBD3_qwVm8FVwh2c-X_jSSGPSiFiRUg0uMPtlDixdoVLCV6ijlUgKCbUij679xShwhWojaZTlbKPu6b9jkFLRAPsS2hYY3M0o8ZvhbWKgTPkS13aneHahYJHz_fl9SyaFS7m7hl0YZVAFjW1KpQICx7m1oiJdteRv2RMsyL2XkwMmyJdRN9wF2u_OOmbNy4xQybgVm33z8scvAXYActSnHl_y4yc2z3x', 3, 1),
(4, 'ede', 'Ê Đê', 'Ra-đê, Đê, Kpă', 'Nam Đảo / Malayo-Polynesian', 'Tây Nguyên (Đắk Lắk, Gia Lai, Phú Yên)', 398671, 'Không gian văn hóa Cồng chiêng Tây Nguyên, chế độ mẫu hệ, nhà dài truyền thống hàng trăm mét và sử thi cổ Đăm Săn (Khan).', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCV61YvG2B7tpa5j6nYxvdXAkxiIk8dtaxlVJL58qT1iRI-GKZ2OeVDQgQW1wBbT2CE1hRtNbhk9b27he04B_ygCC5JohfXzA50ruQQP3d5gVC1o44shjaWBlQ55uNjucCOF6y7KqKUq8shjj3ewoVb2h74kg-WZArWxIN2dEhyWXrSJ38lcGfoEcQ773s0kfzL680DHf99p5S4tREnVKIatbjOBqfapW5wxQxymPLQ7Lv1SMUxVb3i', 4, 1),
(5, 'tay', 'Tày', 'Thổ', 'Tày - Thái', 'Đông Bắc (Cao Bằng, Lạng Sơn, Bắc Kạn, Tuyên Quang)', 1845492, 'Hát Then - Đàn Tính (Di sản văn hóa phi vật thể UNESCO), hội Lồng Tồng (xuống đồng) và chữ Nôm Tày cổ.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuAv822lNms0kDe9RJunIUH08dPQTjGbOJGfAkFs-feCPdcH2_zP9IGB8PaPylEQAtc7obcOnq_Bit6kCTfdLndIuxzgI_i4NhAeQyejEoEgdLEmZeVelLZpq-1EoxSV2Gz9E5kcwk9_l112eZlIEImC77q3VXEGxmiqfLpy-fHSrbZdc0G2fUqDLDQ_Pwm3aW8kbwk688qqbTGI1hLg_VohPXfIamoMi-_FvdBmlj3wN0aBhPWLKFZv', 5, 1),
(6, 'cham', 'Chăm', 'Chàm, Chiêm Thành, Chăm Islam', 'Nam Đảo / Malayo-Polynesian', 'Duyên hải Nam Trung Bộ & Nam Bộ (Ninh Thuận, Bình Thuận, An Giang)', 178948, 'Kiến trúc tháp Chăm huyền bí, nghề gốm Bàu Trúc thủ công cổ nhất Đông Nam Á, lễ hội Katê và bộ chữ Akhar Thrah.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDF73oVUQru90iOygX1J-aCkHc3rexIpN_1nd2gAnbqaeOfOZJDo1qdXWnnCU5H83X4_fO4nyvrynd3W_ncHyL-3zu3SfmBKggU7eHjeVrd6AxO8js522tCjdA-CgFbVr0FkhwPOtqR205RQAzn3WmQ92jT_bjaPamvnL_1ZKvKMp3aZPJlQg8pulvoOSfJsGCwh49AijrTvZwLHMLU7dHkLj-XN_z0xpwTVFnb_bUaF2E6EpaKC6Bm', 6, 1),
(7, 'bana', 'Ba Na', 'Gơ-lar, Tơ-lô, Jơ-lơng', 'Môn - Khmer', 'Tây Nguyên (Kon Tum, Gia Lai, Bình Định)', 286910, 'Nhà Rông cao vút linh thiêng giữa làng, lễ bỏ mả (Pơ thi), sử thi Hơmon cổ đại và dàn chiêng tha.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuBtaKJa9H4JSt96U4KZjeBHRk9OzpU2wU0XmAl14xXQZuXH8zdPfXjPV1ckIfXtLqHGQ2uJyLG8oqdOrDFtusms8pM8e4L0K0wvwQV5b4xDNz5j5oQq_zKvIQvryrkS_KYe_BLa10wLLNNmLy0QFZ33t2ua7J16bsIXnHQEW_Jgnby9LK49ZQtrT5n2o-vF5JBoKOKoZvWd_W-gZgobK3sIHSF-8rCGgPPyMiRsN11jaT6SxNMNHDck', 7, 1),
(8, 'lo_lo', 'Lô Lô', 'Mùn Di, Ô Man, Lô Lô Hoa, Lô Lô Đen', 'Hán - Tạng / Tạng - Miến', 'Cao nguyên đá Đồng Văn (Hà Giang, Cao Bằng)', 4827, 'Bộ trang phục chắp ghép hình học độc nhất vô nhị, điệu múa nhập hồn với mặt nạ gỗ và trống đồng cổ linh vật.', 'https://lh3.googleusercontent.com/aida-public/AB6AXuB8NYVWo-YM1cAVD41hoHSkr1pMCFgZKYMetqL8ShDSSYwXcyTpaY_wvm7FCI8hJjcL4O9ElbAQKkU9yXHrwZGwU0JG6spbgvTOOaBobEQMEw2kSzc4VZjzxBP3TB_cD9S2UOatSIjJHY6_H8CmGOX-G3x_nuKWQ9h3Kj5BxNCBtk3wreszenzTGZz4a8A4t7pXy9veAEiVjIKUHbXFzpUXS4al_0NuMPNl1OLrDiu_PWJIl1QZmEpX', 8, 1);

-- 2. Thêm dữ liệu mẫu Chủ đề Di sản Văn hóa (9 Chủ đề lớn)
INSERT INTO `chu_de` (`id`, `ma_chu_de`, `ten_chu_de`, `loai_hinh`, `mo_ta`, `icon`, `anh_dai_dien`, `thu_tu`, `trang_thai`) VALUES
(1, 'le-hoi-nghi-le', 'Lễ hội & Nghi lễ truyền thống', 'phi_vat_the', 'Hệ thống lễ hội chu kỳ nông nghiệp, nghi thức vòng đời người, lễ hội tín ngưỡng cộng đồng gắn liền với bản làng thiêng liêng.', 'festival', 'https://lh3.googleusercontent.com/aida-public/AB6AXuB2d8qZn_GDRM7MdTTVeEmvOBD3_qwVm8FVwh2c-X_jSSGPSiFiRUg0uMPtlDixdoVLCV6ijlUgKCbUij679xShwhWojaZTlbKPu6b9jkFLRAPsS2hYY3M0o8ZvhbWKgTPkS13aneHahYJHz_fl9SyaFS7m7hl0YZVAFjW1KpQICx7m1oiJdteRv2RMsyL2XkwMmyJdRN9wF2u_OOmbNy4xQybgVm33z8scvAXYActSnHl_y4yc2z3x', 1, 1),
(2, 'trang-phuc-tho-cam', 'Trang phục & Kỹ nghệ dệt thổ cẩm', 'vat_the', 'Nghệ thuật nhuộm chàm, vẽ sáp ong batik, kỹ thuật dệt hoa văn hình học kỷ hà và trang sức chạm bạc thủ công.', 'styler', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDyM8pEmPS53WumVBnQWVSOk5HuPTXJGKgLiZXZsE7SyAjVBvCmERUdZnY0fvmIad0HNAgcjCId20z5rl8vLIE1kplbvLIACJZ5_YDngMvJBNPyULNaSYX3N4hX3917Jd2szZ8HKBVfmgiLtX_QMTIkiHcv1LzCXtl5XSh7QqwquQh1ONxur5YL2Wh4YlTNTgQV9RsK5Jgr000EVVV40NmzgILDyWJ0-hrWP9guyivwwoTabnfK_w0E', 2, 1),
(3, 'su-thi-truyen-ke', 'Sử thi, Văn học truyền khẩu & Diễn xướng', 'phi_vat_the', 'Các pho sử thi đồ sộ (Khan, Hơmon, Đăm Săn), truyện thơ cổ, thành ngữ dân gian và kho tàng diễn xướng truyền miệng qua nhiều thế hệ.', 'auto_stories', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCV61YvG2B7tpa5j6nYxvdXAkxiIk8dtaxlVJL58qT1iRI-GKZ2OeVDQgQW1wBbT2CE1hRtNbhk9b27he04B_ygCC5JohfXzA50ruQQP3d5gVC1o44shjaWBlQ55uNjucCOF6y7KqKUq8shjj3ewoVb2h74kg-WZArWxIN2dEhyWXrSJ38lcGfoEcQ773s0kfzL680DHf99p5S4tREnVKIatbjOBqfapW5wxQxymPLQ7Lv1SMUxVb3i', 3, 1),
(4, 'am-nhac-nhac-cu', 'Âm nhạc & Nhạc cụ truyền thống', 'phi_vat_the', 'Kho tàng nhạc khí dân gian độc đáo: Khèn Mông, đàn Tính Then, cồng chiêng Tây Nguyên, đàn Chapi, sáo ôi, trống đồng.', 'music_note', 'https://lh3.googleusercontent.com/aida-public/AB6AXuBtaKJa9H4JSt96U4KZjeBHRk9OzpU2wU0XmAl14xXQZuXH8zdPfXjPV1ckIfXtLqHGQ2uJyLG8oqdOrDFtusms8pM8e4L0K0wvwQV5b4xDNz5j5oQq_zKvIQvryrkS_KYe_BLa10wLLNNmLy0QFZ33t2ua7J16bsIXnHQEW_Jgnby9LK49ZQtrT5n2o-vF5JBoKOKoZvWd_W-gZgobK3sIHSF-8rCGgPPyMiRsN11jaT6SxNMNHDck', 4, 1),
(5, 'tri-thuc-ban-dia', 'Tri thức bản địa & Kỹ thuật chế tác', 'tri_thuc', 'Kinh nghiệm canh tác ruộng bậc thang, dự báo thời tiết thiên văn dân gian, kỹ thuật rèn đúc nông cụ và làm gốm thủ công.', 'psychology', 'https://lh3.googleusercontent.com/aida-public/AB6AXuAqFX-XOoc85aD7AeuXNPiIS3GkKH-iUDo-nTaw7B6UHD_4IyTDPsXxmJi7KYy115BdSE2pqhCsi69wbd8FOam99ye55cEHjCUOyKFQd2hUZxvU5rz1PHifWO3--H9n5HfKu0G01DKwgeIi3BQhuIVL339jdNkUB-822bkrvF5O3rRZSpkWgNhQNRucT0K5RYk-52tUoDQKEUMJPNNSc1HfvUjN0lmhrBQSYNmUI7dM4-O98k7rviX8', 5, 1),
(6, 'tin-nguong-tam-linh', 'Tín ngưỡng, Phong tục & Tri thức thiêng', 'phi_vat_the', 'Thế giới quan vạn vật hữu linh, tục thờ cúng tổ tiên, Mo Mường, Then Tày, nghi lễ thần rừng và tri thức bảo mật FPIC.', 'temple_buddhist', 'https://lh3.googleusercontent.com/aida-public/AB6AXuAv822lNms0kDe9RJunIUH08dPQTjGbOJGfAkFs-feCPdcH2_zP9IGB8PaPylEQAtc7obcOnq_Bit6kCTfdLndIuxzgI_i4NhAeQyejEoEgdLEmZeVelLZpq-1EoxSV2Gz9E5kcwk9_l112eZlIEImC77q3VXEGxmiqfLpy-fHSrbZdc0G2fUqDLDQ_Pwm3aW8kbwk688qqbTGI1hLg_VohPXfIamoMi-_FvdBmlj3wN0aBhPWLKFZv', 6, 1),
(7, 'kien-truc-dan-gian', 'Kiến trúc & Không gian cư trú', 'vat_the', 'Nhà Rông Ba Na, nhà dài Ê Đê, nhà sàn Thái, nhà trình tường đá H\'Mông và các công trình tháp Chăm cổ.', 'home', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCnsO0VvJTFcvEUILV3w4IEoKkKNIcm_rRAiKhwmPNmJDxsTmhCJBHLtCBlsz3Hb2pSyxVtLkS5vkr472uZHwPIKHqR0GnjTmB2hLQ7FMJLR-EBTtNN-BKFVbyJDLnza-bU47cAhpqDpdrAPWmOaDqOU3PWwK3lsB2uM-y8Jyy5ab8o0TjTnK3UwJcEHOm1u7ZFYWx4VAw-zmMJOMcE-Aw_KPeTJy9pMlVfRbD3BlEJoBQKgcxEpPkw', 7, 1),
(8, 'ngon-ngu-chu-viet', 'Văn bản Hán Nôm & Chữ viết cổ', 'vat_the', 'Bản thảo cổ chữ Thái Lai Tay, chữ Nôm Dao, văn khắc Chăm Akhar Thrah, tư liệu lá buông Khmer và văn bản ghi chép gia phả.', 'history_edu', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCUhXY0jwNv23BqqbJ_W5DXkGHAQxr83PxQZaeTppKbwNF66s7HXgzJQd2OfxItcKzF9T6LFVLAvLeaC_c_4SD5ST6Q8vf5VgUREtJDWr1OWkXOvr94vhtUe392FTnnt1udfsHvEfWbSWZ5Osl0ah8XMA7QqyDmJZjDPEcE70vQds-oFLOd1-dRdWUdPbgNYkFM4CeDZ_RPzvGfkzuFcbJyPoqixUxE3unstSALNUUML8BgQejPn8kt', 8, 1),
(9, 'am-thuc-duoc-lieu', 'Ẩm thực & Cây thuốc Nam dân tộc', 'tri_thuc', 'Tri thức sử dụng thảo mộc rừng tự nhiên, bài thuốc tắm cổ truyền người Dao, rượu men lá và văn hóa ẩm thực nương rẫy.', 'local_pharmacy', 'https://lh3.googleusercontent.com/aida-public/AB6AXuB8NYVWo-YM1cAVD41hoHSkr1pMCFgZKYMetqL8ShDSSYwXcyTpaY_wvm7FCI8hJjcL4O9ElbAQKkU9yXHrwZGwU0JG6spbgvTOOaBobEQMEw2kSzc4VZjzxBP3TB_cD9S2UOatSIjJHY6_H8CmGOX-G3x_nuKWQ9h3Kj5BxNCBtk3wreszenzTGZz4a8A4t7pXy9veAEiVjIKUHbXFzpUXS4al_0NuMPNl1OLrDiu_PWJIl1QZmEpX', 9, 1);

-- 3. Thêm dữ liệu mẫu Người dùng & Tài khoản Quản trị
-- Mật khẩu thử nghiệm cho tài khoản mẫu được băm bằng password_hash()
INSERT INTO `nguoi_dung` (`id`, `email`, `mat_khau_hash`, `ho_ten`, `hoc_ham_hoc_vi`, `don_vi_cong_tac`, `khoa_ban_chuyen_mon`, `ma_orcid`, `anh_dai_dien`, `vai_tro`, `cap_fpic_duoc_phep`, `linh_vuc_chuyen_mon`, `cam_ket_fpic`, `api_token`, `xac_thuc_2fa`, `trang_thai`, `ngay_kich_hoat`) VALUES
(1, 'admin1@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Quản trị viên mẫu 1', 'GS.TS', 'Đơn vị nghiên cứu mẫu', 'Ban Quản trị Hệ thống', NULL, NULL, 'admin', 'level_3_sacred', 'Quản trị lưu trữ số', 1, NULL, 0, 'active', '2024-01-01 08:00:00'),
(2, 'reviewer1@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Người kiểm duyệt mẫu', 'PGS.TS', 'Hội đồng thẩm định mẫu', 'Ban Thẩm định Chuyên môn', NULL, NULL, 'reviewer', 'level_3_sacred', 'Thẩm định nội dung văn hóa', 1, NULL, 0, 'active', '2024-01-02 09:00:00'),
(3, 'librarian1@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Thư viện viên mẫu', 'ThS', 'Ban Quản trị Lưu trữ mẫu', 'Tổ Biên mục Dublin Core', NULL, NULL, 'admin', 'level_3_sacred', 'Biên mục Dublin Core, Cấp mã QR', 1, NULL, 0, 'active', '2024-01-03 10:00:00'),
(4, 'scholar1@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Học giả mẫu 1', 'TS', 'Viện nghiên cứu mẫu', 'Phòng Di sản Văn hóa', NULL, NULL, 'scholar', 'level_2_academic', 'Nghiên cứu di sản phi vật thể', 1, NULL, 0, 'active', '2024-01-04 14:00:00'),
(5, 'scholar2@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Học giả mẫu 2', 'NCS', 'Trường đại học mẫu', 'Khoa Văn hóa học', NULL, NULL, 'scholar', 'level_2_academic', 'Văn hóa dân tộc thiểu số', 1, NULL, 0, 'pending', NULL),
(6, 'reader1@example.invalid', '!DISABLED_SET_PASSWORD_VIA_PHP_PASSWORD_HASH!', 'Độc giả mẫu', 'CN', 'Độc giả tự do', 'Tự do', NULL, NULL, 'reader', 'level_1_open', 'Khám phá văn hóa truyền thống', 1, NULL, 0, 'active', '2024-01-05 11:00:00');
-- 4. Thêm ma trận phân quyền chi tiết RBAC cho Quản trị viên và Hội đồng
INSERT INTO `phan_quyen_he_thong` (`nguoi_dung_id`, `phan_he`, `quyen_xem`, `quyen_bien_tap`, `quyen_duyet`, `quyen_xuat_ban`) VALUES
-- GS.TS Nguyễn Văn Hậu (Super Admin - Toàn quyền)
(1, 'audio_video', 1, 1, 1, 1),
(1, 'han_nom_ancient_script', 1, 1, 1, 1),
(1, 'qr_code_management', 1, 1, 1, 1),
(1, 'fpic_sacred_level3', 1, 1, 1, 1),
(1, 'dublin_core_export', 1, 1, 1, 1),

-- PGS.TS Nguyễn Văn Định (Hội đồng Thẩm định)
(2, 'audio_video', 1, 1, 1, 1),
(2, 'han_nom_ancient_script', 1, 1, 1, 1),
(2, 'qr_code_management', 1, 1, 1, 0),
(2, 'fpic_sacred_level3', 1, 1, 1, 0),
(2, 'dublin_core_export', 1, 1, 1, 1),

-- Thư viện viên mẫu (Quản trị lưu trữ số)
(3, 'audio_video', 1, 1, 1, 1),
(3, 'han_nom_ancient_script', 1, 1, 1, 1),
(3, 'qr_code_management', 1, 1, 1, 1),
(3, 'fpic_sacred_level3', 1, 1, 0, 0),
(3, 'dublin_core_export', 1, 1, 1, 1);

-- 5. Thêm dữ liệu mẫu Tư liệu Di sản Văn hóa (Đầy đủ 15 chuẩn Dublin Core)
INSERT INTO `tu_lieu` (`id`, `ma_tiep_nhan`, `ten_tu_lieu`, `ten_ban_dia`, `dan_toc_id`, `chu_de_id`, `loai_dinh_dang`, `dc_title`, `dc_creator`, `dc_contributor`, `dc_publisher`, `dc_date`, `dc_format`, `dc_identifier`, `dc_language`, `dc_coverage_spatial`, `dc_rights`, `dc_subject`, `dc_source`, `dc_description`, `toa_do_gps`, `thiet_bi_so_hoa`, `don_vi_luu_tru_goc`, `trich_loi_nghe_nhan`, `y_nghia_nghe_thuat`, `cap_do_truy_cap`, `anh_chinh`, `audio_preview`, `luot_xem`, `luot_tai`, `nguoi_tao_id`, `nguoi_duyet_id`, `trang_thai`, `ngay_xuat_ban`) VALUES
(1, 'VN-HM-2025-0142', 'Kỹ thuật chế tác Khèn Mông bằng gỗ pơ-mu và vỏ cây đào rừng', 'Đing Năm / Kềnh Mông', 1, 4, 'audio_lossless', 'Kỹ nghệ đẽo ống sậy và gọt bầu khèn gỗ pơ-mu của người Mông hoa', 'Nghệ nhân Vàng A Thào (Đồng Văn, Hà Giang)', 'TS. Nguyễn Hoài Bảo, CN. Lù Seo Sình', 'Viện Dân tộc học - Viện Hàn lâm KHXH Việt Nam', '2024-10', 'audio/x-flac (24bit/96kHz Master Lossless)', 'https://archive.disanso.vn/ark:/84122/hm20250142', 'vie / hmn', 'Xã Sà Phìn, Huyện Đồng Văn, Tỉnh Hà Giang', '© Bản quyền sở hữu thuộc Cộng đồng Mông Sà Phìn & Viện Dân tộc học', 'Nhạc khí; Khèn H\'Mông; Chế tác thủ công; Di sản sống', 'Điền dã thực địa Dự án Bảo tồn Khèn Đồng Văn 2024', 'Bản ghi thu âm chi tiết quá trình nghệ nhân Vàng A Thào vót các lam đồng (lá đồng phát âm) và nắn 6 ống sậy lồng ghép vào thân bầu gỗ pơ-mu già. Kèm theo phân tích âm vực, quãng cao và nghi thức thổi chào khách và tiễn người quá cố.', '23°14\'22.8"N 105°15\'39.2"E', 'Sony PCM-D100 Hi-Res (96kHz/24bit), Hasselblad H6D-100c', 'Kho bảo quản nhạc khí Cổ truyền Dân tộc học phía Bắc', '"Cây khèn là linh hồn người Mông trên đỉnh núi đá. Vui thì thổi khèn gọi bạn tình, buồn có người thân về trời thì mượn tiếng khèn dẫn đường qua chín con suối."', 'Cấu trúc 6 ống nứa biểu trưng cho sự gắn kết gia đình dòng tộc. Điệu thức Tang bu là bản diễn tấu cổ truyền thiêng liêng nhất trong nghi lễ tang ma.', 'academic_only', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDF73oVUQru90iOygX1J-aCkHc3rexIpN_1nd2gAnbqaeOfOZJDo1qdXWnnCU5H83X4_fO4nyvrynd3W_ncHyL-3zu3SfmBKggU7eHjeVrd6AxO8js522tCjdA-CgFbVr0FkhwPOtqR205RQAzn3WmQ92jT_bjaPamvnL_1ZKvKMp3aZPJlQg8pulvoOSfJsGCwh49AijrTvZwLHMLU7dHkLj-XN_z0xpwTVFnb_bUaF2E6EpaKC6Bm', 'assets/audio/khen_mong_master.wav', 1240, 318, 3, 1, 'da_xuat_ban', '2024-11-01 10:00:00'),

(2, 'TL-HM-2024-089', 'Trang phục váy lanh thêu hoa văn kỷ hà thủ công của phụ nữ H\'Mông Đen', 'Váy lanh vẽ sáp ong Tả Phìn', 1, 2, 'scan_8k', 'Váy thổ cẩm hoa văn lanh nhuộm chàm H\'Mông Đen', 'Cộng đồng H\'Mông Đen Tả Phìn (Nghệ nhân Sùng Thị Mỵ bảo tồn)', 'ThS. Nguyễn Văn An (Viện Bảo tồn Di sản)', 'Hệ thống Di Sản Số Việt Nam', '2023-10', 'image/tiff (16-bit ProPhoto RGB 8K)', 'urn:disanso:vn:eth:hm-2024-089', 'vie / hmn', 'Xã Tả Phìn, TX. Sa Pa, Tỉnh Lào Cai', 'CC BY-NC-ND 4.0', 'Dệt thổ cẩm; Vải lanh; Vẽ sáp ong; Trang phục truyền thống; Văn hóa H\'Mông', 'Khảo sát điền dã Thổ cẩm Tây Bắc 2023', 'Hiện vật váy truyền thống được tạo hình từ sợi lanh dệt tay, kết hợp nhuộm chàm cổ truyền và hoa văn vẽ sáp ong chi tiết tinh xảo phản ánh vũ trụ quan người H\'Mông.', '22°21\'48.2"N 103°50\'12.4"E', 'Hasselblad H6D-100c • 100 Megapixel', 'Kho bảo quản hiện vật Sa Pa', '"Con gái H\'Mông khi lớn lên không biết tước sợi lanh, không biết vẽ sáp ong thì không tìm được người thương. Nhìn nếp gấp váy và độ sắc của đường thêu là người làng biết được độ nhẫn nại."', 'Dải họa tiết trung tâm vẽ sáp ong mô-típ hình thoi đồng tâm tượng trưng mắt chim công và sự tuần hoàn bốn mùa; dải ziczac viền quanh tượng trưng cho rặng Hoàng Liên Sơn chở che bản làng.', 'open_access', 'https://lh3.googleusercontent.com/aida-public/AB6AXuC90DRnlyq6o7O-HHRowG785LQWr20Aa0ht1rkIfmM4X4QjF_D41xh0xxLQcLEcseguIqaH_i2qTF_OfB2nK9eqx1ngoSOmUykrz_Ok7Bzv0B_r1ym-Ou2JjA5c5TIXitxr0vtBPSDE5nFyNb6wRLpV-CpXEf5o7x6vAkahGT_HiifN1z6nlqoAnF2KbF3PQplz3kRR3VoZTY60Ro-mICH9LX-NpbvR3yNQeS2_HDNqxuJGmIBfmDhT', 'assets/audio/loi_ke_sung_thi_my.mp3', 2850, 620, 2, 1, 'da_xuat_ban', '2024-01-10 14:00:00'),

(3, 'VN-TH-2023-0012', 'Nghệ thuật trình diễn Khèn bè và làn điệu Khắp Thái Mường Lò', 'Khèn bè Mường Lò', 2, 4, 'audio_lossless', 'Nghệ thuật xướng âm Khắp và hòa tấu khèn bè Thái Nghĩa Lộ', 'Nghệ nhân Điêu Văn Sanh (Nghĩa Lộ, Yên Bái)', 'TS. Hoàng Thị Mai', 'Viện Dnt tộc học', '2023-05', 'audio/flac (24bit/96kHz)', 'https://archive.disanso.vn/ark:/84122/th20230012', 'vie / tay', 'TX. Nghĩa Lộ, Tỉnh Yên Bái', 'CC BY-NC 4.0', 'Khèn bè; Dân tộc Thái; Hát Khắp; Mường Lò; Di sản phi vật thể', 'Dự án Di sản Âm nhạc Thái Tây Bắc', 'Bản ghi âm hòa tấu khèn bè kết hợp điệu hát Khắp trữ tình ca ngợi cảnh sắc cánh đồng Mường Lò và tình yêu đôi lứa bên dòng suối Thia.', '21°35\'18.0"N 104°30\'22.0"E', 'Zoom F8n Pro & Mic Sennheiser MKH 416', 'Viện Dân tộc học', '"Không có tiếng khèn bè thì bước xòe không dẻo, chén rượu nồng không say lòng bạn đường."', 'Khèn bè gồm 14 ống nứa tép ghép thành hai bè đối xứng, âm sắc êm dịu, mô phỏng tiếng gió đại ngàn và tiếng nước chảy róc rách.', 'open_access', 'https://lh3.googleusercontent.com/aida-public/AB6AXuBtaKJa9H4JSt96U4KZjeBHRk9OzpU2wU0XmAl14xXQZuXH8zdPfXjPV1ckIfXtLqHGQ2uJyLG8oqdOrDFtusms8pM8e4L0K0wvwQV5b4xDNz5j5oQq_zKvIQvryrkS_KYe_BLa10wLLNNmLy0QFZ33t2ua7J16bsIXnHQEW_Jgnby9LK49ZQtrT5n2o-vF5JBoKOKoZvWd_W-gZgobK3sIHSF-8rCGgPPyMiRsN11jaT6SxNMNHDck', 'assets/audio/khen_be_muong_lo.flac', 1890, 410, 4, 2, 'da_xuat_ban', '2023-09-15 09:30:00'),

(4, 'TL-ED-2023-0045', 'Sử thi Đăm Săn (Khan Đăm Săn) diễn xướng bên bếp lửa nhà dài', 'Klei Khan Dam San', 4, 3, 'audio_lossless', 'Diễn xướng trọn vẹn chương Đăm Săn đi bắt Nữ thần Mặt Trời', 'Nghệ nhân Y Đuôn Mlô (Buôn Ma Thuột, Đắk Lắk)', 'GS.TS. Nguyễn Văn Hậu, TS. Trần Bảo Long', 'Viện Hàn lâm KHXH Việt Nam', '2023-08', 'audio/x-flac (96kHz/24bit)', 'urn:disanso:vn:eth:ed-2023-0045', 'vie / rad', 'Buôn Ky, TP. Buôn Ma Thuột, Tỉnh Đắk Lắk', '© Bản quyền Viện Hàn lâm KHXH & Cộng đồng Ê Đê', 'Sử thi; Khan Đăm Săn; Dân tộc Ê Đê; Diễn xướng truyền khẩu; Tây Nguyên', 'Kho báu Sử thi Tây Nguyên Quốc gia', 'Thu âm trực tiếp đêm diễn xướng kéo dài 7 tiếng của nghệ nhân Y Đuôn Mlô bên bếp lửa nhà dài, ghi lại toàn bộ ngữ điệu cổ và cách luyến láy sử thi cổ truyền.', '12°40\'55.0"N 108°02\'15.0"E', 'Sony PCM-D100 & Mic Shure KSM141 Stereo', 'Kho Lưu trữ Âm thanh Dân tộc học Viện Hàn lâm', '"Lửa nhà dài còn cháy thì lời Khan của tổ tiên còn vang vọng qua bao mùa rẫy."', 'Di sản văn học truyền khẩu đỉnh cao của người Ê Đê, kết tinh lý tưởng anh hùng và khát vọng chinh phục tự nhiên của đồng bào Tây Nguyên.', 'sacred_restricted', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCV61YvG2B7tpa5j6nYxvdXAkxiIk8dtaxlVJL58qT1iRI-GKZ2OeVDQgQW1wBbT2CE1hRtNbhk9b27he04B_ygCC5JohfXzA50ruQQP3d5gVC1o44shjaWBlQ55uNjucCOF6y7KqKUq8shjj3ewoVb2h74kg-WZArWxIN2dEhyWXrSJ38lcGfoEcQ773s0kfzL680DHf99p5S4tREnVKIatbjOBqfapW5wxQxymPLQ7Lv1SMUxVb3i', 'assets/audio/dam_san_trich_doan.flac', 4120, 890, 1, 1, 'da_xuat_ban', '2023-11-20 16:00:00'),

(5, 'TL-HM-2024-042', 'Bộ kiềng bạc nguyên chất chạm khắc hoa văn cúc đại đóa cổ của phụ nữ H\'Mông', 'Vòng cổ bạc Mông Cát Cát', 1, 2, 'scan_8k', 'Bộ kiềng bạc đúc thủ công thế kỷ XIX', 'Gia đình Nghệ nhân Giàng A Lử (Bản Cát Cát, Sa Pa)', 'ThS. Nguyễn Văn An', 'Hệ thống Di Sản Số Việt Nam', '2024-02', 'image/tiff (8K ProPhoto RGB)', 'urn:disanso:vn:eth:hm-2024-042', 'vie / hmn', 'Bản Cát Cát, TX. Sa Pa, Tỉnh Lào Cai', 'CC BY-NC-ND 4.0', 'Trang sức bạc; Kim hoàn dân gian; H\'Mông; Cát Cát; Cổ vật', 'Sưu tầm Cổ vật Bạc Dân tộc 2024', 'Bộ kiềng 5 vòng bạc nguyên chất đúc thủ công bằng phương pháp khuôn sáp và búa tay, chạm khắc hoa văn hoa cúc và chim công biểu trưng cho phúc lộc và sự chở che tổ tiên.', '22°19\'50.0"N 103°49\'40.0"E', 'Phase One IQ4 150MP Camera System', 'Bảo tàng Sa Pa', '"Bạc trắng giữ vía cho người, tránh gió độc qua đèo, theo người con gái về nhà chồng như lời thề ước trọn đời."', 'Kỹ thuật chạm khắc vi mô không cần kính phóng đại của các nghệ nhân bạc H\'Mông đạt trình độ nghệ thuật tinh xảo bậc thầy.', 'open_access', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDL6VEJ1zh-AP4CEU4cRxtUu__SwyzeN0s8E9xCwuWXckQKtYhT7nCywxyk77v_rmFT7q_1WvUhBSQjQQk5hRDp7yWN2rfX3kq2Y2JnOr0y9L3SNR-TT7zv-WoSH34J5www-S9r41rq4q110p1LSfIfzxjswAmVLdPO1zfZzJdnm3RIkvnzQHJdlVi-d6tB0EB5FLh__Xn0Gb9iQxOemnxTvft3J--6g70fAvOWnYhY8XJWpRCGK8LF', NULL, 1560, 240, 2, 1, 'da_xuat_ban', '2024-03-05 08:00:00');

-- 6. Thêm tệp đính kèm đa phương tiện (Master Lossless & 8K TIFF)
INSERT INTO `tep_dinh_kem` (`id`, `tu_lieu_id`, `ten_file_goc`, `duong_dan_luu_tru`, `loai_file`, `dinh_dang_mime`, `dung_luong_bytes`, `checksum_sha256`, `la_master_file`, `chu_thich_file`, `thu_tu`) VALUES
(1, 1, 'VN_HG_DongVan_KhenMong_Master_96k24b.wav', 'uploads/audio/VN_HG_DongVan_KhenMong_Master_96k24b.wav', 'audio', 'audio/x-wav', 1524628480, 'd8e2f8c5b6a19234857ef09a8bc43d12093e4f7a6b5c4d3e2f1a0b9c8d7e6f5a', 1, 'File ghi âm điền dã chuẩn Master Lossless 24-bit/96kHz', 1),
(2, 1, 'VN_HG_DongVan_KhenMong_Photo_8K.tiff', 'uploads/images/VN_HG_DongVan_KhenMong_Photo_8K.tiff', 'image', 'image/tiff', 856942080, 'a1b2c3d4e5f67890123456789abcdef0123456789abcdef0123456789abcdef0', 1, 'Ảnh chụp chi tiết lam đồng và bầu khèn pơ-mu chuẩn 8K TIFF', 2),
(3, 2, 'SaPa_TaPhin_VayLanh_Batik_Master_8K.tiff', 'uploads/images/SaPa_TaPhin_VayLanh_Batik_Master_8K.tiff', 'image', 'image/tiff', 1288490188, 'f9e8d7c6b5a43210987654321fedcba0987654321fedcba0987654321fedcba0', 1, 'Ảnh scan bảo tồn chi tiết hoa văn sáp ong 16-bit ProPhoto RGB', 1),
(4, 2, 'SaPa_TaPhin_SungThiMy_Interview_96k.flac', 'uploads/audio/SaPa_TaPhin_SungThiMy_Interview_96k.flac', 'audio', 'audio/x-flac', 482344960, '123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef0', 0, 'Ghi âm phỏng vấn nghệ nhân Sùng Thị Mỵ về ý nghĩa hoa văn', 2),
(5, 4, 'TayNguyen_DamSan_YDuonMlo_Master_Part1.flac', 'uploads/audio/TayNguyen_DamSan_YDuonMlo_Master_Part1.flac', 'audio', 'audio/x-flac', 2147483648, 'abcdef0123456789abcdef0123456789abcdef0123456789abcdef0123456789', 1, 'Bản ghi âm Master Khan Đăm Săn phần 1 (Chương Bắt Nữ thần Mặt Trời)', 1);

-- 7. Thêm dữ liệu Sổ đăng ký Mã QR Code Di sản (Đồng bộ Accession Code)
INSERT INTO `qr_registry` (`id`, `tu_lieu_id`, `ma_accession`, `ma_qr_token`, `kieu_tem`, `duong_dan_dich`, `file_svg_qr`, `kich_thuoc_tem`, `trang_thai_in`, `luot_quet`, `ngay_quet_cuoi`) VALUES
(1, 1, 'VN-HM-2025-0142', 'qr_demo_0001', 'tem_bao_tang', 'tra-cuu-qr.php?accession=VN-HM-2025-0142&token=qr_demo_0001', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect fill="#1b110f" width="100" height="100"/></svg>', '60x90mm', 'da_dan_hien_truong', 342, '2024-11-15 14:22:10'),
(2, 2, 'TL-HM-2024-089', 'qr_demo_0002', 'the_thuyet_minh', 'tra-cuu-qr.php?accession=TL-HM-2024-089&token=qr_demo_0002', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect fill="#1b110f" width="100" height="100"/></svg>', '60x90mm', 'da_dan_hien_truong', 894, '2024-11-18 09:45:00'),
(3, 3, 'VN-TH-2023-0012', 'qr_demo_0003', 'tem_bao_tang', 'tra-cuu-qr.php?accession=VN-TH-2023-0012&token=qr_demo_0003', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect fill="#1b110f" width="100" height="100"/></svg>', '60x90mm', 'da_dan_hien_truong', 512, '2024-11-10 16:10:00'),
(4, 5, 'TL-HM-2024-042', 'qr_demo_0004', 'sach_so', 'tra-cuu-qr.php?accession=TL-HM-2024-042&token=qr_demo_0004', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><rect fill="#1b110f" width="100" height="100"/></svg>', 'Khổ A4', 'da_in_tem', 128, '2024-11-05 11:20:00');

-- 8. Thêm nhật ký quét QR thực địa
-- (Không nạp sẵn địa chỉ IP / nhật ký quét QR mẫu trong bản công khai)
-- 9. Thêm bộ sưu tập & đánh dấu nghiên cứu của học giả
INSERT INTO `tu_lieu_yeu_thich` (`id`, `nguoi_dung_id`, `tu_lieu_id`, `ten_bo_suu_tap`, `ghi_chu_hoc_thuat`, `created_at`) VALUES
(1, 2, 2, 'Đề tài Thổ cẩm Tây Bắc 2024', 'Đối chiếu mô-típ hình thoi với đồ gốm tiền sử văn hóa Đông Sơn.', '2024-03-10 14:00:00'),
(2, 2, 1, 'Nhạc khí dân gian', 'Cần thu thập thêm mẫu khèn 8 ống của nhóm H\'Mông Trắng Mèo Vạc.', '2024-03-12 09:30:00'),
(3, 4, 4, 'Sử thi Tây Nguyên', 'Bản ghi âm có chất lượng âm học rất chuẩn, phục vụ phiên âm song ngữ.', '2024-04-01 16:45:00');

-- 10. Thêm nhật ký kiểm duyệt & Audit Log
INSERT INTO `nhat_ky_kiem_duyet` (`id`, `tu_lieu_id`, `nguoi_thuc_hien_id`, `hanh_dong`, `ghi_chu_bien_ban`, `created_at`) VALUES
(1, 1, 3, 'tao_moi', 'Khởi tạo hồ sơ biên mục và nạp tệp âm thanh WAV 96kHz.', '2024-10-25 09:00:00'),
(2, 1, 3, 'gui_tham_dinh', 'Chuyển hồ sơ sang Hội đồng chuyên môn Dân tộc học thẩm tra thông tin nghệ nhân.', '2024-10-25 10:15:00'),
(3, 1, 1, 'phe_duyet', 'Đã đối soát với già làng Sà Phìn và nhóm nghiên cứu, xác nhận chính xác ngữ điệu Khèn.', '2024-10-30 15:30:00'),
(4, 1, 1, 'xuat_ban', 'Phát hành chính thức lên CSDL Di Sản Số Quốc gia.', '2024-11-01 10:00:00');

-- Bật lại kiểm tra khóa ngoại sau khi hoàn tất tạo bảng và nạp dữ liệu
SET FOREIGN_KEY_CHECKS = 1;
