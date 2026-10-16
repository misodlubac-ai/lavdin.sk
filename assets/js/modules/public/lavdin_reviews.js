var LavdinReviews = {
  init: () => {
    document.addEventListener("click", (e) => {
      var star = e.target.closest(".rating-select i, .rating-select svg, .rating-select path");
      if (star) {
        var container = e.target.closest(".rating-select");
        var ratingInput = document.getElementById("review-rating");
        
        // Find rating value (might be on svg or path if FontAwesome stripped it)
        let ratingNode = star.closest('[data-rating]');
        let ratingValue = ratingNode ? ratingNode.dataset.rating : null;
        
        if (!ratingValue && container) {
          let siblings = Array.from(container.children);
          let index = siblings.indexOf(star.closest('svg, i'));
          if (index !== -1) {
            ratingValue = index + 1;
          }
        }
        
        if (ratingValue && ratingInput) {
          ratingInput.value = ratingValue;
        }
        
        if (container && ratingValue) {
          let newHtml = "";
          for (let i = 1; i <= 5; i++) {
            newHtml += `<i class="${i <= parseInt(ratingValue, 10) ? 'fas' : 'far'} fa-star" data-rating="${i}"></i>\n`;
          }
          container.innerHTML = newHtml;
          
          if (window.FontAwesome && window.FontAwesome.dom) {
            window.FontAwesome.dom.i2svg({ node: container });
          }
        }
      }
      
      var closeBtn = e.target.closest(".close-btn");
      if (closeBtn) {
        var modal = e.target.closest(".custom-modal, .modal, #review-modal, #searchEngineModal");
        if (modal && window.closeModal) {
          window.closeModal(modal);
        }
      }

      var openBtn = e.target.closest("#addReviewBtn, #openReviewModalBtn, .openReviewModalBtn");
      if (openBtn) {
        e.preventDefault();
        if (typeof window.openModal === "function") {
          if (!window.IS_LOGGED_IN) {
            window.openModal("loginModal");
          } else {
            window.openModal("review-modal");
          }
        }
      }
    });

    document.addEventListener("submit", async (e) => {
      if ("review-form" === e.target.id) {
        e.preventDefault();
        
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        var msg = document.getElementById("review-message");
        var compId = document.getElementById("review-company-id")?.value;
        var rating = document.getElementById("review-rating")?.value;
        var comment = document.getElementById("review-comment")?.value;

        if (rating) {
          if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Odosielam...';
          }
          
          try {
            var csrfElement = document.querySelector('meta[name="csrf-token"]');
            var csrfToken = csrfElement ? csrfElement.content : "";
            
            var res = await fetch("/api/reviews/submit", {
              method: "POST",
              headers: { "Content-Type": "application/json" },
              body: JSON.stringify({
                company_id: compId,
                rating: rating,
                comment: comment,
                csrf_token: csrfToken,
              }),
            });
            
            var data = await res.json();
            
            if ((data?.community_acceptance_required || data?.data?.community_acceptance_required) && window.promptCommunityRules) {
              window.promptCommunityRules(() => {
                document.getElementById("review-form").dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
              });
              if (btn) { 
                btn.disabled = false; 
                btn.innerHTML = "Odoslať recenziu"; 
              }
              return;
            }
            
            if (!data?.success) {
              throw new Error(data?.error || "Zlyhalo odoslanie.");
            }
            
            if (msg) {
              msg.textContent = "Ďakujeme za vašu recenziu!";
              msg.className = "mt-3 alert alert-success small fw-bold text-center";
              msg.classList.remove("d-none");
            }
            
            setTimeout(() => {
              location.reload();
            }, 1500);
            
          } catch (err) {
            if (btn) {
              btn.disabled = false;
              btn.innerHTML = "Odoslať recenziu";
            }
            if (msg) {
              msg.textContent = err.message;
              msg.className = "mt-3 alert alert-danger small fw-bold text-center";
              msg.classList.remove("d-none");
            }
          }
        } else {
          alert("Prosím vyberte hodnotenie.");
        }
      }
    });
  },
};
LavdinReviews.init();
