function toggleEditPromo(id, isEditing) {
  document
    .getElementById("view_nom_promo_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("view_annee_promo_" + id)
    .classList.toggle("hidden", isEditing);

  document
    .getElementById("view_dpt_promo_" + id)
    .classList.toggle("hidden", isEditing);

  document
    .getElementById("edit_dpt_promo_" + id)
    .classList.toggle("hidden", !isEditing);

  const inputNom = document.getElementById("edit_nom_promo_" + id);
  const inputAnnee = document.getElementById("edit_annee_promo_" + id);

  inputNom.classList.toggle("hidden", !isEditing);
  inputAnnee.classList.toggle("hidden", !isEditing);

  document
    .getElementById("btn_view_promo_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("btn_edit_promo_" + id)
    .classList.toggle("hidden", !isEditing);

  if (isEditing) {
    inputNom.focus();
  } else {
    inputNom.value = inputNom.defaultValue;
    inputAnnee.value = inputAnnee.defaultValue;
  }
}

document.addEventListener("keydown", function (event) {
  if (event.key === "Escape") {
    const openEdits = document.querySelectorAll(
      '[id^="btn_edit_promo_"]:not(.hidden)',
    );

    openEdits.forEach(function (editDiv) {
      const id = editDiv.id.replace("btn_edit_promo_", "");
      toggleEditPromo(id, false);
    });

    const activeElement = document.activeElement;
    const newNomInput = document.getElementById("new_nom");
    const newAnneeInput = document.getElementById("new_annee");

    if (activeElement === newNomInput || activeElement === newAnneeInput) {
      newNomInput.value = "";
      newAnneeInput.value = "2025";
      activeElement.blur();
    }
  }
});
