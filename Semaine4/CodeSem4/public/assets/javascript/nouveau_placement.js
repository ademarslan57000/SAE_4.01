function spawnGroupes() {
  const promoSelect = document.getElementById("id_promo");
  const promoId = promoSelect.value;
  const blocGroupe = document.getElementById("bloc_groupe");
  const groupeSelect = document.getElementById("id_groupe");
  const blocSalle = document.getElementById("bloc_salle");
  const optAll = document.getElementById("opt-toute-promo");

  document.getElementById("id_salle").value = "";
  document.getElementById("bloc_bouton").classList.add("hidden", "opacity-0");

  if (promoId) {
    const optionChoisie = promoSelect.options[promoSelect.selectedIndex];
    const nbTotal = optionChoisie.getAttribute("data-nb");
    optAll.textContent = `🎓 Toute la promotion (${nbTotal} étudiants)`;

    blocGroupe.classList.remove("hidden");
    setTimeout(() => blocGroupe.classList.remove("opacity-0"), 10);

    Array.from(groupeSelect.options).forEach((opt) => {
      if (opt.value === "all") {
        opt.style.display = "";
      } else if (opt.getAttribute("data-promo") === promoId) {
        opt.style.display = "";
      } else {
        opt.style.display = "none";
      }
    });

    groupeSelect.value = "all";

    blocSalle.classList.remove("hidden");
    setTimeout(() => blocSalle.classList.remove("opacity-0"), 10);
  } else {
    blocGroupe.classList.add("hidden", "opacity-0");
    blocSalle.classList.add("hidden", "opacity-0");
    groupeSelect.value = "";
  }
}

function spawnBouton() {
  const salleId = document.getElementById("id_salle").value;
  const blocBouton = document.getElementById("bloc_bouton");

  if (salleId) {
    blocBouton.classList.remove("hidden");
    setTimeout(() => blocBouton.classList.remove("opacity-0"), 10);
  } else {
    blocBouton.classList.add("hidden", "opacity-0");
  }
}
