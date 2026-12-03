// Solabliss home page
(async () => {
  let settings = {};
  try { settings = await api('api/settings.php'); } catch (e) { }
  let products = [];
  try { products = await api('api/products.php'); } catch (e) { }
  let projects;
  try {
    projects = await api('api/projects.php');
  } catch (e) {
    // Static fallback for Vercel deployment
    projects = [
      { id: 1, title: '12kVA Residential Hybrid System', client: 'Private Residence', location: 'Borrowdale, Harare', category: 'Domestic', capacity_kw: 9.9, description: 'Hybrid solar system with 18x550W panels, 12kVA inverter and 20kWh lithium storage — full home backup including borehole pump and security.', status: 'Completed', featured: 1, completed_at: '2025-11-02', town: 'Harare', site_name: 'Borrowdale Residence', existing_setup: 'Grid only, 8-12h daily outages', client_need: 'Whole-home backup incl. borehole pump, security and fridge', equipment_json: '[{"item":"550W Mono Panel","qty":18},{"item":"12kVA Hybrid Inverter","qty":1},{"item":"5.12kWh LiFePO4 Battery","qty":4},{"item":"DB + surge protection","qty":1}]', price: 14500, install_date: '2025-11-02' },
      { id: 2, title: '30kW Commercial Rooftop Array', client: 'Retail Distribution Centre', location: 'Msasa, Harare', category: 'Commercial', capacity_kw: 30, description: 'Grid-tied 30kW system offsetting 60% of daytime load; remote monitoring and net metering consultation.', status: 'Completed', featured: 1, completed_at: '2025-08-19', town: 'Harare', site_name: 'Msasa Distribution Centre', existing_setup: 'Grid + 100kVA diesel genset', client_need: 'Reduce daytime consumption and genset runtime', equipment_json: '[{"item":"550W Mono Panel","qty":54},{"item":"30kW Grid-Tied Inverter","qty":1},{"item":"Remote monitoring","qty":1}]', price: 22000, install_date: '2025-08-19' },
      { id: 3, title: 'Borehole Solar Pumping — Farm Estate', client: 'Agri Client', location: 'Mazowe', category: 'Industrial', capacity_kw: 7.5, description: 'Solar-powered 3HP borehole pumping with elevated tank storage, irrigation timers and surge protection.', status: 'Completed', featured: 1, completed_at: '2026-01-27', town: 'Mazowe', site_name: 'Farm Estate Borehole', existing_setup: 'Manual borehole, no grid power', client_need: 'Reliable irrigation water supply', equipment_json: '[{"item":"3HP Solar Pump","qty":1},{"item":"550W Mono Panel","qty":12},{"item":"VSD Pump Controller","qty":1},{"item":"Tank level sensors","qty":2}]', price: 6800, install_date: '2026-01-27' },
      { id: 4, title: 'Factory Load Audit & 50kW Design', client: 'Manufacturing Plant', location: 'Bulawayo', category: 'Consulting', capacity_kw: 50, description: 'Full energy audit, load profiling and engineered design for phased 50kW industrial solar rollout.', status: 'Completed', featured: 0, completed_at: '2026-03-14', town: 'Bulawayo', site_name: 'Manufacturing Plant', existing_setup: 'Grid + 200kVA genset', client_need: 'Energy audit and phased solar design', equipment_json: '[{"item":"Energy audit & load profiling","qty":1},{"item":"50kW system design pack","qty":1}]', price: 3500, install_date: '2026-03-14' },
      { id: 5, title: 'Office Block Backup Power Upgrade', client: 'Corporate Offices', location: 'CBD, Harare', category: 'Commercial', capacity_kw: 15, description: 'Inverter + lithium upgrade for server room and critical loads; seamless changeover under 10ms.', status: 'Completed', featured: 1, completed_at: '2026-05-30', town: 'Harare', site_name: 'CBD Office Block', existing_setup: 'Ageing UPS units, frequent failures', client_need: 'Seamless server-room and critical-load backup', equipment_json: '[{"item":"15kVA Inverter","qty":1},{"item":"5kWh Lithium Modules","qty":5},{"item":"ATS <10ms","qty":1}]', price: 11800, install_date: '2026-05-30' },
      { id: 6, title: '5kVA Starter Home System', client: 'Private Residence', location: 'Ruwa', category: 'Domestic', capacity_kw: 2.75, description: 'Entry-level backup: lighting, entertainment, refrigeration and Wi-Fi — expandable design.', status: 'Completed', featured: 0, completed_at: '2026-07-11', town: 'Ruwa', site_name: 'Ruwa Residence', existing_setup: 'Grid only', client_need: 'Lights, TV, fridge and Wi-Fi backup', equipment_json: '[{"item":"550W Mono Panel","qty":5},{"item":"5kVA Hybrid Inverter","qty":1},{"item":"5kWh Lithium","qty":1}]', price: 3900, install_date: '2026-07-11' },
      { id: 7, title: '20kW Safari Lodge Hybrid', client: 'Guest Lodge', location: 'Victoria Falls', category: 'Commercial', capacity_kw: 20, description: 'Off-grid lodge power: guest rooms, kitchen and cold storage with generator interlock.', status: 'Completed', featured: 1, completed_at: '2025-12-08', town: 'Victoria Falls', site_name: 'Safari Lodge', existing_setup: 'Diesel genset only, high fuel cost', client_need: 'Cut diesel usage 80%, quiet nights for guests', equipment_json: '[{"item":"550W Mono Panel","qty":36},{"item":"20kVA Hybrid Inverter","qty":1},{"item":"10kWh Lithium","qty":3},{"item":"Genset interlock ATS","qty":1}]', price: 26500, install_date: '2025-12-08' },
      { id: 8, title: 'School Solar + Computer Lab', client: 'Private School', location: 'Mutare', category: 'Commercial', capacity_kw: 8, description: 'Solar for admin block and 30-seat computer lab with surge-protected circuits.', status: 'Completed', featured: 0, completed_at: '2026-02-20', town: 'Mutare', site_name: 'School Campus', existing_setup: 'Grid only, lab unusable during outages', client_need: 'Keep computer lab and admin powered all day', equipment_json: '[{"item":"550W Mono Panel","qty":15},{"item":"8kVA Hybrid Inverter","qty":1},{"item":"5.12kWh LiFePO4","qty":2}]', price: 9200, install_date: '2026-02-20' }
    ];
  }
  // Homepage stats — configurable via admin settings; auto-compute fallback for projects/capacity
  const totalKw = Math.round(projects.reduce((s, x) => s + (+x.capacity_kw || 0), 0));
  const applyStat = (valId, lblId, settingKey, labelKey, autoValue) => {
    const valEl = document.getElementById(valId);
    const lblEl = document.getElementById(lblId);
    const custom = settings[settingKey];
    if (valEl) valEl.textContent = (custom && String(custom).trim()) ? custom : autoValue;
    const lbl = settings[labelKey];
    if (lblEl && lbl && String(lbl).trim()) lblEl.textContent = lbl;
  };
  applyStat('statProjects', 'statProjectsLabel', 'stat_projects', 'stat_projects_label', projects.length + '+');
  applyStat('statKw', 'statKwLabel', 'stat_capacity', 'stat_capacity_label', totalKw + 'kW');
  applyStat('statSupport', 'statSupportLabel', 'stat_support', 'stat_support_label', '24/7');
  applyStat('statWarranty', 'statWarrantyLabel', 'stat_warranty', 'stat_warranty_label', '25yr');

  // Hero slider
  initHeroSlider(settings.hero_slides);

  // Recent work carousel
  const grid = document.getElementById('projectsGrid');
  if (grid) {
    const cats = { Domestic: 'bg-sola-500/15 text-sola-400', Commercial: 'bg-sky-500/15 text-sky-400', Industrial: 'bg-purple-500/15 text-purple-400', Consulting: 'bg-blue-500/15 text-blue-400' };
    const maxCount = Math.min(10, Math.max(1, parseInt(settings.recent_work_count) || 6));
    const list = (projects.filter(x => x.featured).length ? projects.filter(x => x.featured) : projects).slice(0, maxCount);
    const projImg = p => p.image || `img/proj-${(p.category || 'commercial').toLowerCase()}.jpg`;
    grid.innerHTML = list.map(p => `
      <div class="proj !p-0 overflow-hidden proj-card">
        <div class="relative">
          <img src="${projImg(p)}" alt="" class="w-full h-40 object-cover" loading="lazy">
          <span class="badge ${cats[p.category] || cats.Commercial} absolute top-3 left-3 backdrop-blur" style="background:rgba(11,11,13,.72)">${p.category}</span>
          ${p.capacity_kw ? `<span class="absolute top-3 right-3 text-sola-400 font-semibold text-[13px] px-2 py-0.5 rounded" style="background:rgba(11,11,13,.72)">${p.capacity_kw}kW</span>` : ''}
        </div>
        <div class="p-5 flex flex-col flex-1">
        <h3 class="font-semibold text-white">${esc(p.title)}</h3>
        <p class="text-xs text-slate-500 mt-1">${esc(p.client || '')} · ${esc(p.location || '')}</p>
        <p class="text-sm text-slate-400 mt-3 flex-1 line-clamp-3">${esc(p.description || '')}</p>
        <p class="text-xs text-slate-500 mt-4">${p.status}${p.completed_at ? ' · ' + p.completed_at.slice(0, 10) : ''}</p>
        </div>
      </div>`).join('');
    initProjCarousel();
  }
  // recent work section text
  const rwTitle = document.getElementById('recentWorkTitle');
  if (rwTitle && settings.recent_work_title) rwTitle.textContent = settings.recent_work_title;
  const rwSub = document.getElementById('recentWorkSub');
  if (rwSub && settings.recent_work_subtitle) rwSub.textContent = settings.recent_work_subtitle;
  const rwViewAll = document.getElementById('recentWorkViewAll');
  if (rwViewAll) {
    if (settings.recent_work_view_all_text) rwViewAll.textContent = settings.recent_work_view_all_text;
    if (settings.recent_work_view_all_href) rwViewAll.href = settings.recent_work_view_all_href;
  }
  // towns coverage marquee
  const chips = document.getElementById('townsChips');
  if (chips) {
    const towns = {};
    for (const p of projects) { const t = p.town || 'Other'; (towns[t] = towns[t] || { c: 0, kw: 0 }).c++; towns[t].kw += (+p.capacity_kw || 0); }
    const townBtns = Object.entries(towns).sort((a, b) => b[1].c - a[1].c).map(([t, s]) =>
      `<a href="projects.html" class="town-btn">📍 ${esc(t)} <span class="town-btn-meta">${s.c} site${s.c > 1 ? 's' : ''}${s.kw ? ' · ' + Math.round(s.kw) + 'kW' : ''}</span></a>`).join('');
    const yourTown = `<a href="contact.html" class="town-btn town-btn-cta">+ your town?</a>`;
    // duplicate for seamless marquee loop
    chips.innerHTML = `<div class="marquee-track">${townBtns}${yourTown}${townBtns}${yourTown}</div>`;
  }

  // products carousel
  const prodGrid = document.getElementById('productsGrid');
  if (prodGrid && products.length) {
    const catLabels = { panel: 'Solar Panel', inverter: 'Inverter', battery: 'Battery', controller: 'Controller', other: 'Accessory' };
    prodGrid.innerHTML = products.slice(0, 12).map(p => {
      let techSpecs = {};
      try { techSpecs = p.tech_specs_json ? JSON.parse(p.tech_specs_json) : {}; } catch { }
      // Build up to 5 highlight specs
      const specs = [];
      if (p.capacity_w) specs.push({ k: 'Power', v: (+p.capacity_w).toLocaleString() + 'W' });
      if (p.capacity_kwh) specs.push({ k: 'Energy', v: (+p.capacity_kwh).toFixed(1) + 'kWh' });
      if (p.warranty_years) specs.push({ k: 'Warranty', v: p.warranty_years + ' yrs' });
      if (p.efficiency) specs.push({ k: 'Efficiency', v: p.efficiency + '%' });
      if (p.dimensions) specs.push({ k: 'Dimensions', v: p.dimensions });
      if (p.weight_kg) specs.push({ k: 'Weight', v: p.weight_kg + 'kg' });
      if (p.supplier_ref) specs.push({ k: 'SKU', v: p.supplier_ref });
      // Add tech_specs_json entries if we have room
      for (const [k, v] of Object.entries(techSpecs)) {
        if (specs.length >= 5) break;
        specs.push({ k, v: String(v) });
      }
      const highlightSpecs = specs.slice(0, 5);
      return `
      <div class="prod-card-v2">
        <div class="prod-card-img-wrap">
          <img src="${esc(p.image || 'img/panel-array.jpg')}" alt="${esc(p.brand)} ${esc(p.model)}" class="prod-card-img" loading="lazy" onerror="this.onerror=null;this.src='img/panel-array.jpg'">
          <span class="prod-card-ribbon">${catLabels[p.category] || p.category}</span>
        </div>
        <div class="prod-card-body">
          <h3 class="prod-card-title">${esc(p.brand)} ${esc(p.model)}</h3>
          <p class="prod-card-desc">${esc(p.description || p.spec || '')}</p>
          ${highlightSpecs.length ? `<div class="prod-card-specs">${highlightSpecs.map(s => `<div class="pcs-row"><span class="pcs-k">${esc(s.k)}</span><span class="pcs-v">${esc(s.v)}</span></div>`).join('')}</div>` : ''}
          <div class="prod-card-footer">
            <span class="prod-card-price">$${(+p.price || 0).toLocaleString()}</span>
            <div class="prod-card-btns">
              <a href="contact.html" class="prod-btn prod-btn-buy">Buy Now</a>
              <a href="sizing.html" class="prod-btn prod-btn-quote">Get a Quote</a>
            </div>
          </div>
        </div>
      </div>`;
    }).join('');
    initProdCarousel();
  }
})();

// ---------- hero slider ----------
let _heroSlides = [];
let _heroIndex = 0;
let _heroTimer = null;

function parseHeroSlides(jsonStr) {
  try { const arr = JSON.parse(jsonStr || '[]'); return Array.isArray(arr) ? arr : []; } catch { return []; }
}

function initHeroSlider(jsonStr) {
  _heroSlides = parseHeroSlides(jsonStr);
  if (!_heroSlides.length) return;
  _heroIndex = 0;
  renderHeroSlide();
  renderHeroDots();
  startHeroAutoPlay();
}

function renderHeroSlide() {
  const s = _heroSlides[_heroIndex];
  if (!s) return;
  const eyebrow = document.getElementById('heroEyebrow');
  const title = document.getElementById('heroTitle');
  const body = document.getElementById('heroBody');
  const ctas = document.getElementById('heroCtas');
  const img = document.getElementById('heroImage');
  if (eyebrow) eyebrow.textContent = s.eyebrow || '';
  if (title) title.innerHTML = `${esc(s.title || '')} <span class="text-sola-400">${esc(s.titleAccent || '')}</span>`;
  if (body) body.textContent = s.body || '';
  if (ctas) {
    ctas.innerHTML = (s.ctas || []).map(c => c.text && c.href
      ? `<a href="${esc(c.href)}" class="btn ${c.primary ? 'btn-primary' : 'btn-ghost'} !px-6 !py-2.5 !text-sm">${esc(c.text)}</a>`
      : '').join('');
  }
  if (img) { img.src = s.image || 'img/hero-solar.jpg'; img.alt = s.eyebrow || 'Solabliss'; }
  document.querySelectorAll('#heroDots .hero-dot').forEach((d, i) => d.classList.toggle('active', i === _heroIndex));
}

function renderHeroDots() {
  const dots = document.getElementById('heroDots');
  if (!dots) return;
  dots.innerHTML = _heroSlides.map((_, i) =>
    `<button class="hero-dot ${i === _heroIndex ? 'active' : ''}" onclick="goToHeroSlide(${i})" aria-label="Slide ${i + 1}"></button>`
  ).join('');
}

function goToHeroSlide(i) {
  _heroIndex = i;
  renderHeroSlide();
  renderHeroDots();
  resetHeroTimer();
}

function nextHeroSlide() {
  _heroIndex = (_heroIndex + 1) % _heroSlides.length;
  renderHeroSlide();
  renderHeroDots();
}

function startHeroAutoPlay() {
  stopHeroAutoPlay();
  _heroTimer = setInterval(nextHeroSlide, 6000);
}

function stopHeroAutoPlay() {
  if (_heroTimer) { clearInterval(_heroTimer); _heroTimer = null; }
}

function resetHeroTimer() {
  stopHeroAutoPlay();
  startHeroAutoPlay();
}

// ---------- services carousel ----------
function svcScroll(dir) {
  const track = document.getElementById('svcTrack');
  if (!track) return;
  const card = track.querySelector('.svc');
  const step = card ? card.offsetWidth + 20 : 320;
  track.scrollBy({ left: dir * step, behavior: 'smooth' });
}

// swipe support + arrow state
(function initSvcCarousel() {
  const track = document.getElementById('svcTrack');
  const left = document.querySelector('.svc-arrow-left');
  const right = document.querySelector('.svc-arrow-right');
  if (!track) return;

  function updateArrows() {
    if (!left || !right) return;
    left.disabled = track.scrollLeft <= 4;
    right.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 4;
  }

  track.addEventListener('scroll', updateArrows, { passive: true });
  window.addEventListener('resize', updateArrows);
  updateArrows();

  // touch swipe
  let startX = 0, startY = 0, tracking = false;
  track.addEventListener('touchstart', e => {
    startX = e.touches[0].clientX; startY = e.touches[0].clientY; tracking = true;
  }, { passive: true });
  track.addEventListener('touchmove', e => {
    if (!tracking) return;
    const dx = e.touches[0].clientX - startX;
    const dy = e.touches[0].clientY - startY;
    if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 30) {
      e.preventDefault();
    }
  }, { passive: false });
  track.addEventListener('touchend', e => {
    if (!tracking) return;
    tracking = false;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) svcScroll(dx < 0 ? 1 : -1);
  }, { passive: true });
})();

// ---------- interactive solar diagram ----------
let _solarStep = 0;
let _solarPlaying = true;
let _solarTimer = null;
let _solarProgressTimer = null;
const SOLAR_STEP_DURATION = 5000; // 5s per step

function selectSolarStep(i) {
  _solarStep = i;
  updateSolarUI();
  resetSolarAutoPlay();
}

function updateSolarUI() {
  // highlight diagram nodes
  document.querySelectorAll('.sd-node').forEach((n, idx) => {
    n.classList.toggle('active', idx === _solarStep);
  });
  // highlight flow lines up to current step
  for (let i = 0; i < 4; i++) {
    const flow = document.getElementById('sdFlow' + (i + 1));
    if (flow) flow.classList.toggle('active', i <= _solarStep);
  }
  // highlight step cards
  document.querySelectorAll('.solar-step').forEach((s, idx) => {
    s.classList.toggle('active', idx === _solarStep);
  });
}

function nextSolarStep() {
  _solarStep = (_solarStep + 1) % 4;
  updateSolarUI();
}

function startSolarAutoPlay() {
  stopSolarAutoPlay();
  _solarPlaying = true;
  updateSolarPlayBtn();
  // progress bar animation
  const bar = document.getElementById('solarProgressBar');
  if (bar) {
    bar.style.transition = 'none';
    bar.style.width = '0%';
    void bar.offsetWidth; // reflow
    bar.style.transition = `width ${SOLAR_STEP_DURATION}ms linear`;
    bar.style.width = '100%';
  }
  _solarTimer = setTimeout(() => {
    nextSolarStep();
    if (_solarPlaying) startSolarAutoPlay();
  }, SOLAR_STEP_DURATION);
}

function stopSolarAutoPlay() {
  if (_solarTimer) { clearTimeout(_solarTimer); _solarTimer = null; }
  if (_solarProgressTimer) { clearInterval(_solarProgressTimer); _solarProgressTimer = null; }
  _solarPlaying = false;
  updateSolarPlayBtn();
  const bar = document.getElementById('solarProgressBar');
  if (bar) bar.style.width = '0%';
}

function toggleSolarAutoPlay() {
  if (_solarPlaying) {
    stopSolarAutoPlay();
  } else {
    startSolarAutoPlay();
  }
}

function updateSolarPlayBtn() {
  const btn = document.getElementById('solarPlayBtn');
  if (btn) btn.textContent = _solarPlaying ? '⏸ Pause auto-play' : '▶ Play auto-play';
}

function resetSolarAutoPlay() {
  if (_solarPlaying) startSolarAutoPlay();
}

// init on load
updateSolarUI();
startSolarAutoPlay();

// ---------- projects carousel ----------
function projScroll(dir) {
  const track = document.getElementById('projTrack');
  if (!track) return;
  const card = track.querySelector('.proj-card');
  const step = card ? card.offsetWidth + 20 : 340;
  track.scrollBy({ left: dir * step, behavior: 'smooth' });
}

function initProjCarousel() {
  const track = document.getElementById('projTrack');
  const left = document.querySelector('.proj-arrow-left');
  const right = document.querySelector('.proj-arrow-right');
  if (!track) return;

  function updateArrows() {
    if (!left || !right) return;
    left.disabled = track.scrollLeft <= 4;
    right.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 4;
  }

  track.addEventListener('scroll', updateArrows, { passive: true });
  window.addEventListener('resize', updateArrows);
  updateArrows();

  // touch swipe
  let startX = 0, startY = 0, tracking = false;
  track.addEventListener('touchstart', e => {
    startX = e.touches[0].clientX; startY = e.touches[0].clientY; tracking = true;
  }, { passive: true });
  track.addEventListener('touchmove', e => {
    if (!tracking) return;
    const dx = e.touches[0].clientX - startX;
    const dy = e.touches[0].clientY - startY;
    if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 30) e.preventDefault();
  }, { passive: false });
  track.addEventListener('touchend', e => {
    if (!tracking) return;
    tracking = false;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) projScroll(dx < 0 ? 1 : -1);
  }, { passive: true });
}

// ---------- products carousel ----------
function prodScroll(dir) {
  const track = document.getElementById('prodTrack');
  if (!track) return;
  const card = track.querySelector('.prod-card');
  const step = card ? card.offsetWidth + 20 : 260;
  track.scrollBy({ left: dir * step, behavior: 'smooth' });
}

function initProdCarousel() {
  const track = document.getElementById('prodTrack');
  const left = document.querySelector('.prod-arrow-left');
  const right = document.querySelector('.prod-arrow-right');
  if (!track) return;

  function updateArrows() {
    if (!left || !right) return;
    left.disabled = track.scrollLeft <= 4;
    right.disabled = track.scrollLeft >= track.scrollWidth - track.clientWidth - 4;
  }

  track.addEventListener('scroll', updateArrows, { passive: true });
  window.addEventListener('resize', updateArrows);
  updateArrows();

  // touch swipe
  let startX = 0, startY = 0, tracking = false;
  track.addEventListener('touchstart', e => {
    startX = e.touches[0].clientX; startY = e.touches[0].clientY; tracking = true;
  }, { passive: true });
  track.addEventListener('touchmove', e => {
    if (!tracking) return;
    const dx = e.touches[0].clientX - startX;
    const dy = e.touches[0].clientY - startY;
    if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 30) e.preventDefault();
  }, { passive: false });
  track.addEventListener('touchend', e => {
    if (!tracking) return;
    tracking = false;
    const dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 50) prodScroll(dx < 0 ? 1 : -1);
  }, { passive: true });
}
