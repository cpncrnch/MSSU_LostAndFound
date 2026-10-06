/*
Command Line Vets
Brian Brown, S00709110
Zach Solomon,
Dr. Bhavana Bhardwaj
CIS 0340 Website Administration II
M, W 10:00 - 10:50 a.m.

Browser stand-in for the individual found database.
Finder held items are stored in the browser.
*/

// Browser storage key
var FOUND_KEY = "mssuFoundReports";

// Read saved records
function readRows(key) {
  try {
    return JSON.parse(localStorage.getItem(key)) || [];
  } catch (err) {
    return [];
  }
}

// Save records
function writeRows(key, rows) {
  localStorage.setItem(key, JSON.stringify(rows));
}

// Collect and trim form values
function formValues(form) {
  var data = {};
  var fields = new FormData(form);

  fields.forEach(function (value, key) {
    data[key] = String(value).trim();
  });

  return data;
}

// Page setup
document.addEventListener("DOMContentLoaded", function () {
  var foundForm = document.getElementById("foundForm");

  // Found report submission
  foundForm.addEventListener("submit", function (event) {
    event.preventDefault();

    // Report fields
    var data = formValues(event.target);
    var report = {
      description: data.itemDescription,
      dateFound: data.dateFound,
      location: data.locationFound,
      notes: data.notes,
      itemLocation: data.itemLocation,
      contactName: data.contactName,
      contactEmail: data.contactEmail
    };

    // Append and save report
    var rows = readRows(FOUND_KEY);
    rows.push(report);
    writeRows(FOUND_KEY, rows);

    // Submission confirmation
    document.getElementById("foundStatus").textContent =
      "Found item report saved.";

    // Clear form
    event.target.reset();
  });
});

