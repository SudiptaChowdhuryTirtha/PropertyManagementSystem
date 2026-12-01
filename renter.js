let listings = [];
let favorites = new Set();
let appointments = [];
let currentUser = null;

const $ = (id) => document.getElementById(id);
const pageMessage = $('page-message');

function showSection(sectionId) {
  document.querySelectorAll('.section').forEach((section) => {
    section.classList.toggle('hidden', section.id !== sectionId);
  });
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
  return `<button type="button" class="${isSaved ? 'danger-btn' : 'secondary-btn'}" data-favorite="${id}" aria-pressed="${isSaved}">${isSaved ? '♥ Saved' : '♡ Save'}</button>
    <button type="button" class="primary-btn" data-book="${id}">Book visit</button>`;
}

function renderProperties() {
  const query = $('search').value.trim().toLowerCase();
  const maxRent = Number($('max-rent').value) || Infinity;
  const filtered = listings.filter((property) => {
    const matchesText = `${property.title} ${property.location}`.toLowerCase().includes(query);
    return matchesText && Number(property.price) <= maxRent;
  });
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
    return `<tr>
      <td><strong>${PropertyApp.escape(appointment.property)}</strong></td>
      <td>${PropertyApp.escape(appointment.date)}</td>
      <td>${PropertyApp.escape(appointment.time)}</td>
      <td>${PropertyApp.escape(appointment.note || '—')}</td>
      <td><span class="status ${status.toLowerCase()}">${status}</span></td>
    </tr>`;
  }).join('');
  $('appointment-empty').classList.toggle('hidden', appointments.length > 0);
  $('appt-count').textContent = String(appointments.length);
  $('pending-count').textContent = String(appointments.filter((a) => a.status === 'Pending').length);
}

function showApiError(error) {
  PropertyApp.message(pageMessage, `${error.message} Check that Apache is running and open this site through http://localhost.`, true);
  $('property-list').innerHTML = '<p class="empty-state">Could not load homes. Refresh the page after checking the PHP API.</p>';
}

async function reloadAppointments() {
  const result = await PropertyApp.request('appointments');
  appointments = Array.isArray(result.appointments) ? result.appointments : [];
  renderAppointments();
}

// Keep all renter actions delegated so they continue to work after filtering/re-rendering cards.
document.addEventListener('click', async (event) => {
  const favoriteButton = event.target.closest('[data-favorite]');
  const bookButton = event.target.closest('[data-book]');
  if (!favoriteButton && !bookButton) return;

  try {
    if (favoriteButton) {
      const propertyId = Number(favoriteButton.dataset.favorite);
      const result = await PropertyApp.request('favorites', {
        method: 'POST',
        body: { property_id: propertyId }
      });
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
  } catch (error) {
    PropertyApp.message(pageMessage, error.message, true);
  }
});

document.querySelectorAll('[data-section]').forEach((button) => {
  button.addEventListener('click', () => showSection(button.dataset.section));
});
document.querySelectorAll('[data-go]').forEach((card) => {
  card.addEventListener('click', () => showSection(card.dataset.go));
});
document.querySelector('.logout').addEventListener('click', (event) => {
  event.preventDefault();
  PropertyApp.logout();
});
$('search').addEventListener('input', renderProperties);
$('max-rent').addEventListener('change', renderProperties);
$('note').addEventListener('input', () => {
  $('note-count').textContent = `${$('note').value.length} / 100 characters`;
});

$('booking-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const message = $('booking-message');
  try {
    await PropertyApp.request('appointments', {
      method: 'POST',
      body: {
        property_id: Number($('property-id').value),
        date: $('visit-date').value,
        time: $('visit-time').value,
        note: $('note').value.trim()
      }
    });
    PropertyApp.message(message, 'Your visit request has been sent.');
    event.currentTarget.reset();
    $('note-count').textContent = '0 / 100 characters';
    await reloadAppointments();
  } catch (error) {
    PropertyApp.message(message, error.message, true);
  }
});

async function initializeRenterPage() {
  try {
    currentUser = await PropertyApp.currentUser();
    if (!currentUser) {
      location.href = 'LOGIN/login.html?redirect=../renter.html';
      return;
    }
    if (currentUser.role !== 'renter') {
      location.href = currentUser.role === 'admin' ? 'ADMIN/admin.html' : 'OWNER/owner.html';
      return;
    }

    $('welcome-name').textContent = currentUser.name || 'Renter';
    const [propertyResult, favoriteResult, appointmentResult] = await Promise.all([
      PropertyApp.request('properties'),
      PropertyApp.request('favorites'),
      PropertyApp.request('appointments')
    ]);

    listings = Array.isArray(propertyResult.properties) ? propertyResult.properties : [];
    favorites = new Set((favoriteResult.favorites || []).map(Number));
    appointments = Array.isArray(appointmentResult.appointments) ? appointmentResult.appointments : [];

    $('property-id').innerHTML = '<option value="">Choose a home</option>' + listings.map((property) =>
      `<option value="${Number(property.id)}">${PropertyApp.escape(property.title)} — ${PropertyApp.escape(property.location)}</option>`
    ).join('');

    renderProperties();
    renderFavorites();
    renderAppointments();
  } catch (error) {
    showApiError(error);
  }
}

initializeRenterPage();
