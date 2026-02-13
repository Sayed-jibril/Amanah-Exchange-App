// PWA Installation
let deferredPrompt;

window.addEventListener("beforeinstallprompt", (e) => {
  e.preventDefault();
  deferredPrompt = e;

  const installButton = document.getElementById("installPWA");
  if (installButton) {
    installButton.classList.add("show");

    installButton.addEventListener("click", async () => {
      installButton.classList.remove("show");
      deferredPrompt.prompt();
      const { outcome } = await deferredPrompt.userChoice;
      console.log(`User response to the install prompt: ${outcome}`);
      deferredPrompt = null;
    });
  }
});

// Register Service Worker
if ("serviceWorker" in navigator) {
  window.addEventListener("load", () => {
    navigator.serviceWorker
      .register("sw.js")
      .then((reg) => console.log("Service Worker registered"))
      .catch((err) => console.log("Service Worker registration failed"));
  });
}

// Check if app is installed
window.addEventListener("appinstalled", (evt) => {
  console.log("App was installed");
  const installButton = document.getElementById("installPWA");
  if (installButton) {
    installButton.classList.remove("show");
  }
});

// Network status monitoring
function updateOnlineStatus() {
  const statusEl = document.getElementById("networkStatus");
  if (statusEl) {
    if (navigator.onLine) {
      statusEl.style.display = "none";
    } else {
      statusEl.style.display = "block";
      statusEl.innerHTML = "📱 You are offline - Limited functionality";
    }
  }
}

window.addEventListener("online", updateOnlineStatus);
window.addEventListener("offline", updateOnlineStatus);
updateOnlineStatus();
