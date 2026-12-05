import assert from 'node:assert/strict';
import { init } from '../assets/js/domains/forms.js';

let downloads = 0;
let savedUrl;
const downloadLink = { dataset: {}, click: () => { downloads += 1; } };
const root = {
  querySelectorAll(selector) {
    return {
      '[data-operation-form-download]': [downloadLink],
    }[selector] ?? [];
  },
};

globalThis.window = {
  location: { href: 'https://inventory.example.test/forms/1?download=1&keep=yes' },
  history: { replaceState: (state, title, location) => { savedUrl = location; } },
};
try {
  init(root);
  init(root);
  assert.equal(downloads, 1, 'The automatic PDF download must happen once.');
  assert.equal(savedUrl.searchParams.has('download'), false, 'Reload must not trigger another automatic download.');
  assert.equal(savedUrl.searchParams.get('keep'), 'yes', 'Unrelated query parameters must be retained.');
} finally {
  delete globalThis.window;
}
console.log('[operation-forms-ui] PASS (one-time signing PDF download)');
