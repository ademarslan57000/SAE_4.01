function toggleEditBat(id, isEditing) {
  document
    .getElementById("view_nom_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("view_ad_" + id)
    .classList.toggle("hidden", isEditing);

  const inputNom = document.getElementById("edit_nom_" + id);
  const inputAd = document.getElementById("edit_ad_" + id);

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
    const openEdits = document.querySelectorAll('[id^="btn_edit_"]:not(.hidden)');
    openEdits.forEach(function (editDiv) {
      const id = editDiv.id.replace("btn_edit_", "");
      toggleEditBat(id, false);
    });

    const activeElement = document.activeElement;
    const newNomInput = document.getElementById("new_nom");
    const newAdInput = document.getElementById("new_ad");

    if (activeElement === newNomInput || activeElement === newAdInput) {
      if (newNomInput) newNomInput.value = "";
      if (newAdInput) newAdInput.value = "";
      activeElement.blur();
    }
  }
});
