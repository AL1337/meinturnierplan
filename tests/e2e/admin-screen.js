// Shared by the admin specs: loads a PHP-captured edit screen
// (tests/golden/expected/{case}/) with the real admin scripts, and answers
// the REST calls with the fixture tournaments
//   golden1: groups A/B, final round, courts, group column, no referees
//   single1: one group, nothing optional
//   html1:   names containing markup
//   broken1: the service is unreachable
// Any other ID is unknown to the service.
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '../..');
const EXPECTED = path.join(ROOT, 'tests/golden/expected');
const read = (p) => fs.readFileSync(p, 'utf8');

const JQUERY = read(path.join(ROOT, 'node_modules/jquery/dist/jquery.min.js'));
const STYLE_CSS = read(path.join(ROOT, 'assets/css/style.css'));
const SCRIPTS = ['admin-meta-boxes.js', 'shortcode-generator.js', 'admin-preview.js'].map((file) => read(path.join(ROOT, 'assets/js', file)));

// Globals WordPress would provide. window.__mtrnCalls records every request;
// window.__mtrnHold makes requests wait until window.__mtrnRelease() is called.
// window.__mtrnPreviewHtml replaces the answer of the preview route.
function harness(jsConfig) {
  return `
    window.mtrnShortcodeConfig = { fieldId: 'mtrn_shortcode_field', copyButtonId: 'mtrn_copy_shortcode', successMessageId: 'mtrn_copy_success', fieldPrefix: 'mtrn_', updateCallback: 'updateShortcode' };
    window.mtrnMetaBoxConfig = ${JSON.stringify(jsConfig.metaBox)};
    window.mtrnPreviewConfig = ${JSON.stringify(jsConfig.preview)};
    jQuery.fn.wpColorPicker = function (options) { window.__mtrnPicker = options; return this; };
    window.__mtrnCalls = [];
    window.__mtrnHold = false;
    window.__mtrnFailPreview = false;
    (function () {
      var held = [];
      window.__mtrnRelease = function () { held.splice(0).forEach(function (go) { go(); }); };
      var team = function (id, name) { return { displayId: id, name: name }; };
      var none = { showCourts: false, showGroups: false, showReferees: false, finalMatches: false };
      var tournaments = {
        golden1: { name: 'Golden Cup', groups: ['A', 'B'], hasFinalRound: true, participants: [team('1', 'Team One'), team('2', 'Team Two'), team('3', 'Team Three'), team('4', 'Team Four')], features: { showCourts: true, showGroups: true, showReferees: false, finalMatches: true } },
        single1: { name: 'Single Group', groups: [], hasFinalRound: false, participants: [team('1', 'Solo A'), team('2', 'Solo B')], features: none },
        html1: { name: '<img src=x onerror="window.__mtrnXss=1">', groups: ['<b>A</b>'], hasFinalRound: false, participants: [team('1', '</option><img src=x onerror="window.__mtrnXss=1">')], features: none }
      };
      function answer(request) {
        if (request.path.indexOf('/meinturnierplan/v1/preview/') === 0) {
          if (window.__mtrnFailPreview) throw { code: 'fetch_error', message: 'offline' };
          return { html: window.__mtrnPreviewHtml || '<div class="fake-preview">' + JSON.stringify(request.data.values) + '</div>' };
        }
        var id = new URLSearchParams(request.path.split('?')[1]).get('id');
        if (tournaments[id]) return tournaments[id];
        if (id === 'broken1') throw { code: 'mtrn_service_unreachable', message: 'SERVICE DOWN', data: { status: 502 } };
        throw { code: 'mtrn_tournament_not_found', message: 'UNKNOWN ID', data: { status: 404 } };
      }
      window.wp = {
        url: { addQueryArgs: function (path, args) { return path + '?' + new URLSearchParams(args).toString(); } },
        apiFetch: function (request) {
          var call = { method: request.method || 'GET', path: request.path, values: request.data ? request.data.values : undefined, aborted: false };
          window.__mtrnCalls.push(call);
          return new Promise(function (resolve, reject) {
            if (request.signal) request.signal.addEventListener('abort', function () { call.aborted = true; reject({ name: 'AbortError' }); });
            var go = function () { try { resolve(answer(request)); } catch (error) { reject(error); } };
            if (window.__mtrnHold) held.push(go); else go();
          });
        }
      };
    })();
  `;
}

exports.EXPECTED = EXPECTED;
exports.read = read;
exports.cases = () => fs.readdirSync(EXPECTED).filter((d) => fs.existsSync(path.join(EXPECTED, d, 'admin-js-config.json'))).sort();

exports.openEditScreen = async (page, name) => {
  const dir = path.join(EXPECTED, name);
  const jsConfig = JSON.parse(read(path.join(dir, 'admin-js-config.json')));

  await page.clock.install();
  // Nothing external may load: the captured form contains the embed iframe
  await page.route(/^https?:\/\//, (route) => route.abort());
  await page.setContent(`<!doctype html><html><head><style>${STYLE_CSS}</style></head><body><div id="poststuff">${read(path.join(dir, 'admin-form.html'))}${read(path.join(dir, 'admin-shortcode-box.html'))}</div></body></html>`);
  for (const content of [JQUERY, harness(jsConfig), ...SCRIPTS]) {
    await page.addScriptTag({ content });
  }
  // Let every document-ready handler and the first lookup finish
  await page.evaluate(() => new Promise((resolve) => jQuery(resolve)));
  await page.clock.runFor(50);
};
