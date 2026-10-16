(function () {
  const observerOptions = { threshold: 0.1 };
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) entry.target.classList.add("active");
    });
  }, observerOptions);
  document.querySelectorAll(".reveal-up").forEach((el) => observer.observe(el));
})();

(function () {
  const initVoucherNotice = function () {
    if (
      document.cookie
        .split(";")
        .some((item) => item.trim().startsWith("lavdin_voucher_activated="))
    ) {
      if (typeof Swal !== "undefined") {
        Swal.fire({
          title: "Váš bonus je stále aktívny!",
          text: "Dokončite registráciu a získajte všetky výhody vášho špeciálneho vouchera.",
          icon: "success",
          confirmButtonText: "Pokračovať v registrácii",
          confirmButtonColor: "#2563eb",
          background: "#ffffff",
          allowOutsideClick: false,
        });
      }
    }
  };

  initVoucherNotice();
})();

(function () {
  const gSetup = window.LAVDIN?.google_setup;
  if (gSetup) {
    setTimeout(function () {
      let btn;
      if (gSetup.role === "company" || gSetup.role === "company_admin") {
        btn = document.querySelector('.role-btn[data-role="company"]');
        if (btn) btn.click();

        let cEmail = document.getElementById("company_email");
        let cFname = document.getElementById("contact_firstname");
        let cLname = document.getElementById("contact_lastname");
        if (cEmail) cEmail.value = gSetup.email;
        if (cFname) cFname.value = gSetup.firstname;
        if (cLname) cLname.value = gSetup.lastname;
      }
    }, 300);
  }
})();
