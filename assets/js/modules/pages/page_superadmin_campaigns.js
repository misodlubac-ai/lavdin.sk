(function() {
const _lavdin_init = function() {
const forms = document.querySelectorAll('.confirm-delete-form');
forms.forEach(form => {
form.addEventListener('submit', function(e) {
if (!confirm(this.getAttribute('data-confirm-text'))) {
e.preventDefault();
}
});
});
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', _lavdin_init);
else _lavdin_init();
})();
