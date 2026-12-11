// shared data: same localStorage keys as the login and admin pages
let user = JSON.parse(localStorage.getItem("user") || "null");
let renterName = "Renter";
if (user !== null && user.name !== "") {
  renterName = user.name;
}

// properties: the list saved by admin, or the starting list from HOME/property.js
let propertyList = JSON.parse(localStorage.getItem("properties") || "null");
if (propertyList === null) {
  propertyList = properties;
}

let favorites = JSON.parse(localStorage.getItem("favorites_" + renterName) || "[]");
let appointments = JSON.parse(localStorage.getItem("appointments") || "[]");

function saveFavorites() {
  localStorage.setItem("favorites_" + renterName, JSON.stringify(favorites));
}

function saveAppointments() {
  localStorage.setItem("appointments", JSON.stringify(appointments));
}

// ---------- PHP + MySQL (XAMPP) ----------
// When the page runs on XAMPP (http://localhost/...), data is saved in the database.
// When it is opened as a plain file, PHP cannot run, so it keeps using localStorage.
const API = "renter_php/";
let useServer = false;

function sendToServer(file, data, callback) {
  fetch(API + file, { method: "POST", body: new URLSearchParams(data) })
    .then(function (response) { return response.json(); })
    .then(callback)
    .catch(function () {
      callback({ ok: false, error: "Could not reach the server." });
    });
}

function loadFromServer() {
  fetch(API + "appointments.php?renter=" + encodeURIComponent(renterName))
    .then(function (response) { return response.json(); })
    .then(function (data) {
      if (data.ok) {
        useServer = true;
        appointments = [];
        for (const a of data.appointments) {
          a.renter = renterName;
          appointments.push(a);
        }
        renderAppointments();
        updateStats();
        loadFavoritesFromServer();
      }
    })
    .catch(function () {
      // no PHP server: stay with localStorage
    });
}

function loadFavoritesFromServer() {
  fetch(API + "favorites.php?renter=" + encodeURIComponent(renterName))
    .then(function (response) { return response.json(); })
    .then(function (data) {
      if (data.ok) {
        favorites = data.favorites;
        showProperties();
        showFavorites();
        updateStats();
      }
    })
    .catch(function () {});
}

let currentFilter = "All";

const sections = ["properties", "favorites", "book", "appointments"];
const statuses = ["All", "Pending", "Approved", "Rejected"];

function showSection(name) {
  for (const s of sections) {
    document.getElementById(s).style.display = "none";
    let tab = document.getElementById("tab-" + s);
    tab.style.color = "";
    tab.style.borderBottom = "";
  }
  document.getElementById(name).style.display = "block";
  let active = document.getElementById("tab-" + name);
  active.style.color = "#663399";
  active.style.borderBottom = "3px solid #663399";
}

function showProperties() {
  let search = document.getElementById("search").value.toLowerCase();
  let maxRent = document.getElementById("maxRent").value;
  let text = "";
  let found = 0;

  for (let i = 0; i < propertyList.length; i++) {
    let p = propertyList[i];
    let nameMatch = p.title.toLowerCase().indexOf(search) !== -1;
    let locationMatch = p.location.toLowerCase().indexOf(search) !== -1;
    let rentMatch = maxRent === "all" || p.price <= maxRent;

    if ((nameMatch || locationMatch) && rentMatch) {
      found++;

      let favText = "♡ Favorite";
      let favClass = "fav-btn";
      if (favorites.includes(p.id)) {
        favText = "Saved";
        favClass = "fav-btn saved";
      }

      text += "<div class='card'>" +
                "<span class='pill'>" + p.location + "</span>" +
                "<h3>" + p.title + "</h3>" +
                "<p class='details'>" + p.beds + " bed(s) · " + p.baths + " bath(s)</p>" +
                "<p class='rent'>" + p.price + " Tk <span class='per'>/ month</span></p>" +
                "<button class='" + favClass + "' onclick='toggleFavorite(" + i + ")'>" + favText + "</button>" +
                "<button onclick='bookProperty(" + i + ")'>Book Visit</button>" +
              "</div>";
    }
  }

  if (found === 0) {
    text = "<p class='hint'>No property matches your search.</p>";
  }
  document.getElementById("propertyList").innerHTML = text;
  document.getElementById("resultCount").innerHTML = found + " property(s) found";
}

function toggleFavorite(i) {
  let id = propertyList[i].id;
  let action = "add";

  if (favorites.includes(id)) {
    action = "remove";
    let newList = [];
    for (let j = 0; j < favorites.length; j++) {
      if (favorites[j] !== id) {
        newList.push(favorites[j]);
      }
    }
    favorites = newList;
  } else {
    favorites.push(id);
  }

  if (useServer) {
    sendToServer("favorites.php", { renter: renterName, property_id: id, action: action }, function () {});
  } else {
    saveFavorites();
  }

  showProperties();
  showFavorites();
  updateStats();
}

function showFavorites() {
  let text = "";
  for (let i = 0; i < propertyList.length; i++) {
    let p = propertyList[i];
    if (favorites.includes(p.id)) {
      text += "<div class='fav-item'>" +
                "<div>" +
                  "<h4>" + p.title + "</h4>" +
                  "<p>" + p.location + " · " + p.beds + " bed(s) · " + p.price + " Tk / month</p>" +
                "</div>" +
                "<div class='fav-actions'>" +
                  "<button onclick='bookProperty(" + i + ")'>Book Visit</button>" +
                  "<button class='remove-btn' onclick='toggleFavorite(" + i + ")'>Remove</button>" +
                "</div>" +
              "</div>";
    }
  }
  if (text === "") {
    text = "<div class='empty-box'>No favorites yet. Click ♡ Favorite on a property to save it here.</div>";
  }
  document.getElementById("favList").innerHTML = text;
}

function fillPropertySelect() {
  let text = "<option value=''>-- Select Property --</option>";
  for (let i = 0; i < propertyList.length; i++) {
    let p = propertyList[i];
    text += "<option value='" + i + "'>" + p.title + " (" + p.location + ")</option>";
  }
  document.getElementById("property").innerHTML = text;
}

function bookProperty(i) {
  document.getElementById("property").value = i;
  showSection("book");
  showMessage("Selected " + propertyList[i].title + ". Now pick a date and time.", "green");
}

function countNote() {
  let length = document.getElementById("note").value.length;
  let counter = document.getElementById("noteCount");
  counter.innerHTML = length + " / 100 characters";
  if (length > 100) {
    counter.style.color = "red";
  } else {
    counter.style.color = "";
  }
}

function showMessage(text, color) {
  let msg = document.getElementById("formMsg");
  msg.innerHTML = text;

  if (text === "") {
    msg.style.display = "none";
  } else if (color === "green") {
    msg.style.display = "block";
    msg.style.color = "#1e7b3c";
    msg.style.backgroundColor = "#e3f5e9";
  } else {
    msg.style.display = "block";
    msg.style.color = "#c0392b";
    msg.style.backgroundColor = "#fde8e8";
  }
}

function clearForm() {
  showMessage("", "");
  document.getElementById("property").style.border = "";
  document.getElementById("date").style.border = "";
  document.getElementById("time").style.border = "";
  document.getElementById("noteCount").innerHTML = "0 / 100 characters";
  document.getElementById("noteCount").style.color = "";
}

function bookAppointment() {
  let propertyBox = document.getElementById("property");
  let dateBox = document.getElementById("date");
  let timeBox = document.getElementById("time");
  let note = document.getElementById("note").value;

  propertyBox.style.border = "";
  dateBox.style.border = "";
  timeBox.style.border = "";

  let error = "";
  if (propertyBox.value === "") {
    error = "Please select a property.";
    propertyBox.style.border = "2px solid red";
  } else if (dateBox.value === "") {
    error = "Please pick a date.";
    dateBox.style.border = "2px solid red";
  } else if (timeBox.value === "") {
    error = "Please pick a time.";
    timeBox.style.border = "2px solid red";
  } else if (note.length > 100) {
    error = "Note must be 100 characters or less.";
  } else {
    let chosen = propertyList[propertyBox.value];
    for (const a of appointments) {
      if (a.renter === renterName && a.property_id === chosen.id && a.date === dateBox.value && a.time === timeBox.value) {
        error = "You already booked this property at this date and time.";
      }
    }
  }

  if (error !== "") {
    showMessage(error, "red");
    return false;
  }

  if (note === "") {
    note = "—";
  }
  let p = propertyList[propertyBox.value];
  let item = {
    renter: renterName,
    property_id: p.id,
    property: p.title,
    date: dateBox.value,
    time: timeBox.value,
    note: note,
    status: "Pending"
  };

  if (useServer) {
    // save in MySQL through book.php
    sendToServer("book.php", item, function (data) {
      if (data.ok) {
        finishBooking(item);
      } else {
        showMessage(data.error, "red");
      }
    });
  } else {
    finishBooking(item);
  }

  return false; // JavaScript sends the data, so the page does not reload
}

function finishBooking(item) {
  appointments.push(item);
  if (!useServer) {
    saveAppointments();
  }

  renderAppointments();
  updateStats();
  showMessage("Booked! " + item.property + " on " + item.date + " at " + item.time + " is now Pending.", "green");

  document.getElementById("property").value = "";
  document.getElementById("date").value = "";
  document.getElementById("time").value = "";
  document.getElementById("note").value = "";
  countNote();
}

function countStatus(status) {
  let count = 0;
  for (const a of appointments) {
    if (a.renter === renterName && (status === "All" || a.status === status)) {
      count++;
    }
  }
  return count;
}

function filterStatus(status) {
  currentFilter = status;
  renderAppointments();
}

function renderAppointments() {
  
  for (const s of statuses) {
    let btn = document.getElementById("filter-" + s);
    btn.innerHTML = s + " (" + countStatus(s) + ")";
    if (s === currentFilter) {
      btn.style.backgroundColor = "#663399";
      btn.style.color = "white";
    } else {
      btn.style.backgroundColor = "";
      btn.style.color = "";
    }
  }

  let text = "";
  for (const a of appointments) {
    if (a.renter === renterName && (currentFilter === "All" || a.status === currentFilter)) {
      text += "<tr>" +
                "<td><strong>" + a.property + "</strong></td>" +
                "<td>" + a.date + "</td>" +
                "<td>" + a.time + "</td>" +
                "<td>" + a.note + "</td>" +
                "<td><span class='status " + a.status.toLowerCase() + "'>" + a.status + "</span></td>" +
              "</tr>";
    }
  }
  document.getElementById("apptBody").innerHTML = text;

  if (text === "") {
    document.getElementById("noAppt").innerHTML = "No " + currentFilter.toLowerCase() + " appointments.";
  } else {
    document.getElementById("noAppt").innerHTML = "";
  }
}

function updateStats() {
  document.getElementById("favCount").innerHTML = favorites.length;
  document.getElementById("apptCount").innerHTML = countStatus("All");
  document.getElementById("pendingCount").innerHTML = countStatus("Pending");
}

document.getElementById("welcome").innerHTML = "Welcome back, " + renterName;
fillPropertySelect();
showProperties();
showFavorites();
renderAppointments();
updateStats();
showSection("properties");
loadFromServer();