function toggleEditBat(id, showEdit) {
  const viewNom = document.getElementById("view_nom_" + id);
  const editNom = document.getElementById("edit_nom_" + id);
  const viewAd = document.getElementById("view_ad_" + id);
  const editAd = document.getElementById("edit_ad_" + id);
  const btnView = document.getElementById("btn_view_" + id);
  const btnEdit = document.getElementById("btn_edit_" + id);

  if (!viewNom || !editNom) return;

  if (showEdit) {
    viewNom.classList.add("hidden");
    viewAd.classList.add("hidden");
    btnView.classList.add("hidden");
    btnView.classList.remove("flex");

    editNom.classList.remove("hidden");
    editAd.classList.remove("hidden");
    btnEdit.classList.remove("hidden");
    btnEdit.classList.add("flex");
  } else {
    viewNom.classList.remove("hidden");
    viewAd.classList.remove("hidden");
    btnView.classList.remove("hidden");
    btnView.classList.add("flex");

    editNom.classList.add("hidden");
    editAd.classList.add("hidden");
    btnEdit.classList.add("hidden");
    btnEdit.classList.remove("flex");
  }
}
