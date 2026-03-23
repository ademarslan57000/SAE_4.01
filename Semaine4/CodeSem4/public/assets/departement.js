function toggleEditDpt(id, isEditing) {
  document
    .getElementById("view_nom_" + id)
    .classList.toggle("hidden", isEditing);

  let inputNom = document.getElementById("edit_nom_" + id);
  inputNom.classList.toggle("hidden", !isEditing);

  document
    .getElementById("btn_view_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("btn_edit_" + id)
    .classList.toggle("hidden", !isEditing);

  if (isEditing) {
    inputNom.focus();
  } else {
    inputNom.value = inputNom.defaultValue;
  }
}

document.addEventListener("keydown", function (event) {
  if (event.key === "Escape") {
    let openEdits = document.querySelectorAll('[id^="btn_edit_"]:not(.hidden)');
    openEdits.forEach(function (editDiv) {
      let id = editDiv.id.replace("btn_edit_", "");
      toggleEditDpt(id, false);
    });

    let activeElement = document.activeElement;
    let newNomInput = document.getElementById("new_nom");
    if (activeElement === newNomInput) {
      newNomInput.value = "";
      activeElement.blur();
    }
  }
});
