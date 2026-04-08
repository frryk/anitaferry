<?php
require_once __DIR__ . '/db.php';
$s = getSettings();
$db = getDB();
$gifts = $db->query("SELECT * FROM gifts ORDER BY sort_order ASC")->fetchAll();
$banks = $db->query("SELECT * FROM banks ORDER BY sort_order ASC")->fetchAll();

$bride = h($s['bride_nickname'] ?? 'Anita');
$groom = h($s['groom_nickname'] ?? 'Ferry');
$recipient = h($s['gift_recipient_name'] ?? '');
$address = h($s['gift_address'] ?? '');
$whatsapp = preg_replace('/\D/', '', $s['gift_whatsapp'] ?? '');
?><!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Wishlist Kado — <?= $bride ?> & <?= $groom ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link
    href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600&family=Great+Vibes&family=Inter:wght@300;400;500;600&display=swap"
    rel="stylesheet">
  <link rel="icon" type="image/png" href="assets/images/Logo Wed1.png">
  <link rel="apple-touch-icon" href="assets/images/Logo Wed1.png">
  <style>
    :root {
      --brown-dark: #2C0A04;
      --brown-mid: #5C1B0A;
      --brown-light: #8B4513;
      --gold: #C4A24D;
      --gold-light: #E8C97A;
      --cream: #F5EFE6;
      --cream-dark: #C9B49A;
      --white: #FDFAF6;
      --shadow: rgba(92, 27, 10, 0.08);
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', sans-serif;
      background: var(--cream);
      color: var(--brown-dark);
      min-height: 100vh;
    }

    /* ── HEADER ── */
    .kado-header {
      background: var(--brown-mid);
      padding: 32px 20px 24px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .kado-header::before {
      content: '';
      position: absolute;
      inset: 0;
      background-image: url('assets/images/gunungan copy.png');
      background-size: 200px;
      background-repeat: no-repeat;
      background-position: center;
      opacity: 0.08;
    }

    .kado-header-label {
      font-family: 'Cinzel', serif;
      font-size: 0.65rem;
      letter-spacing: 3px;
      color: var(--gold-light);
      opacity: 0.8;
      margin-bottom: 8px;
    }

    .kado-header-title {
      font-family: 'Great Vibes', cursive;
      font-size: 2.4rem;
      color: var(--gold-light);
      margin-bottom: 6px;
    }

    .kado-header-sub {
      font-size: 0.78rem;
      color: rgba(255, 255, 255, 0.6);
    }

    /* ── DIVIDER ── */
    .ornament {
      text-align: center;
      color: var(--gold);
      font-size: 1rem;
      margin: 6px 0;
      letter-spacing: 8px;
    }

    /* ── CONTAINER ── */
    .kado-wrap {
      max-width: 520px;
      margin: 0 auto;
      padding: 28px 20px 60px;
    }

    /* ── SECTION TITLE ── */
    .sec-title {
      font-family: 'Cinzel', serif;
      font-size: 0.7rem;
      letter-spacing: 2px;
      text-transform: uppercase;
      color: var(--gold);
      text-align: center;
      margin-bottom: 16px;
    }

    /* ── GIFT LIST ── */
    .gift-card {
      background: var(--white);
      border-radius: 14px;
      border: 1px solid rgba(196, 162, 77, 0.2);
      box-shadow: 0 2px 16px var(--shadow);
      overflow: hidden;
      margin-bottom: 12px;
      display: flex;
      align-items: center;
      gap: 16px;
      padding: 16px;
      transition: transform 0.2s, box-shadow 0.2s;
      position: relative;
    }

    .gift-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 24px var(--shadow);
    }

    .gift-icon {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: var(--cream);
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      color: var(--gold);
      font-size: 1.2rem;
    }

    .gift-info {
      flex: 1;
      min-width: 0;
    }

    .gift-name {
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--brown-dark);
      margin-bottom: 3px;
    }

    .gift-price {
      font-size: 0.75rem;
      color: var(--brown-light);
    }

    .gift-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      font-size: 0.72rem;
      font-family: 'Cinzel', serif;
      letter-spacing: 0.5px;
      padding: 6px 14px;
      border-radius: 50px;
      border: 1.5px solid var(--gold);
      color: var(--brown-mid);
      text-decoration: none;
      white-space: nowrap;
      transition: all 0.25s;
      flex-shrink: 0;
    }

    .gift-btn:hover {
      background: var(--brown-mid);
      color: var(--gold-light);
      border-color: var(--brown-mid);
    }

    /* ── ADDRESS CARD ── */
    .address-card {
      background: var(--white);
      border-radius: 14px;
      border: 1px solid rgba(196, 162, 77, 0.2);
      box-shadow: 0 2px 16px var(--shadow);
      padding: 20px 18px;
      margin-bottom: 28px;
      text-align: center;
    }

    .address-label {
      font-family: 'Cinzel', serif;
      font-size: 0.65rem;
      letter-spacing: 2px;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 10px;
    }

    .address-name {
      font-weight: 700;
      font-size: 1rem;
      color: var(--brown-dark);
      margin-bottom: 6px;
    }

    .address-text {
      font-size: 0.84rem;
      color: var(--brown-light);
      line-height: 1.7;
    }

    .address-wa {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 14px;
      background: none;
      color: var(--brown-mid);
      border: 1.5px solid var(--gold);
      border-radius: 50px;
      padding: 9px 22px;
      font-family: 'Cinzel', serif;
      font-size: 0.72rem;
      letter-spacing: 1px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      transition: all 0.25s;
    }

    .address-wa:hover {
      background: var(--brown-mid);
      color: var(--gold-light);
      border-color: var(--brown-mid);
    }

    /* ── BANK SECTION ── */
    .bank-card {
      background: var(--white);
      border-radius: 12px;
      border: 1px solid rgba(196, 162, 77, 0.2);
      box-shadow: 0 2px 12px var(--shadow);
      padding: 18px 16px;
      margin-bottom: 12px;
      text-align: center;
    }

    .bank-name {
      font-family: 'Cinzel', serif;
      font-size: 0.75rem;
      letter-spacing: 1.5px;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 6px;
    }

    .bank-account-num {
      font-size: 1.3rem;
      font-weight: 700;
      letter-spacing: 2px;
      color: var(--brown-dark);
      margin-bottom: 4px;
    }

    .bank-owner {
      font-size: 0.8rem;
      color: var(--brown-light);
      margin-bottom: 12px;
    }

    .btn-copy {
      background: none;
      border: 1.5px solid var(--gold);
      color: var(--brown-mid);
      font-family: 'Cinzel', serif;
      font-size: 0.68rem;
      letter-spacing: 1px;
      padding: 7px 20px;
      border-radius: 50px;
      cursor: pointer;
      transition: all 0.25s;
    }

    .btn-copy:hover,
    .btn-copy.copied {
      background: var(--brown-mid);
      color: var(--gold-light);
      border-color: var(--brown-mid);
    }

    /* ── BACK BUTTON ── */
    .btn-back {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-top: 32px;
      font-family: 'Cinzel', serif;
      font-size: 0.7rem;
      letter-spacing: 1px;
      color: var(--brown-mid);
      text-decoration: none;
      border: 1.5px solid var(--cream-dark);
      padding: 10px 22px;
      border-radius: 50px;
      transition: all 0.25s;
    }

    .btn-back:hover {
      background: var(--brown-mid);
      color: var(--gold-light);
      border-color: var(--brown-mid);
    }

    /* ── GUNUNGAN BG ── */
    .kado-bg-section {
      position: relative;
      overflow: hidden;
    }

    .kado-bg-section::before {
      content: '';
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 340px;
      height: 340px;
      background-image: url('assets/images/gunungan copy.png');
      background-size: contain;
      background-repeat: no-repeat;
      background-position: center;
      opacity: 0.12;
      pointer-events: none;
    }

    .kado-bg-section>* {
      position: relative;
    }

    .separator {
      width: 60px;
      height: 1px;
      background: var(--gold);
      opacity: 0.4;
      margin: 20px auto;
    }

    .empty-state {
      text-align: center;
      color: var(--cream-dark);
      font-style: italic;
      font-size: 0.88rem;
      padding: 32px;
    }
  </style>
</head>

<body>

  <div class="kado-header">
    <div class="kado-header-label">Wishlist</div>
    <div class="kado-header-title"><?= $bride ?> & <?= $groom ?></div>
    <div class="ornament">◇ ◈ ◇</div>
    <div class="kado-header-sub">Doa dan kehadiran Anda adalah hadiah terbaik bagi kami</div>
  </div>

  <div class="kado-wrap">

    <?php if (!empty($gifts)): ?>
      <div class="kado-bg-section" style="margin-bottom:8px">
        <p class="sec-title" style="margin-top:24px">Daftar Wishlist</p>
        <?php foreach ($gifts as $g): ?>
          <div class="gift-card">
            <div class="gift-icon">◇</div>
            <div class="gift-info">
              <div class="gift-name"><?= h($g['name']) ?></div>
              <?php if (!empty($g['price_range'])): ?>
                <div class="gift-price"><?= h($g['price_range']) ?></div>
              <?php endif; ?>
            </div>
            <?php if (!empty($g['link'])): ?>
              <a href="<?= h($g['link']) ?>" target="_blank" class="gift-btn">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                  stroke-linecap="round" stroke-linejoin="round">
                  <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
                  <polyline points="15 3 21 3 21 9" />
                  <line x1="10" y1="14" x2="21" y2="3" />
                </svg>
                Lihat
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">Belum ada item wishlist.</div>
    <?php endif; ?>

    <?php if (!empty($address) || !empty($recipient)): ?>
      <div class="separator"></div>
      <p class="sec-title">Pengiriman Kado Fisik</p>
      <div class="address-card">
        <div class="address-label">Alamat Pengiriman</div>
        <?php if ($recipient): ?>
          <div class="address-name"><?= $recipient ?></div><?php endif; ?>
        <?php if ($address): ?>
          <div class="address-text"><?= nl2br($address) ?></div><?php endif; ?>
        <?php if ($whatsapp): ?>
          <a href="https://wa.me/<?= $whatsapp ?>?text=Halo%2C+saya+ingin+mengirimkan+kado+untuk+<?= urlencode($bride . ' & ' . $groom) ?>"
            target="_blank" class="address-wa">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
              <path
                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z" />
              <path
                d="M12 0C5.373 0 0 5.373 0 12c0 2.127.563 4.124 1.544 5.855L.057 23.27a.75.75 0 0 0 .918.925l5.652-1.483A11.946 11.946 0 0 0 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 21.75A9.742 9.742 0 0 1 6.38 19.91l-.373-.22-3.867 1.015 1.033-3.77-.238-.389A9.7 9.7 0 0 1 2.25 12C2.25 6.615 6.615 2.25 12 2.25S21.75 6.615 21.75 12 17.385 21.75 12 21.75z" />
            </svg>
            Konfirmasi via WhatsApp
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($banks)): ?>
      <div class="separator"></div>
      <p class="sec-title">Transfer Bank</p>
      <?php foreach ($banks as $bank): ?>
        <div class="bank-card">
          <div class="bank-name"><?= h($bank['bank_name']) ?></div>
          <div class="bank-account-num"><?= h($bank['account_number']) ?></div>
          <div class="bank-owner">a.n. <strong><?= h($bank['account_name']) ?></strong></div>
          <button class="btn-copy"
            onclick="this.textContent='Tersalin!';this.classList.add('copied');navigator.clipboard.writeText('<?= h($bank['account_number']) ?>');setTimeout(()=>{this.textContent='Salin Nomor';this.classList.remove('copied')},2000)">Salin
            Nomor</button>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <div style="text-align:center">
      <a href="javascript:window.close()" class="btn-back">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
          stroke-linecap="round" stroke-linejoin="round">
          <path d="m15 18-6-6 6-6" />
        </svg>
        Kembali ke Undangan
      </a>
    </div>

  </div>

</body>

</html>