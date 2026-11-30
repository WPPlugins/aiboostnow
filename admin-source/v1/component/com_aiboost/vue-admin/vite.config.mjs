import { readFileSync } from 'node:fs'
import { resolve, dirname } from 'node:path'
import { fileURLToPath, pathToFileURL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { underTheWordPressWrapper, wordpressSheets } from './wordpressSheets.mjs'

const here = dirname(fileURLToPath(import.meta.url))

/**
 * DEV ONLY — hand the page the bootstrap the SERVER hands it in production.
 *
 * ⛔ WITHOUT THIS THE CATALOGUE IS A LIE. `abT()` resolves against
 * `window.aiBoostBootstrap.strings`, which PHP builds from the shipped `.ini`. On
 * a bare `vite dev` that object does not exist, every string falls back to its own
 * key, and the page you photograph is one no owner will ever see — every label
 * replaced by `COM_AIBOOST_…`. The one instrument every later screen is judged
 * against cannot be showing keys.
 *
 * ⚠️ IT READS THE SHIPPED `.ini` ITSELF rather than carrying a copy of the strings.
 * A copy could only drift, silently, while looking like a measurement — so the
 * catalogue shows exactly what the product ships, and a key added without a line
 * shows up here as the ugly key it is meant to be.
 *
 * `apply: 'serve'` — it never runs in a build, and there is no build entry that
 * could reach it: the build's input is `src/main.js`, not `index.html`.
 */
function devBootstrap() {
  return {
    name: 'ab-dev-bootstrap',
    apply: 'serve',
    transformIndexHtml() {
      const ini = readFileSync(
        resolve(here, '../admin/language/en-GB/com_aiboost.ini'),
        'utf8',
      )
      const strings = {}
      for (const line of ini.split(/\r?\n/)) {
        const m = /^([A-Z][A-Z0-9_]*)\s*=\s*"(.*)"\s*$/.exec(line.trim())
        if (m) strings[m[1]] = m[2].replace(/\\"/g, '"')
      }
      const boot = {
        strings,
        baseUrl: 'index.php',
        csrf: 'devtoken',
        settings: {},
        manifest: {},
        // The catalogue demos the two states the shell reads; neither reaches a server.
        settingsUnreadable: false,
        firstRunAnswered: true,
        version: 'dev',
        /*
         * ⛔ **WITHOUT THIS THE CATALOGUE IS A BLANK PAGE, AND IT WAS ONE FROM `5781db46` UNTIL
         * 2026-09-19.** `main.js` asks `bootFileArrived(boot)` before it mounts, and
         * `bootFileMissing.js:2` reads exactly `boot.bootFileLoaded === true`. That key was
         * introduced when the dictionary moved out of the admin page into a file the browser
         * keeps, and only `admin/src/Admin/Bootstrap.php` was taught to send it — this object
         * never carried it, so `drawMissingBootFile` ran instead, set `#ab-app` textContent to
         * the empty notice, and Vue never mounted. MEASURED the day it was found: 158 module
         * responses all 200, no page error, `#ab-app` innerHTML length 0 after 25 seconds.
         * ⚠️ The failure is silent in both directions — the page is blank rather than broken,
         * and a rig waiting on a selector inside it reports a timeout that reads as a missing
         * component. `scripts/_qa_bfs17_styleguide_fold.mjs` had been unrunnable that whole time.
         * Here it is unconditionally true: dev serves the dictionary inline, above, so the file
         * this flag reports on is never fetched at all.
         */
        bootFileLoaded: true,
      }
      /*
       * ⛔ **THE DESIGN SYSTEM IS INJECTED FROM HERE BECAUSE A STATIC HREF CANNOT
       * REACH IT.** `media/css/` sits OUTSIDE the vite root, so the only URL that
       * serves it in dev is `/@fs/<absolute path>` — and an absolute path typed into
       * `index.html` is one developer's disk. It was
       * `/@fs/C:/PROJEKTI/…` until order 0454, which meant that on every machine but
       * that one BOTH stylesheets 404'd and the catalogue rendered with no tokens and
       * no components at all.
       *
       * ⚠️ **AND IT FAILED SILENTLY, WHICH IS THE WHOLE COST.** An unstyled page is
       * still a page: it screenshots, it has text, it has a layout. `--ab-bg` is
       * simply undefined, so every surface is transparent and the light and dark
       * captures come out BYTE-IDENTICAL — which reads as "the theme toggle is
       * broken" rather than "the stylesheet is missing". 0454's eyes-on pass returned
       * DEFECT on exactly that and was looking at a page that does not exist.
       * A relative href does not fix it either: vite's SPA fallback answers
       * `/media/css/ab-tokens.css` with **index.html and HTTP 200**, so even a probe
       * that checks the status code is told everything is fine.
       *
       * Computed from `import.meta.url`, so it is right on every machine.
       */
      const cssDir = resolve(here, '../media/css')

      return [
        {
          tag: 'script',
          injectTo: 'head-prepend',
          children: 'window.aiBoostBootstrap = ' + JSON.stringify(boot),
        },
        // ⚠️ TOKENS BEFORE COMPONENTS — the order a real admin page loads them.
        // `shell.css` still arrives last, because `main.js` imports it.
        ...['ab-tokens.css', 'ab-components.css'].map((file) => ({
          tag: 'link',
          injectTo: 'head',
          attrs: { rel: 'stylesheet', href: '/@fs/' + resolve(cssDir, file).replace(/\\/g, '/') },
        })),
      ]
    },
  }
}

/**
 * AI Boost v1 — the admin bundle, one source built for each CMS and, on WordPress, for each edition.
 *
 *     pnpm run build                               all three, in this order:
 *     vite build                                   Joomla, the full edition
 *     vite build --mode wordpress                  the paid WordPress plugin, the full edition
 *     AB_EDITION=free vite build --mode wordpress  FREE (AI Boost on WordPress.org)
 *
 * The mode names the CMS, and `define` hands it to `src/cms.js`, the one file that reads it: a
 * screen that differs between the two imports `CMS` or `isWordPress()` from there, never reads
 * `__AB_CMS__` itself and never becomes a second copy of a file. Under `node --test` there is no
 * build, so `cms.js` reads `globalThis.__AB_CMS__` when a test sets it, and Joomla when none does.
 * Each edition's `src/editions/<edition>/buildOutput.mjs` names where its build goes, by CMS: Joomla's to
 * `../media/js/`, which the component ships and the PHP view loads; on WordPress, inside the plugin folder
 * its package copies whole. Only the chosen edition's file is read, so FREE's sources name only FREE's
 * folder. `emptyOutDir` is false because each is a shipped directory, not a scratch area.
 *
 * THE EDITION, AND THE PATTERN EVERY SCREEN FREE DRAWS FOLLOWS (WordPress wave 4, ticket 04).
 * `AB_EDITION` is the second switch beside the mode: `full` (unset means full), which Joomla and the paid
 * plugin get, or `free`, WordPress only. Any other value, or `free` without `--mode wordpress`, stops the
 * build. The switch is read here and nowhere else: it CHOOSES FILES, by pointing the import prefix
 * `#edition/` at `src/editions/full/` or `src/editions/free/`. No source file reads it, no `define` carries
 * it, and nothing in a built bundle asks which edition it is (the specification's constraint 7): a thing is
 * absent from FREE because FREE's bundle never imported its file. Outside a build, `package.json`'s
 * `imports` sends `#edition/` to the full edition, so `pnpm test` reads what Joomla and the paid plugin draw.
 * THE PATTERN IS CALLED AN EDITION PART. Tickets 16 to 19, and every later screen FREE draws, follow it:
 * 1. A LIST that differs between editions is a file of each edition, never a filter in a shared file:
 *    `sidebar.js` (the whole sidebar, in order), `routes.js` (the routes of the pages only that edition
 *    draws; a route both draw stays in `src/router.js`, and an address FREE does not list falls to the
 *    router's catch-all, the Dashboard) and `analyticsPanes.js` (the sub-tabs Analytics draws, in order).
 *    A section run, a sub-tab strip or a function that differs is the same kind of file (ticket 17:
 *    `aeoSections.js`, `orgPanes.js`, `indexingSections.js`, `schemaBusinessSections.js`, `schemaTypeOffer.js`).
 * 2. A PAID PART of a shared screen moves, exactly as it stood (its padlock, its badge, its words, its
 *    state), into a component of its own, `src/editions/full/parts/<Screen><Part>Part.vue`. The shared
 *    screen imports it as `#edition/parts/<Screen><Part>Part.vue` and draws it where the part stood.
 *    FREE's twin, `src/editions/free/parts/` under the same name, is `<template></template>` with the same
 *    props and no import: the slot is empty, so FREE draws nothing there and builds none of what the full
 *    part imports. The shared file then names no paid feature and no edition, only the part.
 *    Where the place a part leaves must close up (a sub-tab, a section number), the shared screen reads an
 *    edition list (rule 1), never the part. `tabs/AnalyticsTab.vue` is the first, and the model.
 *    A gate or badge around FREE's own fields (the gate around IndexNow, say) moves alone: the full part
 *    is the gate around `<slot />`, FREE's twin is `<template><slot /></template>`, and the fields stay in the
 *    shared screen between the part's tags (ticket 17, `tabs/SchemaTab.vue` has every shape).
 * 3. Each edition's folder holds the same file names, and no file outside `src/editions/` names one
 *    edition's folder. A source-reading test reads a screen as the full edition draws it through
 *    `__tests__/_full-edition-source.mjs`, which puts each full part back where the screen draws it; a
 *    rendering test picks an edition with the fifth argument of `__tests__/_render-screen.mjs`'s `compile`.
 * What can fail, and what catches it. A shared file that imports a full-edition file directly, not through
 * `#edition/`, carries it into FREE: `each-edition-builds-only-the-pages-it-lists.test.mjs` greps FREE's built
 * bundle for the tasks of the pages it leaves out, and holds rule 3. A FREE twin is empty by design, so a
 * twin that is empty by MISTAKE (a free field moved into a full part) is silent in every build: each screen
 * proves FREE's render draws its free fields, as ticket 04's test of the first part does. `pnpm test` reads the full edition through `package.json`, so a FREE list or twin no test renders
 * is unread. A PHP gate that reads a screen's, `navigation.js`'s or `router.js`'s source must read the full
 * edition's files beside it, or it goes red (or, worse, green on nothing) the day a part moves; for a screen,
 * `ab_as_the_full_edition_draws_it()` in `scripts/_full_edition_source.php` does what `_full-edition-source.mjs`
 * does for the Vue tests.
 *
 * ⚠️ FIXED FILENAMES, no content hash. Joomla serves these through its own
 * media handling and the view appends the package version as a cache-buster, so
 * a hash would only make the manifest's file list unpredictable.
 *
 * ⛔ THE BUILT FILES ARE REBUILT, NEVER MERGED (WordPress wave 3, ticket 02). All three `ab-admin.js`
 * are tracked: the task harness's `assertServedBundle` and
 * `scripts/test-v1-bundle-is-a-build-of-the-commit.php` read them from git.
 * 1. A commit that changes the source carries all three bundles, built by `pnpm run build` here from
 *    that same tree.
 * 2. `.gitattributes` marks each `-merge`, so git never splices two builds into a file that is a
 *    build of nothing: where both sides changed a bundle, the merge stops on it and keeps ours.
 * 3. The merger then settles any source conflict first, runs `pnpm run build` here, stages the
 *    bundles with `git add` and ends with `git merge --continue`. A built file is never edited by
 *    hand and never taken from one side.
 * The WordPress mode also puts every style rule of the bundle under `#ab-wordpress` and writes the two
 * admin sheets, built the same way, into the plugin's `media/css/` beside its `media/js/`; they are built
 * files under the same rule. Why: `wordpressSheets.mjs` (WordPress wave 3, ticket 24).
 */
const EDITIONS = ['full', 'free']

export default defineConfig(async ({ mode }) => {
  const cms = mode === 'wordpress' ? 'wordpress' : 'joomla'
  const edition = process.env.AB_EDITION || 'full'
  const { OUT_DIR } = EDITIONS.includes(edition)
    ? await import(pathToFileURL(resolve(here, 'src/editions', edition, 'buildOutput.mjs')).href)
    : { OUT_DIR: {} }
  if (!OUT_DIR[cms]) {
    throw new Error('AB_EDITION=' + edition + ', --mode ' + cms + ' -> ' + EDITIONS.join(' | '))
  }

  const wordpress = cms === 'wordpress'
  const outDir = OUT_DIR[cms]

  return {
    plugins: [vue(), devBootstrap(), ...(wordpress ? [wordpressSheets(resolve(here, outDir, '../css'))] : [])],
    define: { __AB_CMS__: JSON.stringify(cms) },
    resolve: { alias: [{ find: /^#edition\//, replacement: resolve(here, 'src/editions', edition) + '/' }] },
    css: wordpress ? { postcss: { plugins: [underTheWordPressWrapper()] } } : {},
    build: {
      outDir,
      emptyOutDir: false,
      rollupOptions: {
        input: './src/main.js',
        output: {
          format: 'iife',
          name: 'AiBoostV1Admin',
          entryFileNames: 'ab-admin.js',
          assetFileNames: (info) =>
            info.name && info.name.endsWith('.css') ? 'ab-admin.css' : '[name].[ext]',
        },
      },
    },
  }
})
