function toggleEditBat(id, isEditing) {
  document
    .getElementById("view_nom_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("view_ad_" + id)
    .classList.toggle("hidden", isEditing);

  let inputNom = document.getElementById("edit_nom_" + id);
  let inputAd = document.getElementById("edit_ad_" + id);

  inputNom.classList.toggle("hidden", !isEditing);
  inputAd.classList.toggle("hidden", !isEditing);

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
    inputAd.value = inputAd.defaultValue;
  }
}

document.addEventListener("keydown", function (event) {
  if (event.key === "Escape") {
    let openEdits = document.querySelectorAll('[id^="btn_edit_"]:not(.hidden)');
    openEdits.forEach(function (editDiv) {
      let id = editDiv.id.replace("btn_edit_", "");
      toggleEditBat(id, false);
    });

    let activeElement = document.activeElement;
    let newNomInput = document.getElementById("new_nom");
    let newAdInput = document.getElementById("new_ad");

    if (activeElement === newNomInput || activeElement === newAdInput) {
      if (newNomInput) newNomInput.value = "";
      if (newAdInput) newAdInput.value = "";
      activeElement.blur();
    }
  }
});
