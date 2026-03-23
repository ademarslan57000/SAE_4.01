function toggleEditPromo(id, isEditing) {
  document
    .getElementById("view_nom_promo_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("view_annee_promo_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("edit_nom_promo_" + id)
    .classList.toggle("hidden", !isEditing);
  document
    .getElementById("edit_annee_promo_" + id)
    .classList.toggle("hidden", !isEditing);
  document
    .getElementById("btn_view_promo_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("btn_edit_promo_" + id)
    .classList.toggle("hidden", !isEditing);
}
