function countNote() {
  let note = document.getElementById("note");
  let counter = document.getElementById("noteCount");
  if (note === null) {
    return;
  }
  counter.innerHTML = note.value.length + " / 100 characters";
  if (note.value.length > 100) {
    counter.style.color = "red";
  } else {
    counter.style.color = "";
  }
}

countNote();
