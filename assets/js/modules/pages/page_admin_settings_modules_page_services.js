        var compAllSubcategories = (window.LAVDIN && window.LAVDIN.compAllSubcategories ? window.LAVDIN.compAllSubcategories : {});

        document.getElementById('compCategory')?.addEventListener('change', function(e) {
            if (e.detail && e.detail.fromSync) return; // Prevent infinite loop
            
            var cat = this.value;
            var subSelect = document.getElementById('compSubcategory');
            subSelect.innerHTML = '<option value="">-- Vyberte hlavnú kategóriu --</option>';
            if (cat && compAllSubcategories[cat]) {
                compAllSubcategories[cat].forEach(function(sub) {
                    var option = document.createElement('option');
                    option.value = sub;
                    option.textContent = sub;
                    subSelect.appendChild(option);
                });
            }
            
            var compCategoryGen = document.getElementById('compCategoryGen');
            if (compCategoryGen && compCategoryGen.value !== cat) {
                compCategoryGen.value = cat;
                compCategoryGen.dispatchEvent(new CustomEvent('change', { detail: { fromSync: true } }));
            }
        });
        
        var compSubcategory = document.getElementById('compSubcategory');
        if (compSubcategory) {
            compSubcategory.addEventListener('change', function(e) {
                if (e.detail && e.detail.fromSync) return; // Prevent infinite loop
                
                var compSubcategoryGen = document.getElementById('compSubcategoryGen');
                if (compSubcategoryGen && compSubcategoryGen.value !== this.value) {
                    compSubcategoryGen.value = this.value;
                    compSubcategoryGen.dispatchEvent(new CustomEvent('change', { detail: { fromSync: true } }));
                }
            });
        }
