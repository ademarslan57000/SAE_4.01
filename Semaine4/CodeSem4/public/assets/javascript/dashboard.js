function chargerActivites() {
  fetch("index.php?page=api_activites")
    .then((response) => response.json())
    .then((data) => {
      const container = document.getElementById("liste-activites");
      container.innerHTML = "";

      data.forEach((act) => {
        const titrePropre =
          act.titre.trim() === "" ? "Examen sans nom" : act.titre;

        container.innerHTML += `
        <div class="flex items-center justify-between p-4 hover:bg-slate-50 transition-all border-b border-slate-50 last:border-0 group">
            <div class="flex items-center gap-4">
                <div class="w-10 h-10 bg-indigo-50 text-indigo-500 rounded-xl flex items-center justify-center group-hover:bg-indigo-500 group-hover:text-white transition-colors">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div>
                    <p class="font-bold text-sm text-slate-800">${titrePropre}</p>
                    <p class="text-xs text-slate-400">Planifié pour le ${act.date_fr}</p>
                </div>
            </div>
            <div class="flex flex-col items-end gap-1">
                <span class="text-[10px] font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded-full">DEV-${act.id_devoir}</span>
                <span class="text-[9px] text-emerald-500 font-medium">Nouveau</span>
            </div>
        </div>
    `;
      });
    });
}

chargerActivites();

setInterval(chargerActivites, 10000);
