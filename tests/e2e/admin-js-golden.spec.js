// Browser-side golden (characterization) tests for the admin scripts.
//
// For every case under tests/golden/expected/ the captured admin form and
// shortcode box (PHP output) are loaded together with the real admin scripts
// (see admin-screen.js). The test records what the scripts produce: the
// generated shortcode, the filled group / participant selects, which
// conditional rows are visible, and the REST calls with the preview values.
//
// Regenerate after an intentional change:
//   MTRN_UPDATE_GOLDENS=1 npm run test:e2e -- tests/e2e/admin-js-golden.spec.js
const { test, expect } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { EXPECTED, cases, openEditScreen, read } = require('./admin-screen');

const UPDATE = !!process.env.MTRN_UPDATE_GOLDENS;

for (const name of cases()) {
  test(`admin scripts golden: ${name}`, async ({ page }) => {
    const dir = path.join(EXPECTED, name);
    await openEditScreen(page, name);

    const onLoad = await page.evaluate(() => {
      window.updateShortcode();
      const outer = (id) => { const el = document.getElementById(id); return el ? el.outerHTML : null; };
      const rows = Array.from(document.querySelectorAll('tr[id$="_row"]')).map((tr) => tr.id + ': ' + (getComputedStyle(tr).display === 'none' ? 'hidden' : 'visible'));
      return {
        shortcode: document.getElementById('mtrn_shortcode_field').value,
        state: {
          status: document.getElementById('mtrn_tournament_id_status').textContent,
          groupSelect: outer('mtrn_group'),
          group: document.getElementById('mtrn_group').value,
          participantSelect: outer('mtrn_participant'),
          participant: jQuery('#mtrn_participant').val() || null,
          conditionalRows: rows,
          requestsOnLoad: window.__mtrnCalls.splice(0)
        }
      };
    });

    await page.fill('#mtrn_font_size', '17');
    await page.clock.runFor(1000);
    const state = Object.assign(onLoad.state, { requestsAfterChange: await page.evaluate(() => window.__mtrnCalls) });

    const shortcodeFile = path.join(dir, 'js-shortcode.txt');
    const stateFile = path.join(dir, 'js-state.json');
    const stateJson = JSON.stringify(state, null, 2) + '\n';
    if (UPDATE) {
      fs.writeFileSync(shortcodeFile, onLoad.shortcode + '\n');
      fs.writeFileSync(stateFile, stateJson);
      return;
    }
    expect(fs.existsSync(shortcodeFile), `missing ${shortcodeFile}; run with MTRN_UPDATE_GOLDENS=1`).toBe(true);
    expect(onLoad.shortcode + '\n').toBe(read(shortcodeFile));
    expect(stateJson).toBe(read(stateFile));
  });
}
