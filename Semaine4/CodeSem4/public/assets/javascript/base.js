document.addEventListener("DOMContentLoaded", function () {
  const btnGestion = document.getElementById("btn-gestion");
  const menuGestion = document.getElementById("menu-gestion");
  const chevronGestion = document.getElementById("chevron-gestion");

  if (btnGestion && menuGestion) {
    btnGestion.addEventListener("click", function () {
      menuGestion.classList.toggle("hidden");
      chevronGestion.classList.toggle("-rotate-180");
    });
  }
});

function openDeleteModal(url, itemName = "cet élément") {
  const modal = document.getElementById("custom-delete-modal");
  const content = document.getElementById("delete-modal-content");
  const btn = document.getElementById("delete-modal-btn");
  const msg = document.getElementById("delete-modal-message");
  msg.innerHTML = `Êtes-vous sûr de vouloir supprimer <strong>${itemName}</strong> ?<br>Cette action est irréversible.`;
  btn.href = url;
  modal.classList.remove("hidden");
  modal.classList.add("flex");
  setTimeout(() => {
    content.classList.remove("scale-95", "opacity-0");
    content.classList.add("scale-100", "opacity-100");
  }, 10);
}

function closeDeleteModal() {
  const modal = document.getElementById("custom-delete-modal");
  const content = document.getElementById("delete-modal-content");

  content.classList.remove("scale-100", "opacity-100");
  content.classList.add("scale-95", "opacity-0");

  setTimeout(() => {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }, 200);
}

function closeToast() {
  const toast = document.getElementById("toast-success");
  toast.classList.remove("translate-y-0", "opacity-100");
  toast.classList.add("-translate-y-10", "opacity-0");
  setTimeout(() => toast.classList.add("hidden"), 500);
}

document.addEventListener("DOMContentLoaded", () => {
  const urlParams = new URLSearchParams(globalThis.location.search);
  const successParam = urlParams.get("success");

  // On vérifie la présence du paramètre ET des éléments HTML dans base.html.twig
  const toast = document.getElementById("toast-success");
  const messageEl = document.getElementById("toast-success-message");

  if (successParam && toast && messageEl) {
    // Décodage du message URL (gère les + et les %XX)
    messageEl.textContent = decodeURIComponent(
      successParam.replace(/\+/g, " "),
    );

    // Affichage fluide
    toast.classList.remove("hidden");
    toast.classList.add("flex"); // Force le flex pour l'alignement icône/texte

    // Petit délai pour laisser le navigateur enregistrer le "display: flex" avant l'animation
    setTimeout(() => {
      toast.classList.remove("-translate-y-10", "opacity-0");
      toast.classList.add("translate-y-0", "opacity-100");
    }, 50);

    // Auto-fermeture après 3.5 secondes
    setTimeout(closeToast, 3500);

    // Nettoyage propre de l'URL (QualDev : l'utilisateur ne voit pas le succès au refresh)
    urlParams.delete("success");
    const newUrl =
      globalThis.location.pathname +
      (urlParams.toString() ? "?" + urlParams.toString() : "");
    globalThis.history.replaceState({}, "", newUrl);
  }
});
