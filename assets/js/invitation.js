// ─── INVITATION JAVASCRIPT ───

const API = 'api.php';
let weddingDate, guestSlug, guestName, musicYtId;
let isPlaying = false, ytPlayer = null, ytReady = false;

// ─── INIT ───
document.addEventListener('DOMContentLoaded', () => {
  weddingDate = window.weddingDate || '';
  guestSlug = window.guestSlug || '';
  guestName = window.guestName || '';
  musicYtId = window.musicYtId || '';

  if (musicYtId) loadYouTubeMusic(); // Load API lebih awal untuk iOS
  initCountdown();
  initScrollAnimations();
  checkRsvpStatus();
  loadWishes();
  initGallery();
  initQrCodes();
});

// ─── OPEN INVITATION ───
function openInvitation() {
  const cover = document.getElementById('cover');
  const main = document.getElementById('main-content');
  const nav = document.getElementById('bottom-nav');

  // Trigger play (wajib di dalam klik event handler untuk iOS)
  if (ytReady && ytPlayer && !isPlaying) {
    ytPlayer.playVideo();
    isPlaying = true;
    updateMusicBtn();
  } else if (musicYtId && !ytReady) {
    // Jika API telat load, set flag untuk play saat onReady
    window.playOnReady = true;
  }

  cover.classList.add('hidden');
  setTimeout(() => {
    main.classList.add('visible');
    nav.classList.add('visible');
  }, 400);
}

// ─── YOUTUBE MUSIC ───
function loadYouTubeMusic() {
  if (!musicYtId) return;
  const tag = document.createElement('script');
  tag.src = 'https://www.youtube.com/iframe_api';
  document.head.appendChild(tag);
}

window.onYouTubeIframeAPIReady = function () {
  if (!musicYtId) return;
  ytPlayer = new YT.Player('yt-player', {
    height: '0', width: '0',
    videoId: musicYtId,
    playerVars: { loop: 1, playlist: musicYtId, controls: 0, autoplay: 0 },
    events: {
      onReady: (e) => { 
        ytReady = true; 
        if (window.playOnReady) {
          e.target.playVideo(); 
          isPlaying = true; 
        }
        updateMusicBtn(); 
      },
      onStateChange: (e) => {
        isPlaying = e.data === YT.PlayerState.PLAYING;
        updateMusicBtn();
      }
    }
  });
};

function toggleMusic() {
  if (!ytReady || !ytPlayer) return;
  if (isPlaying) { ytPlayer.pauseVideo(); }
  else { ytPlayer.playVideo(); }
}


function updateMusicBtn() {
  const btn = document.getElementById('music-toggle');
  if (!btn) return;
  btn.innerHTML = isPlaying
    ? '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>'
    : '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="1" y1="1" x2="23" y2="23"/><path d="M9 9v9m0-9-7 0v6h3.5M15 9.34V5l12-2v13M9 18a3 3 0 0 0 6 0M9 18H5.5"/></svg>';
}

// ─── COUNTDOWN ───
function initCountdown() {
  if (!weddingDate) return;
  function update() {
    const now = new Date();
    const target = new Date(weddingDate + 'T00:00:00');
    const diff = target - now;
    if (diff <= 0) {
      ['days', 'hours', 'minutes', 'seconds'].forEach(id => {
        const el = document.getElementById('cd-' + id);
        if (el) el.textContent = '0';
      });
      return;
    }
    const days = Math.floor(diff / 86400000);
    const hours = Math.floor((diff % 86400000) / 3600000);
    const minutes = Math.floor((diff % 3600000) / 60000);
    const seconds = Math.floor((diff % 60000) / 1000);
    const set = (id, val) => { const el = document.getElementById('cd-' + id); if (el) el.textContent = String(val).padStart(2, '0'); };
    set('days', days); set('hours', hours); set('minutes', minutes); set('seconds', seconds);
  }
  update();
  setInterval(update, 1000);
}

// ─── SCROLL ANIMATIONS ───
function initScrollAnimations() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); } });
  }, { threshold: 0.1 });
  document.querySelectorAll('.anim-enter').forEach(el => observer.observe(el));
}

// ─── CHECK RSVP STATUS ───
async function checkRsvpStatus() {
  if (!guestSlug) return;
  try {
    const res = await fetch(`${API}?action=check_rsvp&slug=${encodeURIComponent(guestSlug)}`);
    const data = await res.json();
    if (data.submitted && data.data) {
      showRsvpAlreadyDone(data.data);
    } else {
      prefillRsvpName();
    }
  } catch (e) { prefillRsvpName(); }
}

function prefillRsvpName() {
  const nameInput = document.getElementById('rsvp-name');
  if (nameInput && guestName) nameInput.value = guestName;
}

function showRsvpAlreadyDone(data) {
  const form = document.getElementById('rsvp-form-wrap');
  if (!form) return;
  const emoji = data.attendance === 'hadir' ? '✅' : '❌';
  const msg = data.attendance === 'hadir'
    ? `Senang mengetahui Anda akan hadir! Kami menunggu kehadiran Anda.`
    : `Kami memahami tidak bisa hadir. Terima kasih atas doanya!`;
  form.innerHTML = `
    <div class="rsvp-success">
      <h3>${data.attendance === 'hadir' ? 'Sampai Jumpa!' : 'Terima Kasih'}</h3>
      <p style="color:var(--brown-light);font-size:0.88rem;line-height:1.7">${msg}</p>
    </div>`;
}

// ─── RSVP SUBMIT ───
async function submitRsvp(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('[type="submit"]');
  btn.disabled = true;

  const attendance = form.querySelector('input[name="attendance"]:checked');
  if (!attendance) {
    showRsvpAlert('Pilih status kehadiran terlebih dahulu', 'error');
    btn.disabled = false;
    return;
  }

  const body = new URLSearchParams({
    action: 'submit_rsvp',
    guest_slug: guestSlug,
    name: form.rsvp_name.value.trim(),
    attendance: attendance.value,
    guest_count: form.guest_count.value,
    message: form.rsvp_message.value.trim()
  });

  try {
    const res = await fetch(API, { method: 'POST', body });
    const data = await res.json();
    if (data.success) {
      showRsvpAlreadyDone({ attendance: attendance.value });
    } else {
      showRsvpAlert(data.message, 'error');
      btn.disabled = false;
    }
  } catch (e) {
    showRsvpAlert('Terjadi kesalahan, coba lagi.', 'error');
    btn.disabled = false;
  }
}

function showRsvpAlert(msg, type) {
  let el = document.getElementById('rsvp-alert');
  if (!el) {
    el = document.createElement('div');
    el.id = 'rsvp-alert';
    document.getElementById('rsvp-form-wrap').prepend(el);
  }
  el.className = `alert alert-${type}`;
  el.textContent = msg;
}

// ─── WISHES ───
async function loadWishes() {
  try {
    const res = await fetch(`${API}?action=get_wishes`);
    const data = await res.json();
    const list = document.getElementById('wishes-list');
    if (!list) return;
    if (!data.wishes || data.wishes.length === 0) {
      list.innerHTML = '<p class="wishes-empty">Belum ada ucapan. Jadilah yang pertama!</p>';
      return;
    }
    list.innerHTML = data.wishes.map(w => `
      <div class="wish-item">
        <div class="wish-item-name">💌 ${escHtml(w.name)}</div>
        <div class="wish-item-msg">${escHtml(w.message)}</div>
        <div class="wish-item-time">${formatWishTime(w.created_at)}</div>
      </div>`).join('');
  } catch (e) { }
}

async function submitWish(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('[type="submit"]');
  btn.disabled = true;

  const body = new URLSearchParams({
    action: 'submit_wish',
    name: form.wish_name.value.trim(),
    message: form.wish_message.value.trim()
  });

  try {
    const res = await fetch(API, { method: 'POST', body });
    const data = await res.json();
    const alert = document.getElementById('wish-alert');
    if (alert) {
      alert.className = `alert alert-${data.success ? 'success' : 'error'}`;
      alert.textContent = data.message;
    }
    if (data.success) {
      form.wish_message.value = '';
      setTimeout(() => { if (alert) alert.textContent = ''; }, 4000);
    }
  } catch (e) { }
  btn.disabled = false;
}

// ─── GALLERY SLIDER ───
let galleryIndex = 0;
let galleryTotal = 0;
let galleryAutoPlay = null;
let touchStartX = 0;
let touchDeltaX = 0;

function initGallery() {
  const slider = document.getElementById('gallery-slider');
  if (!slider) return;
  const slides = slider.querySelectorAll('.gallery-slide');
  galleryTotal = slides.length;
  if (galleryTotal === 0) return;

  // Touch / swipe support
  slider.addEventListener('touchstart', (e) => {
    touchStartX = e.touches[0].clientX;
    touchDeltaX = 0;
    clearInterval(galleryAutoPlay);
  }, { passive: true });

  slider.addEventListener('touchmove', (e) => {
    touchDeltaX = e.touches[0].clientX - touchStartX;
    // Live drag feedback
    const offset = -(galleryIndex * 100) + (touchDeltaX / slider.offsetWidth * 100);
    slider.style.transition = 'none';
    slider.style.transform = `translateX(${offset}%)`;
  }, { passive: true });

  slider.addEventListener('touchend', () => {
    slider.style.transition = '';
    if (Math.abs(touchDeltaX) > 50) {
      touchDeltaX < 0 ? galleryMove(1) : galleryMove(-1);
    } else {
      galleryGoTo(galleryIndex); // snap back
    }
    startGalleryAutoPlay();
  });

  // Mouse drag (desktop)
  let mouseDown = false, mouseStartX = 0;
  slider.addEventListener('mousedown', (e) => { mouseDown = true; mouseStartX = e.clientX; clearInterval(galleryAutoPlay); });
  slider.addEventListener('mousemove', (e) => {
    if (!mouseDown) return;
    const dx = e.clientX - mouseStartX;
    const offset = -(galleryIndex * 100) + (dx / slider.offsetWidth * 100);
    slider.style.transition = 'none';
    slider.style.transform = `translateX(${offset}%)`;
  });
  slider.addEventListener('mouseup', (e) => {
    if (!mouseDown) return;
    slider.style.transition = '';
    mouseDown = false;
    const dx = e.clientX - mouseStartX;
    if (Math.abs(dx) > 50) { dx < 0 ? galleryMove(1) : galleryMove(-1); }
    else { galleryGoTo(galleryIndex); }
    startGalleryAutoPlay();
  });
  slider.addEventListener('mouseleave', () => {
    if (mouseDown) { slider.style.transition = ''; mouseDown = false; galleryGoTo(galleryIndex); startGalleryAutoPlay(); }
  });

  // Click on slide → open lightbox
  slides.forEach((slide) => {
    slide.addEventListener('click', () => {
      if (Math.abs(touchDeltaX) > 10) return;
      const img = slide.querySelector('img');
      if (!img) return;
      const lb = document.getElementById('lightbox');
      const limg = document.getElementById('lightbox-img');
      if (lb && limg) { limg.src = img.src; lb.classList.add('open'); }
    });
  });

  galleryGoTo(0);
  startGalleryAutoPlay();

  // Close lightbox on click outside/close button
  document.getElementById('lightbox')?.addEventListener('click', (e) => {
    if (e.target.id === 'lightbox' || e.target.id === 'lightbox-close') {
      document.getElementById('lightbox').classList.remove('open');
    }
  });
}

function startGalleryAutoPlay() {
  clearInterval(galleryAutoPlay);
  if (galleryTotal <= 1) return;
  galleryAutoPlay = setInterval(() => galleryMove(1), 4000);
}

function galleryMove(dir) {
  galleryGoTo((galleryIndex + dir + galleryTotal) % galleryTotal);
}

function galleryGoTo(index) {
  galleryIndex = index;
  const slider = document.getElementById('gallery-slider');
  if (slider) slider.style.transform = `translateX(-${galleryIndex * 100}%)`;

  // Update counter
  const counter = document.getElementById('gallery-current');
  if (counter) counter.textContent = galleryIndex + 1;

  // Update dots
  document.querySelectorAll('.gallery-dot').forEach((dot, i) => {
    dot.classList.toggle('active', i === galleryIndex);
  });
}


// ─── QR CODES ───
function initQrCodes() {
  document.querySelectorAll('.qr-generate').forEach(el => {
    const text = el.dataset.text;
    if (!text || typeof QRCode === 'undefined') return;
    new QRCode(el, { text, width: 140, height: 140, colorDark: '#2C0A04', colorLight: '#FFFDF9', correctLevel: QRCode.CorrectLevel.M });
  });
}

// ─── COPY TO CLIPBOARD ───
function copyText(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    const orig = btn.textContent;
    btn.textContent = '✓ Tersalin!';
    btn.classList.add('copied');
    setTimeout(() => { btn.textContent = orig; btn.classList.remove('copied'); }, 2000);
  }).catch(() => {
    const ta = document.createElement('textarea');
    ta.value = text; document.body.appendChild(ta);
    ta.select(); document.execCommand('copy');
    document.body.removeChild(ta);
    btn.textContent = '✓ Tersalin!'; btn.classList.add('copied');
    setTimeout(() => { btn.textContent = '📋 Salin'; btn.classList.remove('copied'); }, 2000);
  });
}

// ─── BOTTOM NAV SCROLL ───
function scrollToSection(id) {
  const el = document.getElementById(id);
  if (el) { el.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
  document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
}

// ─── HELPERS ───
function escHtml(str) {
  const d = document.createElement('div');
  d.textContent = str;
  return d.innerHTML;
}

function formatWishTime(dt) {
  if (!dt) return '';
  try {
    const d = new Date(dt.replace(' ', 'T'));
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  } catch (e) { return dt; }
}
