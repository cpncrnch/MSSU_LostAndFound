/*
Command Line Vets
Brian Brown, S00709110
Zach Solomon,
Dr. Bhavana Bhardwaj
CIS 0340 Website Administration II
M, W 10:00 - 10:50 a.m.

Browser stand-in for the campus police database.
Property-room items are stored in the browser.
*/

var HELD_KEY = "mssuPoliceHeld";

var seedHeld = [
  { officer: "Desk log", description: "Black backpack", dateFound: "2026-09-28", location: "Spiva Library", notes: "In property room" },
  { officer: "Desk log", description: "Gold earbud case", dateFound: "2026-09-29", location: "Billingsly Student Center", notes: "In property room" },
  { officer: "Desk log", description: "Residence keys", dateFound: "2026-09-30", location: "Hearnes Hall", notes: "In property room" },
  { officer: "Desk log", description: "Green hoodie", dateFound: "2026-10-01", location: "Leggett & Platt Athletic Center", notes: "In property room" },
  { officer: "Desk log", description: "Calculator", dateFound: "2026-10-01", location: "Reynolds Hall", notes: "In property room" }
];

function readRows(key) {
  try {
    return JSON.parse(localStorage.getItem(key)) || [];
  } catch (err) {
    return [];
  }
}

function writeRows(key, rows) {
  localStorage.setItem(key, JSON.stringify(rows));
}

function ensureHeldSeed() {
  if (!readRows(HELD_KEY).length) {
    writeRows(HELD_KEY, seedHeld);
  }
}

function formValues(form) {
  var data = {};
  var fields = new FormData(form);
  fields.forEach(function (value, key) {
    data[key] = String(value).trim();
  });
  return data;
}

function showResults(rows) {
  var box = document.getElementById("searchResults");
  if (!rows.length) {
    box.innerHTML = "<p>No items in possession matched that search.</p>";
    return;
  }

  var html = "<ol class=\"foundList\">";
  rows.forEach(function (item) {
    html += "<li>" +
      item.description + " — " +
      item.location + " — " +
      item.dateFound +
      " (logged by " + item.officer + ")" +
      "</li>";
  });
  html += "</ol>";
  box.innerHTML = html;
}

document.addEventListener("DOMContentLoaded", function () {
  ensureHeldSeed();
  showResults(readRows(HELD_KEY));

  var params = new URLSearchParams(window.location.search);
  var signedIn = params.get("officerName");
  if (signedIn) {
    var heldOfficer = document.getElementById("heldOfficer");
    if (heldOfficer) heldOfficer.value = signedIn;
  }

  document.getElementById("heldForm").addEventListener("submit", function (event) {
    event.preventDefault();
    var data = formValues(event.target);
    var item = {
      officer: data.heldOfficer,
      description: data.heldDescription,
      dateFound: data.heldDate,
      location: data.heldLocation,
      notes: data.heldNotes
    };
    var rows = readRows(HELD_KEY);
    rows.push(item);
    writeRows(HELD_KEY, rows);
    document.getElementById("heldStatus").textContent = "Item added to the possession log.";
    event.target.reset();
    if (signedIn) document.getElementById("heldOfficer").value = signedIn;
    showResults(rows);
  });

  document.getElementById("searchForm").addEventListener("submit", function (event) {
    event.preventDefault();
    var data = formValues(event.target);
    var text = (data.searchText || "").toLowerCase();
    var date = data.searchDate || "";
    var matches = readRows(HELD_KEY).filter(function (item) {
      var blob = (item.description + " " + item.location + " " + item.notes).toLowerCase();
      var textOk = !text || blob.indexOf(text) !== -1;
      var dateOk = !date || item.dateFound === date;
      return textOk && dateOk;
    });
    showResults(matches);
  });
});
