// --- 1. SAUVEGARDE DU BROUILLON ---
function savePlacement() {
  let placementData = [];

  document.querySelectorAll(".drop-zone").forEach((zone) => {
    const studentSpan = zone.querySelector(".student-name");
    if (studentSpan) {
      placementData.push({
        x: zone.dataset.x,
        y: zone.dataset.y,
        label: studentSpan.textContent.trim(),
      });
    }
  });

  console.log("Données de placement :", JSON.stringify(placementData));
  alert(
    "Données capturées avec succès ! Ouvre la console (F12) pour voir le JSON.",
  );
}

// --- 2. EXPORT EN PDF (Adaptation parfaite 1 page : Blocs réduits) ---
function exportToPDF() {
  const maxY = globalThis.planConfig.maxY;
  const maxX = globalThis.planConfig.maxX;
  const nomDevoir = globalThis.planConfig.nomDevoir;
  const dateDevoir = globalThis.planConfig.dateDevoir;
  const nomSalle = globalThis.planConfig.nomSalle;

  // 1. Tailles ultra-dynamiques (Encore plus petites pour les grands amphis)
  let cellHeight = maxY > 15 ? 25 : maxY > 10 ? 35 : 50;
  let cellWidth = maxX > 20 ? 45 : maxX > 12 ? 60 : 85;
  let fontSize = maxY > 15 || maxX > 20 ? 6 : maxY > 10 || maxX > 12 ? 8 : 10;

  // 2. Calculer l'espace avec une plus grande marge de sécurité (150px sur les côtés)
  let requiredWidth = maxX * (cellWidth + 6) + 150;
  let requiredHeight = maxY * (cellHeight + 6) + 250;

  // 3. Forcer le ratio A4 Paysage (1.414)
  let finalWidth = requiredWidth;
  let finalHeight = requiredHeight;

  if (finalWidth / finalHeight > 1.414) {
    finalHeight = finalWidth / 1.414;
  } else {
    finalWidth = finalHeight * 1.414;
  }

  // 4. Génération du HTML
  let htmlString = `
    <div style="width: ${Math.ceil(finalWidth)}px; height: ${Math.ceil(finalHeight)}px; padding: 40px; background: white; font-family: Arial, sans-serif; box-sizing: border-box; display: flex; flex-direction: column; align-items: center;">
        <div style="text-align: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #000; width: 100%;">
            <h1 style="margin: 0 0 10px 0; font-size: 28px;">${nomDevoir}</h1>
            <p style="margin: 5px 0; font-size: 16px;"><strong>Date :</strong> ${dateDevoir} &nbsp;|&nbsp; <strong>Salle :</strong> ${nomSalle}</p>
        </div>
        <div style="text-align: center; margin-bottom: 20px; width: 100%;">
            <span style="background: #1e293b; color: white; padding: 10px 40px; font-weight: bold; font-size: 16px; border-radius: 4px;">TABLEAU / BUREAU PROFESSEUR</span>
        </div>
        <table style="border-collapse: separate; border-spacing: 4px; margin: 0 auto;">
            <tbody>
    `;

  for (let y = 1; y <= maxY; y++) {
    htmlString += "<tr>";
    for (let x = 1; x <= maxX; x++) {
      const seatLabel = `R${y} - P${x}`;
      let zone = document.querySelector(
        '.drop-zone[data-y="' + y + '"][data-x="' + x + '"]',
      );
      let studentName = "";

      if (zone) {
        let studentSpan = zone.querySelector(".student-name");
        if (studentSpan) {
          studentName = studentSpan.textContent.trim();
        }
      }

      // Blocs plus stricts (overflow hidden et padding réduit)
      htmlString += `<td style="width: ${cellWidth}px; height: ${cellHeight}px; border: 1px solid #94a3b8; text-align: center; vertical-align: middle; border-radius: 4px; padding: 1px; overflow: hidden; box-sizing: border-box;">`;
      htmlString += `<div style="font-size: ${Math.max(fontSize - 1, 6)}px; color: #64748b; line-height: 1; margin-bottom: 2px;">${seatLabel}</div>`;
      if (studentName !== "") {
        htmlString += `<span style="font-weight: bold; font-size: ${fontSize}px; color: #000; display: flex; align-items: center; justify-content: center; width: 100%; line-height: 1.1;">${studentName}</span>`;
      } else {
        htmlString += `<span style="color: #cbd5e1; font-size: ${fontSize}px;">—</span>`;
      }
      htmlString += "</td>";
    }
    htmlString += "</tr>";
  }

  htmlString += `
            </tbody>
        </table>
    </div>
    `;

  const opt = {
    margin: 0,
    filename: "plan_salle_" + nomDevoir.replace(/\s+/g, "_") + ".pdf",
    image: { type: "jpeg", quality: 1 },
    html2canvas: { scale: 2 },
    jsPDF: { orientation: "landscape", unit: "mm", format: "a4" },
  };

  html2pdf().set(opt).from(htmlString).save();
}

// --- 3. DRAG AND DROP ---
document.addEventListener("DOMContentLoaded", () => {
  let draggedCard = null;
  let sourceZone = null;

  function bindCardEvents(card) {
    card.addEventListener("dragstart", function (e) {
      draggedCard = this;
      sourceZone = this.closest(".drop-zone");
      setTimeout(() => this.classList.add("dragging"), 0);
    });

    card.addEventListener("dragend", function () {
      this.classList.remove("dragging");
      draggedCard = null;
      sourceZone = null;
    });
  }

  document.querySelectorAll(".student-card").forEach(bindCardEvents);

  function normalizeType(type) {
    if (!type) return "none";
    if (type === "0" || type === "vide") return "vide";
    if (type === "1" || type === "normal") return "normal";
    if (type === "2" || type === "prof") return "prof";
    if (type === "3" || type === "pmr") return "pmr";
    if (type === "4" || type === "tiers") return "tiers";
    return "none";
  }

  function getEmptySlotClass(type) {
    const t = normalizeType(type);
    if (t === "vide")
      return "empty-slot text-slate-400 text-[9px] sm:text-[10px] font-medium w-full text-center truncate";
    if (t === "pmr")
      return "empty-slot text-orange-600 text-[9px] sm:text-[10px] font-medium w-full text-center truncate bg-orange-50 border border-orange-200 rounded p-0.5";
    if (t === "tiers")
      return "empty-slot text-purple-600 text-[9px] sm:text-[10px] font-medium w-full text-center truncate bg-purple-50 border border-purple-200 rounded p-0.5";
    if (t === "normal")
      return "empty-slot text-green-600 text-[9px] sm:text-[10px] font-medium w-full text-center truncate";
    return "empty-slot text-slate-300 text-[9px] italic no-print truncate";
  }

  function renderEmptySlot(zone) {
    const content = zone.querySelector(".content-area");
    content.innerHTML = "";
    const type = normalizeType(zone.dataset.type);
    const slot = document.createElement("div");
    slot.className = getEmptySlotClass(type);

    let icon =
      type === "vide"
        ? "fa-ban"
        : type === "pmr"
          ? "fa-wheelchair"
          : type === "tiers"
            ? "fa-clock"
            : "fa-chair";
    let text =
      type === "vide"
        ? "Vide"
        : type === "pmr"
          ? "PMR"
          : type === "tiers"
            ? "Tiers"
            : "Libre";

    slot.innerHTML = `<i class="fa-solid ${icon} lg:mr-1 no-print"></i><span class="hidden lg:inline">${text}</span>`;
    content.appendChild(slot);
  }

  document.querySelectorAll(".drop-zone").forEach((zone) => {
    zone.addEventListener("dragover", (e) => {
      e.preventDefault();
      zone.classList.add("dragover");
    });
    zone.addEventListener("dragleave", () => {
      zone.classList.remove("dragover");
    });

    zone.addEventListener("drop", function (e) {
      e.preventDefault();
      this.classList.remove("dragover");
      if (!draggedCard) return;

      const targetZone = this;
      if (targetZone === sourceZone) return;

      const targetType = normalizeType(targetZone.dataset.type || "none");
      const isPMRStudent = draggedCard.dataset.pmr === "1";
      const isTiersTempsStudent = draggedCard.dataset.tierstemps === "1";

      if (
        targetType === "vide" ||
        targetType === "prof" ||
        targetType === "none"
      ) {
        alert("Placement impossible : cette case n'est pas utilisable.");
        return;
      }

      if (targetType === "pmr" && !isPMRStudent) {
        if (!confirm("Attention : étudiant non PMR sur place PMR. Continuer ?"))
          return;
      }

      if (targetType === "tiers" && !isTiersTempsStudent) {
        if (
          !confirm(
            "Attention : étudiant non Tiers Temps sur place Tiers Temps. Continuer ?",
          )
        )
          return;
      }

      const targetContentArea = targetZone.querySelector(".content-area");
      const sourceContentArea = sourceZone.querySelector(".content-area");
      const targetCard = targetContentArea.querySelector(".student-card");

      if (targetCard) {
        sourceContentArea.appendChild(targetCard);
        targetContentArea.appendChild(draggedCard);
      } else {
        targetContentArea.innerHTML = "";
        targetContentArea.appendChild(draggedCard);
        sourceContentArea.innerHTML = "";
        renderEmptySlot(sourceZone);
      }
    });
  });
});

function reshufflePlacement() {
  const url = new URL(globalThis.location.href);
  url.searchParams.set("reshuffle", "1");
  globalThis.location.href = url.toString();
}
function preparerSauvegarde() {
  let placements = [];

  // On parcourt toutes les cases qui ont la classe 'case-etudiant'
  document.querySelectorAll(".case-etudiant").forEach((caseHtml) => {
    let idEtudiant = caseHtml.getAttribute("data-id-etudiant");
    let idSiege = caseHtml.getAttribute("data-id-siege");

    // Si la case contient bien un élève et un siège
    if (idEtudiant && idSiege && idEtudiant !== "null" && idEtudiant !== "") {
      placements.push({
        id_etudiant: parseInt(idEtudiant),
        id_siege: parseInt(idSiege),
      });
    }
  });

  // Si la salle est vide, on prévient l'utilisateur
  if (placements.length === 0) {
    alert("Erreur : Aucun étudiant n'a été placé !");
    return;
  }

  // On transforme le tableau en JSON et on le met dans le formulaire
  document.getElementById("placements_json").value = JSON.stringify(placements);

  // On envoie le formulaire au PHP !
  document.getElementById("form-sauvegarde").submit();
}
function preparerSauvegarde() {
  let placements = [];

  // On parcourt chaque cellule (td) de la table
  document.querySelectorAll("td.drop-zone").forEach((td) => {
    let idSiege = td.getAttribute("data-id-siege");
    // On cherche si un étudiant est présent dans cette cellule
    let studentCard = td.querySelector(".case-etudiant");

    if (studentCard && idSiege) {
      let idEtudiant = studentCard.getAttribute("data-id-etudiant");
      if (idEtudiant) {
        placements.push({
          id_etudiant: parseInt(idEtudiant),
          id_siege: parseInt(idSiege),
        });
      }
    }
  });

  console.log("Placements à sauvegarder :", placements);

  if (placements.length === 0) {
    alert("Erreur : Aucun étudiant n'a été trouvé dans les cases !");
    return;
  }

  // On remplit le champ caché et on envoie le formulaire
  document.getElementById("placements_json").value = JSON.stringify(placements);
  document.getElementById("form-sauvegarde").submit();
}

function reshufflePlacement() {
  if (confirm("Voulez-vous vraiment remélanger les places ?")) {
    window.location.href = window.location.href + "&reshuffle=1";
  }
}
