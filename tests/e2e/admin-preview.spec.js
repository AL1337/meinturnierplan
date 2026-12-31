// Behaviour of the edit screen script (assets/js/admin-preview.js): when it
// asks the server, and how it reports a wrong Tournament ID.
const { test, expect } = require('@playwright/test');
const { openEditScreen } = require('./admin-screen');

const calls = (page, kind) => page.evaluate((k) => window.__mtrnCalls.filter((c) => c.path.includes('/v1/' + k)), kind);
const reset = (page) => page.evaluate(() => { window.__mtrnCalls.length = 0; });
const settle = (page) => page.clock.runFor(2000);
const rowVisible = (page, id) => page.evaluate((i) => getComputedStyle(document.getElementById(i)).display !== 'none', id);
const optionTexts = (page, id) => page.locator(`#${id} option`).allTextContents();
const options = (page) => optionTexts(page, 'mtrn_group');

test('opening the screen looks the tournament up once and keeps the printed preview', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await settle(page);

  expect(await calls(page, 'tournament')).toHaveLength(1);
  expect(await calls(page, 'preview')).toHaveLength(0);
  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('Golden Cup');
});

test('typing a number sends one preview request with the final value', async ({ page }) => {
  await openEditScreen(page, 'table-customized');
  await reset(page);

  await page.click('#mtrn_font_size', { clickCount: 3 });
  await page.keyboard.type('14', { delay: 0 });
  await page.clock.runFor(100);
  await page.keyboard.press('Tab');
  await settle(page);

  const previews = await calls(page, 'preview');
  expect(previews).toHaveLength(1);
  expect(previews[0].values.font_size).toBe('14');
});

test('checkbox, slider and colour changes send one request each', async ({ page }) => {
  await openEditScreen(page, 'table-customized');

  await reset(page);
  await page.click('#mtrn_suppress_wins');
  await settle(page);
  expect(await calls(page, 'preview')).toHaveLength(1);

  await reset(page);
  await page.focus('#mtrn_bg_opacity');
  for (let i = 0; i < 5; i++) {
    await page.keyboard.press('ArrowRight');
  }
  await settle(page);
  const slider = await calls(page, 'preview');
  expect(slider).toHaveLength(1);
  expect(slider[0].values.bg_opacity).toBe('55');
  await expect(page.locator('#mtrn_bg_opacity_value')).toHaveText('55%');

  await reset(page);
  await page.evaluate(() => {
    // The picker reports a colour before it writes it into the field
    for (let i = 0; i < 10; i++) window.__mtrnPicker.change();
    document.getElementById('mtrn_text_color').value = '#abcdef';
  });
  await settle(page);
  const colour = await calls(page, 'preview');
  expect(colour).toHaveLength(1);
  expect(colour[0].values.text_color).toBe('#abcdef');
  expect(await page.inputValue('#mtrn_shortcode_field')).toContain('s-color="abcdef"');
});

test('a change that is undone before the pause sends nothing', async ({ page }) => {
  await openEditScreen(page, 'table-customized');
  await reset(page);

  await page.click('#mtrn_suppress_wins');
  await page.click('#mtrn_suppress_wins');
  await settle(page);

  expect(await calls(page, 'preview')).toHaveLength(0);
});

test('a newer change replaces a preview that is still loading', async ({ page }) => {
  await openEditScreen(page, 'table-customized');
  await reset(page);
  await page.evaluate(() => { window.__mtrnHold = true; });

  await page.fill('#mtrn_font_size', '15');
  await settle(page);
  await page.fill('#mtrn_font_size', '16');
  await settle(page);
  await page.evaluate(() => window.__mtrnRelease());
  await settle(page);

  const previews = await calls(page, 'preview');
  expect(previews.map((c) => c.aborted)).toEqual([true, false]);
  await expect(page.locator('#mtrn-preview')).toContainText('"font_size":"16"');
});

test('a failed preview says so and the next change tries again', async ({ page }) => {
  await openEditScreen(page, 'table-customized');
  await page.evaluate(() => { window.__mtrnFailPreview = true; });
  await page.click('#mtrn_suppress_wins');
  await settle(page);
  await expect(page.locator('#mtrn-preview')).toHaveText('The preview could not be loaded. Please try again.');

  await page.evaluate(() => { window.__mtrnFailPreview = false; });
  await page.click('#mtrn_suppress_logos');
  await settle(page);
  await expect(page.locator('#mtrn-preview .fake-preview')).toHaveCount(1);
});

test('a new tournament ID is checked once, then shown with one preview request', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await reset(page);

  await page.click('#mtrn_tournament_id', { clickCount: 3 });
  await page.keyboard.type('single1');
  await settle(page);

  expect((await calls(page, 'tournament')).map((c) => c.path)).toEqual(['/meinturnierplan/v1/tournament?id=single1&language=it']);
  const previews = await calls(page, 'preview');
  expect(previews).toHaveLength(1);
  expect(previews[0].values.tournament_id).toBe('single1');
  // Group 90 and team 3 do not exist here
  expect(previews[0].values.group).toBe('');
  expect(previews[0].values.participant).toBe('-1');
  expect(await options(page)).toEqual(['All Matches']);
  expect(await rowVisible(page, 'mtrn_sf_row')).toBe(false);
  expect(await rowVisible(page, 'mtrn_se_row')).toBe(false);
});

test('a wrong ID shows its error at the field and no broken embed', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await reset(page);

  await page.fill('#mtrn_tournament_id', 'wrong');
  await settle(page);

  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('UNKNOWN ID');
  await expect(page.locator('#mtrn_tournament_id_status')).toHaveClass(/is-error/);
  await expect(page.locator('#mtrn_tournament_id')).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('#mtrn-preview iframe')).toHaveCount(0);
  await expect(page.locator('#mtrn-preview')).toContainText('Tournament not found');
  expect(await rowVisible(page, 'mtrn_group_field_row')).toBe(false);

  // Other changes do not bring the embed back while the ID is wrong
  await page.fill('#mtrn_font_size', '20');
  await settle(page);
  expect(await calls(page, 'preview')).toHaveLength(0);

  // Correcting the ID restores the choices made before
  await page.fill('#mtrn_tournament_id', 'golden1');
  await settle(page);
  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('Golden Cup');
  await expect(page.locator('#mtrn_tournament_id')).not.toHaveAttribute('aria-invalid', 'true');
  expect(await page.inputValue('#mtrn_group')).toBe('90');
  expect(await page.inputValue('#mtrn_participant')).toBe('3');
  const previews = await calls(page, 'preview');
  expect(previews).toHaveLength(1);
  expect(previews[0].values.font_size).toBe('20');
});

test('an unreachable service keeps the saved choices and the preview', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await reset(page);

  await page.fill('#mtrn_tournament_id', 'broken1');
  await settle(page);

  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('SERVICE DOWN');
  await expect(page.locator('#mtrn_tournament_id')).not.toHaveAttribute('aria-invalid', 'true');
  expect(await page.inputValue('#mtrn_group')).toBe('90');
  expect(await page.inputValue('#mtrn_participant')).toBe('3');
  expect(await rowVisible(page, 'mtrn_group_field_row')).toBe(true);
  expect(await calls(page, 'preview')).toHaveLength(1);
});

test('emptying the ID shows the placeholder state', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await reset(page);

  await page.fill('#mtrn_tournament_id', '');
  await settle(page);

  expect(await calls(page, 'tournament')).toHaveLength(0);
  const previews = await calls(page, 'preview');
  expect(previews).toHaveLength(1);
  expect(previews[0].values.tournament_id).toBe('');
  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('');
  expect(await rowVisible(page, 'mtrn_group_field_row')).toBe(false);
  expect(await optionTexts(page, 'mtrn_participant')).toEqual(['All']);
});

test('an answer for an ID that was changed meanwhile is ignored', async ({ page }) => {
  await openEditScreen(page, 'table-customized');
  await page.evaluate(() => { window.__mtrnHold = true; });

  await page.fill('#mtrn_tournament_id', 'wrong');
  await page.clock.runFor(600);
  await page.fill('#mtrn_tournament_id', 'single1');
  await page.clock.runFor(600);
  await page.evaluate(() => { window.__mtrnHold = false; window.__mtrnRelease(); });
  await settle(page);

  await expect(page.locator('#mtrn_tournament_id_status')).toHaveText('Single Group');
  await expect(page.locator('#mtrn-preview .fake-preview')).toHaveCount(1);
});

test('refresh asks the service again, keeps the selection and confirms', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await page.selectOption('#mtrn_group', '2');
  await settle(page);
  await reset(page);

  await page.click('#mtrn_refresh_groups');
  await page.clock.runFor(50);

  expect((await calls(page, 'tournament')).map((c) => c.path)).toEqual(['/meinturnierplan/v1/tournament?id=golden1&language=it&refresh=1']);
  await expect(page.locator('.mtrn-temporary-message')).toHaveText('Groups refreshed successfully!');
  expect(await page.inputValue('#mtrn_group')).toBe('2');
  await expect(page.locator('#mtrn_refresh_groups')).toBeEnabled();
  expect(await calls(page, 'preview')).toHaveLength(0);
});

test('names from the service are shown as text, never as markup', async ({ page }) => {
  await openEditScreen(page, 'matches-customized');
  await page.fill('#mtrn_tournament_id', 'html1');
  await settle(page);

  expect(await options(page)).toEqual(['All Matches', 'Group <b>A</b>']);
  expect(await optionTexts(page, 'mtrn_participant')).toEqual(['All', '</option><img src=x onerror="window.__mtrnXss=1">']);
  await expect(page.locator('#mtrn_tournament_id_status img')).toHaveCount(0);
  expect(await page.evaluate(() => window.__mtrnXss)).toBeUndefined();
});

test('a preview taller than the window scrolls inside its box, unless it is below the settings', async ({ page }) => {
  const measure = () => page.evaluate(() => {
    const box = document.getElementById('mtrn-preview');
    const column = box.parentElement;
    return { column: column.offsetHeight, window: window.innerHeight, scrolls: box.scrollHeight > box.clientHeight, below: column.offsetTop > 1000 };
  });
  await page.setViewportSize({ width: 1400, height: 700 });
  await openEditScreen(page, 'table-customized');
  await page.evaluate(() => { document.querySelector('#mtrn-preview iframe').style.height = '3000px'; });

  const beside = await measure();
  expect(beside.below).toBe(false);
  expect(beside.scrolls).toBe(true);
  expect(beside.column).toBeLessThan(beside.window);

  await page.setViewportSize({ width: 700, height: 700 });
  const below = await measure();
  expect(below.below).toBe(true);
  expect(below.scrolls).toBe(false);
  expect(below.column).toBeGreaterThan(3000);
});

test('a refreshed preview keeps its scroll position, also after two quick changes', async ({ page }) => {
  await page.setViewportSize({ width: 1400, height: 700 });
  await openEditScreen(page, 'table-customized');
  await page.evaluate(() => {
    window.__mtrnPreviewHtml = '<iframe id="mtrn-table-new" style="display:block;height:150px"></iframe>';
    const box = document.getElementById('mtrn-preview');
    box.querySelector('iframe').style.height = '3000px';
    box.scrollTop = 1200;
  });
  const top = () => page.evaluate(() => document.getElementById('mtrn-preview').scrollTop);
  expect(await top()).toBe(1200);

  await page.fill('#mtrn_font_size', '15');
  await settle(page);
  await page.fill('#mtrn_font_size', '16');
  await settle(page);
  expect(await top()).toBe(0); // the new embed is still low

  // What frontend.js does when the embed reports its size
  await page.evaluate(() => {
    const embed = document.getElementById('mtrn-table-new');
    embed.setAttribute('data-mtrn-sized', 'true');
    embed.style.height = '3000px';
  });
  await expect.poll(top).toBe(1200);
});
