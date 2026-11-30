=== AiBoostNow: SEO & AI ===
Contributors: aiboost
Tags: seo, structured data, xml sitemap, robots.txt, llms.txt
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.2.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Makes your site readable to search engines and AI agents: meta tags, structured data, an XML sitemap, robots.txt and llms.txt.

== Description ==

AiBoostNow adds one menu to your admin, AI Boost. It holds a screen for each of these.

* **Structured Data.** Structured data is what a search engine or an AI assistant reads to understand, index and cite your pages.
* **Page SEO.** This screen decides what your pages call themselves in a search result, and which of them ask to appear there at all.
* **XML Sitemap.** Rather than wait for a crawler to find its way around link by link, you hand it the whole list of your pages at one address.
* **Social Sharing.** Paste one of your addresses into a chat or a social network and a card appears, with an image, a title and a line beneath. This screen is where you choose what goes on it, instead of letting the app choose.
* **Verification.** Proves to Google, Bing and Meta that the site is yours.
* **AI Discovery.** Serves `llms.txt`, a short plain description of the site and its main pages, at the address assistants look for.
* **IndexNow, a section of AI Discovery.** Sends the address of a changed page to Bing, Yandex, Seznam and the others that share IndexNow, instead of waiting for a crawl.
* **Robots.txt.** This screen answers the automated readers. It decides which of them may take your pages, and what they may do with them afterwards.
* **Site Health.** Most rows on this screen come from your server fetching your own site the way a visitor or a crawler would, and report what actually arrived.
* **AI Access.** This screen asks one question. Can the crawlers behind AI answers reach your pages and read them?
* **Pages.** Every address this site publishes, seen four ways.
* **Backup & Migration.** One file holds everything AI Boost has been told to do here, and it can be written out and read back.
* **Dashboard.** Everything AI Boost reports, summarised on one screen, with a way into the screen that owns each part.

AI Boost is free and stays free. AI Boost for WordPress is a separate paid plugin. It takes the place of this plugin, keeps your settings and adds more. Read about it on [aiboostnow.com](https://aiboostnow.com).

== Installation ==

1. In your admin, go to Plugins, then Add New Plugin, and search for AiBoostNow. Or choose Upload Plugin and pick the ZIP file.
2. Install and activate it.
3. Open AI Boost in the admin menu. The Dashboard shows which parts are switched on, with a way into the screen of each.
4. Open Site Health and press Check again. Your server fetches robots.txt, the sitemap, llms.txt and the home page, and each row says what arrived.

== Frequently Asked Questions ==

= Does AI Boost send anything off my site? =

Only when you switch on IndexNow. External services, below, says what goes and when. Site Health, AI Access and the address check on Pages fetch your own pages from your own server. A settings file you export goes to your browser and nowhere else.

= Will it change the robots.txt I already have? =

AI Boost keeps one clearly marked block at the end of the file and never touches a line you wrote. It switches that block on by itself once, when it is installed or updated. If you switch it off, it stays off.

= I already use another SEO plugin. Will they clash? =

AI Boost does not switch another plugin off. A part's card on the Dashboard gets an amber edge when an active plugin can publish the same thing, and a Site Health row says when something else on your site writes the same tag. You then choose which of the two keeps writing it.

= What happens to my settings if I delete the plugin? =

They stay, so a reinstall finds them. Deleting AI Boost removes its block from robots.txt, its logs and the results of its page checks.

= Where is the source code of the admin screens? =

They ship in this plugin. Source code and built files, below, names each built file, what it is made from and how to build it again.

== External services ==

AI Boost talks to one service outside your site, IndexNow, and only after you switch it on.

IndexNow tells search engines that share it, such as Bing, Yandex and Seznam, that a page on your site has changed, so they can visit it sooner. AI Boost posts to `https://api.indexnow.org/indexnow`, and IndexNow passes each notice on to the search engines that share it.

AI Boost calls IndexNow only while two switches on the AI Discovery screen are on, "Tell search engines when a page changes" and "Send automatically when you publish". Both are off until you turn them on. Then it sends one request each time you publish, update, unpublish, trash or delete a post or page of a public type. A draft, a scheduled, private or password-protected post, and one kept out of search or out of the sitemap, send nothing.

Each request is JSON with four fields:

* `host`, your site's host name, such as `example.com`
* `key`, your IndexNow key
* `keyLocation`, the address of the key file your site serves, such as `https://example.com/a7f3b9c2d5e8f1a4.txt`
* `urlList`, the address of the post or page, and its old address when the save changed it

Nothing about your visitors goes with it.

* IndexNow's [terms of use](https://www.indexnow.org/terms)
* The [Microsoft privacy statement](https://privacy.microsoft.com/privacystatement), for Bing, which receives every notice

== Source code and built files ==

Every PHP file in this plugin is its own source, and so is `media/js/ab-post-box.js`, written by hand. The build writes or copies the other files under `media/` and `language/`. The list below names what each comes from, and whether that ships here.

* `media/js/ab-admin.js`, `media/css/ab-tokens.css` and `media/css/ab-components.css` are the admin screens, built with Vite. The Vue and JavaScript files they are built from are in the `admin-source` folder, with the build's own configuration and a lockfile that pins every package version.
* `media/js/ab-boot-static.js` is data the admin screens read, one entry per line. It holds the settings each screen shows, taken from the classes in `lib/src/`, and the words the screens draw, taken from `language/en-GB/aiboost.json`. It is written when the plugin is built. No code is compiled into it.
* `language/en-GB/aiboost.json` holds the English words of the admin screens as JSON, one key and its text per line. The build writes it from the `.ini` language files of AI Boost's source. Those do not ship here, because WordPress.org does not accept `.ini` files in a plugin. The JSON holds every word this plugin takes from them, as plain text.
* `media/fonts/` holds IBM Plex Sans and IBM Plex Mono, copied unchanged from the @fontsource packages, beside a text file that says where they come from and the terms they ship under. Nothing in this plugin builds them.

To build the admin screens again you need Node.js 18 or later and pnpm. Open `admin-source/v1/component/com_aiboost/vue-admin` and run `pnpm install --frozen-lockfile`, then `AB_EDITION=free pnpm exec vite build --mode wordpress`. The build writes the three files to `admin-source/v1/wordpress/aiboost/media/`, and they match the ones in `media/`. The lockfile carries the build tools for two platforms only, Linux and Windows on 64-bit Intel or AMD processors (linux-x64 and win32-x64). On any other, macOS included, the build fails.

== Screenshots ==

1. The Dashboard, with a card for each part.
2. Structured Data, where the business behind the site is described.
3. Site Health, after Check again.
4. AI Discovery, with llms.txt and IndexNow.
5. Robots.txt, with an answer for each AI crawler.

== Changelog ==

= 1.2.1 =
* Cart, checkout and account pages stay out of the sitemap and llms.txt.

= 1.2.0 =
* With plain permalinks, robots.txt no longer points to a sitemap address that does not answer, and WordPress's own sitemap stays on.
* Site Health says why sitemap.xml, robots.txt and llms.txt do not answer under plain permalinks, and where in WordPress to change it.
* Field edges and links in the settings are easier to see.
* Structured Data, Page SEO, Social Sharing, XML Sitemap and AI Discovery say at the top when their switch is off, with a link to it.
* Every structured data item AI Boost publishes has an id that starts with `#aiboost-`, so a search engine does not mix it up with one another plugin publishes.
