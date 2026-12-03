// Solabliss services page — submitLead() lives in app.js
document.getElementById('servicesGrid').innerHTML =
  SERVICES.map(s => `
  <div class="svc-card-v2">
    <div class="svc-card-img-wrap">
      <img src="${s.img}" alt="${s.title}" class="svc-card-img" loading="lazy" onerror="this.onerror=null;this.src='img/panel-array.jpg'">
      <div class="svc-card-icon">${s.icon}</div>
    </div>
    <div class="svc-card-body">
      <h3 class="svc-card-title">${s.title}</h3>
      <p class="svc-card-desc">${s.desc}</p>
      <a href="${s.link}" class="svc-card-btn">Get Started →</a>
    </div>
  </div>`).join('');
