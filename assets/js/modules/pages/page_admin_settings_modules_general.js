(function() {
    const _lavdin_init = function() {
        var compCategoryGen = document.getElementById('compCategoryGen');
        var compSubcategoryGen = document.getElementById('compSubcategoryGen');
        
        if (compCategoryGen && compSubcategoryGen) {
            compCategoryGen.addEventListener('change', function(e) {
                if (e.detail && e.detail.fromSync) return;
                
                var cat = this.value;
                compSubcategoryGen.innerHTML = '<option value="">-- Vyberte hlavnú kategóriu --</option>';
                if (cat && window.LAVDIN && window.LAVDIN.compAllSubcategoriesGen && window.LAVDIN.compAllSubcategoriesGen[cat]) {
                    window.LAVDIN.compAllSubcategoriesGen[cat].forEach(function(sub) {
                        var option = document.createElement('option');
                        option.value = sub;
                        option.textContent = sub;
                        compSubcategoryGen.appendChild(option);
                    });
                }
                
                var compCategory = document.getElementById('compCategory');
                if (compCategory && compCategory.value !== cat) {
                    compCategory.value = cat;
                    compCategory.dispatchEvent(new CustomEvent('change', { detail: { fromSync: true } }));
                }
            });
            
            compSubcategoryGen.addEventListener('change', function(e) {
                if (e.detail && e.detail.fromSync) return;
                
                var compSubcategory = document.getElementById('compSubcategory');
                if (compSubcategory && compSubcategory.value !== this.value) {
                    compSubcategory.value = this.value;
                    compSubcategory.dispatchEvent(new CustomEvent('change', { detail: { fromSync: true } }));
                }
            });
        }
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', _lavdin_init);
    else _lavdin_init();
})();
