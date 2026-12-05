export function init(root = document) {
  root.querySelectorAll('[data-operation-form-download]').forEach((link) => {
    if (link.dataset.initialized) return;
    link.dataset.initialized = '1';
    const location = new URL(window.location.href);
    location.searchParams.delete('download');
    window.history.replaceState(null, '', location);
    link.click();
  });
}
