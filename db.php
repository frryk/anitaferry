<?php
define('DB_PATH', __DIR__ . '/assets/db/database.db');
define('UPLOAD_DIR', __DIR__ . '/assets/images/uploads/');

function getDB(): PDO {
    static $db = null;
    if ($db === null) {
        if (!file_exists(dirname(DB_PATH))) mkdir(dirname(DB_PATH), 0777, true);
        if (!file_exists(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        initDB($db);
    }
    return $db;
}

function initDB(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '')");
    $db->exec("CREATE TABLE IF NOT EXISTS events (id INTEGER PRIMARY KEY AUTOINCREMENT, type TEXT NOT NULL, name TEXT DEFAULT '', date TEXT DEFAULT '', time_start TEXT DEFAULT '', time_end TEXT DEFAULT '', location_name TEXT DEFAULT '', location_address TEXT DEFAULT '', maps_url TEXT DEFAULT '', live_url TEXT DEFAULT '')");
    $db->exec("CREATE TABLE IF NOT EXISTS love_stories (id INTEGER PRIMARY KEY AUTOINCREMENT, event_date TEXT DEFAULT '', title TEXT DEFAULT '', description TEXT DEFAULT '', photo_path TEXT DEFAULT '', sort_order INTEGER DEFAULT 0)");
    $db->exec("CREATE TABLE IF NOT EXISTS gallery (id INTEGER PRIMARY KEY AUTOINCREMENT, photo_path TEXT DEFAULT '', caption TEXT DEFAULT '', sort_order INTEGER DEFAULT 0)");
    $db->exec("CREATE TABLE IF NOT EXISTS guests (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, phone TEXT DEFAULT '', created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE IF NOT EXISTS rsvp (id INTEGER PRIMARY KEY AUTOINCREMENT, guest_slug TEXT DEFAULT '', name TEXT NOT NULL, attendance TEXT NOT NULL, guest_count INTEGER DEFAULT 1, message TEXT DEFAULT '', submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE IF NOT EXISTS wishes (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, message TEXT NOT NULL, is_approved INTEGER DEFAULT 0, created_at DATETIME DEFAULT CURRENT_TIMESTAMP)");
    $db->exec("CREATE TABLE IF NOT EXISTS banks (id INTEGER PRIMARY KEY AUTOINCREMENT, bank_name TEXT DEFAULT '', account_number TEXT DEFAULT '', account_name TEXT DEFAULT '', sort_order INTEGER DEFAULT 0)");
    $db->exec("CREATE TABLE IF NOT EXISTS gifts (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT DEFAULT '', link TEXT DEFAULT '', price_range TEXT DEFAULT '', sort_order INTEGER DEFAULT 0)");

    $defaults = [
        'bride_name' => 'Anita Rahayu', 'bride_nickname' => 'Anita',
        'bride_parents' => 'Bapak Santoso & Ibu Wulandari', 'bride_instagram' => 'anita.rahayu', 'bride_photo' => '',
        'groom_name' => 'Ferry Kurniawan', 'groom_nickname' => 'Ferry',
        'groom_parents' => 'Bapak Kurniawan & Ibu Sartini', 'groom_instagram' => 'ferry.kurniawan', 'groom_photo' => '',
        'wedding_date' => '2026-06-14',
        'opening_quote' => 'Dan di antara tanda-tanda kekuasaan-Nya ialah Dia menciptakan untukmu pasangan hidup dari jenismu sendiri supaya kamu cenderung dan merasa tenteram kepadanya.',
        'opening_quote_source' => 'Q.S. Ar-Rum: 21',
        'music_youtube_id' => '', 'admin_password' => 'admin123', 'hero_photo' => '',
    ];
    $stmt = $db->prepare("INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)");
    foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);

    if ($db->query("SELECT COUNT(*) as c FROM events")->fetch()['c'] == 0) {
        $db->exec("INSERT INTO events (type,name,date,time_start,time_end,location_name,location_address,maps_url,live_url) VALUES
            ('akad','Akad Nikah','2026-06-14','08:00','10:00','Masjid Al-Ikhlas','Jl. Mawar No. 10, Jakarta Selatan','https://maps.google.com',''),
            ('resepsi','Resepsi Pernikahan','2026-06-14','11:00','14:00','Gedung Serbaguna Mandiri','Jl. Melati No. 25, Jakarta Selatan','https://maps.google.com','https://youtube.com/')");
    }
    if ($db->query("SELECT COUNT(*) as c FROM love_stories")->fetch()['c'] == 0) {
        $db->exec("INSERT INTO love_stories (event_date,title,description,photo_path,sort_order) VALUES
            ('2022-03-15','Pertemuan Pertama','Berawal dari pertemuan tak terduga di sebuah acara kampus, kami saling bertukar senyum untuk pertama kalinya. Momen singkat itu menjadi awal dari cerita indah kami berdua.','',1),
            ('2023-06-01','Menjalin Hubungan','Setelah berbulan-bulan saling mengenal dan memahami satu sama lain, akhirnya kami memutuskan untuk menjalin hubungan yang lebih serius dengan penuh keyakinan dan cinta.','',2),
            ('2025-12-25','Lamaran','Dengan penuh rasa cinta dan keberanian, Ferry melamar Anita di hadapan keluarga tercinta. Dengan senyum bahagia yang tak terkira, Anita pun menerima lamarannya dengan hati yang tulus.','',3)");
    }
    if ($db->query("SELECT COUNT(*) as c FROM banks")->fetch()['c'] == 0) {
        $db->exec("INSERT INTO banks (bank_name,account_number,account_name,sort_order) VALUES
            ('Bank BCA','1234567890','Anita Rahayu',1),
            ('Bank Mandiri','0987654321','Ferry Kurniawan',2)");
    }
    if ($db->query("SELECT COUNT(*) as c FROM gifts")->fetch()['c'] == 0) {
        $db->exec("INSERT INTO gifts (name,link,price_range,sort_order) VALUES
            ('Perlengkapan Dapur','','Rp 200.000 – 500.000',1),
            ('Peralatan Rumah Tangga','','Rp 300.000 – 1.000.000',2)");
    }
}

function getSetting(string $key, string $default = ''): string {
    try {
        $stmt = getDB()->prepare("SELECT value FROM settings WHERE key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row !== false ? $row['value'] : $default;
    } catch (Throwable $e) { return $default; }
}

function getSettings(): array {
    $rows = getDB()->query("SELECT key, value FROM settings")->fetchAll();
    $s = [];
    foreach ($rows as $r) $s[$r['key']] = $r['value'];
    return $s;
}

function setSetting(string $key, string $value): void {
    $stmt = getDB()->prepare("INSERT OR REPLACE INTO settings (key, value) VALUES (?, ?)");
    $stmt->execute([$key, $value]);
}

function handleUpload(string $fileKey, string $prefix = ''): string {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) return '';
    $file = $_FILES[$fileKey];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) return '';
    if ($file['size'] > 5 * 1024 * 1024) return '';
    $filename = ($prefix ? $prefix . '-' : '') . uniqid() . '.' . $ext;
    $target = UPLOAD_DIR . $filename;
    if (move_uploaded_file($file['tmp_name'], $target)) return 'assets/images/uploads/' . $filename;
    return '';
}

function makeSlug(string $name): string {
    $name = strtolower(trim($name));
    $name = preg_replace('/[^a-z0-9\s\-]/', '', $name);
    $name = preg_replace('/[\s\-]+/', '-', $name);
    return trim($name, '-');
}

function formatDateIndo(string $date): string {
    if (empty($date)) return '';
    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($date);
    if (!$ts) return $date;
    return $days[date('w',$ts)] . ', ' . date('j',$ts) . ' ' . $months[(int)date('n',$ts)] . ' ' . date('Y',$ts);
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
