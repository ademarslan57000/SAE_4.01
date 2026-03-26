document.addEventListener("DOMContentLoaded", () => {
  let draggedCard = null;
  let sourceZone = null;

  const cards = document.querySelectorAll(".student-card");
  cards.forEach((card) => {
    card.addEventListener("dragstart", handleDragStart);
    card.addEventListener("dragend", handleDragEnd);
  });

  const zones = document.querySelectorAll(".drop-zone");
  zones.forEach((zone) => {
    zone.addEventListener("dragover", handleDragOver);
    zone.addEventListener("dragleave", handleDragLeave);
    zone.addEventListener("drop", handleDrop);
  });

  function handleDragStart(e) {
    draggedCard = this;
    sourceZone = this.closest(".drop-zone");
    setTimeout(() => this.classList.add("dragging"), 0);
    e.dataTransfer.effectAllowed = "move";
  }

  function handleDragEnd() {
    this.classList.remove("dragging");
    draggedCard = null;
    sourceZone = null;
    zones.forEach((zone) => zone.classList.remove("dragover"));
  }

  function handleDragOver(e) {
    e.preventDefault();
    if (!this.classList.contains("dragover")) {
      this.classList.add("dragover");
    }
  }

  function handleDragLeave() {
    this.classList.remove("dragover");
  }

  function handleDrop(e) {
    e.preventDefault();
    this.classList.remove("dragover");

    if (!draggedCard || this === sourceZone) return;

    const targetZone = this;
    targetZone.appendChild(draggedCard);

    sortCardsAlphabetically(targetZone);
    updateCount(sourceZone);
    updateCount(targetZone);

    const saveBtn = document.getElementById("save-form");
    saveBtn.classList.remove("hidden");
    setTimeout(() => {
      saveBtn.classList.remove("translate-y-10", "opacity-0");
      saveBtn.classList.add("translate-y-0", "opacity-100");
    }, 10);
  }

  function sortCardsAlphabetically(zone) {
    const cards = Array.from(zone.querySelectorAll(".student-card"));
    cards.sort((a, b) => {
      const nameA = a.querySelector("p").textContent.trim();
      const nameB = b.querySelector("p").textContent.trim();
      return nameA.localeCompare(nameB);
    });
    cards.forEach((card) => zone.appendChild(card));
  }

  function updateCount(zone) {
    const count = zone.querySelectorAll(".student-card").length;
    const countElement = zone.parentElement.querySelector(".student-count");
    if (countElement) countElement.textContent = count;

    let emptyMsg = zone.querySelector(".empty-message");
    if (count === 0) {
      if (!emptyMsg) {
        zone.insertAdjacentHTML(
          "beforeend",
          '<div class="text-center p-6 mt-4 text-slate-400 text-sm italic empty-message">Aucun étudiant.</div>',
        );
      }
    } else if (emptyMsg) {
      emptyMsg.remove();
    }
  }
});
function submitDisplacements() {
  let mouvements = [];

  document.querySelectorAll(".drop-zone").forEach((zone) => {
    const idGrp = zone.getAttribute("data-id-groupe");
    zone.querySelectorAll(".student-card").forEach((card) => {
      mouvements.push({
        id_etudiant: card.getAttribute("data-id-etudiant"),
        id_groupe: idGrp,
      });
    });
  });

  document.getElementById("mouvements-input").value =
    JSON.stringify(mouvements);
  document.getElementById("save-form").submit();
}


function openAddGroupModal() {
  const modal = document.getElementById("add-group-modal");
  const content = document.getElementById("add-group-modal-content");
  modal.classList.remove("hidden");
  modal.classList.add("flex");
  setTimeout(() => {
    content.classList.remove("scale-95", "opacity-0");
    content.classList.add("scale-100", "opacity-100");
  }, 10);
}
function closeAddGroupModal() {
  const modal = document.getElementById("add-group-modal");
  const content = document.getElementById("add-group-modal-content");
  content.classList.remove("scale-100", "opacity-100");
  content.classList.add("scale-95", "opacity-0");
  setTimeout(() => {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }, 200);
}

function openAddStudentModal(idGroupe) {
  document.getElementById("add-etu-id-groupe").value = idGroupe;
  const modal = document.getElementById("add-student-modal");
  const content = document.getElementById("add-student-modal-content");
  modal.classList.remove("hidden");
  modal.classList.add("flex");
  setTimeout(() => {
    content.classList.remove("scale-95", "opacity-0");
    content.classList.add("scale-100", "opacity-100");
  }, 10);
}
function closeAddStudentModal() {
  const modal = document.getElementById("add-student-modal");
  const content = document.getElementById("add-student-modal-content");
  content.classList.remove("scale-100", "opacity-100");
  content.classList.add("scale-95", "opacity-0");
  setTimeout(() => {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }, 200);
}

function openEditStudentModal(idEtudiant) {
  if (document.querySelector(".student-card.dragging")) return;

  fetch(`index.php?page=api_get_etudiant&id=${idEtudiant}`)
    .then((response) => response.json())
    .then((etu) => {
      document.getElementById("edit-etu-id").value = etu.id;
      document.getElementById("edit-etu-prenom").value = etu.prenom;
      document.getElementById("edit-etu-nom").value = etu.nom;
      document.getElementById("edit-etu-tt").checked = etu.tt == 1;
      document.getElementById("edit-etu-pmr").checked = etu.pmr == 1;

      const modal = document.getElementById("edit-student-modal");
      const content = document.getElementById("edit-student-modal-content");
      modal.classList.remove("hidden");
      modal.classList.add("flex");
      setTimeout(() => {
        content.classList.remove("scale-95", "opacity-0");
        content.classList.add("scale-100", "opacity-100");
      }, 10);
    })
    .catch((error) => console.error("Erreur:", error));
}

function closeEditStudentModal() {
  const modal = document.getElementById("edit-student-modal");
  const content = document.getElementById("edit-student-modal-content");
  content.classList.remove("scale-100", "opacity-100");
  content.classList.add("scale-95", "opacity-0");
  setTimeout(() => {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }, 200);
}

function openDeleteModal(url, itemName) {
  document.getElementById("delete-item-name").textContent = itemName;
  document.getElementById("delete-confirm-btn").href = url;
  document.getElementById("delete-modal").classList.remove("hidden");
  document.getElementById("delete-modal").classList.add("flex");
}

function closeDeleteModal() {
  document.getElementById("delete-modal").classList.add("hidden");
  document.getElementById("delete-modal").classList.remove("flex");
}

function openImportModal() {
  document.getElementById("import-modal").classList.remove("hidden");
  document.getElementById("import-modal").classList.add("flex");
}

function closeImportModal() {
  document.getElementById("import-modal").classList.add("hidden");
  document.getElementById("import-modal").classList.remove("flex");
}

function toggleEditGroup(id, isEditing) {
  document
    .getElementById("view_nom_groupe_" + id)
    .classList.toggle("hidden", isEditing);
  document
    .getElementById("view_count_groupe_" + id)
    .classList.toggle("hidden", isEditing);

  const inputNom = document.getElementById("edit_nom_groupe_" + id);
  inputNom.classList.toggle("hidden", !isEditing);

  const btnView = document.getElementById("btn_view_groupe_" + id);
  const btnEdit = document.getElementById("btn_edit_groupe_" + id);

  btnView.classList.toggle("hidden", isEditing);
  btnView.classList.toggle("flex", !isEditing);

  btnEdit.classList.toggle("hidden", !isEditing);
  btnEdit.classList.toggle("flex", isEditing);

  if (isEditing) {
    inputNom.focus();
    const val = inputNom.value;
    inputNom.value = "";
    inputNom.value = val;
  } else {
    inputNom.value = inputNom.defaultValue;
  }
}

document.addEventListener("keydown", function (e) {
  if (e.key === "Escape") {
    closeAddGroupModal();
    closeAddStudentModal();
    closeEditStudentModal();
    closeDeleteModal();
    closeImportModal();

    const openEdits = document.querySelectorAll(
      '[id^="btn_edit_groupe_"]:not(.hidden)',
    );
    openEdits.forEach(function (editDiv) {
      const id = editDiv.id.replace("btn_edit_groupe_", "");
      toggleEditGroup(id, false);
    });
  }
});
