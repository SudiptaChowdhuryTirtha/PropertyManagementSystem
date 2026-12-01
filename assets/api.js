window.PropertyApp = (() => {
  // Derive the API URL from this script so pages at the project root and in
  // nested folders use the same PHP endpoint.
  const scriptUrl = document.currentScript?.src || new URL('assets/api.js', location.href).href;
  const endpoint = new URL('../API/index.php', scriptUrl).toString();

  async function request(action, options = {}) {
    const method = options.method || 'GET';
    const url = `${endpoint}?action=${encodeURIComponent(action)}${options.query || ''}`;
    let response;
    try {
      response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: options.body ? { 'Content-Type': 'application/json' } : {},
        body: options.body ? JSON.stringify(options.body) : undefined
      });
    } catch (error) {
      throw new Error(`Could not reach the PHP API at ${url}. Start Apache and open this site through http://localhost (not Live Server or a file URL).`);
    }

    const responseText = await response.text();
    let data;
    try {
      data = JSON.parse(responseText);
    } catch {
      const preview = responseText.replace(/\s+/g, ' ').slice(0, 180);
      throw new Error(`The PHP API returned a non-JSON response (HTTP ${response.status}) at ${url}. Check Apache/PHP configuration. ${preview}`);
    }
    if (!response.ok) throw new Error(data.error || `API request failed with HTTP ${response.status} at ${url}.`);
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
