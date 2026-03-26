function spawnGroupes() {
  const promoSelect = document.getElementById("id_promo");
  const promoId = promoSelect.value;
  const blocGroupe = document.getElementById("bloc_groupe");
  const blocSalle = document.getElementById("bloc_salle");
  const checkAll = document.getElementById("check_all_groupes");
  const labelAll = checkAll.nextElementSibling;
  const wrappers = document.querySelectorAll(".groupe-checkbox-wrapper");

  document.getElementById("id_salle").value = "";
  document.getElementById("bloc_bouton").classList.add("hidden", "opacity-0");
  if (typeof renderPlanSallePreview === "function") {
    renderPlanSallePreview("");
  }

  if (promoId) {
    const optionChoisie = promoSelect.options[promoSelect.selectedIndex];
    const nbTotal = optionChoisie.getAttribute("data-nb");
    labelAll.textContent = `Toute la promotion (${nbTotal} étudiants)`;

    blocGroupe.classList.remove("hidden");
    setTimeout(() => blocGroupe.classList.remove("opacity-0"), 10);

    wrappers.forEach((wrapper) => {
      const checkbox = wrapper.querySelector('input[type="checkbox"]');
      if (wrapper.getAttribute("data-promo") === promoId) {
        wrapper.style.display = "flex";
      } else {
        wrapper.style.display = "none";
        checkbox.checked = false;
      }
    });
    checkAll.checked = true;
    wrappers.forEach(
      (w) => (w.querySelector('input[type="checkbox"]').checked = false),
    );

    blocSalle.classList.remove("hidden");
    setTimeout(() => blocSalle.classList.remove("opacity-0"), 10);
  } else {
    blocGroupe.classList.add("hidden", "opacity-0");
    blocSalle.classList.add("hidden", "opacity-0");

    if (checkAll) checkAll.checked = false;
    wrappers.forEach(
      (w) => (w.querySelector('input[type="checkbox"]').checked = false),
    );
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

  renderPlanSallePreview(salleId);
}

function renderPlanSallePreview(salleId) {
  const blocPlan = document.getElementById("bloc_plan_salle");
  const planInfos = document.getElementById("plan_salle_infos");
  const planPreview = document.getElementById("plan_salle_preview");

  if (!blocPlan || !planInfos || !planPreview) return;

  if (!salleId) {
    blocPlan.classList.add("hidden", "opacity-0");
    planInfos.textContent = "";
    planPreview.innerHTML = "";
    return;
  }

  const siegesBySalle =
    globalThis.siegesBySalle && typeof globalThis.siegesBySalle === "object"
      ? globalThis.siegesBySalle
      : {};
  const sieges = Array.isArray(siegesBySalle[salleId])
    ? siegesBySalle[salleId]
    : [];

  if (sieges.length === 0) {
    planInfos.textContent =
      "Aucun plan enregistré pour cette salle. Configurez-la dans l'écran des salles.";
    planPreview.innerHTML = "";
    blocPlan.classList.remove("hidden");
    setTimeout(() => blocPlan.classList.remove("opacity-0"), 10);
    return;
  }

  let maxX = 0;
  let maxY = 0;
  const byCoord = new Map();

  sieges.forEach((s) => {
    const x = Number.parseInt(s.coord_x, 10);
    const y = Number.parseInt(s.coord_y, 10);
    const type = Number.parseInt(s.type_siege, 10);
    if (Number.isNaN(x) || Number.isNaN(y) || Number.isNaN(type)) return;

    if (x > maxX) maxX = x;
    if (y > maxY) maxY = y;
    byCoord.set(`${x}-${y}`, type);
  });

  const typeLabel = {
    0: "Couloir",
    1: "Normal",
    3: "PMR",
    4: "Tiers Temps",
  };

  const typeClass = {
    0: "bg-slate-200 border-slate-300 text-slate-600",
    1: "bg-green-500 border-green-600 text-white",
    3: "bg-orange-400 border-orange-500 text-white",
    4: "bg-purple-500 border-purple-600 text-white",
  };

  let html = '<table class="border-separate border-spacing-2">';
  for (let y = 0; y <= maxY; y++) {
    html += "<tr>";
    for (let x = 0; x <= maxX; x++) {
      const type = byCoord.has(`${x}-${y}`) ? byCoord.get(`${x}-${y}`) : 0;
      const label = typeLabel[type] || "Couloir";
      const css = typeClass[type] || typeClass[0];
      html += `<td class="w-16 h-10 border rounded text-[10px] font-semibold text-center ${css}" title="R${y + 1} - P${x + 1} : ${label}">${label}</td>`;
    }
    html += "</tr>";
  }
  html += "</table>";

  planInfos.textContent = `Dimensions : ${maxY + 1} rangs x ${maxX + 1} colonnes`;
  planPreview.innerHTML = html;

  blocPlan.classList.remove("hidden");
  setTimeout(() => blocPlan.classList.remove("opacity-0"), 10);
}

document.addEventListener("DOMContentLoaded", () => {
  const checkAll = document.getElementById("check_all_groupes");
  const groupChecks = document.querySelectorAll(".groupe-checkbox");

  if (checkAll && groupChecks) {
    checkAll.addEventListener("change", function () {
      if (this.checked) {
        groupChecks.forEach((cb) => (cb.checked = false));
      }
    });
    groupChecks.forEach((cb) => {
      cb.addEventListener("change", function () {
        if (this.checked) {
          checkAll.checked = false;
        }
      });
    });
  }
});
