# Changelog

All notable changes to this module are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the versioning follows
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.10.43] - 2026-12-14

### Changed

- **"Update all" shows a progress bar in its dialog.** After "Update" the dialog stays open: above
  the bar it says which module is being updated, for example "3 of 14: Search", and the bar fills
  after each module. It cannot be closed while the queue runs. At the end it shows the summary
  and "Reload the list". The progress line from 0.10.42 under the buttons is gone. Translated
  into every Quince language.

## [0.10.42] - 2026-12-14

### Fixed

- **"Update all" shows its progress at the top.** While the queue runs, a line under the buttons
  says which module is being updated, for example "Updating 3 of 14: Search". Before, the
  progress showed only on the module cards further down the page, so nothing seemed to happen.
  Translated into every Quince language.

## [0.10.41] - 2026-12-14

### Fixed

- **The "Update all" dialog dims the whole panel.** The dimmed background used to stop short of
  the panel header and the right edge of the window; the dialog now sits directly in the page
  body.

## [0.10.40] - 2026-12-14

### Changed

- **"Update all" asks in the panel's own dialog** instead of the browser's confirm box. The dialog
  is translated into every Quince language, opens with the focus on Cancel, and closes with Esc
  or a click outside it. Without maintenance mode it shows the warning and a link to the
  maintenance page.

## [0.10.39] - 2026-12-14

### Added

- **Update all.** The Quince modules screen has an "Update all" button that updates every module
  with a new release one after another, each in its own request so the server time limit is not
  hit, with progress and the result next to each module. One failed module does not stop the
  rest; the engine is updated last. The theme keeps its own button.
- **Maintenance mode advice**, as in the PrestaShop Module Manager: while the shop is not in
  maintenance mode and updates are waiting, the screen shows the PrestaShop warning with a link to
  the maintenance page, and the confirmation before "Update all" repeats it.
- **Switched on / Switched off** next to every installed module, separate from the version state.
  Before, a switched-off module showed only "Update available" when it had an update.

### Fixed

- **AI Feed** has its name and description on the Quince modules screen instead of "Aifeed".

## [0.10.38] - 2026-12-14

### Added

- **Latvian and Estonian translations.** The module now ships in Polish and eleven more
  languages.

### Fixed

- **Admin menu tab names follow the shop languages.** The tab now has a translatable
  name, and the upgrade re-translates tab names in every installed language.
- **Screen titles are translated.** The title passed to the panel was plain English text.
- **Texts that never reached the translator now do**: product page element names and
  options, the module list, error messages of the appearance screen, package and icon pack
  installers. They showed in English even in the Polish panel.
- **Labels in the header and menu**: when a language has no label of its own, the shop shows
  the theme's translated default instead of the label typed for another language.
- **Top bar and footer texts** (promotion bar, opening hours, company text, copyright,
  footer links) no longer show text typed for another language; an empty field hides the item.
  Address, phone and e-mail stay shared between languages.
- **Notifications setting works.** Dark, light or brand colour chosen in Appearance now reaches
  the shop; the toast colours were computed but never sent.
- **Multilingual fields open on the employee's language**, not on the first one in the list.

## [0.10.37] - 2026-12-10

### Added

- **Translations in nine languages**: French, Spanish, Italian, German, Czech, Portuguese
  (Portugal), Ukrainian, Lithuanian and Slovak, in `translations/<locale>/`.

### Fixed

- **Listing screen**: the hint about promotion slots had Polish as its source text, so the
  panel in English and every other language showed it in Polish.

## [0.10.36] - 2026-12-09

### Security

- **Form guard**: the newsletter, "Notify me when available" and contact forms of the
  Quince theme accept a submission only with the guard fields, like the register and
  checkout forms. Before, a request without them skipped the guard, the repeat limit and
  reCAPTCHA. This covers the newsletter module's own `subscription` address too, which
  takes a subscription or unsubscription without any button. The order detail message
  form, which uses the same button name as the contact form, is not affected.
- **Form guard, sign in and password reset**: the sign in form (login page and the
  checkout drawer) and the "Forgot your password?" form go through the guard: repeat
  limit and reCAPTCHA. PrestaShop itself has no limit on sign in attempts.
  **Requires the Quince theme version that adds the guard fields to these forms.** With
  an older theme, signing in is rejected, so update the theme first.

## [0.10.35] - 2026-12-08

### Added

- **Main menu, own links**: each link has an "Open in a new tab" switch, for links that
  lead to another website. Off by default, so saved links keep opening in the same tab.
  The shop shows it with Quince theme 0.1.72.

## [0.10.34] - 2026-12-07

### Fixed

- **Main menu, "Categories in the menu"**: the categories can be dragged into order, as
  the card says. Before, the rows had no handle and the order could not be changed.
- **Main menu, nothing chosen yet**: the switches of all categories show as on, because
  with no choice saved the menu shows the whole catalogue. Before, all switches showed
  off while the menu showed every category. Switching one off and saving keeps the rest
  as the chosen list.

## [0.10.33] - 2026-12-06

### Fixed

- **Quince modules screen**: after the back office session expired, logging in again
  brought the browser back to the refresh or install address with a plain GET and showed
  a "405 Method Not Allowed" error page. Such a visit now opens the module list without
  refreshing or installing anything.

## [0.10.32] - 2026-12-05

### Added

- **Category description, FAQ**: a "Frequently asked questions" section in a category
  description (an `<h2>` heading followed by questions in `<h3>`) is shown as a collapsible
  accordion, the same as the FAQ under a blog post. The answers stay in the page HTML.
  Descriptions without such a section are shown unchanged. Needs Quince theme 0.1.66.

## [0.10.31] - 2026-12-03

### Changed

- **Product page, gallery**: the thumbnail option is called "Thumbnail strip". Phones no
  longer show dots under the photo, so the old name described something that is gone.

## [0.10.30] - 2026-12-02

### Fixed

- **Wishlist**: the header icon and the heart on product cards show only when the
  Wishlist module (blockwishlist) is installed and enabled. A disabled module still
  counted, so the icon led to a 404 page.

## [0.10.29] - 2026-11-29

### Added

- **Home page, choice tiles**: a layout setting at the top of the column, "Tile" (as
  before) or "Card": the photo on the left, a line above the title, the title, a
  description, the number with the price "from" and up to two buttons. The second button
  has its own department, takes the brand from the tile and can show its number of
  products in brackets. The panel shows only the fields of the chosen layout. Needs the
  Quince theme 0.1.44.

## [0.10.28] - 2026-11-29

### Changed

- **Home page panel**: nesting levels alternate white and grey (section, its inside,
  column, tile, tile steps, feature rows), and only the rows that fold (section and tile)
  keep a border. Four levels no longer read as a stack of lines.

## [0.10.27] - 2026-11-29

### Fixed

- **Home page panel, choice tiles**: folded tiles take the full width of the list, as
  unfolded ones do, and each tile's arrow points down when folded and up when unfolded
  (before, every tile in an open section showed the arrow up).

## [0.10.26] - 2026-11-29

### Added

- **Product card, tile**: a cog next to "Tile" opens the hover effect: "Outline" (as before)
  or "Dark content", where the text part turns ink with white text, as the choice tiles on
  the home page. The photo and the buy button stay as they are. Needs the Quince theme
  0.1.43. The row is unchanged.

## [0.10.25] - 2026-11-29

### Changed

- **Home page, choice tiles**: on a gradient background the text turns light when it has
  at least 3:1 with both ends (the WCAG threshold for large bold text), and the line
  between the photo and the text takes the darker end of the gradient. Needs theme
  0.1.41.
- **Home page, tile background**: "From", "To" and "Angle" of a gradient stand in one
  row, with the palette hint under the row (choice tiles and the single product tile).

## [0.10.24] - 2026-11-29

### Added

- **Home page, choice tiles**: a tile can take several departments. The number of
  products and the price "from" cover all of them, each with its subcategories. The link
  leads to the department that holds them all, with the chosen departments ticked in its
  "Categories" filter, and the panel warns when that filter is missing from its template.
  A tile saved with one department keeps it.

## [0.10.23] - 2026-11-29

### Added

- **Home page, choice tiles**: a new column type. Each tile leads to a category list with
  the filter ticked (category with its subcategories, brand, one or more features with
  one or more values each). The number of products and the lowest price ("from") are
  counted live from the catalogue, the same way the list counts them.
- The panel shows the result of every tile (count, price, link to the filtered list) and
  warns when a feature or the brand is missing from the filter template of the category.
- Tile photo: the cover of the first product, a chosen photo of a chosen product, or an
  own photo (upload or address). Up to three lines of parameters, a word next to the
  number with three forms ("version|versions|versions"), tiles per row, photo above or
  beside the name and the tile background, as for the single product tile.
- Requires theme 0.1.39 for the look of the tiles.

## [0.10.22] - 2026-11-28

### Changed

- **Home page, category tiles**: "Tiles per row" is now the first field of the column,
  in one row with "Categories", instead of at the bottom after the look settings.

## [0.10.21] - 2026-11-28

### Added

- **Home page, category tiles**: new field "Tiles per row". Eight categories can now
  stand as two rows of four instead of five and three. Empty keeps the previous
  layout (all tiles in one row, at most the shop grid); the number never goes above
  the shop grid.

## [0.10.20] - 2026-11-27

### Added

- **Support strip**: every Quince panel screen shows a thin strip under the save bar
  ("Support the project with a virtual coffee. Report a bug or your own idea for
  development.") with a button to the Support tab. Modules with their own panel
  layout include it from the engine. The Support tab itself does not show it.

### Fixed

- The Support tab is highlighted in the menu when open.

## [0.10.19] - 2026-11-27

### Added

- **Support**: a new last tab in the System group. It links to the project on Ko-fi and
  to the project website, and lists the engine, the Quince theme and every installed
  Quince module, each with a link to report a bug, a suggestion or a remark in its own
  GitHub repository.

## [0.10.18] - 2026-11-27

### Changed

- **Homepage**: in a section split by percent, the column width is given in units of
  the row width (`cqi`) instead of percent. The look does not change. Quince theme
  0.1.36 lays out a row of large product tiles as a grid, where a percent would be
  counted from the column, not from the row.

## [0.10.17] - 2026-11-27

### Added

- **Homepage, Single product tile**: "Tile background", separate from the section
  background. The same choices as the section (none, light grey, grey, dark, brand
  colour, gradient, photo). Two tiles in one section can have different
  backgrounds, and the section band its own. Light text and the hover colour of the
  name are picked for contrast with the tile background, as for the section. The
  field is hidden when the product is alone in the section and not in "Half and
  half", since there is no tile to paint.

### Changed

- The section background always paints the band. Before, a section with one
  product in "Half and half" gave its background to the content column and left the
  band on the page background. That column now takes the tile background. Sections
  saved before this version keep their look: their background moves to the column
  and the section background becomes "None".

## [0.10.16] - 2026-11-27

### Added

- **Product lists, Filters**: "Values with the most products first", on by default.
  Values in a filter group are listed from the one with the most products; equal
  counts keep the filter module's order (alphabetical or value positions). Switched
  off, the order is the filter module's, as before. Works with the "Show more"
  threshold: the most common values stay visible, the rare ones fold under the button.
  Needs the Quince theme 0.1.34 (Smarty modifier `qfacetorder`).

### Changed

- **Home page, large product teaser**: the photo is chosen by the browser from the
  shop's thumbnail sizes (`srcset`) instead of always the largest one, so a column a
  third of the page wide no longer loads a 1600 px file.

## [0.10.15] - 2026-11-26

### Added

- **Product images**: after a product photo is uploaded, the engine creates the
  thumbnail formats that are missing (WebP, and AVIF or PNG when they are switched on
  in the image settings). The Webservice (`POST /api/images/products/{id}`) creates
  thumbnails only as JPEG, so photos sent by an integration had no WebP until the next
  thumbnail regeneration. Runs on the `actionWatermark` hook, which every upload
  sends (Webservice, back office, CSV import). It creates only files that do not exist,
  never overwrites or deletes; a failure goes to the shop log and does not stop the
  upload.
- **Home page, category tiles**: "Photo shade" with four styles: Dark, Brand colour,
  Light and Custom, plus "Shade strength" (40-100%) and "Photo visibility" (30-100%).
  Custom adds the shade colour and the frame colour on hover. Text and button colours
  are matched to the shade for contrast: on the brand colour the button turns dark.
  A column saved earlier with a shade colour opens as Custom and looks the same.
- **Home page, gradient background**: text on a gradient is light or dark, whichever
  reads better on both ends; with light text the section takes the dark-section look
  (label, features, secondary button). The panel warns when the two colours are so far
  apart that neither reads well on the whole gradient.
- **Home page, product name on a dark background** (dark, photo, gradient with light
  text): on hover the name takes the brand colour, or the brand colour lightened to a
  3:1 contrast when the brand is too dark; when no colour reaches 3:1, the name stays
  as it is.

Needs the Quince theme 0.1.33 or newer.

## [0.10.14] - 2026-11-26

### Added

- **Home page, category tiles**: "Category description" switch on the column. On
  (as before) shows the category description under the name, off hides it.
- **Home page, category tiles**: "Photo shade colour" for photo tiles: a step of the
  shop palette or a hex code. Empty keeps black, as before. Needs the Quince theme
  0.1.32 or newer.

### Changed

- **Home page, category tiles**: the description is shown in full. It was cut after
  90 characters and ended in the middle of a sentence.

## [0.10.13] - 2026-11-26

### Added

- **Home page, single product**: a new photo option, "Half and half", for a product
  that is the only column of its section. The photo and the content stand in two
  equal columns of the same height, framed together; the content column takes the
  section background (colour, gradient or photo) and the section itself stays on
  the page background. Pills stay in the content column, blocks go below across
  the full width. With "Edge to edge" the block runs across the whole window.
  Needs the Quince theme 0.1.30 or newer for its look.

### Changed

- **Home page, single product**: the photo setting shows only the options that
  change something in the current layout: "Beside the name" and "Half and half"
  for a product alone in its section, "Above the name" and "Beside the name" when
  the section has more columns. Before, "Above the name" was offered for a product
  alone in its section and did nothing.

### Fixed

- **Home page, single product**: a product that cannot be added to the cart from a
  list showed "See details" twice. The second button now appears only next to
  "To cart".

## [0.10.12] - 2026-11-26

### Fixed

- **Home page sections**: 24 options in the section settings were shown in English
  on a Polish back office (column types, product sources, tile and photo options,
  section backgrounds and others). They are translated now.
- **Home page sections**: the "Full width" section option was shown as "Cały rząd",
  the Polish name of a listing option with the same English label. It is now
  called "Window width" ("Szerokość okna").

## [0.10.11] - 2026-11-26

### Changed

- **Home page sections**: the heading link is set separately for each language, like
  the heading text and the link text, so the English page can link to English
  content. A link saved before applies to every language, so nothing changes until
  you edit it. The link and its text stand side by side in their own row.

## [0.10.10] - 2026-11-25

### Fixed

- **Form guard**: the contact form, the newsletter sign-up and the back-in-stock alert
  were rejected whenever reCAPTCHA was on. Their names were missing from the list of
  known forms, so the guard checked them as a generic form, and Quince reCAPTCHA
  rejected the token as one fetched for a different form.
- **Panel**: in a multi-line field with languages (e.g. the email message in Contacts),
  the language list opened under the whole text area instead of under the language
  button.

## [0.10.9] - 2026-11-24

### Added

- **Quince modules**: Quince Notifuse in the module list, with its name, description
  and icon, so it can be installed and updated from the engine.

## [0.10.8] - 2026-11-23

### Added

- **Product lists → Filters**: new setting "Values in a filter before "Show more"",
  10 by default, 0 shows all values. A longer filter group shows its first values and
  a "Show more" button (Quince theme 0.1.17).
- Smarty modifier `qfacetlimit` that gives the theme this setting. The filter panel is
  built before PrestaShop passes the module variables to templates, so the theme asks
  for the value itself.

## [0.10.7] - 2026-11-22

### Added

- **Product lists → Subcategories**: new switch "Without a thumbnail, show the category
  image", on by default. A subcategory without its own thumbnail shows its category
  image in the tile instead of an empty tile. Needs the Quince theme 0.1.14.

### Changed

- **Tools → Image sizes and formats** covers every image type of the theme, with what
  each one is used for: products, categories, brands, suppliers and stores (new:
  `stores_default`, 287 × 160). A type missing one of these shows it, and **Apply
  recommended settings** adds it. Before, an existing type got only its size, so brand
  and supplier logos could have no generated sizes. Uses the shop already added
  outside the set are kept.

## [0.10.6] - 2026-11-21

### Changed

- **Tools → Image sizes and formats**: the recommended sizes of product cards
  (`home_default`) and of the photo on the product page (`medium_default`) follow the
  page width and the number of listing columns set in Appearance. For example a page
  of 1520 px with 4 columns gives 400 and 1000 px, the default 1200 px with 4 columns
  300 and 800 px. The zoomed photo (`large_default`, 1600 px) and the small types stay
  fixed. The screen shows which width and columns the sizes come from.

## [0.10.5] - 2026-11-17

### Fixed

- The category picker (for example on **Feature rank**) opens over the save bar.
  Before, the bottom of the category list hid under it.

## [0.10.4] - 2026-11-17

### Added

- **Tools → Image sizes and formats**: the image types and file formats the Quince
  theme needs (small 200, cart 250, home 450, medium 800, large 1600, category 300,
  JPEG with WebP), next to what the shop has, and a button that sets them. The
  thumbnails are then regenerated in **Design → Image settings**.
- Installed in a shop without product photos, the engine sets these image sizes and
  formats itself.

- **Product card → Badges on the photo** has a list of badge kinds under ☰, separately
  for the tile and the row: new, on sale, discount, pack, out of stock, online only
  and condition. All are on until the shop switches one off.

### Changed

- The number of features a product card shows in the list view is set only in
  **Product card** (row, "Features"). The field on **Product lists** is gone; the
  update moves a number set there to **Product card** unless that screen already
  has one.

### Fixed

- The settings of the **Product card** screen reach the shop. The theme now reads
  them (Quince theme 0.1.12); before, the screen saved them and the cards ignored
  them.

## [0.10.3] - 2026-11-17

### Added

- The theme gets the page width (`listing.container`) next to the number of
  columns, so product cards can ask the browser for a picture as wide as the card.

## [0.10.2] - 2026-11-16

### Fixed

- Product page carousels "Products from the same category" and "Recently viewed"
  show as many products as set in **Product page → Carousels** ("How many
  products"). The core modules behind them fetch their own number of products
  first, so a lower number there (for example 4) capped the carousel whatever the
  engine said. Saving the screen now writes the number to those modules as well,
  and the update does it once for the current settings.
- **Check for updates** on the Quince modules screen downloads a fresh release list.
  The project page keeps the file in a CDN for up to 10 minutes, so a check right
  after a release still saw the old list. The message now says how many updates
  are available instead of "The release list is up to date".

### Changed

- Product lists, zone "Below the list": the element "Pagination" is called
  "Further products". The same element shows page numbers or the load-more button,
  depending on "How the customer reaches further products", so it is needed in
  both modes.

## [0.10.1] - 2026-11-16

### Fixed

- Bands with a background picked from the palette (header, top bar, menu, footer)
  follow the ink colour. On a light band the text and the hover background of the
  actions (for example "Wishlist" in the header) use the ink when it is readable
  there (contrast 4.5:1 or more); before, they stayed a fixed black whatever the
  ink. Dark bands are unchanged.

## [0.10.0] - 2026-11-16

### Added

- **Sign-in and registration** screen (Pages group): account benefits shown next to
  the sign-in form and next to the registration form, a separate list for each page.
  A benefit has an icon and a title and description in every language; rows can be
  dragged, added and removed. Until the shop saves the screen, both pages show four
  default benefits in the customer's language. Needs the Quince theme 0.1.7.
- Benefit texts are plain text: tags are removed when saving and when reading, and
  the length is limited. The icon is a name from the engine's icon library.
- New palette colour `surface-page-sunken`: the page background a shade darker (or
  lighter on a dark page). For blocks that lie directly on the page next to a card.

## [0.9.0] - 2026-11-16

### Added

- **Product page → Carousels**: four new carousels built from the Quince Cross-selling
  product lists: spare parts, spare parts for, set items and in sets. They need Quince
  Cross-selling 0.3.1 and the Quince theme 0.1.5.
- Every product page carousel (related products, cross-selling, category products,
  recently viewed and the four new ones) has its own title for each language. An empty
  field keeps the default title, which is shown in the field.
- **Quince modules** screen: every module has its own icon. 13 icons come from Lucide
  (ISC licence, listed in `THIRD-PARTY-NOTICES.md`).

### Changed

- New module logo: the letter Q in the project gradient.
- Files in `src/` stop when opened directly instead of through PrestaShop.

## [0.8.4] - 2026-11-15

### Fixed

- The homepage no longer writes `Undefined array key "bleed"` warnings to the server
  log while the shop has no saved homepage sections. The built-in sections now get the
  same complete set of settings as saved ones. The page looks the same.

## [0.8.3] - 2026-11-15

### Security

- **Links typed in the back office accept only safe addresses**: `http`, `https`,
  `mailto`, `tel` and addresses within the shop. This covers the main menu, the footer,
  social icons, home page section links and the promo bar. A `javascript:` address
  is no longer saved, so it cannot run a script for a customer who clicks it.
- **The VAT number lookup (VIES) has a limit** of 20 requests in 10 minutes per
  visitor, and the country code is checked. Before, anyone could use it without limit
  and keep PHP processes busy, and VIES could block the shop.
- **Packages are downloaded only from Quince releases on GitHub**: the address is
  parsed and checked (host, path, no `..`), redirects may go only to GitHub's download
  hosts, and a package may not exceed 50 MB. The SHA-256 check stays.
- **Icons from an uploaded icon pack are checked**: an SVG with a script, event
  attributes or external links is skipped, and the back office says how many.
- Loading more reviews returns nothing for a product that is inactive or hidden, and
  the page number is capped.
- Form limits count each visitor behind a proxy or CDN separately
  (`Tools::getRemoteAddr()`), instead of all visitors together.

## [0.8.2] - 2026-11-15

### Security

- Every back-office screen of the engine checks the employee's permissions. Before,
  any logged-in employee, whatever their profile, could open and save every Quince
  Engine screen and install or update Quince modules. The screens now belong to the
  engine's menu tab, **Quince Engine** (`AdminQuinceEngine`): grant it to a profile under
  **Advanced Parameters → Team → Permissions**. SuperAdmin needs nothing. A profile that
  had access through the hidden `AdminQuince` tab needs access to this tab now.

## [0.8.1] - 2026-11-15

### Security

- The form guard can no longer be skipped by leaving its fields out. The offer,
  specialist, product question, review, registration and checkout forms are accepted
  only as a POST that carries the guard's token; a request without it, or with the
  data in the address, is rejected before the module or PrestaShop handles it. Before,
  a script that did not send the token bypassed the honeypot, the time check, the
  rate limit and reCAPTCHA. Review, registration and checkout forms are checked this
  way only while the Quince theme is active, as only the Quince theme adds the fields.
- The rate limit counts per form name chosen by the shop, not the name sent with the
  request, so renaming the form on every request no longer resets the counter.
- Adding a product to the quote list, removing it and refreshing the list no longer
  count against the offer form's limit.

## [0.8.0] - 2026-11-15

### Added

- Console command `quince:install`: installs every Quince module found in `modules/`
  that the shop does not have yet, updates the ones with a newer version on disk, in
  the order of their dependencies, and refreshes the files of the Quince theme.
  `--enable-theme` also makes Quince the active theme in every shop. The Composer
  project `quinceproject/setup` runs it after every download, with `--enable-theme`
  on the first one only.

### Changed

- Installed from the console (`prestashop:module install quince_engine`), the engine
  is enabled and hooked in every shop, as when installed from the back office with
  all shops selected. The console otherwise works in the default shop only.

## [0.7.2] - 2026-11-15

### Added

- **Cart** has a second hook field: a spot in the cart drawer, under the suggested
  products, the same kind of spot as under the suggestions on the cart page. Needs
  Quince theme 0.1.3.
- The Quince modules screen lists Quince Block.

## [0.7.1] - 2026-11-13

### Fixed

- **Install** and **Update** on the Quince modules screen lock after the first click. A
  second click unpacked the same package at the same time and PrestaShop reported
  that it could not write a file.

## [0.7.0] - 2026-11-13

### Added

- **Logo after scrolling** has a fifth choice, **Separate file**: upload a PNG, JPG or WEBP
  version of the logo (up to 1 MB) and the stuck header shows it instead of the main
  logo. Needs Quince theme 0.1.2.

### Fixed

- The hint under **Logo after scrolling** says what inversion does: it reverses every
  colour, so yellow turns blue.

## [0.6.2] - 2026-11-13

### Fixed

- After **Install** or **Update** on the Quince modules screen, the screen shows the new
  version right away. On servers with OPcache it showed the old one for up to a minute,
  although the update had worked.

## [0.6.1] - 2026-11-13

### Fixed

- A fresh installation puts the **Quince project** branch in the back office menu.
  PrestaShop refused to register the branch because it has no screen of its own, so
  the entries of the engine and of the modules ended up outside it. Shops installed
  with 0.6.0 or earlier get the branch, and their entries are moved into it, when the
  engine is updated.

## [0.6.0] - 2026-11-13

### Added

- Quince modules screen: installs and updates every Quince module and the Quince theme
  from the Quince release list. The package is checked against its SHA-256 before
  PrestaShop installs it.
- The screen lists all modules on the release list, also the ones released after this
  version of the engine, with the installed and the latest version.
- **Check for updates** downloads the release list again instead of waiting a day.

- Each module shows its installed and latest version and one status: up to date,
  update available, installed but switched off, or not installed.

### Fixed

- Links to module repositories point to github.com/quinceproject.
- **Open settings** appears for every Quince module that has a screen, also the ones
  with a screen only in the PrestaShop menu.
- Module descriptions on the Quince modules screen are translated and match what the
  modules do.

## [0.5.10] - 2026-11-10

### Changed

- An empty value in a table shows a hyphen instead of a long dash.
- Subcategories in the category lists are indented with a hyphen instead of a long dash.

## [0.5.9] - 2026-11-10

### Changed

- Polish translation completed: the texts added since the previous translation are now translated.
- Texts no longer use long dashes.

### Fixed

- The Tools screen, where the icon pack is updated, opens again. Its controller was not
  registered, so the screen ended in an error.

## [0.5.8] - 2026-11-09

### Fixed

- The release package denies web access to `vendor/`. The 0.5.7 package
  shipped without `vendor/.htaccess`, so on Apache the Composer files in that folder
  could be opened from a browser. The module code is unchanged.

## [0.5.7] - 2026-11-09

First public release.

### Added

- Appearance screen: brand, ink, third and promotion colours, from which the engine
  derives the full palette, status and badge colours, surfaces, borders, shape, grid
  and typography.
- Screens for the top bar, header, main menu and footer of the Quince theme.
- Home page built from sections and columns, arranged by dragging.
- Product page, product card and product list arrangements: elements switched on and
  off, reordered, and module hooks placed where they should stand.
- Cart screen with a trust block and a hook below the suggestions.
- Checkout screen: step by step or one page, a hook under the order confirmation,
  company details fetched from the EU VIES register by VAT number, and a VAT number
  check before the address is saved.
- Second address (delivery or invoice) saved in the same step as the first one.
- Brand and Schema.org organisation data, default meta tags and an `/llms.txt` file.
- Bootstrap Icons bundled with the module, replaceable from the Tools screen.
- Form protection shared by all Quince forms: signed page marker, hidden field,
  minimum fill time and a request limit, with a hook for further checks.
- Product reviews from the PrestaShop `productcomments` module drawn in the theme,
  with "Show all reviews" loading further ones.
- Quince modules screen listing which Quince modules run, are switched off or are
  not installed.
- Back office shell shared by every Quince module: the "Quince project" menu entry,
  the sidebar and the panel components.
- Polish translation.
