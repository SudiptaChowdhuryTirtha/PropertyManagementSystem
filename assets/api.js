window.PropertyApp = (() => {
  // Resolve the API relative to this script instead of the current page URL.
  // This works for nested pages (HOME, ADMIN, OWNER, LOGIN) and root-level renter.html.
  const scriptUrl = document.currentScript ? document.currentScript.src : new URL('assets/api.js', location.href).href;
  const endpoint = new URL('../API/index.php', scriptUrl).toString();
  async function request(action, options = {}) {
    const method = options.method || 'GET';
    const url = `${endpoint}?action=${encodeURIComponent(action)}${options.query || ''}`;
    const response = await fetch(url, {
      method,
      credentials: 'same-origin',
      headers: options.body ? { 'Content-Type': 'application/json' } : {},
      body: options.body ? JSON.stringify(options.body) : undefined
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(data.error || 'Request failed.');
    return data;
  }
  function escape(value) {
    return String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  }
  function image(path) {
    if (!path) return '';
    if (path.startsWith('HOME/')) return location.pathname.includes('/HOME/') ? path.slice(5) : (location.pathname.includes('/ADMIN/') || location.pathname.includes('/OWNER/') ? `../${path}` : path);
    return path;
  }
  async function currentUser() { return (await request('me')).user; }
  function card(p, actions = '') {
    return `<article class="property-card">${p.is_new ? '<span class="badge-new">New</span>' : ''}<img class="property-image" src="${escape(image(p.image))}" alt="${escape(p.title)}"><div class="card-body"><p class="card-price">${Number(p.price).toLocaleString()} Tk <span>/ month</span></p><h3 class="card-title">${escape(p.title)}</h3><p class="card-location">${escape(p.location)}</p><div class="card-meta"><span>🛏 ${escape(p.beds)} beds</span><span>🛁 ${escape(p.baths)} baths</span><span>📐 ${escape(p.area)} sqft</span></div>${p.description ? `<p class="card-description">${escape(p.description)}</p>` : ''}</div>${actions ? `<div class="card-actions">${actions}</div>` : ''}</article>`;
  }
  function message(element, text, error = false) { if (!element) return; element.textContent = text; element.className = `notice ${error ? 'notice-error' : 'notice-success'}`; element.hidden = !text; }
  async function logout() { try { await request('logout', {method:'POST', body:{}}); } finally { location.href = location.pathname.includes('/ADMIN/') || location.pathname.includes('/OWNER/') ? '../LOGIN/login.html' : 'LOGIN/login.html'; } }
  return { request, escape, image, currentUser, card, message, logout };
})();
