/*
Command Line Vets
Zach Solomon
Brian Brown
CIS 0340 Website Administration II

found.js - Other inputs & report review only
PHP renders choices & handles ordinary POST submission
*/
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('foundForm');
  var category = document.getElementById('categoryFound');
  var location = document.getElementById('locationFound');
  var review = document.getElementById('foundReview');
  var preview = document.getElementById('reportPreview');
  var status = document.getElementById('foundStatus');

  // show & require Other input only when selected
  function showOther(select, boxId, inputId) {
    var other = select.value === '__other__';
    document.getElementById(boxId).hidden = !other;
    var input = document.getElementById(inputId);
    input.disabled = !other;
    input.required = other;
  }

  category.addEventListener('change', function () {
    showOther(category, 'otherCategoryBox', 'otherCategory');
  });
  location.addEventListener('change', function () {
    showOther(location, 'otherLocationBox', 'otherLocation');
  });

  // restore Other visibility when PHP redisplays invalid entry
  showOther(category, 'otherCategoryBox', 'otherCategory');
  showOther(location, 'otherLocationBox', 'otherLocation');

  // visible name for review, selected ID still submitted by form
  function selectedName(select, otherId) {
    if (select.value === '__other__') {
      return document.getElementById(otherId).value.trim();
    }
    return select.options[select.selectedIndex].text;
  }

  // browser validates required fields before submit event
  form.addEventListener('submit', function (event) {
    event.preventDefault(); // review before ordinary submission
    status.textContent = '';
    var holder = 'Finder';
    if (document.getElementById('policeItem').checked) {
      holder = 'Campus Police';
    }
    var fields = [
      ['Category', selectedName(category, 'otherCategory')],
      ['Item', form.elements.itemDescription.value.trim()],
      ['Date Found', form.elements.dateFound.value],
      ['Time Found', form.elements.timeFound.value || 'Not provided'],
      ['Location', selectedName(location, 'otherLocation')],
      ['Room / Specific Area', form.elements.locationDetails.value.trim() || 'Not provided'],
      ['Notes', form.elements.notes.value.trim() || 'None'],
      ['Property Holder', holder],
      ['Name', form.elements.contactFirstName.value.trim() + ' ' +
        form.elements.contactLastName.value.trim()],
      ['Email', form.elements.contactEmail.value.trim()]
    ];
    preview.innerHTML = ''; // clear previous review paragraphs
    fields.forEach(function (field) {
      var line = document.createElement('p');
      line.textContent = field[0] + ': ' + field[1];
      preview.appendChild(line);
    });
    review.showModal();
  });

  document.getElementById('cancelReport').addEventListener('click', function () {
    review.close();
    status.textContent = 'Submission canceled. Nothing saved.';
  });
  document.getElementById('editReport').addEventListener('click', function () {
    review.close();
    form.elements.itemDescription.focus();
  });

  document.getElementById('confirmReport').addEventListener('click', function () {
    // explicit validation before submit(), which skips submit event
    if (!form.reportValidity()) {
      review.close();
      return;
    }
    document.getElementById('confirmReport').disabled = true;
    // native form submission to action="found.php" method="post"
    form.submit();
  });
}); // end page setup
