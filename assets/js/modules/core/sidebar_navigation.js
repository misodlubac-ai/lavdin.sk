function initSidebar() {
  const isTenantPage = document.body.classList.contains("tenant-page");

  // Restore state from localStorage (only on non-tenant pages)
  if (
    !isTenantPage &&
    localStorage.getItem("lavdin_sidebar_collapsed") === "true"
  ) {
    document.body.classList.add("sidebar-collapsed");
  }
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", initSidebar);
} else {
  initSidebar();
}

window.addEventListener("lavdin:pageLoaded", initSidebar);
