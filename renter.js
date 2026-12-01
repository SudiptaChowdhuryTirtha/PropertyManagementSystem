let listings = [];
let favorites = new Set();
let appointments = [];
let currentUser = null;

const $ = (id) => document.getElementById(id);
const pageMessage = $('page-message');

function showSection(sectionId) {
  document.querySelectorAll('.section').forEach((section) => section.classList.toggle('hidden', section.id !== sectionId));
  document.querySelectorAll('[data-section]').forEach((button) => {
    const active = button.dataset.section === sectionId;
    button.classList.toggle('active', active);
    button.setAttribute('aria-current', active ? 'page' : 'false');
  });
  if (sectionId === 'favorites') renderFavorites();
  if (sectionId === 'appointments') renderAppointments();
}

function propertyActions(property) {
  const id = Number(property.id);
  const isSaved = favorites.has(id);
  return `<button type="button" class="${isSaved ? 'danger-btn' : 'secondary-btn'}" data-favorite="${id}" aria-pressed="${isSaved}">${isSaved ? '♥ Saved' : '♡ Save'}</button> <button type="button" class="primary-btn" data-book="${id}">Book visit</button>`;
}

function renderProperties() {
  const query = $('search').value.trim().toLowerCase();
  const maxRent = Number($('max-rent').value) || Infinity;
  const filtered = listings.filter((property) => `${property.title} ${property.location}`.toLowerCase().includes(query) && Number(property.price) <= maxRent);
  $('property-list').innerHTML = filtered.length
    ? filtered.map((property) => PropertyApp.card(property, propertyActions(property))).join('')
    : '<p class="empty-state">No homes match your search. Try another location or rent range.</p>';
}

function renderFavorites() {
  const savedProperties = listings.filter((property) => favorites.has(Number(property.id)));
  $('favorite-list').innerHTML = savedProperties.length
    ? savedProperties.map((property) => PropertyApp.card(property, propertyActions(property))).join('')
    : '<p class="empty-state">No saved homes yet. Browse listings and tap Save.</p>';
  $('fav-count').textContent = String(favorites.size);
}

function renderAppointments() {
  $('appointment-rows').innerHTML = appointments.map((appointment) => {
    const status = PropertyApp.escape(appointment.status || 'Pending');
    return `<tr><td><strong>${PropertyApp.escape(appointment.property)}</strong></td><td>${PropertyApp.escape(appointment.date)}</td><td>${PropertyApp.escape(appointment.time)}</td><td>${PropertyApp.escape(appointment.note || '—')}</td><td><span class="status ${status.toLowerCase()}">${status}</span></td></tr>`;
  }).join('');
  $('appointment-empty').classList.toggle('hidden', appointments.length > 0);
  $('appt-count').textContent = String(appointments.length);
  $('pending-count').textContent = String(appointments.filter((a) => a.status === 'Pending').length);
}

function displayError(error, element = pageMessage) {
  PropertyApp.message(element, error.message || 'Something went wrong.', true);
}

async function reloadAppointments() {
  const result = await PropertyApp.request('appointments');
  appointments = Array.isArray(result.appointments) ? result.appointments : [];
  renderAppointments();
}

// Delegated handlers keep working when a property card is refreshed or filtered.
document.addEventListener('click', async (event) => {
  const favoriteButton = event.target.closest('[data-favorite]');
  const bookButton = event.target.closest('[data-book]');
  if (!favoriteButton && !bookButton) return;
  try {
    if (favoriteButton) {
      const propertyId = Number(favoriteButton.dataset.favorite);
      const result = await PropertyApp.request('favorites', { method: 'POST', body: { property_id: propertyId } });
      if (result.saved) favorites.add(propertyId);
      else favorites.delete(propertyId);
      renderProperties();
      renderFavorites();
    }
    if (bookButton) {
      $('property-id').value = bookButton.dataset.book;
      showSection('book');
      $('visit-date').focus();
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }
  } catch (error) { displayError(error); }
});

document.querySelectorAll('[data-section]').forEach((button) => button.addEventListener('click', () => showSection(button.dataset.section)));
document.querySelectorAll('[data-go]').forEach((card) => card.addEventListener('click', () => showSection(card.dataset.go)));
document.querySelector('.logout').addEventListener('click', (event) => { event.preventDefault(); PropertyApp.logout(); });
$('search').addEventListener('input', renderProperties);
$('max-rent').addEventListener('change', renderProperties);
$('note').addEventListener('input', () => { $('note-count').textContent = `${$('note').value.length} / 100 characters`; });

$('booking-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const message = $('booking-message');
  try {
    await PropertyApp.request('appointments', { method: 'POST', body: {
      property_id: Number($('property-id').value), date: $('visit-date').value,
      time: $('visit-time').value, note: $('note').value.trim()
    }});
    PropertyApp.message(message, 'Your visit request has been sent.');
    event.currentTarget.reset();
    $('note-count').textContent = '0 / 100 characters';
    await reloadAppointments();
  } catch (error) { displayError(error, message); }
});

async function initializeRenterPage() {
  try {
    currentUser = await PropertyApp.currentUser();
    if (!currentUser) { location.href = 'LOGIN/login.html?redirect=../renter.html'; return; }
    if (currentUser.role !== 'renter') { location.href = currentUser.role === 'admin' ? 'ADMIN/admin.html' : 'OWNER/owner.html'; return; }
    $('welcome-name').textContent = currentUser.name || 'Renter';

    // Load public properties first, so a favorites/appointments problem cannot hide the listings.
    const propertyResult = await PropertyApp.request('properties');
    listings = Array.isArray(propertyResult.properties) ? propertyResult.properties : [];
    $('property-id').innerHTML = '<option value="">Choose a home</option>' + listings.map((property) =>
      `<option value="${Number(property.id)}">${PropertyApp.escape(property.title)} — ${PropertyApp.escape(property.location)}</option>`
    ).join('');
    renderProperties();

    const results = await Promise.allSettled([PropertyApp.request('favorites'), PropertyApp.request('appointments')]);
    if (results[0].status === 'fulfilled') favorites = new Set((results[0].value.favorites || []).map(Number));
    else displayError(new Error(`Homes loaded, but favorites could not load: ${results[0].reason.message}`));
    if (results[1].status === 'fulfilled') appointments = Array.isArray(results[1].value.appointments) ? results[1].value.appointments : [];
    else displayError(new Error(`Homes loaded, but visit requests could not load: ${results[1].reason.message}`));
    renderProperties();
    renderFavorites();
    renderAppointments();
  } catch (error) {
    displayError(error);
    if (!listings.length) $('property-list').innerHTML = `<p class="empty-state">Could not load homes. ${PropertyApp.escape(error.message)}</p>`;
  }
}

initializeRenterPage();
