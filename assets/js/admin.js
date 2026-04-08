// ─── ADMIN PANEL JAVASCRIPT ───

// ─── PANEL NAVIGATION ───
function showPanel(id, el) {
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  const panel = document.getElementById('panel-' + id);
  if (panel) panel.classList.add('active');

  document.querySelectorAll('.sidebar-link').forEach(l => l.classList.remove('active'));
  if (el) el.classList.add('active');

  const header = document.getElementById('panel-header-title');
  if (header) header.textContent = el ? (el.dataset.title || id) : id;

  generateAllQRCodes();
}

// ─── QR CODE GENERATION ───
function generateAllQRCodes() {
  setTimeout(() => {
    document.querySelectorAll('.admin-qr-gen').forEach(el => {
      if (el.dataset.done) return;
      const text = el.dataset.text;
      if (!text || typeof QRCode === 'undefined') return;
      el.innerHTML = '';
      new QRCode(el, { text, width: 120, height: 120, colorDark: '#2C0A04', colorLight: '#FFFFFF', correctLevel: QRCode.CorrectLevel.M });
      el.dataset.done = '1';
    });
  }, 100);
}

// ─── PHOTO PREVIEW ───
function previewPhoto(inputId, previewId, shape) {
  const input = document.getElementById(inputId);
  const preview = document.getElementById(previewId);
  if (!input || !preview) return;
  input.addEventListener('change', () => {
    const file = input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (e) => {
      preview.src = e.target.result;
      preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });
}

// ─── CONFIRM DELETE ───
function confirmDelete(msg) {
  return confirm(msg || 'Yakin ingin menghapus item ini?');
}

// ─── COPY TO CLIPBOARD ───
function adminCopy(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    const orig = btn.textContent;
    btn.textContent = '✓ Disalin';
    setTimeout(() => btn.textContent = orig, 1500);
  });
}

// ─── MODAL ───
function openModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.add('open');
}
function closeModal(id) {
  const m = document.getElementById(id);
  if (m) m.classList.remove('open');
}
document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('open');
  }
});

// ─── GUEST SLUG GENERATOR ───
function generateSlug() {
  const nameInput = document.getElementById('guest-name-input');
  const slugInput = document.getElementById('guest-slug-input');
  if (!nameInput || !slugInput) return;
  const name = nameInput.value.toLowerCase().trim()
    .replace(/[^a-z0-9\s\-]/g, '')
    .replace(/[\s\-]+/g, '-')
    .replace(/^-+|-+$/g, '');
  slugInput.value = name;
  updateGuestLinkPreview();
}

function generateEditSlug(id) {
  const nameInput = document.getElementById('edit-guest-name-' + id);
  const slugInput = document.getElementById('edit-guest-slug-' + id);
  if (!nameInput || !slugInput) return;
  const name = nameInput.value.toLowerCase().trim()
    .replace(/[^a-z0-9\s\-]/g, '')
    .replace(/[\s\-]+/g, '-')
    .replace(/^-+|-+$/g, '');
  slugInput.value = name;
}

function updateGuestLinkPreview() {
  const slugInput = document.getElementById('guest-slug-input');
  const preview   = document.getElementById('guest-link-preview');
  if (!slugInput || !preview) return;
  const slug = slugInput.value.trim();
  const baseUrl = window.location.origin + window.location.pathname.replace('admin.php', '');
  preview.textContent = slug ? `${baseUrl}?to=${slug}` : '—';
}

// ─── FLASH MESSAGE AUTO-HIDE ───
document.addEventListener('DOMContentLoaded', () => {
  // Initialize Lucide Icons
  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }

  const flash = document.querySelectorAll('.flash-msg');
  flash.forEach(el => {
    setTimeout(() => {
      el.style.transition = 'opacity 0.5s';
      el.style.opacity = '0';
      setTimeout(() => el.remove(), 500);
    }, 4000);
  });

  // Init photo previews
  previewPhoto('bride-photo-input',   'bride-photo-preview',  'circle');
  previewPhoto('groom-photo-input',   'groom-photo-preview',  'circle');
  previewPhoto('hero-photo-input',    'hero-photo-preview',   'rect');
  previewPhoto('story-photo-input',   'story-photo-preview',  'rect');
  previewPhoto('gallery-photo-input', 'gallery-photo-preview','rect');

  // Slug input listener
  const slugInput = document.getElementById('guest-slug-input');
  if (slugInput) slugInput.addEventListener('input', updateGuestLinkPreview);

  generateAllQRCodes();

  // Check URL hash for panel
  const hash = window.location.hash.replace('#', '');
  if (hash) {
    const link = document.querySelector(`[data-panel="${hash}"]`);
    if (link) showPanel(hash, link);
    else showPanel('dashboard', document.querySelector('[data-panel="dashboard"]'));
  }
});

// ─── UPDATE LINK PREVIEW IN TABLE ───
function copyGuestLink(slug) {
  const baseUrl = window.location.origin + window.location.pathname.replace('admin.php', '');
  const link = `${baseUrl}?to=${slug}`;
  navigator.clipboard.writeText(link).then(() => alert('Link disalin: ' + link));
}

// ─── SEARCH/FILTER TABLE ───
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  const value = input.value.toLowerCase();
  table.querySelectorAll('tbody tr').forEach(row => {
    row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
  });
}

// ─── TAB SYSTEM (for gift/bank toggle) ───
function showTab(groupId, tabId) {
  document.querySelectorAll(`#${groupId} .tab-content`).forEach(t => t.style.display = 'none');
  document.querySelectorAll(`#${groupId} .tab-btn`).forEach(b => b.classList.remove('active'));
  const panel = document.getElementById(tabId);
  if (panel) panel.style.display = 'block';
  event?.target?.classList.add('active');
}

// ─── YOUTUBE ID EXTRACT HELPER ───
function extractYTId(url) {
  if (!url) return '';
  const match = url.match(/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=))([^&?#\s]{11})/);
  return match ? match[1] : url;
}

function updateYtPreview() {
  const input = document.getElementById('music-yt-input');
  if (!input) return;
  const id = extractYTId(input.value);
  const hidden = document.getElementById('music-yt-id-hidden');
  if (hidden) hidden.value = id;
  const preview = document.getElementById('yt-preview');
  if (preview) {
    if (id) {
      preview.src = `https://www.youtube.com/embed/${id}`;
      preview.style.display = 'block';
    } else {
      preview.style.display = 'none';
    }
  }
}
