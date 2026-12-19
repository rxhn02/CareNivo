// Shows a red bar at the top of the page when the internet connection is lost.
var bar = document.createElement("div");
bar.className = "offline";
bar.setAttribute("role", "alert");
bar.textContent = "You are offline. Please check your connection before you save anything.";
document.body.prepend(bar);

function showOrHide() {
  if (navigator.onLine) {
    bar.style.display = "none";
  } else {
    bar.style.display = "block";
  }
}

window.addEventListener("online", showOrHide);
window.addEventListener("offline", showOrHide);
showOrHide();
