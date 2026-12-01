let allProperties = [];
const grid = document.getElementById('property-grid');
function renderHome() {
  const q = document.getElementById('location').value.trim().toLowerCase();
  const type = document.getElementById('property-type').value;
  const items = allProperties.filter(p => (!q || `${p.title} ${p.location}`.toLowerCase().includes(q)) && (type === 'any' || p.type === type));
  document.getElementById('listing-summary').textContent = `${items.length} homes match your search.`;
  grid.innerHTML = items.length ? items.map(p => PropertyApp.card(p, `<a class="primary-btn" href="../LOGIN/login.html">Book a visit</a>`)).join('') : '<p class="empty-state">No homes match those filters yet.</p>';
}
document.getElementById('search-form').addEventListener('submit', event => { event.preventDefault(); renderHome(); document.querySelector('.listings').scrollIntoView({behavior:'smooth'}); });
(async function init(){try{const data=await PropertyApp.request('properties');allProperties=data.properties;renderHome();}catch(e){grid.innerHTML=`<p class="empty-state">${PropertyApp.escape(e.message)} Start the PHP API to load listings.</p>`;}})();
