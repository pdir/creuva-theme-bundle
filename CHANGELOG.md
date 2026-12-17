# Changelog

[//]: <> (
Types of changes
    Added for new features.
    Changed for changes in existing functionality.
    Deprecated for soon-to-be removed features.
    Removed for now removed features.
    Fixed for any bug fixes.
    Security in case of vulnerabilities.
)

## [1.5.0](https://github.com/pdir/creuva-theme-bundle/tree/1.5.0) – 2026-12-17

- [Added] Klaro consent manager in the Creuva design: cookie notice as card, notice as modal, settings modal with switches, contextual consent notices (light and `cm-dark`) and embedded variants follow the theme colors, dark mode, corner radius and fonts (`components/_klaro.scss`); separate stylesheet `creuva-klaro.css`, loaded by `KlaroStylesheetListener` only on pages that include Klaro (no dependency on the Klaro bundle)

## [1.4.1](https://github.com/pdir/creuva-theme-bundle/tree/1.4.1) – 2026-12-11

- [Fixed] Demo import: articles of pages with a folder alias (e.g. `shop/zubehoer`) get a valid alias without a slash (`shop-zubehoer-…`)

## [1.4.0](https://github.com/pdir/creuva-theme-bundle/tree/1.4.0) – 2026-12-11

- [Added] Twig function `creuva_og_image(path|uuid, alt)`: content of the page (e.g. the product details of the Creuva shop) sets the link preview image (`og:image`)
- [Added] Form errors of Contao widgets are linked to their field (`aria-invalid`, `aria-describedby`) and the first invalid field gets the focus; content loaded later dispatches `creuva:updated`
- [Changed] The page header counts as image source for the link preview, before images further down the page
- [Added] Page layout: setting "Header background" (*Creuva design*), the header as a surface with a line below or tinted; the default stays the page background, so existing websites do not change (demo definitions: `design: {header: surface}`)
- [Changed] The element after the breadcrumb (e.g. the page header) follows with the same space as above the breadcrumb
- [Added] Content element "Announcement bar" (`creuva_announcement`): container for short announcements above the header (layout slot "top", usually created under *Themes › Content elements*), several announcements change with a fade and can be browsed with arrows; color primary, accent or muted, interval in seconds (0 = arrows only), optionally dismissible (stored in `localStorage`); two lines at most on small screens. Used in the standard and shop demo and shown in the styleguide
- [Added] Demo definitions: nested content elements of the theme (`children` in `themeElements`), export of theme content elements in the layout slots (`layout: {top: ['content:<key>']}`)
- [Added] Header module: "Header actions" (*Modules on the right of the header*), small modules and content elements of the theme next to the search and the CTA button, e.g. an account link or the cart of a shop; they stay visible next to the burger button on small screens
- [Added] Front end module "Creuva account link": person icon that links to the login page or, for logged in members, to the account page, optionally with the first name
- [Added] Demo extensions (`DemoExtensionInterface`, `AbstractDemoExtension`, tag `creuva.demo_extension`): other bundles add own demos, import and export own data next to the pages, resolve own references (`<type>:<key>`) and add a section to the styleguide; used by the Creuva shop (`pdir/creuva-isotope-bundle`)
- [Added] Demo definitions: content elements of the theme (`themeElements`, `content:<key>`, e.g. in the header actions), member groups (`memberGroups`, `member_group:<key>`, an existing group with the same name is reused), comma separated references (`{csv: […]}`) and virtual fields stored in `jsonData`
- [Added] Export: member groups, the pages of the fields `pwResetPage`, `creuvaAccountPage` and `creuvaLoginPage`, references inside rows of wizards and the data of demo extensions
- [Added] Page layout: Twig blocks `creuva_stylesheets` and `creuva_scripts` for the assets of extensions
- [Added] Tables in the running text of text elements are styled: open table with row lines and a small muted head, also inside cards
- [Added] Demo import: `file:files/<path>` references an existing file or folder in the file manager (e.g. `logo: file:files/design/logo.svg`) without copying it; files missing in `tl_files` are synchronized

## [1.3.0](https://github.com/pdir/creuva-theme-bundle/tree/1.3.0) – 2026-12-02

- [Added] License activation (*Layout › Creuva › License*): with a license of the pdir license check, the "powered by contao-themes.net" link is no longer shown. The license is a signed token (Ed25519) for the domain and its subdomains, stored in the website root and verified offline in the front end
- [Added] Back end: "Order license" button with a link to the shop and a link to the documentation (*Layout › Creuva*)
- [Added] Add a maintenance page in the Creuva design
- [Changed] The "powered by contao-themes.net" link has `rel="nofollow"`

## [1.2.0](https://github.com/pdir/creuva-theme-bundle/tree/1.2.0) – 2026-11-19

- [Added] Main navigation: menu items with a dropdown show a small chevron on desktop; on mobile, submenus are collapsed behind a "+" button (the one with the current page starts expanded)
- [Added] Content element "Header image": image at the top of the page over the full width or the content width, small, medium or large height or the image format, optional kicker and headline (h1) on a gradient
- [Fixed] Dark mode: surfaces in the primary color ("Hauptfarbe": sections, cards, call to action) use the primary color, lightened until it stands out from the background, with white text instead of the accent color, so they differ from "Akzentfarbe"; buttons keep the accent color

## [1.1.1](https://github.com/pdir/creuva-theme-bundle/tree/1.1.1) – 2026-11-17

- [Changed] Custom accent colors are used unchanged wherever they meet WCAG AA and only adjusted where needed (text on white, gray surfaces in dark mode, highlights on accent surfaces); the full screen hero darkens its gradient instead. The page layout preview shows the adjusted colors

## [1.1.0](https://github.com/pdir/creuva-theme-bundle/tree/1.1.0) – 2026-11-16

- [Added] Hero badge: appearances checklist, info, label, text, key figure and rating (stars), position (corners and middle of the edges), small headline, icon, link and note points ("!")
- [Fixed] The logo of the header and brand modules no longer has an alt text when the link already contains the visually hidden site name, so screen readers no longer read the name twice (Lighthouse "image-redundant-alt")
- [Changed] More package keywords and the support address `develop@pdir.dev` in the `composer.json`

## [1.0.0](https://github.com/pdir/creuva-theme-bundle/tree/1.0.0) – 2026-11-09

Initial release. Requires Contao 5.7 (PHP 8.3+) or Contao 6 (PHP 8.4+), the Theme Components Bundle 2.0 and the CSS Style Selector Bundle 2.1.

**Layout and design**

- [Added] Page layout of the type "Modern" with the Twig template `page/layout/creuva`, the same in Contao 5.7 and 6
- [Added] 17 color schemes from `config/color-schemes.json`, shown as tiles in the page layout; the build checks the WCAG 2.1 AA contrast of every scheme in light and dark mode
- [Added] Color modes light, dark and "system" (follows the operating system without flashing), typographies "Modern" (Plus Jakarta Sans) and "Editorial" (Fraunces) and four corner radii
- [Added] Design settings of the page layout can be overridden per website root
- [Added] Style switcher module to try out color scheme, color mode, typography and corner radius; administrators can save the selection for the website in the front end preview
- [Added] Self-hosted variable web fonts, no requests to Google
- [Added] Scroll animations (all sections or only with a CSS class) and hover effects
- [Added] Print styles: content only, black on white, link addresses after the links
- [Added] SVG icons are colored with the color scheme
- [Added] SVG favicon next to the favicon of the website root

**Content elements and modules**

- [Added] Content elements Hero (several image shapes, badge as a card), Logo bar and Match
- [Added] Front end modules Header (logo, main navigation with dropdowns, call to action, mobile menu, search), Brand, Logo bar and Style switcher
- [Added] Template variants for text (card, icon box, call to action, image and text, testimonial, team member, price card), description lists (key figures counting up, timeline, facts) and galleries (slider)
- [Added] Styles for the Contao core elements, news, events, FAQ, newsletter, comments, listing and search modules and the elements of the Theme Components Bundle 2.0
- [Added] Content slider with elements per view, arrows, dots and thumbnails
- [Added] News reader with a header like the hero, optional accent headline and reading time
- [Added] Responsive gallery images: the gallery template sets the `sizes` of every image for its tile
- [Added] The first large image of a page is loaded with high fetch priority
- [Added] CSS classes as categories and groups of the CSS Style Selector (colors, spacing, grids, animations, …), missing ones are added with `creuva:css-styles`
- [Added] Select fields styled without JavaScript

**Search engines and link preview**

- [Added] Open Graph tags and `twitter:card` on all indexable pages: news readers show the news as an article with its image and dates, other pages the first image of the main section or the preview image of the website root
- [Added] Preview image for social networks in the website root
- [Added] Canonical link enabled for new website roots, only the main section is added to the search index

**Installation and demos**

- [Added] `creuva:install` creates the theme, the modules and the page layout and assigns it to a website root; optionally with basic pages (`--with-pages`) or a demo (`--demo`)
- [Added] Four demos: Standard / Creative, Company, Portfolio / Studio and Sports club, each with pages, images, news, events, forms and an accessibility statement
- [Added] Demos from a folder in the file manager (`--demo=files/my-demo`) with the same syntax as the demos of the bundle
- [Added] `creuva:export` exports a website as a demo, including files, image sizes and the design settings
- [Added] `creuva:reset` deletes all contents (with a database backup), `creuva:install --replace` replaces a single website with the same domain and language in a multisite installation
- [Added] `creuva:styleguide` adds a styleguide page with all elements and variants
- [Added] Back end page for the theme setup and the demo import
- [Added] Module names and texts in German or English, depending on the language of the website root
