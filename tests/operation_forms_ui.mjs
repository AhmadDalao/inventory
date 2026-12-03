import assert from 'node:assert/strict';
import { init } from '../assets/js/domains/forms.js';

const value = {
  style: {},
  clientHeight: 20,
  clientWidth: 100,
  get scrollHeight() { return parseFloat(this.style.fontSize) > 1 ? 40 : 20; },
  scrollWidth: 80,
};
const printHandlers = [];
const printButton = { dataset: {}, addEventListener: (event, handler) => printHandlers.push(handler) };
let downloads = 0;
let prints = 0;
let savedUrl;
const downloadLink = { dataset: {}, click: () => { downloads += 1; } };
const root = {
  querySelectorAll(selector) {
    return {
      '.operation-form-value': [value],
      '[data-operation-form-print]': [printButton],
      '[data-operation-form-download]': [downloadLink],
    }[selector] ?? [];
  },
};

globalThis.window = {
  location: { href: 'https://inventory.example.test/forms/1?download=1&keep=yes' },
  history: { replaceState: (state, title, location) => { savedUrl = location; } },
  print: () => { prints += 1; },
};
globalThis.document = {
  querySelectorAll: () => [{ decode: async () => {} }, { decode: async () => {} }],
};
try {
  init(root);
  init(root);
  assert.equal(printHandlers.length, 1, 'Repeated initialization must not bind Print twice.');
  assert.equal(downloads, 1, 'The automatic Word download must happen once.');
  assert.equal(savedUrl.searchParams.has('download'), false, 'Reload must not trigger another automatic download.');
  assert.equal(savedUrl.searchParams.get('keep'), 'yes', 'Unrelated query parameters must be retained.');
  assert.ok(parseFloat(value.style.fontSize) <= 1, 'Long header values must shrink until they fit.');
  assert.ok(value.scrollHeight <= value.clientHeight, 'Printed header values must not be clipped.');
  await printHandlers[0]();
  assert.equal(prints, 1, 'One click must print once after template images are decoded.');
} finally {
  delete globalThis.window;
  delete globalThis.document;
}
console.log('[operation-forms-ui] PASS (fitting, idempotent binding, one-time download, print)');
