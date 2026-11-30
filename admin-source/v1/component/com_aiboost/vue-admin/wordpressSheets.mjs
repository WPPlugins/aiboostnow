import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { dirname, resolve } from 'node:path'
import { fileURLToPath } from 'node:url'
import { preprocessCSS, resolveConfig } from 'vite'

/**
 * THE WORDPRESS BUILD OF THE ADMIN'S CSS (WordPress wave 3, ticket 24).
 *
 * WordPress's `forms.css` styles bare elements with selectors such as `input[type="text"]` and
 * `.wp-core-ui select`, one class and one element: they outrank our `.ab-input` and `.ab-select`, so in
 * WordPress every select and text input took a 40-px minimum height, WordPress's corners, padding and
 * colours (MEASURED on the local site, 7.1.4, `readings/24/local-base-1280.json`). Its state rules
 * (`:focus`, `:checked`, `:hover`) outrank them by one more class.
 *
 * So the WordPress build puts every rule of ours under `#ab-wordpress`, the element
 * `WordPressAdminPage::render` draws around `.ab-root`. An id outranks any class-and-element rule of
 * WordPress, and since every rule of ours gains the same id, our rules keep their order among themselves:
 * the admin computes in WordPress what it computes with no host sheet at all. Joomla's build and Joomla's
 * sheets are untouched. What only WordPress sets, which no rule of ours answers, is restated in
 * `src/wordpress.css`, appended to `ab-components.css` here and wrapped with it.
 *
 * `src/wordpress.css`, on WordPress only, holds six kinds of rule:
 * 1. What WordPress's forms.css and common.css set on a bare element and no rule of ours answers: a label's
 *    and a control's vertical-align, a select's and a checkbox's cursor, a checked box's own tick, a radio's
 *    flex display, a phone's `appearance: none` on text fields, a code element's margin. Each is restated at
 *    the reset's tier, `:where(.ab-root) <element>`, with the value the admin computes with no host sheet.
 *    And a time field's inner line, which Chrome pads and sets to its own line-height: in WordPress it stood
 *    7 px taller than the select beside it, 49.8 px against 42.4 at 1900 (the local site, 7.1.4, WordPress
 *    wave 6, ticket 15), and with the select's line-height and no padding it is 42.4. A date field's inner line is
 *    the same, and stood the same 7 px taller (ruling 25).
 * 2. WordPress's admin bar is fixed above 600px and 46px tall on a phone: the sidebar, a section's head, the
 *    drawer's bar and the opened drawer start below it; at 600px and under the bar scrolls with the page. A
 *    sticky table head is not among them: its scroll pane, `.ab-table-scope`, is what it sticks to, on Joomla
 *    too, and the bar's height pushed it over the Pages table's first row (32 px on the paid plugin's WordPress 7 bed).
 * 3. WordPress draws its own footer under the page, so our footer sticks to the window's foot and comes to
 *    rest above WordPress's, where Joomla's window fixes it over nothing.
 * 4. The shell's minimum height is Joomla's measure, the window less 1.25rem. Under WordPress's admin bar, an
 *    update notice and #wpbody-content's 65-px padding it made every screen taller than the window, 146 px on
 *    WordPress 6.8's floor bed (ticket 21), so a three-line screen scrolled. On WordPress the shell keeps no height of its own,
 *    at every width; with the layers of 6, it is outside a media query at `.ab-root`'s class tier, since the bundle's
 *    own rule carries the wrapper's id too and loads later.
 * 5. On a phone WordPress keeps a 10-px gutter beside the page, so at 390 the notice of a file set aside had
 *    288 px for its message and the copy's name, drawn whole since 1.1.8, takes 299: the notice cut its `.xml`
 *    off (the paid plugin's WordPress 7 bed, WordPress wave 5, ticket 09). At 600px and under that notice alone
 *    draws a tighter padding and gap; every other notice is drawn as on Joomla.
 * 6. A dialog's scrim at Joomla's layer, 1080, sat under WordPress's admin bar (99999) and left menu (9990), so
 *    both stayed undimmed (WordPress 7.1.4, ruling 58). On WordPress the dialog's layer is 100000, under the media
 *    library's 159900, and a toast's stays above it as on Joomla, so a toast now starts below the admin bar.
 * Each of those selectors carries `.ab-root`, so it outranks the bundle's own rule, which loads later.
 *
 * The sheets are built files, as the bundle is (`vite.config.mjs`): written by `npm run build` into
 * each WordPress plugin's `media/css/` (`vite.config.mjs`), tracked, marked `-merge`, and compared with a build of the commit
 * by `scripts/test-v1-bundle-is-a-build-of-the-commit.php`.
 */
export const WORDPRESS_WRAPPER = '#ab-wordpress'

const here = dirname(fileURLToPath(import.meta.url))
const COMPONENT_CSS = resolve(here, '../media/css')

export const WORDPRESS_SHEETS = {
  'ab-tokens.css': [resolve(COMPONENT_CSS, 'ab-tokens.css')],
  'ab-components.css': [resolve(COMPONENT_CSS, 'ab-components.css'), resolve(here, 'src/wordpress.css')],
}

function insideKeyframes(rule) {
  for (let p = rule.parent; p && p.type !== 'root'; p = p.parent) {
    if (p.type === 'atrule' && /keyframes$/i.test(p.name)) return true
  }
  return false
}

/** The postcss step: each selector of each style rule under the wrapper; a keyframe's frames stay frames. */
export function underTheWordPressWrapper() {
  return {
    postcssPlugin: 'ab-under-the-wordpress-wrapper',
    Once(root) {
      root.walkRules((rule) => {
        if (insideKeyframes(rule)) return
        rule.selectors = rule.selectors.map((s) => `${WORDPRESS_WRAPPER} ${s}`)
      })
    },
  }
}

let standalone = null

/** `css` as the WordPress build ships it; `filename` names it for vite's messages. */
export async function wrapForWordPress(css, filename, config = null) {
  if (!config) {
    standalone ??= resolveConfig({ configFile: false, root: here, logLevel: 'silent', css: { postcss: { plugins: [underTheWordPressWrapper()] } } }, 'build')
    config = await standalone
  }
  return (await preprocessCSS(css, resolve(COMPONENT_CSS, filename), config)).code
}

/** The vite step of the WordPress mode: writes both sheets into `outDir`, beside the plugin's other media. */
export function wordpressSheets(outDir) {
  let config = null
  return {
    name: 'ab-wordpress-sheets',
    apply: 'build',
    configResolved(resolved) { config = resolved },
    async closeBundle() {
      mkdirSync(outDir, { recursive: true })
      for (const [sheet, sources] of Object.entries(WORDPRESS_SHEETS)) {
        const css = sources.map((path) => readFileSync(path, 'utf8')).join('\n')
        writeFileSync(resolve(outDir, sheet), await wrapForWordPress(css, sheet, config))
      }
    },
  }
}
