// Solabliss — shared frontend core (loaded by every public page)
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const api = async (path, opts = {}) => {
  const token = localStorage.getItem('sola_token');
  const r = await fetch(path, { ...opts, headers: { 'Content-Type': 'application/json', ...(token ? { Authorization: 'Bearer ' + token } : {}), ...(opts.headers || {}) } });
  const d = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(d.error || 'Request failed');
  return d;
};
const authToken = () => localStorage.getItem('sola_token');
const tokenUser = () => {
  const t = authToken();
  if (!t) return null;
  try {
    const part = t.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
    return JSON.parse(atob(part + '='.repeat((4 - part.length % 4) % 4)));
  } catch { return null; }
};
const fmt = n => '$' + Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
const toast = m => { const t = $('toast'); if (!t) return alert(m); t.textContent = m; t.classList.remove('hidden'); setTimeout(() => t.classList.add('hidden'), 3000); };

let SETTINGS = {}, lastEstimate = null;

const SERVICES = [
  { icon: '⚡', title: 'Consulting & Advisory', desc: 'Energy audits, feasibility studies, load profiling, tender support and independent design review for renewable projects of any scale.', img: 'img/proj-consulting.jpg', link: 'contact.html' },
  { icon: '📐', title: 'Design & System Sizing', desc: 'Engineered designs — array layout, battery autonomy, cable sizing, protection coordination — documented and simulation-backed.', img: 'img/panel-array.jpg', link: 'sizing.html' },
  { icon: '🔧', title: 'Installations & Upgrades', desc: 'Domestic, commercial and industrial solar installations, hybrid upgrades, battery retrofits and system expansions.', img: 'img/proj-domestic.jpg', link: 'contact.html' },
  { icon: '🏭', title: 'Industrial & Commercial', desc: 'Three-phase systems, peak-shaving, power factor and demand management, generator integration and monitoring.', img: 'img/proj-commercial.jpg', link: 'contact.html' },
  { icon: '📄', title: 'Contracting & Tendering', desc: 'Turnkey EPC delivery: bills of quantities, procurement, project management, commissioning and handover documentation.', img: 'img/proj-industrial.jpg', link: 'contact.html' },
  { icon: '🛠️', title: 'Service & Maintenance', desc: 'Preventative maintenance plans, fault finding, inverter repairs, performance monitoring and warranty support.', img: 'img/sunset-panels.jpg', link: 'contact.html' }
];

// ---------- session tracking ----------
(function track() {
  try {
    let sess = sessionStorage.getItem('sola_sess');
    if (!sess) { sess = crypto.randomUUID(); sessionStorage.setItem('sola_sess', sess); }
    fetch('api/track.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ session: sess, path: location.pathname, referrer: document.referrer }) });
  } catch { }
})();

// ---------- shell injection (nav + footer + auth modal + toast) ----------
const NAV_LINKS = [
  ['index.html', 'Home'], ['services.html', 'Services'], ['projects.html', 'Projects'],
  ['products.html', 'Products'], ['sizing.html', 'System Sizing'], ['estimator.html', 'AI Estimator'],
  ['contact.html', 'Contact']
];
document.addEventListener('DOMContentLoaded', async () => {
  SETTINGS = await api('api/settings.php').catch(() => ({}));
  const here = location.pathname.split('/').pop() || 'index.html';
  document.body.insertAdjacentHTML('afterbegin', `
  <nav class="fixed w-full z-50 border-b border-white/[0.08]" style="background:rgba(11,11,13,.82);backdrop-filter:blur(12px)">
    <div class="max-w-6xl mx-auto px-5 h-14 flex items-center justify-between">
      <a href="index.html" class="flex items-center gap-2 font-semibold text-[15px] tracking-tight text-white">
        <img src="img/logo.jpg" alt="" width="28" height="28" style="width:28px;height:28px;border-radius:6px;object-fit:cover">
        Solabliss
      </a>
      <div class="hidden md:flex items-center gap-6">
        ${NAV_LINKS.map(([h, l]) => `<a href="${h}" class="nav-a ${here === h ? 'active' : ''}">${l}</a>`).join('')}
      </div>
      <div class="flex items-center gap-3">
        <button id="navAuthBtn" onclick="openAuth()" class="text-[13px] font-medium px-3.5 py-1.5 rounded-md border border-white/10 text-slate-300 hover:border-sola-500/60 hover:text-sola-400 transition">Sign in</button>
        <a href="sizing.html" class="hidden sm:block text-[13px] font-semibold px-3.5 py-1.5 rounded-md transition" style="background:#FC6D05;color:#0B1B4A">Get a quote</a>
        <button id="navHamburger" class="md:hidden text-slate-300 hover:text-white p-1" aria-label="Menu" onclick="toggleMobileNav()">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>
      </div>
    </div>
  </nav>
  <div id="mobileNavOverlay" class="mobile-nav-overlay" onclick="toggleMobileNav()"></div>
  <div id="mobileNavSidebar" class="mobile-nav-sidebar">
    <div class="mobile-nav-header">
      <span class="font-semibold text-white">Menu</span>
      <button onclick="toggleMobileNav()" class="text-slate-400 hover:text-white text-2xl leading-none" aria-label="Close">×</button>
    </div>
    <div class="mobile-nav-links">
      ${NAV_LINKS.map(([h, l]) => `<a href="${h}" class="mobile-nav-link ${here === h ? 'active' : ''}" onclick="toggleMobileNav()">${l}</a>`).join('')}
    </div>
    <div class="mobile-nav-footer">
      <button id="mobileAuthBtn" onclick="toggleMobileNav();openAuth()" class="mobile-nav-link" style="text-align:center">Sign in</button>
    </div>
  </div>`);
  document.body.insertAdjacentHTML('beforeend', `
  <footer class="border-t border-white/[0.08] mt-12">
    <div class="max-w-6xl mx-auto px-5 py-12 grid sm:grid-cols-2 lg:grid-cols-4 gap-10">
      <div>
        <a href="index.html" class="flex items-center gap-2 font-semibold text-[15px] text-white">
          <img src="img/logo.jpg" alt="" width="28" height="28" style="width:28px;height:28px;border-radius:6px;object-fit:cover">
          Solabliss
        </a>
        <p class="mt-4 text-[13px] text-slate-500 leading-relaxed">${SETTINGS.tagline || 'Engineered renewable energy systems — domestic, commercial and industrial.'}</p>
        <p class="mt-4 text-[13px] text-slate-500 leading-relaxed">${SETTINGS.address || ''}<br>${SETTINGS.phone || ''}</p>
        <div class="mt-4 flex gap-3">
          <a href="https://facebook.com/solablisszimbabwe" target="_blank" rel="noopener" aria-label="Facebook" class="social-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
          </a>
          <a href="https://x.com/solabliss_zim" target="_blank" rel="noopener" aria-label="Twitter/X" class="social-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
          </a>
          <a href="https://tiktok.com/solabliss_zimbabwe" target="_blank" rel="noopener" aria-label="TikTok" class="social-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
          </a>
          <a href="https://solabliss_zim" target="_blank" rel="noopener" aria-label="Instagram" class="social-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
          </a>
          <a href="https://youtube.com/solabliss_zim" target="_blank" rel="noopener" aria-label="YouTube" class="social-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
          </a>
        </div>
      </div>
      <div>
        <p class="text-[12px] font-medium text-slate-400 uppercase tracking-wider mb-4">Site</p>
        <ul class="space-y-2.5 text-[13px] text-slate-500">
          ${NAV_LINKS.slice(0, 5).map(([h, l]) => `<li><a href="${h}" class="hover:text-sola-400 transition">${l}</a></li>`).join('')}
        </ul>
      </div>
      <div>
        <p class="text-[12px] font-medium text-slate-400 uppercase tracking-wider mb-4">Services</p>
        <ul class="space-y-2.5 text-[13px] text-slate-500">
          <li><a href="services.html" class="hover:text-sola-400 transition">Consulting & advisory</a></li>
          <li><a href="sizing.html" class="hover:text-sola-400 transition">Design & system sizing</a></li>
          <li><a href="services.html" class="hover:text-sola-400 transition">Installations & upgrades</a></li>
          <li><a href="services.html" class="hover:text-sola-400 transition">Contracting & tendering</a></li>
          <li><a href="services.html" class="hover:text-sola-400 transition">Service & maintenance</a></li>
        </ul>
      </div>
      <div>
        <p class="text-[12px] font-medium text-slate-400 uppercase tracking-wider mb-4">Get started</p>
        <ul class="space-y-2.5 text-[13px] text-slate-500">
          <li><a href="sizing.html" class="hover:text-sola-400 transition">Free energy audit</a></li>
          <li><a href="estimator.html" class="hover:text-sola-400 transition">Instant AI estimate</a></li>
          <li><a href="contact.html" class="hover:text-sola-400 transition">Contact us</a></li>
          <li><a class="hover:text-sola-400 transition" target="_blank" href="https://wa.me/${SETTINGS.whatsapp}?text=${encodeURIComponent('Hi Solabliss, I need help with a solar project.')}">WhatsApp us</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-white/[0.08]">
      <div class="max-w-6xl mx-auto px-5 py-5 flex flex-wrap items-center justify-between gap-3 text-[12px] text-slate-600">
        <p>© ${new Date().getFullYear()} ${SETTINGS.company_name || 'Solabliss'}. All rights reserved. Developed and Powered By Global Space Web.</p>
        <p>Engineered renewable energy — Zimbabwe.</p>
      </div>
    </div>
  </footer>
  <div id="authModal" class="hidden fixed inset-0 z-[60] bg-black/70 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto">
    <div class="card w-full max-w-sm max-h-[90vh] overflow-y-auto text-slate-200">
      <div class="flex justify-between items-center mb-5">
        <h3 class="font-semibold text-lg text-white" id="authTitle">Sign in</h3>
        <button onclick="authModal.classList.add('hidden')" class="text-slate-400 hover:text-white text-2xl leading-none" aria-label="Close">×</button>
      </div>
      <div id="regFields" class="hidden space-y-3">
        <input id="aName" placeholder="Full name" class="input" autocomplete="name">
        <input id="aPhone" placeholder="Phone" class="input" autocomplete="tel">
      </div>
      <input id="aEmail" placeholder="Email" class="input mb-3" autocomplete="email">
      <input id="aPassword" type="password" placeholder="Password" class="input" autocomplete="current-password">
      <button onclick="submitAuth()" id="authSubmit" class="btn btn-primary mt-4 w-full !py-2.5 !text-sm">Sign in</button>
      <p class="mt-4 text-[13px] text-slate-500 text-center">
        <span id="authToggleText">No account?</span>
        <button onclick="toggleAuthMode()" class="text-sola-400 font-medium" id="authToggleBtn">Create one</button>
      </p>
      <p id="authError" class="mt-2 text-[13px] text-red-400 hidden text-center"></p>
    </div>
  </div>
  <div id="toast" class="hidden fixed bottom-6 left-1/2 -translate-x-1/2 z-[70] px-4 py-2.5 rounded-lg text-sm font-medium shadow-2xl text-center" style="background:#FC6D05;color:#0B1B4A;max-width:calc(100vw-2.5rem)"></div>
  <a href="https://wa.me/263788684425?text=${encodeURIComponent('Hi Solabliss, I need help with a solar project.')}" target="_blank" rel="noopener" id="waFloat" aria-label="Chat on WhatsApp" style="position:fixed;bottom:24px;right:24px;z-index:65;width:56px;height:56px;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 20px rgba(0,0,0,.4);transition:transform .2s;text-decoration:none;">
    <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M16 2C8.268 2 2 8.268 2 16c0 2.6.718 5.03 1.972 7.107L2 30l7.107-1.972A13.96 13.96 0 0016 30c7.732 0 14-6.268 14-14S23.732 2 16 2zm0 25.6c-2.3 0-4.46-.62-6.32-1.706l-.45-.27-4.207 1.165 1.165-4.207-.27-.45A11.58 11.58 0 014.4 16C4.4 9.745 9.745 4.4 16 4.4s11.6 5.345 11.6 11.6-5.345 11.6-11.6 11.6zm6.42-8.68c-.35-.175-2.075-1.025-2.395-1.14-.32-.115-.555-.175-.79.175-.235.35-.91 1.14-1.115 1.375-.205.235-.41.263-.76.088-.35-.175-1.475-.545-2.81-1.74-1.04-.925-1.74-2.07-1.945-2.42-.205-.35-.022-.54.153-.715.157-.157.35-.41.525-.615.175-.205.235-.35.35-.585.115-.235.058-.44-.03-.615-.088-.175-.79-1.905-1.082-2.61-.285-.685-.575-.595-.79-.605-.205-.01-.44-.01-.675-.01-.235 0-.615.088-.94.44-.32.35-1.225 1.2-1.225 2.925 0 1.725 1.255 3.39 1.43 3.625.175.235 2.47 3.775 5.985 5.29.84.36 1.495.575 2.005.735.84.27 1.605.23 2.21.14.675-.1 2.075-.85 2.37-1.67.295-.82.295-1.525.207-1.67-.088-.145-.323-.235-.675-.41z" fill="#25D366"/></svg>
  </a>
  <script>document.getElementById('waFloat').addEventListener('mouseenter',function(){this.style.transform='scale(1.1)'});document.getElementById('waFloat').addEventListener('mouseleave',function(){this.style.transform='scale(1)'});</script>`);
  refreshNavAuth();
  document.getElementById('aPassword')?.addEventListener('keydown', e => { if (e.key === 'Enter') submitAuth(); });
});

// ---------- mobile nav sidebar ----------
function toggleMobileNav() {
  const sidebar = document.getElementById('mobileNavSidebar');
  const overlay = document.getElementById('mobileNavOverlay');
  if (!sidebar) return;
  const open = sidebar.classList.toggle('open');
  if (overlay) overlay.classList.toggle('open', open);
  document.body.style.overflow = open ? 'hidden' : '';
}

// close on escape key
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') toggleMobileNav();
});

// ---------- auth ----------
let authMode = 'login';
function openAuth() {
  if (authToken()) { location.href = 'portal.html'; return; }
  $('authModal').classList.remove('hidden');
}
function toggleAuthMode() {
  authMode = authMode === 'login' ? 'register' : 'login';
  const reg = authMode === 'register';
  $('regFields').classList.toggle('hidden', !reg);
  $('authTitle').textContent = reg ? 'Create account' : 'Sign in';
  $('authSubmit').textContent = reg ? 'Register' : 'Sign in';
  $('authToggleText').textContent = reg ? 'Have an account?' : 'No account?';
  $('authToggleBtn').textContent = reg ? 'Sign in' : 'Create one';
}
async function submitAuth() {
  $('authError').classList.add('hidden');
  try {
    const body = authMode === 'login'
      ? { email: $('aEmail').value, password: $('aPassword').value }
      : { name: $('aName').value, phone: $('aPhone').value, email: $('aEmail').value, password: $('aPassword').value };
    const r = await api('api/auth.php?action=' + authMode, { method: 'POST', body: JSON.stringify(body) });
    localStorage.setItem('sola_token', r.token);
    $('authModal').classList.add('hidden');
    refreshNavAuth(); toast(`Welcome, ${r.user.name}`);
    if (r.user.role !== 'client') location.href = 'admin.html';
    else if (location.pathname.endsWith('portal.html')) location.reload();
  } catch (e) { const el = $('authError'); el.textContent = e.message; el.classList.remove('hidden'); }
}
function refreshNavAuth() {
  const t = authToken();
  const u = tokenUser();
  const b = $('navAuthBtn');
  if (b) b.textContent = u ? `👤 ${u.name.split(' ')[0]}` : 'Sign in';
}

// ---------- shared: estimate rendering ----------
function renderEstimate(el, e, actions) {
  el.classList.remove('hidden');
  el.innerHTML = `
  <div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <div><h3 class="font-semibold text-xl text-white">Your engineered estimate</h3>
      <p class="text-sola-400 text-sm font-medium mt-0.5">${e.package} · ${e.systemType}</p></div>
      <div class="text-right"><p class="text-2xl font-semibold text-white">${fmt(e.total)}</p><p class="text-xs text-slate-500">incl. VAT ${e.vatRate}%</p></div>
    </div>
    <div class="rounded-lg border border-sola-500/25 p-4 mb-6" style="background:rgba(252,109,5,.08)">
      <p class="text-[11px] font-medium text-sola-400 mb-1.5">💬 What this means for you</p>
      <p class="text-[13px] text-slate-200 leading-relaxed">${plainSummary(e)}</p>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
      <div class="stat-card"><b>${e.dailyKwh}kWh</b><span>power you'd use per day</span></div>
      <div class="stat-card"><b>${e.inverterKva}kVA</b><span>the system's 'engine'</span></div>
      <div class="stat-card"><b>${e.batteryKwh || '—'}kWh</b><span>stored power for outages</span></div>
      <div class="stat-card"><b>${e.panelCount} panels</b><span>on your roof (${(e.arrayW / 1000).toFixed(1)}kW)</span></div>
      <div class="stat-card"><b>${e.autonomyDays}d</b><span>backup without sun</span></div>
    </div>
    <div class="rounded-lg border border-white/[0.08] p-4 mb-6" style="background:#101013">
      <p class="text-[11px] font-medium text-sola-400 mb-2">🔧 For the technically curious</p>
      <p class="text-[13px] text-slate-300 leading-relaxed">${e.rationale}</p>
    </div>
    <table class="table w-full">
      <thead><tr><th>Item</th><th class="text-right">Qty</th><th class="text-right">Unit</th><th class="text-right">Total</th></tr></thead>
      <tbody>${e.items.map(i => `<tr><td>${i.item}</td><td class="text-right">${i.qty}</td><td class="text-right">${fmt(i.unit_price)}</td><td class="text-right font-medium">${fmt(i.total)}</td></tr>`).join('')}</tbody>
      <tfoot>
        <tr><td colspan="3" class="text-right text-slate-400 pt-3">Subtotal</td><td class="text-right pt-3">${fmt(e.subtotal)}</td></tr>
        <tr><td colspan="3" class="text-right text-slate-400">VAT ${e.vatRate}%</td><td class="text-right">${fmt(e.vat)}</td></tr>
        <tr><td colspan="3" class="text-right font-semibold text-white">Total</td><td class="text-right font-semibold text-sola-400 text-lg">${fmt(e.total)}</td></tr>
      </tfoot>
    </table>
    ${actions ? `<div class="mt-6 flex flex-wrap gap-3">
      <button onclick="sendWhatsApp()" class="btn btn-primary !px-5 !py-2.5 !text-sm">📲 Send via WhatsApp</button>
      <button onclick="requestQuote()" class="btn btn-ghost !px-5 !py-2.5 !text-sm">📄 Request formal quote</button>
      <button onclick="window.print()" class="btn btn-ghost !px-5 !py-2.5 !text-sm">🖨 Print / PDF</button>
    </div>` : ''}
  </div>`;
}

function plainSummary(e) {
  const parts = [];
  parts.push(`Your appliances need about <b>${e.dailyKwh}kWh</b> of power per day — this system is designed to supply that comfortably.`);
  if (e.batteryKwh) {
    const hrs = Math.round(e.batteryKwh / Math.max(e.dailyKwh / 24, 0.05));
    parts.push(`The batteries store <b>${e.batteryKwh}kWh</b> — roughly <b>${hrs > 48 ? '2+ days' : hrs + ' hours'}</b> of normal use when the grid or sun is down.`);
  }
  parts.push(`<b>${e.panelCount} solar panels</b> charge the system during daylight, and a <b>${e.inverterKva}kVA</b> unit converts it all into normal plug power for your appliances.`);
  parts.push('An engineer will confirm final equipment choices and exact fit after a site visit — this is a reliable ballpark, not a guess.');
  return parts.join(' ');
}

function sendWhatsApp() {
  if (!lastEstimate) return;
  const e = lastEstimate;
  const lines = [
    `*SOLABLISS — System Estimate*`,
    `Package: ${e.package} (${e.systemType})`, ``,
    `• Daily need: ${e.dailyKwh}kWh`,
    `• Inverter: ${e.inverterKva}kVA (${e.bankVoltage}V)`,
    e.batteryKwh ? `• Battery: ${e.batteryKwh}kWh ${e.batteryType}` : null,
    `• Array: ${e.panelCount}×${e.panelW}W = ${(e.arrayW / 1000).toFixed(1)}kWp`, ``,
    `*Total: ${fmt(e.total)} incl VAT*`, ``,
    `Full breakdown & formal quotation available — reply to confirm.`,
    `— ${SETTINGS.company_name} · ${SETTINGS.phone}`
  ].filter(Boolean).join('\n');
  window.open(`https://wa.me/${SETTINGS.whatsapp}?text=${encodeURIComponent(lines)}`, '_blank');
}

// ---------- formal quote request modal ----------
function requestQuote() {
  let m = $('quoteModal');
  if (!m) {
    document.body.insertAdjacentHTML('beforeend', `
    <div id="quoteModal" class="fixed inset-0 z-[80] flex items-center justify-center p-4" style="background:rgba(0,0,0,.72);backdrop-filter:blur(4px)">
      <div class="card w-full max-w-md !p-6 relative" style="border-color:rgba(252,109,5,.35)">
        <button onclick="closeQuoteModal()" class="absolute top-4 right-4 text-slate-500 hover:text-white text-xl leading-none">×</button>
        <h3 class="text-lg font-semibold text-white">📄 Request a formal quotation</h3>
        <p class="text-[13px] text-slate-400 mt-1 mb-4">An engineer will review your estimate and send a signed quotation. No obligation.</p>
        <div id="qModalBody"></div>
      </div>
    </div>`);
    m = $('quoteModal');
  }
  const e = lastEstimate;
  $('qModalBody').innerHTML = `
    ${e ? `<div class="rounded-lg border border-sola-500/30 bg-sola-500/10 px-3 py-2 text-[13px] text-sola-400 mb-4">
      Attached estimate: <b>${e.package}</b> · ${e.inverterKva}kVA${e.batteryKwh ? ' · ' + e.batteryKwh + 'kWh' : ''} · ${fmt(e.total)} incl VAT</div>` : ''}
    <label class="lbl">Your name *</label>
    <input id="qmName" class="input mb-2" value="${esc($('cName')?.value || '')}" placeholder="e.g. T. Mukono">
    <div class="grid sm:grid-cols-2 gap-2">
      <div><label class="lbl">Phone / WhatsApp *</label><input id="qmPhone" class="input" value="${esc($('cPhone')?.value || '')}" placeholder="+263…"></div>
      <div><label class="lbl">Email</label><input id="qmEmail" type="email" class="input" value="${esc($('cEmail')?.value || '')}" placeholder="you@email.com"></div>
    </div>
    <label class="lbl">Site address <span class="normal-case text-slate-500">(where the system will go)</span></label>
    <input id="qmAddr" class="input mb-2" placeholder="Suburb, town">
    <label class="lbl">Anything we should know? <span class="normal-case text-slate-500">(optional)</span></label>
    <textarea id="qmNotes" class="input" rows="2" placeholder="e.g. borehole pump, 3-phase supply, existing system…"></textarea>
    <button onclick="submitQuoteRequest()" id="qmSubmit" class="btn btn-primary mt-4 w-full !py-3 !text-sm">Send request →</button>
    <p class="text-[11px] text-slate-500 mt-3 text-center">We reply fastest on WhatsApp — ${esc(SETTINGS.phone || '')}</p>`;
  setTimeout(() => $('qmName')?.focus(), 50);
}
function closeQuoteModal() { $('quoteModal')?.classList.add('hidden'); }
async function submitQuoteRequest() {
  const name = $('qmName').value.trim(), phone = $('qmPhone').value.trim(), email = $('qmEmail').value.trim();
  if (!name) return toast('Please enter your name');
  if (!phone) return toast('Please enter a phone or WhatsApp number');
  const extras = [$('qmAddr').value.trim() && `Site: ${$('qmAddr').value.trim()}`, $('qmNotes').value.trim()].filter(Boolean).join(' | ');
  $('qmSubmit').disabled = true; $('qmSubmit').textContent = 'Sending…';
  try {
    const u = tokenUser();
    const r = await api('api/admin.php?action=quotes', {
      method: 'POST',
      body: JSON.stringify({
        client: { name, email, phone, id: u?.id },
        estimate: lastEstimate || undefined,
        items: lastEstimate ? undefined : [{ item: `Formal quotation request — ${name}`, qty: 1, unit_price: 0, total: 0 }],
        notes: `Requested via website${extras ? ' — ' + extras : ''}`
      })
    });
    $('qModalBody').innerHTML = `<div class="text-center py-6">
      <div class="text-4xl mb-3">✅</div>
      <h4 class="text-white font-semibold">Request received!</h4>
      <p class="text-[13px] text-slate-400 mt-2">Quote reference <b class="text-sola-400">${r.ref}</b>.<br>Our engineers will contact you shortly on <b>${esc(phone)}</b>.</p>
      <button onclick="closeQuoteModal()" class="btn btn-primary mt-5 !px-6">Done</button></div>`;
  } catch (e) {
    toast(e.message);
    $('qmSubmit').disabled = false; $('qmSubmit').textContent = 'Send request →';
  }
}

// ---------- shared: lead & contact helpers ----------
async function submitLead() {
  const body = {
    name: $('leadName').value, phone: $('leadPhone').value, email: $('leadEmail').value,
    address: $('leadAddress').value, need: $('leadNeed').value, source: 'lead form', subscribed: $('leadSub').checked
  };
  try {
    await api('api/admin.php?action=leads', { method: 'POST', body: JSON.stringify(body) });
    $('leadStatus').classList.remove('hidden');
    ['leadName', 'leadPhone', 'leadEmail', 'leadAddress'].forEach(i => $(i).value = '');
  } catch (e) { toast(e.message); }
}
async function sendMessage() {
  try {
    await api('api/admin.php?action=messages', { method: 'POST', body: JSON.stringify({ name: $('mName').value, email: $('mEmail').value, phone: $('mPhone').value, subject: '', body: $('mBody').value }) });
    $('mStatus').classList.remove('hidden'); ['mName', 'mEmail', 'mPhone', 'mBody'].forEach(i => $(i).value = '');
  } catch (e) { toast(e.message); }
}

// Page-specific code lives in home.js, services.js, sizing.js, estimator.js, contact.js, portal.js, projects.js
