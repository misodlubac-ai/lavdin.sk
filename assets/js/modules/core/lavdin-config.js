/* Load before lavdin.js. Empty routes open a local preview dialog. */
window.LAVDIN_CONFIG = {
  routes: { register: '', login: '', profile: '', reservation: '', blog: '' },
  onAction: null,
  submitInquiry: null // async (data) => { ... return { ok: true }; } only after server confirmation
}
