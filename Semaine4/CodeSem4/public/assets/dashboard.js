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
