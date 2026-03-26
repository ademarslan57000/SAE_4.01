document.addEventListener("DOMContentLoaded", function () {
  const passwordInput = document.getElementById("password");
  const confirmInput = document.getElementById("password_confirm");
  const matchError = document.getElementById("client-error-match");
  const strengthBar = document.getElementById("password-strength-bar");
  const strengthText = document.getElementById("password-strength-text");

  // Vérification de la force du mot de passe
  if (passwordInput) {
    passwordInput.addEventListener("input", function () {
      const val = passwordInput.value;
      let result = 0;

      // Critères de force
      if (val.length > 5) result += 1; // Longueur minimale
      if (val.length > 8) result += 1; // Bonne longueur
      if (/[a-z]/.test(val) && /[A-Z]/.test(val)) result += 1; // Majuscules et minuscules
      if (/\d/.test(val)) result += 1; // Chiffres
      if (/[^a-zA-Z0-9]/.test(val)) result += 1; // Caractères spéciaux

      const baseClass = "h-1.5 rounded-full transition-all duration-300 ";

      switch (result) {
        case 0:
          strengthBar.style.width = "0%";
          strengthBar.className = baseClass + "bg-transparent";
          strengthText.textContent = "Force du mot de passe : Très faible";
          strengthText.className = "text-xs font-medium text-slate-500";
          break;
        case 1:
        case 2:
          strengthBar.style.width = "33%";
          strengthBar.className = baseClass + "bg-red-500";
          strengthText.textContent = "Force du mot de passe : Faible";
          strengthText.className = "text-xs font-medium text-red-500";
          break;
        case 3:
        case 4:
          strengthBar.style.width = "66%";
          strengthBar.className = baseClass + "bg-amber-500";
          strengthText.textContent = "Force du mot de passe : Moyen";
          strengthText.className = "text-xs font-medium text-amber-500";
          break;
        case 5:
          strengthBar.style.width = "100%";
          strengthBar.className = baseClass + "bg-green-500";
          strengthText.textContent = "Force du mot de passe : Fort";
          strengthText.className = "text-xs font-medium text-green-500";
          break;
      }
    });
  }

  function checkPasswordsMatch() {
    if (
      confirmInput.value !== "" &&
      confirmInput.value !== passwordInput.value
    ) {
      matchError.classList.remove("hidden");
      confirmInput.classList.add("border-red-500", "bg-red-50");
      confirmInput.classList.remove("border-slate-200");
    } else {
      matchError.classList.add("hidden");
      confirmInput.classList.remove("border-red-500", "bg-red-50");
      confirmInput.classList.add("border-slate-200");
    }
  }

  if (confirmInput && passwordInput) {
    passwordInput.addEventListener("input", checkPasswordsMatch);
    confirmInput.addEventListener("input", checkPasswordsMatch);
  }
});
