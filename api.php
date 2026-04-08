<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);

require_once __DIR__ . '/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_wishes':
            $wishes = getDB()->query("SELECT name, message, created_at FROM wishes WHERE is_approved=1 ORDER BY created_at DESC LIMIT 50")->fetchAll();
            echo json_encode(['success' => true, 'wishes' => $wishes]);
            break;

        case 'submit_wish':
            $name = trim($_POST['name'] ?? '');
            $msg  = trim($_POST['message'] ?? '');
            if (strlen($name) < 2 || strlen($msg) < 2) {
                echo json_encode(['success' => false, 'message' => 'Nama dan ucapan harus diisi']); break;
            }
            $db = getDB();
            $db->prepare("INSERT INTO wishes (name,message,is_approved) VALUES (?,?,0)")->execute([$name, $msg]);
            echo json_encode(['success' => true, 'message' => 'Ucapan terkirim! Menunggu persetujuan.']);
            break;

        case 'submit_rsvp':
            $slug  = trim($_POST['guest_slug'] ?? '');
            $name  = trim($_POST['name'] ?? '');
            $att   = trim($_POST['attendance'] ?? '');
            $count = max(1, min(20, (int)($_POST['guest_count'] ?? 1)));
            $msg   = trim($_POST['message'] ?? '');

            if (strlen($name) < 2 || !in_array($att, ['hadir','tidak'])) {
                echo json_encode(['success' => false, 'message' => 'Data tidak lengkap']); break;
            }
            $db = getDB();
            if (!empty($slug)) {
                $chk = $db->prepare("SELECT id FROM rsvp WHERE guest_slug=?");
                $chk->execute([$slug]);
                if ($chk->fetch()) {
                    echo json_encode(['success' => false, 'already_submitted' => true, 'message' => 'Konfirmasi kehadiran sudah pernah dikirim.']); break;
                }
            }
            $db->prepare("INSERT INTO rsvp (guest_slug,name,attendance,guest_count,message) VALUES (?,?,?,?,?)")->execute([$slug,$name,$att,$count,$msg]);
            echo json_encode(['success' => true, 'message' => 'Terima kasih! Konfirmasi Anda telah kami terima.']);
            break;

        case 'check_rsvp':
            $slug = trim($_GET['slug'] ?? '');
            if (empty($slug)) { echo json_encode(['submitted' => false]); break; }
            $stmt = getDB()->prepare("SELECT attendance,name,guest_count FROM rsvp WHERE guest_slug=?");
            $stmt->execute([$slug]);
            $r = $stmt->fetch();
            echo json_encode(['submitted' => (bool)$r, 'data' => $r ?: null]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Throwable $e) {
    error_log('API Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error']);
}
?>
