export function init(root = document) {
  root.querySelectorAll('.operation-form-value').forEach((value) => {
    for (let size = 1.65; size >= 0.7; size -= 0.05) {
      value.style.fontSize = `${size.toFixed(2)}cqi`;
      if (value.scrollHeight <= value.clientHeight && value.scrollWidth <= value.clientWidth) break;
    }
  });
  root.querySelectorAll('[data-operation-form-print]').forEach((button) => {
    if (button.dataset.initialized) return;
    button.dataset.initialized = '1';
    button.addEventListener('click', async () => {
      await Promise.all([...document.querySelectorAll('.operation-form-sheet img')].map((image) => image.decode().catch(() => {})));
      window.print();
    });
  });
  root.querySelectorAll('[data-operation-form-download]').forEach((link) => {
    if (link.dataset.initialized) return;
    link.dataset.initialized = '1';
    const location = new URL(window.location.href);
    location.searchParams.delete('download');
    window.history.replaceState(null, '', location);
    link.click();
  });
}
