// Solabliss products catalog
const $el = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const fmt = n => '$' + Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });

let allProducts = [];
let currentCategory = 'all';
let searchQuery = '';

async function loadProducts() {
  try {
    allProducts = await api('api/products.php');
    renderProducts();
  } catch (e) {
    // Static fallback for Vercel deployment
    allProducts = [
      { id: 1, category: 'panel', brand: 'Jinko Solar', model: 'Tiger Neo N-type', spec: '575W N-type Mono', capacity_w: 575, capacity_kwh: 0, price: 172, preferred: true, active: true, warranty_years: 25, efficiency: 22.5 },
      { id: 2, category: 'panel', brand: 'Longi', model: 'Hi-MO 6 LR5-72HPH-555M', spec: '555W Mono PERC', capacity_w: 555, capacity_kwh: 0, price: 178, preferred: false, active: true, warranty_years: 25, efficiency: 21.8 },
      { id: 3, category: 'panel', brand: 'Canadian Solar', model: 'TOPHiKu6', spec: '580W TOPCon', capacity_w: 580, capacity_kwh: 0, price: 185, preferred: false, active: true, warranty_years: 25, efficiency: 22.3 },
      { id: 4, category: 'inverter', brand: 'Growatt', model: 'SPF 5000 ES', spec: '5kVA 48V off-grid/hybrid', capacity_w: 5000, capacity_kwh: 0, price: 650, preferred: true, active: true, warranty_years: 5, efficiency: 95 },
      { id: 5, category: 'inverter', brand: 'Deye', model: 'SUN-8K-SG04LP3', spec: '8kW 48V hybrid', capacity_w: 8000, capacity_kwh: 0, price: 1650, preferred: true, active: true, warranty_years: 5, efficiency: 96 },
      { id: 6, category: 'battery', brand: 'Svolt', model: '5.12kWh', spec: '51.2V 100Ah LiFePO4', capacity_w: 0, capacity_kwh: 5.12, price: 980, preferred: true, active: true, warranty_years: 10 },
      { id: 7, category: 'battery', brand: 'Dyness', model: 'A48100', spec: '4.8kWh 48V rack', capacity_w: 0, capacity_kwh: 4.8, price: 1050, preferred: true, active: true, warranty_years: 10 },
      { id: 8, category: 'battery', brand: 'Pylontech', model: 'US5000', spec: '4.8kWh 48V rack', capacity_w: 0, capacity_kwh: 4.8, price: 1580, preferred: false, active: true, warranty_years: 10 },
      { id: 9, category: 'controller', brand: 'Victron', model: 'SmartSolar MPPT 100/50', spec: '50A MPPT', capacity_w: 0, capacity_kwh: 0, price: 380, preferred: true, active: true, warranty_years: 5 },
      { id: 10, category: 'controller', brand: 'SRNE', model: 'MC48100N15', spec: '100A MPPT', capacity_w: 0, capacity_kwh: 0, price: 260, preferred: false, active: true, warranty_years: 5 }
    ];
    renderProducts();
  }
}

function renderProducts() {
  const filtered = allProducts.filter(p => {
    const matchesCategory = currentCategory === 'all' || p.category === currentCategory;
    const matchesSearch = !searchQuery ||
      p.brand.toLowerCase().includes(searchQuery.toLowerCase()) ||
      p.model.toLowerCase().includes(searchQuery.toLowerCase()) ||
      (p.spec && p.spec.toLowerCase().includes(searchQuery.toLowerCase()));
    return matchesCategory && matchesSearch && p.active;
  });

  if (filtered.length === 0) {
    $el('productsGrid').innerHTML = '<p class="text-slate-500 col-span-full">No products found matching your criteria.</p>';
    return;
  }

  $el('productsGrid').innerHTML = filtered.map(p => {
    let techSpecs = {};
    try { techSpecs = p.tech_specs_json ? JSON.parse(p.tech_specs_json) : {}; } catch { }

    const catLabels = { panel: 'Solar Panel', inverter: 'Inverter', battery: 'Battery', controller: 'Controller', other: 'Accessory' };
    const specs = [];
    if (p.capacity_w) specs.push({ k: 'Power', v: (+p.capacity_w).toLocaleString() + 'W' });
    if (p.capacity_kwh) specs.push({ k: 'Energy', v: (+p.capacity_kwh).toFixed(1) + 'kWh' });
    if (p.warranty_years) specs.push({ k: 'Warranty', v: p.warranty_years + ' yrs' });
    if (p.efficiency) specs.push({ k: 'Efficiency', v: p.efficiency + '%' });
    if (p.dimensions) specs.push({ k: 'Dimensions', v: p.dimensions });
    if (p.weight_kg) specs.push({ k: 'Weight', v: p.weight_kg + 'kg' });
    if (p.supplier_ref) specs.push({ k: 'SKU', v: p.supplier_ref });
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
        ${p.preferred ? '<span class="prod-card-preferred">★ Preferred</span>' : ''}
      </div>
      <div class="prod-card-body">
        <h3 class="prod-card-title">${esc(p.brand)} ${esc(p.model)}</h3>
        <p class="prod-card-desc">${esc(p.description || p.spec || '')}</p>
        ${highlightSpecs.length ? `<div class="prod-card-specs">${highlightSpecs.map(s => `<div class="pcs-row"><span class="pcs-k">${esc(s.k)}</span><span class="pcs-v">${esc(s.v)}</span></div>`).join('')}</div>` : ''}
        <div class="prod-card-footer">
          <span class="prod-card-price">${fmt(p.price)}</span>
          <div class="prod-card-btns">
            <a href="contact.html" class="prod-btn prod-btn-buy">Buy Now</a>
            <a href="sizing.html" class="prod-btn prod-btn-quote">Get a Quote</a>
          </div>
        </div>
      </div>
    </div>
  `;
  }).join('');
}

// Category filtering
document.querySelectorAll('[data-cat]').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('[data-cat]').forEach(b => b.classList.remove('nav-active'));
    btn.classList.add('nav-active');
    currentCategory = btn.dataset.cat;
    renderProducts();
  });
});

// Search functionality
$el('searchInput').addEventListener('input', (e) => {
  searchQuery = e.target.value;
  renderProducts();
});

// Add pretty URL support
if (window.location.pathname === '/products') {
  document.querySelectorAll('a[href="products.html"]').forEach(a => a.href = '/products');
}

// Load products on page load
loadProducts();
