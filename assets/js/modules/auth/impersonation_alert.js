document.addEventListener("DOMContentLoaded", function () {
  // Check if SweetAlert2 is available
  if (typeof Swal !== "undefined") {
    Swal.fire({
      title: "Režim impersonácie aktívny",
      html: "Momentálne prezeráte systém ako iný užívateľ. <br><br><b>Všetky akcie, ktoré vykonáte, sa zaznamenajú pod vaším menom do activity logu.</b>",
      icon: "warning",
      confirmButtonText: "Rozumiem",
      confirmButtonColor: "#dc3545",
      backdrop: `rgba(0,0,0,0.8)`,
    });
  } else {
    alert(
      "REŽIM ZOSOBNENIA AKTÍVNY:\n\nMomentálne prezeráte systém ako iný užívateľ. Všetky akcie, ktoré vykonáte, sa zaznamenajú pod vaším menom do activity logu.",
    );
  }
});

newFunctionTwo();
function newFunctionTwo() {
  window.addEventListener("lavdin:pageLoaded", function () {});
}
