<?php
session_start();
require_once __DIR__ . '/db.php';

$flash = '';
$flashType = 'success';

// ── LOGOUT ──
if (isset($_GET['logout'])) {
  session_destroy();
  header('Location: admin.php');
  exit;
}

// ── LOGIN CHECK ──
if (!isset($_SESSION['admin_logged_in'])) {
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $pass = getSetting('admin_password', 'admin123');
    if ($_POST['password'] === $pass) {
      $_SESSION['admin_logged_in'] = true;
      header('Location: admin.php');
      exit;
    } else {
      $loginError = 'Password salah!';
    }
  }
  ?><!DOCTYPE html>
  <html lang="id">

  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login — Undangan Pernikahan</title>
    <link rel="stylesheet" href="assets/css/admin.css">
  </head>

  <body>
    <div class="login-page">
      <div class="login-card">
        <div class="login-logo">
          <img src="assets/images/Logo Wed.png" alt="Logo" style="width: 42px; height: auto;">
        </div>
        <div class="login-title">Panel Admin</div>
        <div class="login-sub">Undangan Pernikahan</div>
        <?php if (!empty($loginError)): ?>
          <div class="login-error"><?= h($loginError) ?></div><?php endif; ?>
        <form class="login-form" method="POST">
          <input type="password" name="password" class="login-input" placeholder="Masukkan password..." required
            autofocus>
          <button type="submit" name="login" class="login-btn">Masuk</button>
        </form>
      </div>
    </div>
  </body>

  </html>
  <?php exit;
}

// ── HANDLE POSTS ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['_action'] ?? '';
  $db = getDB();

  if ($action === 'save_settings') {
    $fields = [
      'bride_name',
      'bride_nickname',
      'bride_parents',
      'bride_instagram',
      'groom_name',
      'groom_nickname',
      'groom_parents',
      'groom_instagram',
      'wedding_date',
      'opening_quote',
      'opening_quote_source',
      'gift_recipient_name',
      'gift_address',
      'gift_whatsapp',
    ];
    foreach ($fields as $f)
      if (isset($_POST[$f]))
        setSetting($f, trim($_POST[$f]));
    // Photo uploads
    foreach (['bride_photo' => 'bride', 'groom_photo' => 'groom', 'hero_photo' => 'hero'] as $key => $pfx) {
      $path = handleUpload($key, $pfx);
      if ($path)
        setSetting($key, $path);
    }
    $flash = 'Pengaturan berhasil disimpan!';
  } elseif ($action === 'save_music') {
    $rawUrl = trim($_POST['music_youtube_id'] ?? '');
    preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=))([A-Za-z0-9_\-]{11})/', $rawUrl, $m);
    setSetting('music_youtube_id', $m[1] ?? $rawUrl);
    $flash = 'Link musik berhasil disimpan!';
  } elseif ($action === 'save_password') {
    $np = trim($_POST['new_password'] ?? '');
    if (strlen($np) >= 6) {
      setSetting('admin_password', $np);
      $flash = 'Password berhasil diubah!';
    } else {
      $flash = 'Password minimal 6 karakter!';
      $flashType = 'error';
    }
  } elseif ($action === 'save_event') {
    $type = $_POST['event_type'] ?? '';
    if ($type === 'resepsi') {
      setSetting('show_resepsi', isset($_POST['show_resepsi']) ? '1' : '0');
    }
    $stmt = $db->prepare("UPDATE events SET name=?,date=?,time_start=?,time_end=?,location_name=?,location_address=?,maps_url=?,live_url=? WHERE type=?");
    $stmt->execute([trim($_POST['name'] ?? ''), trim($_POST['date'] ?? ''), trim($_POST['time_start'] ?? ''), trim($_POST['time_end'] ?? ''), trim($_POST['location_name'] ?? ''), trim($_POST['location_address'] ?? ''), trim($_POST['maps_url'] ?? ''), trim($_POST['live_url'] ?? ''), $type]);
    $flash = 'Acara berhasil disimpan!';
  } elseif ($action === 'add_story') {
    $photo = handleUpload('story_photo', 'story');
    $maxOrd = $db->query("SELECT MAX(sort_order) as m FROM love_stories")->fetch()['m'] ?? 0;
    $db->prepare("INSERT INTO love_stories (event_date,title,description,photo_path,sort_order) VALUES (?,?,?,?,?)")
      ->execute([trim($_POST['event_date'] ?? ''), trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), $photo, $maxOrd + 1]);
    $flash = 'Momen berhasil ditambahkan!';
  } elseif ($action === 'edit_story') {
    $photo = handleUpload('story_photo', 'story');
    $id = (int) ($_POST['id'] ?? 0);
    if ($photo) {
      $db->prepare("UPDATE love_stories SET event_date=?,title=?,description=?,photo_path=? WHERE id=?")
        ->execute([trim($_POST['event_date'] ?? ''), trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), $photo, $id]);
    } else {
      $db->prepare("UPDATE love_stories SET event_date=?,title=?,description=? WHERE id=?")
        ->execute([trim($_POST['event_date'] ?? ''), trim($_POST['title'] ?? ''), trim($_POST['description'] ?? ''), $id]);
    }
    $flash = 'Momen berhasil diperbarui!';
  } elseif ($action === 'delete_story') {
    $db->prepare("DELETE FROM love_stories WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Momen berhasil dihapus!';
  } elseif ($action === 'add_gallery') {
    $photos = $_FILES['gallery_photos'] ?? [];
    $maxOrd = $db->query("SELECT MAX(sort_order) as m FROM gallery")->fetch()['m'] ?? 0;
    $cnt = count($photos['name'] ?? []);
    for ($i = 0; $i < $cnt; $i++) {
      if ($photos['error'][$i] !== UPLOAD_ERR_OK)
        continue;
      $ext = strtolower(pathinfo($photos['name'][$i], PATHINFO_EXTENSION));
      if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
        continue;
      if ($photos['size'][$i] > 5 * 1024 * 1024)
        continue;
      $fname = 'gallery-' . uniqid() . '.' . $ext;
      if (move_uploaded_file($photos['tmp_name'][$i], UPLOAD_DIR . $fname)) {
        $db->prepare("INSERT INTO gallery (photo_path,caption,sort_order) VALUES (?,?,?)")
          ->execute(['assets/images/uploads/' . $fname, '', $maxOrd + $i + 1]);
      }
    }
    $flash = 'Foto galeri berhasil diunggah!';
  } elseif ($action === 'delete_gallery') {
    $id = (int) ($_POST['id'] ?? 0);
    $row = $db->prepare("SELECT photo_path FROM gallery WHERE id=?");
    $row->execute([$id]);
    $r = $row->fetch();
    if ($r && file_exists(__DIR__ . '/' . $r['photo_path']))
      @unlink(__DIR__ . '/' . $r['photo_path']);
    $db->prepare("DELETE FROM gallery WHERE id=?")->execute([$id]);
    $flash = 'Foto berhasil dihapus!';
  } elseif ($action === 'add_guest') {
    $name = trim($_POST['name'] ?? '');
    $slug = makeSlug(trim($_POST['slug'] ?? $name));
    $phone = trim($_POST['phone'] ?? '');
    try {
      $db->prepare("INSERT INTO guests (name,slug,phone) VALUES (?,?,?)")->execute([$name, $slug, $phone]);
      $flash = 'Tamu berhasil ditambahkan!';
    } catch (\Exception $e) {
      $flash = 'Slug sudah digunakan, coba slug lain.';
      $flashType = 'error';
    }
  } elseif ($action === 'import_guests') {
    if (isset($_FILES['file_import']) && $_FILES['file_import']['error'] === UPLOAD_ERR_OK) {
      $fileTmp = $_FILES['file_import']['tmp_name'];
      $ext = strtolower(pathinfo($_FILES['file_import']['name'], PATHINFO_EXTENSION));

      if ($ext === 'csv') {
        if (($handle = fopen($fileTmp, "r")) !== FALSE) {
          $firstLine = fgets($handle);
          $delimiter = strpos($firstLine, ';') !== false ? ';' : ',';
          rewind($handle);
          fgetcsv($handle, 1000, $delimiter); // Lewati baris header

          $successCount = 0;
          $failCount = 0;

          while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
            $name = trim($data[0] ?? '');
            $phone = trim($data[1] ?? '');

            if ($name === '')
              continue;

            $slug = makeSlug($name);
            try {
              $db->prepare("INSERT INTO guests (name,slug,phone) VALUES (?,?,?)")->execute([$name, $slug, $phone]);
              $successCount++;
            } catch (\Exception $e) {
              // Jika slug duplikat, tambahkan random string
              $slug = $slug . '-' . rand(100, 999);
              try {
                $db->prepare("INSERT INTO guests (name,slug,phone) VALUES (?,?,?)")->execute([$name, $slug, $phone]);
                $successCount++;
              } catch (\Exception $e2) {
                $failCount++;
              }
            }
          }
          fclose($handle);
          $flash = "Impor selesai! $successCount berhasil ditambahkan.";
          if ($failCount > 0)
            $flash .= " ($failCount gagal).";
        }
      } else {
        $flash = 'Gagal! Pastikan file berformat CSV.';
        $flashType = 'error';
      }
    } else {
      $flash = 'Gagal mengunggah file atau tidak ada file yang dipilih.';
      $flashType = 'error';
    }
  } elseif ($action === 'edit_guest') {
    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = makeSlug(trim($_POST['slug'] ?? $name));
    $phone = trim($_POST['phone'] ?? '');

    $oldRow = $db->prepare("SELECT slug FROM guests WHERE id=?");
    $oldRow->execute([$id]);
    $oldSlug = $oldRow->fetch()['slug'] ?? '';

    try {
      $db->prepare("UPDATE guests SET name=?, slug=?, phone=? WHERE id=?")->execute([$name, $slug, $phone, $id]);
      if ($oldSlug && $oldSlug !== $slug) {
        $db->prepare("UPDATE rsvp SET guest_slug=? WHERE guest_slug=?")->execute([$slug, $oldSlug]);
      }
      $flash = 'Data tamu berhasil diperbarui!';
    } catch (\Exception $e) {
      $flash = 'Slug sudah digunakan, coba slug lain.';
      $flashType = 'error';
    }
  } elseif ($action === 'delete_guest') {
    $db->prepare("DELETE FROM guests WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Tamu berhasil dihapus!';
  } elseif ($action === 'delete_all_guests') {
    $db->exec("DELETE FROM guests");
    $db->exec("DELETE FROM rsvp");
    $flash = 'Semua data tamu beserta konfirmasinya berhasil dihapus!';
  } elseif ($action === 'approve_wish') {
    $id = (int) ($_POST['id'] ?? 0);
    $val = (int) ($_POST['val'] ?? 0);
    $db->prepare("UPDATE wishes SET is_approved=? WHERE id=?")->execute([$val, $id]);
    $flash = $val ? 'Ucapan disetujui!' : 'Ucapan disembunyikan!';
  } elseif ($action === 'delete_wish') {
    $db->prepare("DELETE FROM wishes WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Ucapan berhasil dihapus!';
  } elseif ($action === 'add_bank') {
    $maxO = $db->query("SELECT MAX(sort_order) as m FROM banks")->fetch()['m'] ?? 0;
    $db->prepare("INSERT INTO banks (bank_name,account_number,account_name,sort_order) VALUES (?,?,?,?)")
      ->execute([trim($_POST['bank_name'] ?? ''), trim($_POST['account_number'] ?? ''), trim($_POST['account_name'] ?? ''), $maxO + 1]);
    $flash = 'Rekening berhasil ditambahkan!';
  } elseif ($action === 'edit_bank') {
    $db->prepare("UPDATE banks SET bank_name=?,account_number=?,account_name=? WHERE id=?")
      ->execute([trim($_POST['bank_name'] ?? ''), trim($_POST['account_number'] ?? ''), trim($_POST['account_name'] ?? ''), (int) ($_POST['id'] ?? 0)]);
    $flash = 'Rekening berhasil diperbarui!';
  } elseif ($action === 'delete_bank') {
    $db->prepare("DELETE FROM banks WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Rekening berhasil dihapus!';
  } elseif ($action === 'add_gift') {
    $maxO = $db->query("SELECT MAX(sort_order) as m FROM gifts")->fetch()['m'] ?? 0;
    $db->prepare("INSERT INTO gifts (name,link,price_range,sort_order) VALUES (?,?,?,?)")
      ->execute([trim($_POST['name'] ?? ''), trim($_POST['link'] ?? ''), trim($_POST['price_range'] ?? ''), $maxO + 1]);
    $flash = 'Kado berhasil ditambahkan!';
  } elseif ($action === 'edit_gift') {
    $db->prepare("UPDATE gifts SET name=?,link=?,price_range=? WHERE id=?")
      ->execute([trim($_POST['name'] ?? ''), trim($_POST['link'] ?? ''), trim($_POST['price_range'] ?? ''), (int) ($_POST['id'] ?? 0)]);
    $flash = 'Kado berhasil diperbarui!';
  } elseif ($action === 'delete_gift') {
    $db->prepare("DELETE FROM gifts WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Kado berhasil dihapus!';
  } elseif ($action === 'edit_rsvp') {
    $id = (int) ($_POST['id'] ?? 0);
    $att = in_array($_POST['attendance'] ?? '', ['hadir', 'tidak']) ? $_POST['attendance'] : 'hadir';
    $count = max(1, (int) ($_POST['guest_count'] ?? 1));
    $msg = trim($_POST['message'] ?? '');
    $db->prepare("UPDATE rsvp SET attendance=?,guest_count=?,message=? WHERE id=?")
      ->execute([$att, $count, $msg, $id]);
    $flash = 'Data konfirmasi berhasil diperbarui!';
  } elseif ($action === 'delete_rsvp') {
    $db->prepare("DELETE FROM rsvp WHERE id=?")->execute([(int) ($_POST['id'] ?? 0)]);
    $flash = 'Data konfirmasi berhasil dihapus!';
  }

  header('Location: admin.php?panel=' . ($_POST['_panel'] ?? 'dashboard') . '&flash=' . urlencode($flash) . '&ft=' . $flashType);
  exit;
}

// ── LOAD DATA ──
$db = getDB();
$s = getSettings();
$akad = $db->query("SELECT * FROM events WHERE type='akad' LIMIT 1")->fetch() ?: [];
$resepsi = $db->query("SELECT * FROM events WHERE type='resepsi' LIMIT 1")->fetch() ?: [];
$stories = $db->query("SELECT * FROM love_stories ORDER BY sort_order ASC")->fetchAll();
$gallery = $db->query("SELECT * FROM gallery ORDER BY sort_order ASC")->fetchAll();
$guests = $db->query("SELECT g.*,(SELECT COUNT(*) FROM rsvp WHERE guest_slug=g.slug) as has_rsvp FROM guests g ORDER BY g.created_at DESC")->fetchAll();
$rsvps = $db->query("SELECT r.*,g.name as guest_display FROM rsvp r LEFT JOIN guests g ON g.slug=r.guest_slug ORDER BY r.submitted_at DESC")->fetchAll();
$wishes = $db->query("SELECT * FROM wishes ORDER BY created_at DESC")->fetchAll();
$banks = $db->query("SELECT * FROM banks ORDER BY sort_order")->fetchAll();
$gifts = $db->query("SELECT * FROM gifts ORDER BY sort_order")->fetchAll();

$activePanel = $_GET['panel'] ?? 'dashboard';
$flashMsg = $_GET['flash'] ?? $flash;
$flashType = $_GET['ft'] ?? $flashType;

$totalGuests = count($guests);
$totalRsvp = count($rsvps);
$hadirCount = count(array_filter($rsvps, fn($r) => $r['attendance'] === 'hadir'));
$totalTamu = (int) ($db->query("SELECT COALESCE(SUM(guest_count),0) FROM rsvp WHERE attendance='hadir'")->fetchColumn());
$wishCount = count($wishes);
$pendingWish = count(array_filter($wishes, fn($w) => !$w['is_approved']));

$baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/') . '/?to=';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Admin Panel — Undangan <?= h($s['bride_nickname'] ?? '') ?> & <?= h($s['groom_nickname'] ?? '') ?></title>
  <link rel="icon" type="image/png" href="assets/images/Logo Wed1.png">
  <link rel="apple-touch-icon" href="assets/images/Logo Wed1.png">
  <link rel="stylesheet" href="assets/css/admin.css">

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>

<body>
  <div class="admin-layout">

    <!-- ══ SIDEBAR ══ -->
    <aside class="sidebar" id="sidebar">
      <div class="sidebar-brand">
        <div class="brand-icon">
          <img src="assets/images/Logo Wed1.png" alt="Logo" style="width: 28px; height: auto;">
        </div>
        <div class="brand-name">PANEL ADMIN</div>
        <div class="brand-couple"><?= h($s['bride_nickname'] ?? '') ?> &amp; <?= h($s['groom_nickname'] ?? '') ?></div>
      </div>
      <nav class="sidebar-nav">
        <div class="nav-group-label">Utama</div>
        <?php
        $menus = [
          ['dashboard', 'layout-dashboard', 'Dashboard', 'Dashboard'],
          ['settings', 'settings-2', 'Pengaturan Umum', 'Pengaturan Umum'],
          ['music', 'music', 'Musik Latar', 'Musik'],
          ['events', 'calendar-days', 'Info Acara', 'Acara'],
          ['story', 'heart', 'Kisah Cinta', 'Kisah Cinta'],
          ['gallery', 'images', 'Galeri Foto', 'Galeri'],
          ['guests', 'users', 'Daftar Tamu', 'Daftar Tamu'],
          ['rsvp', 'check-circle', 'Konfirmasi Kehadiran', 'RSVP'],
          ['wishes', 'message-circle', 'Ucapan & Doa', 'Ucapan & Doa'],
          ['bank', 'credit-card', 'Rekening Bank', 'Rekening Bank'],
          ['gifts', 'gift', 'Daftar Kado', 'Daftar Kado'],
          ['password', 'lock', 'Ganti Password', 'Password'],
        ];
        foreach ($menus as [$id, $icon, $label, $title]):
          $active = $activePanel === $id ? ' active' : '';
          ?>
          <button onclick="showPanel('<?= $id ?>',this)" data-panel="<?= $id ?>" data-title="<?= $title ?>"
            class="sidebar-link<?= $active ?>">
            <i data-lucide="<?= $icon ?>" style="width:15px;height:15px;flex-shrink:0"></i><?= $label ?>
            <?php if ($id === 'wishes' && $pendingWish > 0): ?><span class="badge badge-danger"
                style="margin-left:auto"><?= $pendingWish ?></span><?php endif; ?>
          </button>
        <?php endforeach; ?>
      </nav>
      <div class="sidebar-footer">
        <a href="?logout=1" onclick="return confirm('Yakin ingin keluar?')">Keluar</a>

      </div>
    </aside>

    <!-- Overlay gelap saat sidebar mobile terbuka -->
    <div id="sidebar-overlay" onclick="closeSidebar()"></div>

    <!-- ══ MAIN ══ -->
    <div class="admin-main">
      <header class="admin-header">
        <!-- Hamburger — hanya muncul di mobile -->
        <button class="hamburger-btn" id="hamburger-btn" onclick="toggleSidebar()" aria-label="Buka menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
            stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="6" x2="21" y2="6" />
            <line x1="3" y1="12" x2="21" y2="12" />
            <line x1="3" y1="18" x2="21" y2="18" />
          </svg>
        </button>
      </header>
      <div class="admin-body">

        <?php if ($flashMsg): ?>
          <div class="alert-admin <?= $flashType === 'error' ? 'error' : 'success' ?> flash-msg"><?= h($flashMsg) ?></div>
        <?php endif; ?>

        <!-- ══ PANEL: DASHBOARD ══ -->
        <div id="panel-dashboard" class="panel <?= $activePanel === 'dashboard' ? 'active' : '' ?>">
          <div class="panel-title">Dashboard</div>
          <div class="panel-sub">Selamat datang di panel admin undangan pernikahan.</div>
          <div class="stats-grid">
            <div class="stat-card"><i data-lucide="users" style="font-size:1.8rem;color:var(--text-muted)"></i>
              <div class="stat-num"><?= $totalGuests ?></div>
              <div class="stat-label">Total Tamu</div>
            </div>
            <div class="stat-card"><i data-lucide="check-circle" style="font-size:1.8rem;color:var(--success)"></i>
              <div class="stat-num"><?= $hadirCount ?></div>
              <div class="stat-label">Konfirmasi Hadir</div>
            </div>
            <div class="stat-card"><i data-lucide="message-circle" style="font-size:1.8rem;color:var(--warning)"></i>
              <div class="stat-num"><?= $pendingWish ?></div>
              <div class="stat-label">Ucapan Pending</div>
            </div>
          </div>
          <div class="card">
            <div class="card-title">RSVP TERBARU</div>
            <?php if (empty($rsvps)): ?>
              <p style="color:var(--text-muted);font-size:0.85rem">Belum ada konfirmasi kehadiran.</p>
            <?php else: ?>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nama</th>
                      <th>Kehadiran</th>
                      <th>Tamu</th>
                      <th>Waktu</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach (array_slice($rsvps, 0, 5) as $r): ?>
                      <tr>
                        <td><?= h($r['name']) ?></td>
                        <td><span
                            class="badge <?= $r['attendance'] === 'hadir' ? 'badge-success' : 'badge-danger' ?>"><?= $r['attendance'] === 'hadir' ? 'Hadir' : 'Tidak' ?></span>
                        </td>
                        <td><?= $r['guest_count'] ?></td>
                        <td style="font-size:0.75rem;color:var(--text-muted)"><?= $r['submitted_at'] ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div><?php endif; ?>
          </div>
          <div class="card">
            <div class="card-title">LINK UNDANGAN CEPAT</div>
            <p style="font-size:0.83rem;color:var(--text-muted);margin-bottom:12px">Buka link undangan di browser:</p>
            <div class="guest-link-box"><a href="<?= $baseUrl ?>tamu" target="_blank"><?= $baseUrl ?>tamu</a></div>
          </div>
        </div>

        <!-- ══ PANEL: SETTINGS ══ -->
        <div id="panel-settings" class="panel <?= $activePanel === 'settings' ? 'active' : '' ?>">
          <div class="panel-title">Pengaturan Umum</div>
          <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="_action" value="save_settings">
            <input type="hidden" name="_panel" value="settings">
            <div class="card">
              <div class="card-title">TANGGAL PERNIKAHAN</div>
              <div class="form-grid cols-1">
                <div class="form-group-admin"><label class="form-label-admin">Tanggal Pernikahan</label>
                  <input type="date" name="wedding_date" class="form-control"
                    value="<?= h($s['wedding_date'] ?? '') ?>">
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-title">AYAT / QUOTE PEMBUKA</div>
              <div class="form-grid cols-1">
                <div class="form-group-admin"><label class="form-label-admin">Teks Ayat/Quote</label>
                  <textarea name="opening_quote" class="form-control"
                    rows="3"><?= h($s['opening_quote'] ?? '') ?></textarea>
                </div>
                <div class="form-group-admin"><label class="form-label-admin">Sumber (misal: Q.S. Ar-Rum: 21)</label>
                  <input type="text" name="opening_quote_source" class="form-control"
                    value="<?= h($s['opening_quote_source'] ?? '') ?>">
                </div>
              </div>
            </div>
            <div class="card">
              <div class="card-title">FOTO SAMPUL (COVER)</div>
              <?php
              $heroSize = !empty($s['hero_photo']) ? @getimagesize(__DIR__ . '/' . $s['hero_photo']) : null;
              ?>
              <?php if (!empty($s['hero_photo'])): ?>
                <img src="<?= h($s['hero_photo']) ?>" id="hero-photo-preview" class="photo-preview-rect">
                <?php if ($heroSize): ?>
                  <div class="photo-res-badge"><?= $heroSize[0] ?>×<?= $heroSize[1] ?> px</div><?php endif; ?>
              <?php else: ?>
                <img id="hero-photo-preview" class="photo-preview-rect" style="display:none">
              <?php endif; ?>
              <input type="file" name="hero_photo" id="hero-photo-input" class="form-control" accept="image/*">
              <div class="form-hint">
                Digunakan sebagai background cover undangan. Disarankan foto vertikal/portrait. Max 5MB.<br>
                <span class="hint-res">Resolusi minimum: <strong>1080 × 1920 px</strong> (portrait 9:16)</span>
              </div>
            </div>
            <div class="card">
              <div class="card-title"><i data-lucide="user-round" style="width:18px;height:18px;margin-right:6px"></i>
                PENGANTIN WANITA</div>
              <div style="text-align:center;margin-bottom:16px">
                <?php
                $bSize = !empty($s['bride_photo']) ? @getimagesize(__DIR__ . '/' . $s['bride_photo']) : null;
                ?>
                <?php if (!empty($s['bride_photo'])): ?>
                  <img src="<?= h($s['bride_photo']) ?>" id="bride-photo-preview" class="photo-preview">
                  <?php if ($bSize): ?>
                    <div class="photo-res-badge"><?= $bSize[0] ?>×<?= $bSize[1] ?> px</div><?php endif; ?>
                <?php else: ?>
                  <img id="bride-photo-preview" class="photo-preview" style="display:none">
                <?php endif; ?>
                <div><input type="file" name="bride_photo" id="bride-photo-input" accept="image/*" class="form-control"
                    style="margin-top:8px">
                  <div class="form-hint" style="margin-top:6px">
                    <span class="hint-res">Resolusi minimum: <strong>400 × 400 px</strong> (disarankan
                      persegi/square)</span>
                  </div>
                </div>
              </div>
              <div class="form-grid">
                <div class="form-group-admin"><label class="form-label-admin">Nama Lengkap</label><input type="text"
                    name="bride_name" class="form-control" value="<?= h($s['bride_name'] ?? '') ?>"></div>
                <div class="form-group-admin"><label class="form-label-admin">Panggilan</label><input type="text"
                    name="bride_nickname" class="form-control" value="<?= h($s['bride_nickname'] ?? '') ?>"></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Nama Orang Tua</label><input
                    type="text" name="bride_parents" class="form-control" value="<?= h($s['bride_parents'] ?? '') ?>">
                </div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Username Instagram (tanpa
                    @)</label><input type="text" name="bride_instagram" class="form-control"
                    value="<?= h($s['bride_instagram'] ?? '') ?>"></div>
              </div>
            </div>
            <div class="card">
              <div class="card-title"><i data-lucide="user-round" style="width:18px;height:18px;margin-right:6px"></i>
                PENGANTIN PRIA</div>
              <div style="text-align:center;margin-bottom:16px">
                <?php
                $gSize = !empty($s['groom_photo']) ? @getimagesize(__DIR__ . '/' . $s['groom_photo']) : null;
                ?>
                <?php if (!empty($s['groom_photo'])): ?>
                  <img src="<?= h($s['groom_photo']) ?>" id="groom-photo-preview" class="photo-preview">
                  <?php if ($gSize): ?>
                    <div class="photo-res-badge"><?= $gSize[0] ?>×<?= $gSize[1] ?> px</div><?php endif; ?>
                <?php else: ?>
                  <img id="groom-photo-preview" class="photo-preview" style="display:none">
                <?php endif; ?>
                <div><input type="file" name="groom_photo" id="groom-photo-input" accept="image/*" class="form-control"
                    style="margin-top:8px">
                  <div class="form-hint" style="margin-top:6px">
                    <span class="hint-res">Resolusi minimum: <strong>400 × 400 px</strong> (disarankan
                      persegi/square)</span>
                  </div>
                </div>
              </div>
              <div class="form-grid">
                <div class="form-group-admin"><label class="form-label-admin">Nama Lengkap</label><input type="text"
                    name="groom_name" class="form-control" value="<?= h($s['groom_name'] ?? '') ?>"></div>
                <div class="form-group-admin"><label class="form-label-admin">Panggilan</label><input type="text"
                    name="groom_nickname" class="form-control" value="<?= h($s['groom_nickname'] ?? '') ?>"></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Nama Orang Tua</label><input
                    type="text" name="groom_parents" class="form-control" value="<?= h($s['groom_parents'] ?? '') ?>">
                </div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Username Instagram (tanpa
                    @)</label><input type="text" name="groom_instagram" class="form-control"
                    value="<?= h($s['groom_instagram'] ?? '') ?>"></div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Pengaturan</button>
          </form>
        </div>

        <!-- ══ PANEL: MUSIC ══ -->
        <div id="panel-music" class="panel <?= $activePanel === 'music' ? 'active' : '' ?>">
          <div class="panel-title">Musik Latar</div>
          <form method="POST">
            <input type="hidden" name="_action" value="save_music">
            <input type="hidden" name="_panel" value="music">
            <div class="card">
              <div class="card-title">LINK YOUTUBE</div>
              <div class="form-group-admin"><label class="form-label-admin">URL Video YouTube</label>
                <input type="text" name="music_youtube_id" id="music-yt-input" class="form-control"
                  onchange="updateYtPreview()"
                  value="<?= !empty($s['music_youtube_id']) ? 'https://youtube.com/watch?v=' . $s['music_youtube_id'] : '' ?>"
                  placeholder="https://youtube.com/watch?v=...">
              </div>
              <div class="form-hint" style="margin:8px 0">Tempel link YouTube. ID video akan diambil otomatis.</div>
              <?php if (!empty($s['music_youtube_id'])): ?>
                <div style="margin-top:12px"><iframe id="yt-preview" width="100%" height="180"
                    src="https://www.youtube.com/embed/<?= h($s['music_youtube_id']) ?>"
                    style="border-radius:8px;border:none"></iframe></div>
              <?php else: ?><iframe id="yt-preview"
                  style="display:none;width:100%;height:180px;border-radius:8px;border:none"></iframe><?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Musik</button>
          </form>
        </div>

        <!-- ══ PANEL: EVENTS ══ -->
        <div id="panel-events" class="panel <?= $activePanel === 'events' ? 'active' : '' ?>">
          <div class="panel-title">Info Acara</div>
          <?php foreach ([['akad', 'Akad Nikah', $akad], ['resepsi', 'Resepsi', $resepsi]] as [$type, $label, $ev]): ?>
            <div class="card">
              <div class="card-title">
                <?= $type === 'akad' ? '<i data-lucide="mosque" style="width:18px;height:18px;margin-right:6px"></i>' : '<i data-lucide="dsa" style="width:18px;height:18px;margin-right:6px"></i>' ?>
                <?= strtoupper($label) ?>
              </div>
              <form method="POST">
                <input type="hidden" name="_action" value="save_event">
                <input type="hidden" name="_panel" value="events">
                <input type="hidden" name="event_type" value="<?= $type ?>">

                <?php if ($type === 'resepsi'): ?>
                  <div class="form-group-admin"
                    style="margin-bottom: 16px; background: rgba(0,0,0,0.03); padding: 12px; border-radius: 8px;">
                    <label style="display:flex; align-items:center; cursor:pointer;">
                      <input type="checkbox" name="show_resepsi" value="1" <?= getSetting('show_resepsi', '1') === '1' ? 'checked' : '' ?> style="margin-right:10px; width:18px; height:18px;">
                      <span class="form-label-admin" style="margin-bottom:0;">Tampilkan Info Resepsi di Undangan</span>
                    </label>
                  </div>
                <?php endif; ?>

                <div class="form-grid">
                  <div class="form-group-admin span-2"><label class="form-label-admin">Nama Acara</label><input
                      type="text" name="name" class="form-control" value="<?= h($ev['name'] ?? '') ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">Tanggal</label><input type="date"
                      name="date" class="form-control" value="<?= h($ev['date'] ?? '') ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">Jam Mulai</label><input type="time"
                      name="time_start" class="form-control" value="<?= h($ev['time_start'] ?? '') ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">Jam Selesai</label><input type="time"
                      name="time_end" class="form-control" value="<?= h($ev['time_end'] ?? '') ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">Nama Tempat</label><input type="text"
                      name="location_name" class="form-control" value="<?= h($ev['location_name'] ?? '') ?>"></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Alamat Lengkap</label><textarea
                      name="location_address" class="form-control"
                      rows="2"><?= h($ev['location_address'] ?? '') ?></textarea></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Link Google Maps</label><input
                      type="url" name="maps_url" class="form-control" value="<?= h($ev['maps_url'] ?? '') ?>"></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Link Live Streaming (YouTube
                      dll)</label><input type="url" name="live_url" class="form-control"
                      value="<?= h($ev['live_url'] ?? '') ?>" placeholder="https://youtube.com/live/..."></div>
                </div>
                <button type="submit" class="btn btn-primary" style="margin-top:12px">Simpan <?= $label ?></button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>



        <!-- ══ PANEL: LOVE STORY ══ -->
        <div id="panel-story" class="panel <?= $activePanel === 'story' ? 'active' : '' ?>">
          <div class="panel-title">Kisah Cinta</div>
          <div class="card">
            <div class="card-title">TAMBAH MOMEN BARU</div>
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="_action" value="add_story">
              <input type="hidden" name="_panel" value="story">
              <div class="form-grid">
                <div class="form-group-admin"><label class="form-label-admin">Tanggal Kejadian</label><input type="date"
                    name="event_date" class="form-control"></div>
                <div class="form-group-admin"><label class="form-label-admin">Judul Momen</label><input type="text"
                    name="title" class="form-control" placeholder="Pertemuan Pertama..."></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Cerita</label><textarea
                    name="description" class="form-control" rows="3"
                    placeholder="Ceritakan momen indah ini..."></textarea></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Foto (opsional)</label>
                  <input type="file" name="story_photo" id="story-photo-input" class="form-control" accept="image/*">
                  <div class="form-hint" style="margin-top:4px">
                    <span class="hint-res">Resolusi minimum: <strong>800 × 600 px</strong></span>
                  </div>
                </div>
              </div>
              <button type="submit" class="btn btn-success" style="margin-top:12px">Tambah Momen</button>
            </form>
          </div>
          <?php foreach ($stories as $st): ?>
            <div class="card">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px">
                <strong><?= h($st['title']) ?></strong>
                <form method="POST" onsubmit="return confirmDelete()"><input type="hidden" name="_action"
                    value="delete_story"><input type="hidden" name="_panel" value="story"><input type="hidden" name="id"
                    value="<?= $st['id'] ?>"><button type="submit" class="btn btn-danger btn-sm">Hapus</button></form>
              </div>
              <?php if (!empty($st['photo_path'])): ?><img src="<?= h($st['photo_path']) ?>"
                  class="photo-preview-rect"><?php endif; ?>
              <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="_action" value="edit_story"><input type="hidden" name="_panel"
                  value="story"><input type="hidden" name="id" value="<?= $st['id'] ?>">
                <div class="form-grid">
                  <div class="form-group-admin"><label class="form-label-admin">Tanggal</label><input type="date"
                      name="event_date" class="form-control" value="<?= h($st['event_date']) ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">Judul</label><input type="text"
                      name="title" class="form-control" value="<?= h($st['title']) ?>"></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Cerita</label><textarea
                      name="description" class="form-control" rows="3"><?= h($st['description']) ?></textarea></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Ganti Foto</label><input
                      type="file" name="story_photo" class="form-control" accept="image/*"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:10px">Simpan</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- ══ PANEL: GALLERY ══ -->
        <div id="panel-gallery" class="panel <?= $activePanel === 'gallery' ? 'active' : '' ?>">
          <div class="panel-title">Galeri Foto</div>
          <div class="card">
            <div class="card-title">UPLOAD FOTO BARU</div>
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="_action" value="add_gallery"><input type="hidden" name="_panel"
                value="gallery">
              <div class="form-group-admin"><label class="form-label-admin">Pilih Foto (bisa lebih dari satu)</label>
                <input type="file" name="gallery_photos[]" class="form-control" accept="image/*" multiple>
                <div class="form-hint" style="margin-top:4px">
                  <span class="hint-res">Resolusi minimum: <strong>1080 × 1080 px</strong> (square) atau <strong>1080 ×
                      1350 px</strong> (portrait 4:5)</span>
                </div>
              </div>
              <button type="submit" class="btn btn-success" style="margin-top:12px">Upload Foto</button>
            </form>
          </div>
          <?php if (!empty($gallery)): ?>
            <div class="card">
              <div class="card-title">FOTO GALERI (<?= count($gallery) ?> foto)</div>
              <div class="gallery-admin-grid">
                <?php foreach ($gallery as $g):
                  $fullPath = __DIR__ . '/' . $g['photo_path'];
                  $imgSize = @getimagesize($fullPath);
                  $res = $imgSize ? $imgSize[0] . '×' . $imgSize[1] . ' px' : '';
                  ?>
                  <div class="gallery-admin-item">
                    <img src="<?= h($g['photo_path']) ?>" alt="">
                    <?php if ($res): ?>
                      <div class="gallery-admin-res"><?= $res ?></div><?php endif; ?>
                    <form method="POST" style="display:contents"><input type="hidden" name="_action"
                        value="delete_gallery"><input type="hidden" name="_panel" value="gallery"><input type="hidden"
                        name="id" value="<?= $g['id'] ?>">
                      <button type="submit" class="gallery-admin-delete"
                        onclick="return confirmDelete('Hapus foto ini?')">&times;</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php else: ?>
            <div class="card">
              <p style="color:var(--text-muted)">Belum ada foto galeri. Upload foto di atas.</p>
            </div><?php endif; ?>
        </div>

        <!-- ══ PANEL: GUESTS ══ -->
        <div id="panel-guests" class="panel <?= $activePanel === 'guests' ? 'active' : '' ?>">
          <div class="panel-title">Daftar Tamu</div>
          <div style="display:flex; flex-wrap:wrap; gap:20px; align-items:flex-start;">
            <!-- BAGIAN KIRI -->
            <div style="flex:1; min-width:300px; max-width:400px; display:flex; flex-direction:column; gap:20px;">
              <div class="card" style="margin-bottom:0;">
                <div class="card-title">TAMBAH TAMU</div>
                <form method="POST">
                  <input type="hidden" name="_action" value="add_guest"><input type="hidden" name="_panel"
                    value="guests">
                  <div class="form-grid">
                    <div class="form-group-admin"><label class="form-label-admin">Nama Tamu</label>
                      <input type="text" id="guest-name-input" name="name" class="form-control"
                        placeholder="Budi Santoso" oninput="generateSlug()" required>
                    </div>
                    <div class="form-group-admin"><label class="form-label-admin">Slug URL (otomatis)</label>
                      <input type="text" id="guest-slug-input" name="slug" class="form-control"
                        placeholder="budi-santoso">
                    </div>
                    <div class="form-group-admin span-2"><label class="form-label-admin">No. WhatsApp (opsional)</label>
                      <input type="text" name="phone" class="form-control" placeholder="08123456789">
                    </div>
                  </div>
                  <div style="margin-top:10px;margin-bottom:12px">
                    <div class="form-label-admin" style="margin-bottom:6px">Preview Link Undangan:</div>
                    <div class="guest-link-box"><span id="guest-link-preview" style="font-size:0.78rem">—</span></div>
                  </div>
                  <button type="submit" class="btn btn-primary" style="width:100%">Tambah Tamu</button>
                </form>
              </div>

              <div class="card" style="margin-bottom:0;">
                <div class="card-title"
                  style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                  <span>IMPOR DATA TAMU</span>
                  <a href="assets/format_impor_tamu.csv" download class="btn btn-outline btn-sm"
                    style="display:inline-flex;align-items:center;gap:4px;margin:0">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                      stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                      <polyline points="7 10 12 15 17 10"></polyline>
                      <line x1="12" y1="15" x2="12" y2="3"></line>
                    </svg> Contoh Format
                  </a>
                </div>
                <form method="POST" enctype="multipart/form-data">
                  <input type="hidden" name="_action" value="import_guests">
                  <input type="hidden" name="_panel" value="guests">
                  <div class="form-grid">
                    <div class="form-group-admin span-2">
                      <input type="file" name="file_import" accept=".csv" class="form-control" required
                        style="padding:10px"><br>
                    </div>
                  </div>
                  <button type="submit" class="btn btn-primary" style="width:100%"
                    onclick="return confirm('Mulai impor daftar tamu? Pastikan format file sudah benar.')">Mulai
                    Impor</button>
                </form>
              </div>
            </div><!-- /BAGIAN KIRI -->

            <!-- BAGIAN KANAN -->
            <div style="flex:2; min-width:320px;">
              <?php if (!empty($guests)): ?>
                <div class="card" style="margin-bottom:0;">
                  <div class="card-title"
                    style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
                    <span>DAFTAR TAMU (<span id="guest-count-shown"><?= count($guests) ?></span>)</span>
                    <div style="display:flex; gap:10px; align-items:center; flex:1; justify-content:flex-end;">
                      <div style="position:relative;flex:1;max-width:260px">
                        <input type="text" id="guest-search" placeholder="Cari nama tamu..."
                          oninput="filterGuests(this.value)"
                          style="width:100%;padding:7px 32px 7px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:0.83rem;outline:none;font-family:inherit">
                        <svg
                          style="position:absolute;right:10px;top:50%;transform:translateY(-50%);color:#aaa;pointer-events:none"
                          width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                          stroke-linecap="round" stroke-linejoin="round">
                          <circle cx="11" cy="11" r="8" />
                          <path d="m21 21-4.35-4.35" />
                        </svg>
                      </div>
                      <form method="POST"
                        onsubmit="return confirmDelete('Apakah Anda yakin ingin menghapus SEMUA data tamu beserta konfirmasinya secara permanen?')"
                        style="margin:0;">
                        <input type="hidden" name="_action" value="delete_all_guests">
                        <input type="hidden" name="_panel" value="guests">
                        <button type="submit" class="btn btn-danger btn-sm"
                          style="display:inline-flex;align-items:center;gap:4px;padding:7px 12px;height:100%;">
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 6h18" />
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                          </svg>
                          Hapus Semua
                        </button>
                      </form>
                    </div>
                  </div>
                  <div style="display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap">
                    <button class="guest-filter-btn active" onclick="setGuestFilter('semua',this)">Semua</button>
                    <button class="guest-filter-btn" onclick="setGuestFilter('hadir',this)">Hadir</button>
                    <button class="guest-filter-btn" onclick="setGuestFilter('tidak',this)">Tidak Hadir</button>
                    <button class="guest-filter-btn" onclick="setGuestFilter('belum',this)">Belum Konfirmasi</button>
                  </div>
                  <div class="table-wrap">
                    <table id="guest-table">
                      <thead>
                        <tr>
                          <th>Nama</th>
                          <th>Link Undangan</th>
                          <th>Status RSVP</th>
                          <th>Aksi</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($guests as $g):
                          $rsvpRow = $db->prepare("SELECT * FROM rsvp WHERE guest_slug=? LIMIT 1");
                          $rsvpRow->execute([$g['slug']]);
                          $rv = $rsvpRow->fetch();
                          $rsvpStatus = $rv ? $rv['attendance'] : 'belum';

                          // Generate WhatsApp message
                          $waName = h($g['name']);
                          $bName = h($s['bride_nickname'] ?? 'Anita');
                          $gName = h($s['groom_nickname'] ?? 'Ferry');
                          $gLink = h($baseUrl . $g['slug']);

                          $waMsg = "Kepada Yth.\nBapak/Ibu/Saudara/i\n*$waName*\n_______\n\nTanpa mengurangi rasa hormat, perkenankan kami mengundang Bapak/Ibu/Saudara/i $waName, untuk menghadiri acara pernikahan kami.\n\n*Berikut link undangan kami*, untuk info lengkap dari acara, bisa kunjungi :\n\n$gLink\n\nMerupakan suatu kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan untuk hadir dan memberikan doa restu.\n\nTerima Kasih\n\nHormat kami,\n$bName dan $gName\n________";
                          ?>
                          <tr data-name="<?= strtolower(h($g['name'])) ?>" data-status="<?= $rsvpStatus ?>">
                            <td>
                              <strong><?= h($g['name']) ?></strong><?php if ($g['phone']): ?><br><small><?= h($g['phone']) ?></small><?php endif; ?>
                            </td>
                            <td>
                              <div class="guest-link-box" style="margin-bottom:6px"><a
                                  href="<?= h($baseUrl . $g['slug']) ?>" target="_blank"><?= h($baseUrl . $g['slug']) ?></a>
                              </div>
                              <div style="display:flex;gap:4px;flex-wrap:wrap">
                                <button class="btn btn-outline btn-sm"
                                  onclick="adminCopy('<?= h($baseUrl . $g['slug']) ?>',this)"> Salin Link</button>
                                <button class="btn btn-success btn-sm"
                                  style="display:inline-flex; align-items:center; gap:4px; text-decoration:none;"
                                  onclick='adminCopy(<?= htmlspecialchars(json_encode($waMsg), ENT_QUOTES, "UTF-8") ?>, this)'><svg
                                    stroke="currentColor" fill="none" stroke-width="2" viewBox="0 0 24 24"
                                    stroke-linecap="round" stroke-linejoin="round" height="12" width="12"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2">
                                    </path>
                                    <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
                                  </svg> Salin WA</button>
                              </div>
                            </td>
                            <td><?php if ($rv): ?>
                                <span
                                  class="badge <?= $rv['attendance'] === 'hadir' ? 'badge-success' : 'badge-danger' ?>"><?= $rv['attendance'] === 'hadir' ? 'Hadir' : 'Tidak Hadir' ?></span><br>
                                <small><?= $rv['guest_count'] ?> tamu</small>
                                <br>
                                <form method="POST" style="margin-top:4px"
                                  onsubmit="return confirmDelete('Reset konfirmasi tamu ini?')">
                                  <input type="hidden" name="_action" value="delete_rsvp">
                                  <input type="hidden" name="_panel" value="guests">
                                  <input type="hidden" name="id" value="<?= $rv['id'] ?>">
                                  <button type="submit" class="btn btn-warning btn-sm" style="font-size:0.65rem">Reset
                                    RSVP</button>
                                </form>
                              <?php else: ?><span class="badge badge-warning">Belum</span><?php endif; ?>
                            </td>
                            <td style="white-space:nowrap">
                              <button class="btn btn-primary btn-sm"
                                onclick="openModal('modal-guest-<?= $g['id'] ?>')">Edit</button>
                              <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus tamu ini?')">
                                <input type="hidden" name="_action" value="delete_guest"><input type="hidden" name="_panel"
                                  value="guests"><input type="hidden" name="id" value="<?= $g['id'] ?>"><button
                                  type="submit" class="btn btn-danger btn-sm">Hapus</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <div id="guest-pagination"
                    style="display:flex; justify-content:center; align-items:center; margin-top:20px; gap:10px;"></div>
                </div>
              <?php else: ?>
                <div class="card" style="margin-bottom:0;">
                  <p style="color:var(--text-muted)">Belum ada daftar tamu tersimpan.</p>
                </div>
              <?php endif; ?>
            </div><!-- /BAGIAN KANAN -->
          </div><!-- /Layout flex container -->
          <?php foreach ($guests as $g): ?>
            <div class="modal-overlay" id="modal-guest-<?= $g['id'] ?>">
              <div class="modal-box">
                <div class="modal-title">Edit Tamu</div>
                <form method="POST">
                  <input type="hidden" name="_action" value="edit_guest"><input type="hidden" name="_panel"
                    value="guests"><input type="hidden" name="id" value="<?= $g['id'] ?>">
                  <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Nama</label>
                    <input type="text" name="name" id="edit-guest-name-<?= $g['id'] ?>" class="form-control"
                      value="<?= h($g['name']) ?>" required oninput="generateEditSlug(<?= $g['id'] ?>)">
                  </div>
                  <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Slug
                      URL</label>
                    <input type="text" name="slug" id="edit-guest-slug-<?= $g['id'] ?>" class="form-control"
                      value="<?= h($g['slug']) ?>" required>
                  </div>
                  <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">No.
                      WhatsApp</label>
                    <input type="text" name="phone" class="form-control" value="<?= h($g['phone']) ?>">
                  </div>
                  <div class="modal-actions">
                    <button type="button" class="btn btn-outline"
                      onclick="closeModal('modal-guest-<?= $g['id'] ?>')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                  </div>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- ══ PANEL: RSVP ══ -->
        <div id="panel-rsvp" class="panel <?= $activePanel === 'rsvp' ? 'active' : '' ?>">
          <div class="panel-title">Konfirmasi Kehadiran</div>
          <div class="stats-grid" style="grid-template-columns:repeat(4,1fr)">
            <div class="stat-card"><i data-lucide="clipboard-list" style="font-size:1.8rem;color:var(--text-muted)"></i>
              <div class="stat-num"><?= $totalRsvp ?></div>
              <div class="stat-label">Total Konfirmasi</div>
            </div>
            <div class="stat-card"><i data-lucide="check-circle" style="font-size:1.8rem;color:var(--success)"></i>
              <div class="stat-num"><?= $hadirCount ?></div>
              <div class="stat-label">Hadir</div>
            </div>
            <div class="stat-card"><i data-lucide="x-circle" style="font-size:1.8rem;color:var(--danger)"></i>
              <div class="stat-num"><?= $totalRsvp - $hadirCount ?></div>
              <div class="stat-label">Tidak Hadir</div>
            </div>
            <div class="stat-card"><i data-lucide="users" style="font-size:1.8rem;color:var(--info)"></i>
              <div class="stat-num"><?= $totalTamu ?></div>
              <div class="stat-label">Jumlah Tamu</div>
            </div>
          </div>
          <?php if (!empty($rsvps)): ?>
            <div class="card">
              <div class="card-title">SEMUA KONFIRMASI</div>
              <div class="table-wrap">
                <table id="rsvp-table">
                  <thead>
                    <tr>
                      <th>Nama</th>
                      <th>Tamu URL</th>
                      <th>Kehadiran</th>
                      <th>Jml</th>
                      <th>Pesan</th>
                      <th>Waktu</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($rsvps as $r): ?>
                      <tr>
                        <td><strong><?= h($r['name']) ?></strong></td>
                        <td style="font-size:0.72rem;color:var(--text-muted)"><?= h($r['guest_slug'] ?: '—') ?></td>
                        <td><span
                            class="badge <?= $r['attendance'] === 'hadir' ? 'badge-success' : 'badge-danger' ?>"><?= $r['attendance'] === 'hadir' ? 'Hadir' : 'Tidak Hadir' ?></span>
                        </td>
                        <td><?= $r['guest_count'] ?></td>
                        <td style="max-width:160px;font-size:0.82rem"><?= h($r['message']) ?></td>
                        <td style="font-size:0.72rem;color:var(--text-muted)"><?= $r['submitted_at'] ?></td>
                        <td style="white-space:nowrap">
                          <button class="btn btn-primary btn-sm"
                            onclick="openModal('modal-rsvp-<?= $r['id'] ?>')">Edit</button>
                          <form method="POST" style="display:inline"
                            onsubmit="return confirmDelete('Hapus data konfirmasi ini?')">
                            <input type="hidden" name="_action" value="delete_rsvp">
                            <input type="hidden" name="_panel" value="rsvp">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                          </form>
                        </td>
                      </tr>
                      <!-- Modal Edit -->
                      <div class="modal-overlay" id="modal-rsvp-<?= $r['id'] ?>">
                        <div class="modal-box">
                          <div class="modal-title">Edit Konfirmasi — <?= h($r['name']) ?></div>
                          <form method="POST">
                            <input type="hidden" name="_action" value="edit_rsvp">
                            <input type="hidden" name="_panel" value="rsvp">
                            <input type="hidden" name="id" value="<?= $r['id'] ?>">
                            <div class="form-group-admin" style="margin-bottom:12px">
                              <label class="form-label-admin">Kehadiran</label>
                              <select name="attendance" class="form-control">
                                <option value="hadir" <?= $r['attendance'] === 'hadir' ? 'selected' : '' ?>>Hadir</option>
                                <option value="tidak" <?= $r['attendance'] === 'tidak' ? 'selected' : '' ?>>Tidak Hadir
                                </option>
                              </select>
                            </div>
                            <div class="form-group-admin" style="margin-bottom:12px">
                              <label class="form-label-admin">Jumlah Tamu</label>
                              <input type="number" name="guest_count" class="form-control" value="<?= $r['guest_count'] ?>"
                                min="1" max="20">
                            </div>
                            <div class="form-group-admin" style="margin-bottom:12px">
                              <label class="form-label-admin">Pesan</label>
                              <textarea name="message" class="form-control" rows="3"><?= h($r['message']) ?></textarea>
                            </div>
                            <div class="modal-actions">
                              <button type="button" class="btn btn-outline"
                                onclick="closeModal('modal-rsvp-<?= $r['id'] ?>')">Batal</button>
                              <button type="submit" class="btn btn-primary">Simpan</button>
                            </div>
                          </form>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php else: ?>
            <div class="card">
              <p style="color:var(--text-muted)">Belum ada konfirmasi kehadiran.</p>
            </div><?php endif; ?>
        </div>

        <!-- ══ PANEL: WISHES ══ -->
        <div id="panel-wishes" class="panel <?= $activePanel === 'wishes' ? 'active' : '' ?>">
          <div class="panel-title">Ucapan &amp; Doa</div>
          <div class="stats-grid">
            <div class="stat-card"><i data-lucide="message-circle" style="font-size:1.8rem;color:var(--text-muted)"></i>
              <div class="stat-num"><?= $wishCount ?></div>
              <div class="stat-label">Total Ucapan</div>
            </div>
            <div class="stat-card"><i data-lucide="check-circle" style="font-size:1.8rem;color:var(--success)"></i>
              <div class="stat-num"><?= $wishCount - $pendingWish ?></div>
              <div class="stat-label">Disetujui</div>
            </div>
            <div class="stat-card"><i data-lucide="hourglass" style="font-size:1.8rem;color:var(--warning)"></i>
              <div class="stat-num"><?= $pendingWish ?></div>
              <div class="stat-label">Pending</div>
            </div>
          </div>
          <?php if (!empty($wishes)): ?>
            <div class="card">
              <div class="card-title">SEMUA UCAPAN</div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nama</th>
                      <th>Ucapan</th>
                      <th>Status</th>
                      <th>Waktu</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($wishes as $w): ?>
                      <tr>
                        <td><strong><?= h($w['name']) ?></strong></td>
                        <td style="max-width:220px;font-size:0.84rem"><?= h($w['message']) ?></td>
                        <td><?php if ($w['is_approved']): ?><span
                              class="badge badge-success">Disetujui</span><?php else: ?><span
                              class="badge badge-warning">Pending</span><?php endif; ?></td>
                        <td style="font-size:0.72rem;color:var(--text-muted)"><?= $w['created_at'] ?></td>
                        <td style="white-space:nowrap">
                          <?php if (!$w['is_approved']): ?>
                            <form method="POST" style="display:inline"><input type="hidden" name="_action"
                                value="approve_wish"><input type="hidden" name="_panel" value="wishes"><input type="hidden"
                                name="id" value="<?= $w['id'] ?>"><input type="hidden" name="val" value="1"><button
                                type="submit" class="btn btn-success btn-sm">Setujui</button></form>
                          <?php else: ?>
                            <form method="POST" style="display:inline"><input type="hidden" name="_action"
                                value="approve_wish"><input type="hidden" name="_panel" value="wishes"><input type="hidden"
                                name="id" value="<?= $w['id'] ?>"><input type="hidden" name="val" value="0"><button
                                type="submit" class="btn btn-warning btn-sm">Sembunyikan</button></form>
                          <?php endif; ?>
                          <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus ucapan ini?')">
                            <input type="hidden" name="_action" value="delete_wish"><input type="hidden" name="_panel"
                              value="wishes"><input type="hidden" name="id" value="<?= $w['id'] ?>"><button type="submit"
                              class="btn btn-danger btn-sm">Hapus</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          <?php else: ?>
            <div class="card">
              <p style="color:var(--text-muted)">Belum ada ucapan masuk.</p>
            </div><?php endif; ?>
        </div>

        <!-- ══ PANEL: BANK ══ -->
        <div id="panel-bank" class="panel <?= $activePanel === 'bank' ? 'active' : '' ?>">
          <div class="panel-title">Rekening Bank</div>
          <div class="card">
            <div class="card-title">TAMBAH REKENING</div>
            <form method="POST">
              <input type="hidden" name="_action" value="add_bank"><input type="hidden" name="_panel" value="bank">
              <div class="form-grid">
                <div class="form-group-admin"><label class="form-label-admin">Nama Bank</label><input type="text"
                    name="bank_name" class="form-control" placeholder="Bank BCA"></div>
                <div class="form-group-admin"><label class="form-label-admin">Nomor Rekening</label><input type="text"
                    name="account_number" class="form-control" placeholder="1234567890"></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Atas Nama</label><input type="text"
                    name="account_name" class="form-control" placeholder="Nama Pemilik Rekening"></div>
              </div>
              <button type="submit" class="btn btn-success" style="margin-top:12px">Tambah Rekening</button>
            </form>
          </div>
          <?php foreach ($banks as $bk): ?>
            <div class="card">
              <div style="display:flex;align-items:center;justify-content:space-between">
                <strong><?= h($bk['bank_name']) ?></strong>
                <form method="POST" onsubmit="return confirmDelete('Hapus rekening ini?')"><input type="hidden"
                    name="_action" value="delete_bank"><input type="hidden" name="_panel" value="bank"><input
                    type="hidden" name="id" value="<?= $bk['id'] ?>"><button type="submit"
                    class="btn btn-danger btn-sm">Hapus</button></form>
              </div>
              <form method="POST">
                <input type="hidden" name="_action" value="edit_bank"><input type="hidden" name="_panel"
                  value="bank"><input type="hidden" name="id" value="<?= $bk['id'] ?>">
                <div class="form-grid">
                  <div class="form-group-admin"><label class="form-label-admin">Nama Bank</label><input type="text"
                      name="bank_name" class="form-control" value="<?= h($bk['bank_name']) ?>"></div>
                  <div class="form-group-admin"><label class="form-label-admin">No. Rekening</label><input type="text"
                      name="account_number" class="form-control" value="<?= h($bk['account_number']) ?>"></div>
                  <div class="form-group-admin span-2"><label class="form-label-admin">Atas Nama</label><input type="text"
                      name="account_name" class="form-control" value="<?= h($bk['account_name']) ?>"></div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm" style="margin-top:10px">Simpan</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- ══ PANEL: GIFTS ══ -->
        <div id="panel-gifts" class="panel <?= $activePanel === 'gifts' ? 'active' : '' ?>">
          <div class="panel-title">Daftar Kado</div>
          <div class="card">
            <div class="card-title">ALAMAT PENGIRIMAN KADO</div>
            <form method="POST">
              <input type="hidden" name="_action" value="save_settings">
              <input type="hidden" name="_panel" value="gifts">
              <div class="form-group-admin">
                <label class="form-label-admin">Nama Penerima</label>
                <input type="text" name="gift_recipient_name" class="form-control"
                  value="<?= h($s['gift_recipient_name'] ?? '') ?>" placeholder="Nama lengkap penerima kado">
              </div>
              <div class="form-group-admin" style="margin-top:10px">
                <label class="form-label-admin">Alamat Lengkap</label>
                <textarea name="gift_address" class="form-control" rows="3"
                  placeholder="Jl. Contoh No. 123, Kota, Provinsi, Kode Pos"><?= h($s['gift_address'] ?? '') ?></textarea>
              </div>
              <div class="form-group-admin" style="margin-top:10px">
                <label class="form-label-admin">No. WhatsApp (untuk konfirmasi)</label>
                <input type="text" name="gift_whatsapp" class="form-control" value="<?= h($s['gift_whatsapp'] ?? '') ?>"
                  placeholder="628123456789">
              </div>
              <button type="submit" class="btn btn-primary" style="margin-top:12px">Simpan Alamat</button>
            </form>
          </div>
          <div class="card">
            <div class="card-title">TAMBAH KADO</div>
            <form method="POST">
              <input type="hidden" name="_action" value="add_gift"><input type="hidden" name="_panel" value="gifts">
              <div class="form-grid">
                <div class="form-group-admin"><label class="form-label-admin">Nama Item</label><input type="text"
                    name="name" class="form-control" placeholder="Perlengkapan Dapur"></div>
                <div class="form-group-admin"><label class="form-label-admin">Kisaran Harga</label><input type="text"
                    name="price_range" class="form-control" placeholder="Rp 200.000 – 500.000"></div>
                <div class="form-group-admin span-2"><label class="form-label-admin">Link Toko (opsional)</label><input
                    type="url" name="link" class="form-control" placeholder="https://shopee.co.id/..."></div>
              </div>
              <button type="submit" class="btn btn-success" style="margin-top:12px">Tambah Kado</button>
            </form>
          </div>
          <?php if (!empty($gifts)): ?>
            <div class="card">
              <div class="card-title">DAFTAR KADO</div>
              <div class="table-wrap">
                <table>
                  <thead>
                    <tr>
                      <th>Nama Item</th>
                      <th>Kisaran Harga</th>
                      <th>Link</th>
                      <th>Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($gifts as $g): ?>
                      <tr>
                        <td><?= h($g['name']) ?></td>
                        <td><?= h($g['price_range']) ?></td>
                        <td>
                          <?= $g['link'] ? '<a href="' . h($g['link']) . '" target="_blank" class="btn btn-outline btn-sm">🔗 Lihat</a>' : '—' ?>
                        </td>
                        <td style="white-space:nowrap">
                          <button class="btn btn-primary btn-sm"
                            onclick="openModal('modal-gift-<?= $g['id'] ?>')">Edit</button>
                          <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus kado ini?')">
                            <input type="hidden" name="_action" value="delete_gift"><input type="hidden" name="_panel"
                              value="gifts"><input type="hidden" name="id" value="<?= $g['id'] ?>"><button type="submit"
                              class="btn btn-danger btn-sm">Hapus</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
            <?php foreach ($gifts as $g): ?>
              <div class="modal-overlay" id="modal-gift-<?= $g['id'] ?>">
                <div class="modal-box">
                  <div class="modal-title">✏️ Edit Kado</div>
                  <form method="POST">
                    <input type="hidden" name="_action" value="edit_gift"><input type="hidden" name="_panel"
                      value="gifts"><input type="hidden" name="id" value="<?= $g['id'] ?>">
                    <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Nama
                        Item</label><input type="text" name="name" class="form-control" value="<?= h($g['name']) ?>"></div>
                    <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Kisaran
                        Harga</label><input type="text" name="price_range" class="form-control"
                        value="<?= h($g['price_range']) ?>"></div>
                    <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Link
                        Toko</label><input type="url" name="link" class="form-control" value="<?= h($g['link']) ?>"></div>
                    <div class="modal-actions"><button type="button" class="btn btn-outline"
                        onclick="closeModal('modal-gift-<?= $g['id'] ?>')">Batal</button><button type="submit"
                        class="btn btn-primary">💾 Simpan</button></div>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- ══ PANEL: PASSWORD ══ -->
        <div id="panel-password" class="panel <?= $activePanel === 'password' ? 'active' : '' ?>">
          <div class="panel-title">Ganti Password</div>
          <div class="card" style="max-width:400px">
            <div class="card-title">GANTI PASSWORD ADMIN</div>
            <form method="POST">
              <input type="hidden" name="_action" value="save_password"><input type="hidden" name="_panel"
                value="password">
              <div class="form-group-admin" style="margin-bottom:12px"><label class="form-label-admin">Password
                  Baru</label><input type="password" name="new_password" class="form-control"
                  placeholder="Min. 6 karakter" required></div>
              <button type="submit" class="btn btn-primary">Simpan Password</button>
            </form>
          </div>
        </div>

      </div><!-- /admin-body -->
    </div><!-- /admin-main -->
  </div><!-- /admin-layout -->

  <script src="assets/js/admin.js"></script>
  <script>
    // Activate correct panel on load
    document.addEventListener('DOMContentLoaded', () => {
      const panel = "<?= h($activePanel) ?>";
      const link = document.querySelector(`[data-panel="${panel}"]`);
      showPanel(panel, link);
    });

    /* ── MOBILE SIDEBAR ── */
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('sidebar-overlay');
      const isOpen = sidebar.classList.toggle('open');
      overlay.classList.toggle('open', isOpen);
      document.body.style.overflow = isOpen ? 'hidden' : '';
    }

    function closeSidebar() {
      document.getElementById('sidebar').classList.remove('open');
      document.getElementById('sidebar-overlay').classList.remove('open');
      document.body.style.overflow = '';
    }

    /* Tutup sidebar otomatis saat menu diklik di mobile */
    document.querySelectorAll('.sidebar-link').forEach(btn => {
      btn.addEventListener('click', () => {
        if (window.innerWidth <= 768) closeSidebar();
      });
    });

    /* ── PENCARIAN, FILTER & PAGINATION DAFTAR TAMU ── */
    let _guestSearch = '';
    let _guestFilter = 'semua';
    let _guestCurrentPage = 1;
    const _guestItemsPerPage = 10;

    function filterGuests(query) {
      _guestSearch = query.trim().toLowerCase();
      _guestCurrentPage = 1;
      _applyGuestFilter();
    }

    function setGuestFilter(status, btn) {
      _guestFilter = status;
      _guestCurrentPage = 1;
      document.querySelectorAll('.guest-filter-btn').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      _applyGuestFilter();
    }

    function changeGuestPage(delta) {
      _guestCurrentPage += delta;
      _applyGuestFilter();
    }

    function _applyGuestFilter() {
      const rows = document.querySelectorAll('#guest-table tbody tr');
      let filteredRows = [];

      rows.forEach(row => {
        const name = (row.dataset.name || '').toLowerCase();
        const status = (row.dataset.status || 'belum');
        const matchName = !_guestSearch || name.includes(_guestSearch);
        const matchStatus =
          _guestFilter === 'semua' ||
          (_guestFilter === 'hadir' && status === 'hadir') ||
          (_guestFilter === 'tidak' && status === 'tidak hadir') ||
          (_guestFilter === 'belum' && status === 'belum');

        if (matchName && matchStatus) {
          filteredRows.push(row);
        } else {
          row.style.display = 'none';
        }
      });

      const totalFiltered = filteredRows.length;
      const counter = document.getElementById('guest-count-shown');
      if (counter) counter.textContent = totalFiltered;

      const totalPages = Math.ceil(totalFiltered / _guestItemsPerPage) || 1;
      if (_guestCurrentPage > totalPages) _guestCurrentPage = totalPages;
      if (_guestCurrentPage < 1) _guestCurrentPage = 1;

      const startIndex = (_guestCurrentPage - 1) * _guestItemsPerPage;
      const endIndex = startIndex + _guestItemsPerPage;

      filteredRows.forEach((row, index) => {
        if (index >= startIndex && index < endIndex) {
          row.style.display = '';
        } else {
          row.style.display = 'none';
        }
      });

      _renderGuestPagination(totalPages);
    }

    function _renderGuestPagination(totalPages) {
      const container = document.getElementById('guest-pagination');
      if (!container) return;

      if (totalPages <= 1) {
        container.innerHTML = '';
        return;
      }

      let html = '';
      const prevDisabled = _guestCurrentPage === 1 ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '';
      const nextDisabled = _guestCurrentPage === totalPages ? 'disabled style="opacity:0.5;cursor:not-allowed;"' : '';

      html += `<button class="btn btn-outline btn-sm" onclick="changeGuestPage(-1)" ${prevDisabled}>&laquo; Prev</button>`;
      html += `<span style="font-size:0.85rem; font-weight:600; padding:4px 8px;">Hal ${_guestCurrentPage} / ${totalPages}</span>`;
      html += `<button class="btn btn-outline btn-sm" onclick="changeGuestPage(1)" ${nextDisabled}>Next &raquo;</button>`;

      container.innerHTML = html;
    }

    // Inisialisasi awal paginasi saat load
    if (document.getElementById('guest-table')) {
      _applyGuestFilter();
    }
  </script>
</body>

</html>