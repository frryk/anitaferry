<?php
require_once __DIR__ . '/db.php';
$s = getSettings();
$db = getDB();

$guestSlug = trim($_GET['to'] ?? '');
$guestName = $guestSlug ? ucwords(str_replace(['-', '_'], ' ', $guestSlug)) : 'Tamu Undangan';

$akad = $db->query("SELECT * FROM events WHERE type='akad' LIMIT 1")->fetch() ?: [];
$resepsi = $db->query("SELECT * FROM events WHERE type='resepsi' LIMIT 1")->fetch() ?: [];
$stories = $db->query("SELECT * FROM love_stories ORDER BY sort_order ASC")->fetchAll();
$gallery = $db->query("SELECT * FROM gallery ORDER BY sort_order ASC")->fetchAll();
$banks = $db->query("SELECT * FROM banks ORDER BY sort_order ASC")->fetchAll();
$gifts = $db->query("SELECT * FROM gifts ORDER BY sort_order ASC")->fetchAll();

$weddingDate = $s['wedding_date'] ?? '';
$ytId = $s['music_youtube_id'] ?? '';

// Build absolute base URL for OG tags (required for WhatsApp preview)
$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dirPath = rtrim(dirname($_SERVER['PHP_SELF']), '/');
$baseAbsUrl = $scheme . '://' . $host . $dirPath . '/';

// OG Image: utamakan foto hero/cover (lebih besar, min 300x200 yg dibutuhkan WA),
// fallback ke logo. Encode setiap segmen path agar spasi dan karakter khusus aman.
function _ogImgUrl(string $base, string $relativePath): string
{
  $segments = explode('/', ltrim($relativePath, '/'));
  return $base . implode('/', array_map('rawurlencode', $segments));
}
$heroRelPath = $s['hero_photo'] ?? '';
if (!empty($heroRelPath) && file_exists(__DIR__ . '/' . $heroRelPath)) {
  $ogImage = _ogImgUrl($baseAbsUrl, $heroRelPath);
} else {
  $ogImage = _ogImgUrl($baseAbsUrl, 'assets/images/Logo Wed1.png');
}

$ogUrl = $baseAbsUrl . ($guestSlug ? '?to=' . urlencode($guestSlug) : '');
$ogTitle = 'Undangan Pernikahan ' . ($s['bride_name'] ?? 'Anita') . ' & ' . ($s['groom_name'] ?? 'Ferry');
$ogDesc = 'Dengan penuh rasa syukur dan kebahagiaan, kami mengundang ' . $guestName . ' untuk menyaksikan momen sakral pernikahan kami.';
?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $ogTitle ?></title>
  <meta name="description" content="<?= $ogDesc ?>">

  <!-- ── Open Graph / WhatsApp Rich Preview ── -->
  <?php
  // Deteksi dimensi gambar OG secara dinamis
  $ogImgFile = !empty($heroRelPath) && file_exists(__DIR__ . '/' . $heroRelPath)
    ? __DIR__ . '/' . $heroRelPath
    : __DIR__ . '/assets/images/Logo Wed1.png';
  $ogImgSize = @getimagesize($ogImgFile);
  $ogImgW = $ogImgSize ? $ogImgSize[0] : 1080;
  $ogImgH = $ogImgSize ? $ogImgSize[1] : 1080;
  $ogImgMime = $ogImgSize ? $ogImgSize['mime'] : 'image/jpeg';
  ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="Undangan Pernikahan">
  <meta property="og:title" content="<?= htmlspecialchars($ogTitle) ?>">
  <meta property="og:description" content="<?= htmlspecialchars($ogDesc) ?>">
  <meta property="og:url" content="<?= $ogUrl ?>">
  <meta property="og:image" content="<?= $ogImage ?>">
  <meta property="og:image:secure_url" content="<?= $ogImage ?>">
  <meta property="og:image:type" content="<?= $ogImgMime ?>">
  <meta property="og:image:width" content="<?= $ogImgW ?>">
  <meta property="og:image:height" content="<?= $ogImgH ?>">
  <meta property="og:locale" content="id_ID">

  <!-- ── Twitter Card (Telegram, dll) ── -->
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle) ?>">
  <meta name="twitter:description" content="<?= htmlspecialchars($ogDesc) ?>">
  <meta name="twitter:image" content="<?= $ogImage ?>">

  <link rel="icon" type="image/png" href="assets/images/Logo Wed1.png">
  <link rel="apple-touch-icon" href="assets/images/Logo Wed1.png">
  <link rel="stylesheet" href="assets/css/invitation.css">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>

<body>
  <div id="app">

    <!-- ══════════ COVER ══════════ -->
    <section id="cover">
      <?php if (!empty($s['hero_photo'])): ?>
        <div class="cover-bg-photo" style="background-image:url('<?= h($s['hero_photo']) ?>')"></div>
      <?php endif; ?>
      <div class="cover-photo-overlay"></div>
      <div class="cover-inner">

        <img src="assets/images/Logo Wed.png" alt="Logo" class="cover-logo">
        <p class="cover-label">Undangan Pernikahan</p>
        <h1 class="cover-names"><?= h($s['bride_nickname']) ?> &amp; <?= h($s['groom_nickname']) ?></h1>
        <div class="cover-date-row">
          <div class="cover-date-side"><?php
          $ts = $weddingDate ? strtotime($weddingDate) : false;
          $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
          echo $ts ? $days[date('w', $ts)] : '';
          ?></div>
          <div class="separator"></div>
          <div class="cover-date-num"><?= $ts ? date('d', $ts) : '' ?></div>
          <div class="separator"></div>
          <div>
            <div class="cover-date-side"><?php
            $months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            echo $ts ? $months[(int) date('n', $ts)] : '';
            ?></div>
            <div class="cover-date-side"><?= $ts ? date('Y', $ts) : '' ?></div>
          </div>
        </div>
        <div class="cover-to">
          <p>Kepada Yth.</p>
          <strong><?= h($guestName) ?></strong>
        </div>
        <button class="btn-open" onclick="openInvitation()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
            stroke-linecap="round" stroke-linejoin="round">
            <rect width="20" height="16" x="2" y="4" rx="2" />
            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />
          </svg>
          Buka Undangan
        </button>
      </div>

      <!-- Gunungan animasi di bawah cover -->
      <div class="cover-gunungan cover-gunungan-left"></div>
      <div class="cover-gunungan cover-gunungan-right"></div>

    </section>


    <!-- ══════════ MAIN CONTENT ══════════ -->
    <main id="main-content">

      <!-- Music Player -->
      <div id="music-player">
        <button class="music-btn" id="music-toggle" onclick="toggleMusic()" title="Musik">
          <svg id="music-icon-on" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 18V5l12-2v13" />
            <circle cx="6" cy="18" r="3" />
            <circle cx="18" cy="16" r="3" />
          </svg>
        </button>
        <div id="yt-player" style="display:none"></div>
      </div>

      <!-- 1. HERO / QUOTE + COUPLE NAMES + COUNTDOWN -->
      <section id="hero" class="section-card dark">
        <div class="anim-enter">
          <div class="section-divider" style="color:var(--gold)">◇</div>
          <p class="cover-label" style="color:var(--gold);letter-spacing:4px;text-align:center;margin-bottom:28px">—
            Bismillahirrahmanirrahim —</p>
          <p class="hero-quote"><?= h($s['opening_quote'] ?? '') ?></p>
          <p class="hero-quote-source" style="text-align:center;margin-top:8px">
            <?= h($s['opening_quote_source'] ?? '') ?>
          </p>
          <div style="text-align:center">
            <div class="hero-couple-names">
              <?= h($s['bride_nickname']) ?>
              <span class="hero-amp">&</span>
              <?= h($s['groom_nickname']) ?>
            </div>
          </div>
          <?php if ($weddingDate): ?>
            <div class="countdown">
              <div class="countdown-item">
                <div class="countdown-num" id="cd-days">0</div>
                <div class="countdown-label">Hari</div>
              </div>
              <div class="countdown-item">
                <div class="countdown-num" id="cd-hours">00</div>
                <div class="countdown-label">Jam</div>
              </div>
              <div class="countdown-item">
                <div class="countdown-num" id="cd-minutes">00</div>
                <div class="countdown-label">Menit</div>
              </div>
              <div class="countdown-item">
                <div class="countdown-num" id="cd-seconds">00</div>
                <div class="countdown-label">Detik</div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>

      <!-- 2. COUPLE -->
      <section id="couple" class="section-card">
        <div class="section-divider">◇</div>
        <h2 class="section-title">Mempelai</h2>
        <p class="section-subtitle">Dengan Penuh Cinta</p>

        <div class="anim-enter">
          <!-- Bride -->
          <div class="couple-card">
            <div class="couple-photo-wrap">
              <?php if (!empty($s['bride_photo'])): ?>
                <img src="<?= h($s['bride_photo']) ?>" alt="<?= h($s['bride_name']) ?>">
              <?php else: ?>
                <div class="couple-photo-placeholder"
                  style="font-size:2rem;color:var(--brown-light);font-family:'Cinzel',serif;font-weight:700">W</div>
              <?php endif; ?>
            </div>
            <div class="couple-name-script"><?= h($s['bride_name']) ?></div>
            <div class="couple-parents">Putri dari <?= h($s['bride_parents']) ?></div>
            <?php if (!empty($s['bride_instagram'])): ?>
              <a href="https://instagram.com/<?= h($s['bride_instagram']) ?>" target="_blank" class="btn-instagram">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="white">
                  <path
                    d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                </svg>
                @<?= h($s['bride_instagram']) ?>
              </a>
            <?php endif; ?>
          </div>

          <div class="couple-separator">&amp;</div>

          <!-- Groom -->
          <div class="couple-card">
            <div class="couple-photo-wrap">
              <?php if (!empty($s['groom_photo'])): ?>
                <img src="<?= h($s['groom_photo']) ?>" alt="<?= h($s['groom_name']) ?>">
              <?php else: ?>
                <div class="couple-photo-placeholder"
                  style="font-size:2rem;color:var(--brown-light);font-family:'Cinzel',serif;font-weight:700">P</div>
              <?php endif; ?>
            </div>
            <div class="couple-name-script"><?= h($s['groom_name']) ?></div>
            <div class="couple-parents">Putra dari <?= h($s['groom_parents']) ?></div>
            <?php if (!empty($s['groom_instagram'])): ?>
              <a href="https://instagram.com/<?= h($s['groom_instagram']) ?>" target="_blank" class="btn-instagram">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="white">
                  <path
                    d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z" />
                </svg>
                @<?= h($s['groom_instagram']) ?>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <!-- 3. EVENTS (ACARA) -->
      <section id="events" class="section-card dark">
        <div class="section-divider" style="color:var(--gold)">◇</div>
        <h2 class="section-title">Acara</h2>
        <p class="section-subtitle">Kami Mengundang Kehadiran Anda</p>
        <div class="anim-enter">

          <?php foreach ([$akad, $resepsi] as $ev):
            if (empty($ev))
              continue;
            if ($ev['type'] === 'resepsi' && ($s['show_resepsi'] ?? '1') === '0')
              continue;
            ?>
            <div class="event-card">
              <!-- <span class="event-type-badge"><?= h(strtoupper($ev['type'])) ?></span> -->
              <div class="event-name-big"><?= h($ev['name']) ?></div>
              <div class="event-info-center">
                <div class="event-info-date"><?= formatDateIndo($ev['date']) ?></div>
                <div class="event-info-time"><?= h($ev['time_start']) ?> – <?= h($ev['time_end']) ?> WIB</div>
                <div class="event-info-loc">
                  <strong><?= h($ev['location_name']) ?></strong>
                  <?php if (!empty($ev['location_address'])): ?>
                    <br><small><?= h($ev['location_address']) ?></small>
                  <?php endif; ?>
                </div>
              </div>
              <div class="event-actions">
                <?php if (!empty($ev['maps_url'])): ?>
                  <a href="<?= h($ev['maps_url']) ?>" target="_blank" class="btn-maps">Buka Google Maps</a>
                <?php endif; ?>
              </div>
            </div>

          <?php endforeach; ?>

          <?php
          // Live streaming — tampil di bawah card resepsi atau akad jika ada link
          $liveUrl = '';
          foreach ([$resepsi, $akad] as $_ev) {
            if ($_ev['type'] === 'resepsi' && ($s['show_resepsi'] ?? '1') === '0')
              continue;
            if (!empty($_ev['live_url'])) {
              $liveUrl = $_ev['live_url'];
              break;
            }
          }
          ?>
          <?php if (!empty($liveUrl)): ?>
            <div class="live-inline-wrap">
              <div class="live-inline-title">Live Streaming</div>
              <p class="live-inline-desc">
                Acara ini akan disiarkan langsung melalui media internet.
                Silahkan klik tombol dibawah ini untuk membuka saluran live streaming.
              </p>
              <a href="<?= h($liveUrl) ?>" target="_blank" rel="noopener" class="btn-live-inline">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10" />
                  <polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none" />
                </svg>
                Live Streaming
              </a>
            </div>
          <?php endif; ?>

        </div>
      </section>

      <!-- 4. LOVE STORY -->
      <section id="love-story" class="section-card">
        <div class="section-divider">◇</div>
        <h2 class="section-title">Kisah Cinta</h2>
        <p class="section-subtitle">Perjalanan Indah Kami</p>
        <div class="timeline anim-enter">
          <?php foreach ($stories as $story): ?>
            <div class="timeline-item">
              <div class="timeline-dot"></div>
              <div class="timeline-date"><?= formatDateIndo($story['event_date']) ?></div>
              <div class="timeline-title"><?= h($story['title']) ?></div>
              <div class="timeline-desc"><?= h($story['description']) ?></div>
              <?php if (!empty($story['photo_path'])): ?>
                <img src="<?= h($story['photo_path']) ?>" alt="<?= h($story['title']) ?>" class="timeline-photo">
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- 5. GALLERY -->
      <section id="gallery" class="section-card dark">
        <div class="section-divider" style="color:var(--gold)">◇</div>
        <h2 class="section-title">Galeri</h2>
        <p class="section-subtitle">Momen Berharga Kami</p>
        <div class="anim-enter">
          <?php if (empty($gallery)): ?>
            <div class="gallery-empty" style="text-align:center;padding:40px;color:var(--cream-dark);font-style:italic">
              Galeri foto akan segera hadir</div>
          <?php else: ?>
            <div class="gallery-slider-wrap">
              <div class="gallery-slider" id="gallery-slider">
                <?php foreach ($gallery as $i => $photo): ?>
                  <div class="gallery-slide" data-index="<?= $i ?>">
                    <img src="<?= h($photo['photo_path']) ?>" alt="<?= h($photo['caption']) ?>" loading="lazy">
                    <?php if (!empty($photo['caption'])): ?>
                      <div class="gallery-caption"><?= h($photo['caption']) ?></div>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>

              <!-- Prev / Next -->
              <button class="gallery-btn gallery-prev" onclick="galleryMove(-1)" aria-label="Sebelumnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="15 18 9 12 15 6" />
                </svg>
              </button>
              <button class="gallery-btn gallery-next" onclick="galleryMove(1)" aria-label="Selanjutnya">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="9 18 15 12 9 6" />
                </svg>
              </button>

              <!-- Counter -->
              <div class="gallery-counter"><span id="gallery-current">1</span> / <?= count($gallery) ?></div>

              <!-- Dots -->
              <div class="gallery-dots" id="gallery-dots">
                <?php foreach ($gallery as $i => $photo): ?>
                  <button class="gallery-dot <?= $i === 0 ? 'active' : '' ?>" onclick="galleryGoTo(<?= $i ?>)"
                    aria-label="Foto <?= $i + 1 ?>"></button>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </section>


      <!-- 6. RSVP -->
      <section id="rsvp" class="section-card">
        <div class="section-divider">◇</div>
        <h2 class="section-title">Konfirmasi Kehadiran</h2>
        <p class="section-subtitle">Mohon Berkenan Mengisi Konfirmasi</p>
        <div id="rsvp-form-wrap" class="anim-enter">
          <form class="rsvp-form" onsubmit="submitRsvp(event)">
            <div class="form-group">
              <label class="form-label">Nama Lengkap</label>
              <input type="text" name="rsvp_name" id="rsvp-name" class="form-input" placeholder="Masukkan nama Anda"
                required>
            </div>
            <div class="form-group">
              <label class="form-label">Konfirmasi Kehadiran</label>
              <div class="attendance-group">
                <div>
                  <input type="radio" name="attendance" value="hadir" id="att-hadir" class="attendance-option">
                  <label for="att-hadir" class="attendance-label">Hadir</label>
                </div>
                <div>
                  <input type="radio" name="attendance" value="tidak" id="att-tidak" class="attendance-option">
                  <label for="att-tidak" class="attendance-label">Tidak Hadir</label>
                </div>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Jumlah Tamu</label>
              <input type="number" name="guest_count" class="form-input" value="1" min="1" max="20">
            </div>
            <div class="form-group">
              <label class="form-label">Ucapan / Pesan (Opsional)</label>
              <textarea name="rsvp_message" class="form-input" rows="3"
                placeholder="Pesan untuk kedua mempelai..."></textarea>
            </div>
            <button type="submit" class="btn-submit">Kirim Konfirmasi</button>
          </form>
        </div>
      </section>

      <!-- 7. GIFT / KADO -->
      <section id="gift" class="section-card dark">
        <div class="section-divider" style="color:var(--gold)">◇</div>
        <h2 class="section-title">Hadiah & Kado</h2>
        <p class="section-subtitle">Doa Restu Anda Adalah Hadiah Terbaik</p>
        <div class="anim-enter">

          <?php if (!empty($banks)): ?>
            <p style="text-align:center;color:var(--cream-dark);font-size:0.88rem;margin-bottom:16px;font-style:italic">
              Bagi yang ingin memberikan hadiah, dapat melalui:</p>
            <?php foreach ($banks as $bank): ?>
              <div class="bank-card">
                <div class="bank-name"><?= h($bank['bank_name']) ?></div>
                <div class="bank-account-num"><?= h($bank['account_number']) ?></div>
                <div class="bank-owner">a.n. <strong><?= h($bank['account_name']) ?></strong></div>
                <button class="btn-copy" onclick="copyText('<?= h($bank['account_number']) ?>', this)">Salin Nomor
                  Rekening</button>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if (!empty($gifts)): ?>
            <div style="text-align:center;margin-top:28px">
              <p style="color:var(--cream-dark);font-size:0.88rem;margin-bottom:16px;font-style:italic">
                Atau bisa juga melalui wishlist kado kami:</p>
              <a href="kado.php<?= $guestName !== 'Tamu Undangan' ? '?to=' . urlencode($_GET['to'] ?? '') : '' ?>"
                target="_blank" class="btn-kado-page">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 12V22H4V12" />
                  <path d="M22 7H2v5h20V7z" />
                  <path d="M12 22V7" />
                  <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z" />
                  <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" />
                </svg>
                Lihat Wishlist Kado
              </a>
            </div>
          <?php endif; ?>

        </div>
      </section>


      <!-- 8. WISHES / UCAPAN -->
      <section id="wishes" class="section-card">
        <div class="section-divider">◇</div>
        <h2 class="section-title">Ucapan &amp; Doa</h2>
        <p class="section-subtitle">Sampaikan Doa Terbaik Anda</p>
        <div class="anim-enter">
          <form class="wish-form" onsubmit="submitWish(event)">
            <div id="wish-alert" class="alert" style="display:none"></div>
            <input type="text" name="wish_name" class="form-input" placeholder="Nama Anda" required
              value="<?= h($guestName !== 'Tamu Undangan' ? $guestName : '') ?>">
            <textarea name="wish_message" placeholder="Tulis ucapan dan doa terbaik untuk kedua mempelai..."
              required></textarea>
            <button type="submit" class="btn-submit">Kirim Ucapan</button>
          </form>
          <div id="wishes-list" class="wish-list">
            <div class="wishes-empty">Memuat ucapan...</div>
          </div>
        </div>
      </section>

      <!-- FOOTER -->
      <footer id="footer">
        <div class="ornament">◇ ◈ ◇</div>
        <div class="footer-names"><?= h($s['bride_nickname']) ?> &amp; <?= h($s['groom_nickname']) ?></div>
        <p class="footer-msg">
          Merupakan suatu kehormatan dan kebahagiaan bagi kami<br>
          apabila Bapak/Ibu/Saudara/i berkenan hadir<br>
          untuk memberikan doa restu kepada kami.
        </p>
        <p class="footer-credit">Made with ❤️ <br>by Anita &amp; Ferry</p>
      </footer>

    </main><!-- /main-content -->

    <!-- FLOATING BOTTOM NAV -->
    <nav id="bottom-nav">
      <button class="nav-item" onclick="scrollToSection('hero')" title="Beranda">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
          <polyline points="9 22 9 12 15 12 15 22" />
        </svg>
        Beranda
      </button>
      <button class="nav-item" onclick="scrollToSection('couple')" title="Kami">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <path
            d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
        </svg>
        Kami
      </button>
      <button class="nav-item" onclick="scrollToSection('gallery')" title="Galeri">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <rect width="18" height="18" x="3" y="3" rx="2" ry="2" />
          <circle cx="9" cy="9" r="2" />
          <path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />
        </svg>
        Galeri
      </button>
      <button class="nav-item" onclick="scrollToSection('gift')" title="Kado">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <polyline points="20 12 20 22 4 22 4 12" />
          <rect width="20" height="5" x="2" y="7" />
          <line x1="12" x2="12" y1="22" y2="7" />
          <path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z" />
          <path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" />
        </svg>
        Kado
      </button>
      <button class="nav-item" onclick="scrollToSection('wishes')" title="Ucapan">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
        </svg>
        Ucapan
      </button>
    </nav>

    <!-- LIGHTBOX -->
    <div id="lightbox">
      <button id="lightbox-close" onclick="document.getElementById('lightbox').classList.remove('open')">✕</button>
      <img id="lightbox-img" src="" alt="Foto galeri">
    </div>

    <script>
      window.weddingDate = "<?= h($weddingDate) ?>";
      window.guestSlug = "<?= h($guestSlug) ?>";
      window.guestName = "<?= h($guestName) ?>";
      window.musicYtId = "<?= h($ytId) ?>";
    </script>
    <script src="assets/js/invitation.js"></script>
    <script>
      // Fix wish-alert display
      document.querySelector('.wish-form')?.addEventListener('submit', function () {
        const a = document.getElementById('wish-alert');
        if (a) a.style.display = 'block';
      });
    </script>
  </div><!-- /app -->
</body>

</html>