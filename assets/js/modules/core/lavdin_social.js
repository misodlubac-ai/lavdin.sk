const LavdinSocial = {
  handleActionClick: async (a, o, e) => {
    if (window.IS_LOGGED_IN) {
      const i = a.querySelector("i"), s = i?.className;
      i && (i.className = "fas fa-spinner fa-spin");
      try {
        let t;

        const r =
          "favorite" === o
            ? "/api/crm/toggle-favorite"
            : "/api/crm/toggle-contact";

        const n =
          (document.querySelector('meta[name="csrf-token"]')?.content || '') ||
          (document.querySelector('meta[name="csrf-token"]')?.content || '') ||
          (document.querySelector('meta[name="csrf-token"]')?.content || '') ||
          "";

        const resp = await fetch(r, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ company_id: e, csrf_token: n }),
          });

        if (!resp.ok) {
          i && (i.className = s);
          const errMsg = resp.status === 401 ? "Musíte byť prihlásený." : "Operácia zlyhala. Skúste obnoviť stránku.";
          if (window.LavdinNotifications) {
            window.LavdinNotifications.showToast("Chyba", errMsg);
          } else {
            alert(errMsg);
          }
          return;
        }

        const c = await resp.json();

        c?.success
          ? ((t = "added" === c.data.status),
            a.classList.toggle(
              "favorite" === o ? "is-favorite" : "is-contact",
              t,
            ),
            i &&
              (i.className =
                "favorite" === o
                  ? t
                    ? "fas fa-heart"
                    : "far fa-heart"
                  : t
                    ? "fas fa-address-book"
                    : "far fa-address-book"))
          : (i && (i.className = s), alert(c?.error || "Operácia zlyhala."));
      } catch (a) {
        console.error("Social action error:", a);
        i && (i.className = s);
        if (window.LavdinNotifications) {
          window.LavdinNotifications.showToast("Chyba", "Nepodarilo sa vykonať akciu. Skúste obnoviť stránku.");
        }
      }
    } else {
      const msg = "favorite" === o
        ? "Pre pridanie do obľúbených sa musíte prihlásiť."
        : "Pre pridanie do kontaktov sa musíte prihlásiť.";
      if (window.LavdinNotifications) {
        window.LavdinNotifications.showToast("Prihlásenie potrebné", msg);
      }
      if (typeof window.openModal === "function") window.openModal("loginModal");
    }
  },
};
window.LavdinSocial = LavdinSocial;
