<?php
// includes/config.php - Cấu hình hệ thống

// Cấu hình Database MySQL
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         
define('DB_PASS', '');            
define('DB_NAME', 'nckh_tgu');
define('DB_CHARSET', 'utf8mb4');

// Cấu hình ứng dụng
define('APP_NAME', 'TGU SCIENCE');
define('APP_FULL_NAME', 'Hệ thống Quản lý Nghiên cứu Khoa học');
define('APP_URL', 'http://localhost/nckh_tgu');
define('SESSION_NAME', 'nckh_session');

// Thời gian session (giây) - 8 tiếng
define('SESSION_LIFETIME', 28800);

// Đường dẫn thư mục
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');

// Timezone
date_default_timezone_set('Asia/Ho_Chi_Minh');

// Khởi động session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}
// Kết nối Database (PDO)
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode([
                'success' => false,
                'message' => 'Lỗi kết nối CSDL: ' . $e->getMessage()
            ]));
        }
    }
    return $pdo;
}

// Hàm tiện ích
/**
 * Kiểm tra đăng nhập - redirect nếu chưa đăng nhập
 */
function requireLogin(string $role = ''): array {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/dangnhap.php');
        exit;
    }
    if ($role && $_SESSION['quyen'] !== $role) {
        if ($_SESSION['quyen'] === 'admin') {
            header('Location: ' . APP_URL . '/admin/index.php');
        } else {
            header('Location: ' . APP_URL . '/giaovien/index.php');
        }
        exit;
    }
    return $_SESSION;
}

/**
 * Lấy thông tin user hiện tại từ DB
 */
function getCurrentUser(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    $db = getDB();
    $stmt = $db->prepare("
        SELECT nd.*, dv.ten_don_vi 
        FROM nguoi_dung nd 
        LEFT JOIN don_vi dv ON nd.don_vi_id = dv.id 
        WHERE nd.id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Làm sạch input
 */
function clean(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

/**
 * Trả về JSON response
 */
function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => $success, 'message' => $message, ...$data], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Format ngày Việt Nam
 */
function formatDate(?string $date): string {
    if (!$date) return '--';
    return date('d/m/Y', strtotime($date));
}

/**
 * Badge trạng thái công trình
 */
function statusBadge(string $status): string {
    return match($status) {
        'da_gui'   => '<span class="badge-st sent"><i class="fas fa-paper-plane me-1"></i>Chờ duyệt</span>',
        'da_duyet' => '<span class="badge-st approved"><i class="fas fa-check-circle me-1"></i>Đã duyệt</span>',
        'tu_choi'  => '<span class="badge-st rejected"><i class="fas fa-times-circle me-1"></i>Từ chối</span>',
        default    => '<span class="badge-st sent">Không rõ</span>',
    };
}
