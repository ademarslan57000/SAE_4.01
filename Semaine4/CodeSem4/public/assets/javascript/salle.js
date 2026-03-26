function toggleEdit(id) {
  document.getElementById("view_nom_" + id).classList.add("hidden");
  document.getElementById("edit_nom_" + id).classList.remove("hidden");
  document.getElementById("view_bat_" + id).classList.add("hidden");
  document.getElementById("edit_bat_" + id).classList.remove("hidden");
  document.getElementById("view_etage_" + id).classList.add("hidden");
  document.getElementById("edit_etage_" + id).classList.remove("hidden");
  document.getElementById("view_capacite_" + id).classList.add("hidden");
  document.getElementById("edit_capacite_" + id).classList.remove("hidden");

  document.getElementById("btn_edit_" + id).classList.add("hidden");
  document.getElementById("btn_save_" + id).classList.remove("hidden");
  document.getElementById("btn_cancel_" + id).classList.remove("hidden");
}

function cancelEdit(id) {
  document.getElementById("edit_nom_" + id).value = document
    .getElementById("view_nom_" + id)
    .textContent.trim();
  document.getElementById("edit_etage_" + id).value = document
    .getElementById("view_etage_" + id)
    .textContent.trim();
  document.getElementById("edit_capacite_" + id).value = document
    .getElementById("view_capacite_" + id)
    .textContent.trim();

  document.getElementById("view_nom_" + id).classList.remove("hidden");
  document.getElementById("edit_nom_" + id).classList.add("hidden");
  document.getElementById("view_bat_" + id).classList.remove("hidden");
  document.getElementById("edit_bat_" + id).classList.add("hidden");
  document.getElementById("view_etage_" + id).classList.remove("hidden");
  document.getElementById("edit_etage_" + id).classList.add("hidden");
  document.getElementById("view_capacite_" + id).classList.remove("hidden");
  document.getElementById("edit_capacite_" + id).classList.add("hidden");

  document.getElementById("btn_edit_" + id).classList.remove("hidden");
  document.getElementById("btn_save_" + id).classList.add("hidden");
  document.getElementById("btn_cancel_" + id).classList.add("hidden");
}
