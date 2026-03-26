const typeColors = {
  0: "#D1D5DB", // Couloir (vide)
  1: "#4CAF50", // Normal
  3: "#FF9800", // PMR
  4: "#9B59B6", // Tiers Temps
};

let selectedTool = 1; // Outil sélectionné par défaut (normal)
const existingSieges = Array.isArray(globalThis.sieges)
  ? globalThis.sieges
  : [];
const hasSalle = globalThis.hasSalle === true;

function showGridArea() {
  document.getElementById("gridContainer").style.display = "block";
  document.getElementById("saveButton").style.display = "block";
}

// Gestionnaire pour les boutons d'outils
document.querySelectorAll(".tool-btn").forEach((btn) => {
  btn.addEventListener("click", function () {
    // Retirer la classe active de tous les boutons
    document.querySelectorAll(".tool-btn").forEach((b) => {
      b.classList.remove("active");
      b.classList.remove(
        "bg-green-500",
        "bg-orange-500",
        "bg-purple-500",
        "bg-gray-400",
      );
      b.classList.remove("text-white");
      b.classList.add("bg-white");
      const toolType = b.id.split("-")[1];
      if (toolType === "1")
        b.classList.add("text-green-500", "border-green-500");
      else if (toolType === "3")
        b.classList.add("text-orange-500", "border-orange-500");
      else if (toolType === "4")
        b.classList.add("text-purple-500", "border-purple-500");
      else if (toolType === "0")
        b.classList.add("text-gray-600", "border-gray-400");
    });

    this.classList.add("active");
    this.classList.remove("bg-white");
    const toolType = this.id.split("-")[1];
    if (toolType === "1") this.classList.add("bg-green-500", "text-white");
    else if (toolType === "3")
      this.classList.add("bg-orange-500", "text-white");
    else if (toolType === "4")
      this.classList.add("bg-purple-500", "text-white");
    else if (toolType === "0") this.classList.add("bg-gray-400", "text-white");

    selectedTool = parseInt(toolType);
  });
});

function initGridForCurrentSalle() {
  if (existingSieges.length > 0) {
    let maxX = 0;
    let maxY = 0;

    existingSieges.forEach((siege) => {
      const coordX = parseInt(siege.coord_x, 10);
      const coordY = parseInt(siege.coord_y, 10);
      if (coordX > maxX) maxX = coordX;
      if (coordY > maxY) maxY = coordY;
    });

    document.getElementById("rangSalle").value = maxY + 1;
    document.getElementById("colSalle").value = maxX + 1;
    generateGrid(maxY + 1, maxX + 1);
    loadExistingConfig();
    showGridArea();
    return;
  }

  if (hasSalle) {
    const rangs = parseInt(document.getElementById("rangSalle").value, 10);
    const cols = parseInt(document.getElementById("colSalle").value, 10);
    if (rangs >= 1 && cols >= 1) {
      generateGrid(rangs, cols);
      showGridArea();
    }
  }
}

initGridForCurrentSalle();

function applyCellStyle(cell, type) {
  const seatDiv = cell.querySelector(".content-area div");

  cell.dataset.type = type;
  seatDiv.textContent = getSeatText(type);
  seatDiv.style.backgroundColor = typeColors[type];
  seatDiv.style.color = type === 0 ? "#334155" : "#ffffff";
  seatDiv.style.opacity = type === 0 ? "0.7" : "1";

  if (type === 0) {
    cell.style.backgroundColor = "#f8fafc";
    cell.style.borderColor = "#94a3b8";
    cell.style.borderStyle = "dashed";
    seatDiv.style.fontWeight = "700";
  } else {
    cell.style.backgroundColor = "#ffffff";
    cell.style.borderColor = "#cbd5e1";
    cell.style.borderStyle = "solid";
    seatDiv.style.fontWeight = "600";
  }

  if (type === 4) {
    seatDiv.style.textTransform = "uppercase";
  } else {
    seatDiv.style.textTransform = "none";
  }

  updateSeatCount();
}

function updateSeatCount() {
  const cells = document.querySelectorAll(".grid-cell");
  let seats = 0;
  cells.forEach((cell) => {
    const t = parseInt(cell.dataset.type);
    if (t === 1 || t === 3 || t === 4) {
      seats++;
    }
  });
  document.getElementById("seatCount").textContent = seats;
}

function loadExistingConfig() {
  const cells = document.querySelectorAll(".grid-cell");
  cells.forEach((cell) => {
    const x = parseInt(cell.dataset.x, 10);
    const y = parseInt(cell.dataset.y, 10);
    const siege = existingSieges.find(
      (s) => parseInt(s.coord_x, 10) === x && parseInt(s.coord_y, 10) === y,
    );

    if (siege) {
      applyCellStyle(cell, parseInt(siege.type_siege, 10));
    } else {
      applyCellStyle(cell, 0);
    }
  });
}

document.getElementById("generateGrid").addEventListener("click", function () {
  const rangs = parseInt(document.getElementById("rangSalle").value);
  const cols = parseInt(document.getElementById("colSalle").value);

  if (rangs < 1 || cols < 1 || rangs > 30 || cols > 30) {
    alert("Veuillez entrer des valeurs valides (1-30).");
    return;
  }

  generateGrid(rangs, cols);
  showGridArea();
});

function generateGrid(rangs, cols) {
  const tbody = document.getElementById("gridBody");
  tbody.innerHTML = "";
  for (let y = 0; y < rangs; y++) {
    const tr = document.createElement("tr");
    for (let x = 0; x < cols; x++) {
      const td = document.createElement("td");
      td.className =
        "grid-cell bg-white border-2 border-slate-200 rounded-xl p-2 text-center h-24 w-40 shadow-sm relative transition-all cursor-pointer";
      td.dataset.x = x;
      td.dataset.y = y;
      // Coordonnées
      const coordSpan = document.createElement("span");
      coordSpan.className =
        "absolute top-1 left-2 text-[10px] font-bold text-slate-400";
      coordSpan.textContent = `R${y + 1} - P${x + 1}`;
      td.appendChild(coordSpan);
      // Zone de contenu
      const contentArea = document.createElement("div");
      contentArea.className =
        "content-area w-full h-full flex items-center justify-center mt-3";

      // Représentation du siège
      const seatDiv = document.createElement("div");
      seatDiv.className =
        "text-slate-700 text-xs font-bold p-2 rounded shadow-sm w-full flex items-center justify-center";
      contentArea.appendChild(seatDiv);
      td.appendChild(contentArea);

      applyCellStyle(td, 1);
      td.addEventListener("click", function () {
        applyCellStyle(this, selectedTool);
      });
      tr.appendChild(td);
    }
    tbody.appendChild(tr);
  }
}

function getSeatText(type) {
  switch (type) {
    case 0:
      return "Couloir";
    case 1:
      return "Siège normal";
    case 3:
      return "PMR";
    case 4:
      return "Tiers Temps";
    default:
      return "Siège normal";
  }
}

document.getElementById("gridForm").addEventListener("submit", function (e) {
  const grid = [];
  const rows = document.querySelectorAll("#gridBody tr");
  const tierRows = new Set();
  const pmrRows = new Set();

  rows.forEach((row, rowIndex) => {
    const rowData = [];
    const cells = row.querySelectorAll(".grid-cell");
    cells.forEach((cell) => {
      const type = parseInt(cell.dataset.type);
      rowData.push(type);
      if (type === 4) {
        tierRows.add(rowIndex);
      }
      if (type === 3) {
        pmrRows.add(rowIndex);
      }
    });
    grid.push(rowData);
  });

  if (pmrRows.size > 0) {
    let invalidPMR = false;
    pmrRows.forEach((row) => {
      if (row !== 0) invalidPMR = true;
    });

    if (invalidPMR) {
      alert(
        "Erreur : Les places PMR ne peuvent être placées que sur la première rangée (devant).",
      );
      e.preventDefault();
      return;
    }
  }

  if (tierRows.size > 0) {
    if (tierRows.size > 1) {
      alert("Toutes les places Tiers Temps doivent être sur une seule rangée.");
      e.preventDefault();
      return;
    }

    const onlyTierRow = [...tierRows][0];
    const totalRows = rows.length;
    if (onlyTierRow !== 0 && onlyTierRow !== totalRows - 1) {
      alert(
        "Les places Tiers Temps doivent être sur la rangée du fond ou tout devant.",
      );
      e.preventDefault();
      return;
    }
  }

  document.getElementById("gridInput").value = JSON.stringify(grid);
});
