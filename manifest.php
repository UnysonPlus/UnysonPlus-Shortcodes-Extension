<?php if (!defined('FW')) die('Forbidden');

$manifest = array();

$manifest['name']        = __( 'Shortcodes', 'fw' );
$manifest['slug']        = 'unysonplus-shortcodes';
$manifest['description'] = __( 
	'This extension adds a powerful drag & drop shortcode system. Use it to insert styled content elements anywhere on your site.', 
	'fw' 
);

$manifest['version'] = '1.16.84';
$manifest['display']     = false;
$manifest['standalone']  = true;

// Requirements
$manifest['requirements'] = array(
	'extensions' => array(
		'builder' => array(),
	),
);

// Repository Info
$manifest['github_update'] = 'UnysonPlus/UnysonPlus-Shortcodes-Extension';
$manifest['github_repo']   = 'https://github.com/UnysonPlus/UnysonPlus-Shortcodes-Extension';
$manifest['github_branch'] = 'master';

// Author Info
$manifest['author']     = 'UnysonPlus';
$manifest['author_uri'] = 'https://www.lastimosa.com.ph/unysonplus';

// Meta
$manifest['license']      = 'GPL-2.0-or-later';
$manifest['text_domain']  = 'fw';
$manifest['requires_php'] = '7.4';
$manifest['requires_wp']  = '5.8';

/**
 * Changelog
 * -----------------------------------------------------------------------------
 * 1.16.81 - Image element: Displayed Width (sizes). A new Content option (display_sizes) sets the
 *          image's sizes attribute, so a picture shown much smaller than its file (a tall photo
 *          in a narrow column) no longer makes phones download a file several times too large.
 *          Blank keeps WordPress's default; it also applies to the tablet / phone picture
 *          sources and the hoisted preload. It does not change how the image looks.
 *
 * 1.16.70 - The Shortcodes Library is a tab of the page builder's Library window (it keeps its own
 *          window with a Page Builder older than 1.7.31). Motion Gallery starts activated on a site
 *          where nobody has chosen elements yet; filter upw_sc_picker_default_activated.
 *
 * 1.16.69 - Background video: poster first, then a progress ring. A large hero video used to
 *          download alongside the page and start whenever it could. The Background > Video tab
 *          (core background-pro) now has Loading: as before, poster + progress then play, or
 *          poster + progress then a play button, plus a Button position. The file is fetched
 *          only after the page has loaded and the section is near the screen; the ring becomes
 *          a play / pause button. Reduced-motion and data-saver visitors download nothing until
 *          they press play, and a missing file leaves the poster. Uploaded MP4 / WebM only.
 *
 * 1.16.65 - Design packs live in the plugin too. A design pack uploaded on the Shortcodes
 *          page (manifest.json of type "design" + view.php and/or styles) now installs in
 *          framework/extensions/shortcodes/design-packs/<shortcode>/<key>/ instead of
 *          uploads, recorded in the upw_sc_design_packs option and backed up beside the
 *          shortcode backups; FW_Shortcodes_Design_Packs::reconcile() puts back any that
 *          an update removed. Packs already in uploads/unysonplus/designs/ are moved once
 *          (and keep working from there until they are); the JSON design presets, which
 *          hold values and no code, stay in uploads.
 *
 * 1.16.64 - Extra shortcodes live in the plugin and survive updates. Shortcodes downloaded
 *          from the Library or uploaded on the Shortcodes page now install beside the
 *          built-in ones, in framework/extensions/shortcodes/shortcodes/<name>/, so no
 *          shortcode PHP sits in uploads or in a theme. Each is marked (.upw-version or
 *          .fw-source), recorded in the upw_sc_addons option and backed up as a zip in
 *          uploads/unysonplus/shortcode-backups/ (web access refused). Just before the
 *          shortcodes load, FW_Shortcodes_Addons::reconcile() puts back any that a plugin
 *          or extension update, an FTP overwrite or a deploy removed; a Library one with
 *          no backup is downloaded again. A built-in of the same name always wins. Ones
 *          already in uploads or a theme are moved in once (old copies keep loading until
 *          then).
 *
 * 1.16.60 - Shortcodes Library: several at once, insert, and Classic Layout. Cards can be
 *          ticked (one by one, per group or all) and activated or removed together, and
 *          an element can be inserted straight into the page. The Classic Layout tab
 *          (Section, Container, column widths) is now off by default and activated from
 *          the Library; a site that uses any of them keeps the tab automatically. Picker
 *          tabs with nothing to show are hidden.
 *
 * 1.16.27 - Freeform sections. The Flexbox Div gains Display "Freeform": its children
 *          sit where they are dragged in the Live Editor (left and width in % of the
 *          canvas, top in px, a layer), stored per item in the shared Advanced att
 *          free_box and applied by sc_build_wrapper_attr() as CSS variables. Below the
 *          "Stack Below" size (tablet, phone or never) they stack in reading order.
 *          New options: Canvas Height, Stack Below, Stacked Gap.
 *
 * 1.16.26 - Vector Shape element. A shape drawn in a vector editor (pen with curve
 *          handles, rectangle, ellipse, polygon, star; union, subtract, intersect,
 *          exclude) and kept as clean, sanitised inline SVG, with an optional
 *          one-colour mode. Built on the new framework option type vector-svg.
 *
 * 1.16.21 - Call to Action: a Button Style option. Its button always carried the
 *          placeholder classes "btn btn-1", which no preset defines, so it rendered as an
 *          unstyled outline on every site. It now picks a Button Style preset like the
 *          Button element (same choices and default), and content saved before the option
 *          existed (including the original Unyson's) gets the site's default button style.
 *
 * 1.16.19 - Accordion URL Hash Deep-Linking now defaults OFF. Opening a panel used to
 *          write a "#accordion-...-header-n" hash into the address bar (and auto-scroll
 *          to it on load), which most pages do not want and which clutters the URL. The
 *          option still exists for anyone who wants shareable deep links to a specific
 *          item; it is just opt-in now. An accordion saved while the old default applied
 *          keeps its stored value until the option is switched off on that element.
 *
 * 1.16.17 - Shared easing set: two new groups and a custom curve. "Motion design" holds
 *          the twelve named curves of Kinetic Scenes (Soft land, Snap and settle, Pop over,
 *          Bounce hard...), sampled as CSS linear() from the same functions, so a curve
 *          looks the same in a scene and on a page; "Classic" holds the Animation Engine's
 *          older five, exact. The easing-picker palette gains a Custom curve row (a CSS
 *          cubic-bezier typed as four numbers, drawn as you type), and sc_easing_normalize()
 *          maps older saved keys (out, inout, in, back, sine) to their Classic entries and
 *          checks custom curves. The Animation Engine now uses this picker in Interactions,
 *          States and Scroll Keyframes, and offers its springs in Scroll Motion.
 *
 * 1.16.11 - Exit Animation: a new card on every element's Animations tab (its own Exit
 *          filter), so an element animates out as it scrolls off the screen and back in
 *          when it returns. It starts on "Reverse the entrance" (the Entrance played
 *          backwards, following it if it changes) or offers 43 exits; each exit is an
 *          entrance keyframe run backwards, so no extra CSS ships. Options: which edge it
 *          leaves through, duration, delay, and the item order on collections, where it runs
 *          item by item. It plays as the element's middle crosses 30% / 80% of the screen,
 *          so it is seen, and only after the element has been on screen. The Entrance card
 *          gains "+ Add a matching exit". Also: the entrance's Animation Delay and the
 *          per-item Stagger now really delay (Animate.css only reads --animate-delay through
 *          its delay classes, so they never did); a shortcode's page_builder `new_atts`
 *          gives an element dropped from the palette its starting values.
 *
 * 1.16.7 - Testimonials: Read More (Card tab). Long quotes are cut to a set number of
 *          lines (3-12) with a soft fade, from the first paint, and a "Read more" link is
 *          added only to the quotes that are actually cut off. Two modes: Expand in card
 *          (opens the full text in place, "Show less" closes it) and Reviews popup (one
 *          panel with every review in full, the average rating and count, an optional logo
 *          and a link to the review site, scrolled to the review clicked; a bottom sheet on
 *          phones, with focus trap, Esc and click-outside to close). Works with every design,
 *          including the carousels and the marquee, whose duplicated slides are matched to
 *          their review by text.
 *
 * 1.16.6 - Per-device images, phase 2: Before/After, Image Box, Image + Content, Team
 *          Member and Bleed Section render through fw_image_tag() and take the shared
 *          fields. Each element's own ratio stays the desktop shape and Crop on Smaller
 *          Screens gives tablets / phones their own (Image Box, Image + Content, Team and
 *          Bleed Section also take a Tablet & Phone Image). Before/After cuts BOTH photos
 *          with one shape + focal point, and offers no per-device photos, so the pair always
 *          lines up. Elements whose box is shaped by a ratio class get it per device from
 *          sc_responsive_image_box_vars() (CSS variables applied in max-width media
 *          queries). Ratio crops are now real pre-cropped files in these elements too.
 *
 * 1.16.5 - Shortcode Library update detection. The library now knows which version of
 *          each installed shortcode you have and compares it to the catalog, so a newer
 *          version shows an "Update available" badge with an "Update" button (one click,
 *          no more Remove-then-reinstall), a "vOLD to vNEW" line, and a toolbar count with
 *          "Update all". An install stamps its version in a hidden .upw-version sidecar in
 *          the slug folder; copies installed before this adopt the current catalog version
 *          as their baseline the first time a trusted remote catalog is seen, so only a
 *          future catalog bump flags them (no one-off "update everything" burst).
 *
 * 1.16.3 - Per-device images: Carousel / Slider and Image can show a different crop,
 *          focal point or even a different photo on tablets and phones. New fields
 *          (Focal Point, Crop on Smaller Screens, Tablet & Phone Image) come from one
 *          shared helper, sc_responsive_image_fields(), and are read back with
 *          sc_responsive_image_art(); fw_image_tag() takes the result as 'art' and
 *          writes a <picture> with one <source> per breakpoint, each a set of real
 *          pre-cropped files. The problem it solves: a landscape photo filling a tall
 *          phone hero was picked by its box width and stretched (768px file shown at
 *          ~1200px), soft and wasteful; phones now get e.g. a 1100x1467 portrait crop.
 *          Desktop-first: the main Image stays the desktop picture and smaller screens
 *          only override, so no saved slider or image changes. The Slider's first slide
 *          now always loads eagerly with per-device preload hints, and later slides load
 *          just before they show (sources first, then the img). The `responsive` option
 *          type gained a 'devices' subset and 'off_note'. Docs: docs.unysonplus.com,
 *          For Developers > Responsive images.
 *
 * 1.16.1 - Carousel: autoplay now pauses while the carousel is off-screen, and does not
 *          run at all for a visitor who has asked for reduced motion. This is a bandwidth
 *          fix as much as a motion one. Slides after the first are lazy-loaded, so every
 *          autoplay advance fetches the next slide's image - which means an autoplaying
 *          hero keeps pulling full-bleed photos for as long as the tab is open, including
 *          long after the reader has scrolled past it, and those fetches queue ahead of the
 *          content images further down the page. Measured on a real site: 1.6 MB of hero
 *          slides against 260 KB for every other image on the page, with slides still
 *          arriving 10 seconds in while the reader was several screens down. Nobody is
 *          watching an off-screen carousel, so the animation is invisible and the downloads
 *          are pure waste. A/B on a tall test page: scrolled away, 4 of 4 slides (~1200 KB)
 *          before and 2 of 4 (~600 KB) after; a reader who stays on the hero still gets all
 *          four, unchanged. Suppressing autoplay under prefers-reduced-motion also answers
 *          WCAG 2.2.2 - arrows, dots and drag still work. Falls back to the previous
 *          behaviour where IntersectionObserver is unavailable.
 *
 * 1.15.99 - Elements that build their own <img> now emit srcset, sizes, width and height. An
 *          element handed only an image URL emitted one fixed file at whatever size happened to
 *          be stored - the same bytes for a phone and a 5K monitor - and offered the browser no
 *          smaller alternative, because there was no srcset at all. Audited across the bundled
 *          set: of the elements that emit an image, only bleed-section, carousel,
 *          featured-image, image-box, media-image and tabs produced one. Measured on a real
 *          page, a card rendered about 420 CSS px wide was downloading a 768px file. Missing
 *          width/height is the other half: without them the browser cannot reserve space, so the
 *          layout jumps as each image lands. Fixed in Team Member, Video Popup (poster), Audio
 *          Player (cover art, both the main and per-track images) and Before/After (all four
 *          images, across both of its render paths) via a shared core helper -
 *          fw_img_responsive_atts() / fw_img_responsive_attr_html() in
 *          framework/helpers/general.php - which resolves the attachment behind a URL (memoized,
 *          and scheme-tolerant for sites that moved to https after uploading) and returns
 *          WordPress's own srcset. It returns NOTHING for an image that is not a local
 *          attachment, so a caller merges it unconditionally and an external image is simply
 *          left alone. The remaining untouched cases are icon uploads rather than content
 *          photos, where a srcset buys nothing.
 *
 * 1.15.95 - Carousel can be a Section background. A new "Use as Section Background" switch (the
 *          shared sc-bg-fill convention Before/After and Video already use) stretches the carousel
 *          over its Section, behind the Section's own heading, text and buttons, so a hero can have a
 *          fading photo backdrop instead of a heavy background video of the same photos. New "Slow
 *          Zoom" eases each background image closer while its slide shows (off for reduced motion).
 *          The first background slide loads with high priority. Also fixes Fade + Loop, which stopped
 *          on the last slide: with Fade, Loop now rewinds to the first.
 *
 * 1.15.81 - Post Date gains a Prefix ("Last updated:", "Published"), matching Post Author's. A byline
 *          built from Theme Builder elements needed a label in front of the date and had to put it in
 *          a separate text block that did not wrap with the date. The prefix sits inside the element,
 *          outside the post link. Pairs with the new {{author_meta|key=…}} Dynamic Content tag (core),
 *          which prints any field of the author's profile — e.g. a role badge in the same byline.
 *
 * 1.15.80 - Author Box reads more of the user's profile. A site that keeps its author details in
 *          its own profile fields could only get the name and photo from a chosen user; the role,
 *          the bio (when it lives outside Biographical Info) and the links had to be retyped on
 *          every box. New "From the user's profile" options: Role from a named profile field
 *          (e.g. title), Bio from a chosen field (default description, e.g. full_bio), an
 *          optional email line with its own label ("Feedback -"), and Links from the profile —
 *          the Website plus any field named after a network (twitter, linkedin …), with an
 *          optional email icon — added ahead of hand-entered links. Typed values still win.
 *
 * 1.15.74 - Pricing Table gains LAYOUTS — the plans' structure is now its own option, separate
 *          from the Design skin. Design (classic / modern / minimal / gradient / dark / outline) was
 *          only ever a CSS class on one fixed card-grid markup, so a price LIST — a service menu with
 *          the name and sub-label left, the price right and a hairline between rows — could not be
 *          expressed at all, however it was skinned. A new `design_settings` multi-picker (Design tab)
 *          chooses Grid (cards side by side, the default), List (full-width rows, no card) or Bars
 *          (stacked full-width bands that are still cards, price and button right); List adds a
 *          Divider Between Rows switch of its own. Each layout owns a render partial under
 *          views/layouts/ and a thumbnail, registered in views/layouts/registry.php. Columns (Desktop)
 *          also gains `1` for a single centred plan — the renderer always clamped to max(1, ...), only
 *          the option withheld it. Back-compat is by construction: the layout lives under a NEW option
 *          id, so the legacy scalar `design` is untouched, a table saved before this never feeds a
 *          multi-picker, and with no layout saved it falls back to Grid and renders exactly as before.
 *          The Site Converter reads the layout and the column count from the source container's
 *          measured geometry instead of counting plans, so a four-item list stops arriving as a
 *          four-across grid. The billing Monthly / Yearly toggle works in every layout.
 *
 * 1.15.70 - Pricing Table gains a Plan Title Tag option (Design tab, default H4) so plan
 *          names can sit at the right level of the page outline.
 *
 * 1.15.63 - New filter `sc_advanced_tab_options` on the shared Advanced tab
 *          (sc_get_advanced_tab()), so an extension can add a field to every
 *          element at once without editing each shortcode's options. Visitor
 *          Insights uses it for "Track as goal". No change when nothing hooks it.
 *
 * 1.15.62 - Flexbox: more HTML tags + a sanitized Custom tag. The HTML Tag list adds
 *          figure, and promotes header / footer / nav to page content (valid when scoped
 *          inside a section / article — a section header, a card footer, a local nav; main
 *          stays Theme-Builder-only). A new Custom option reveals a tag-name field that
 *          accepts any tag from a safe container whitelist (figure, blockquote, details, ul,
 *          …) and falls back to div for anything unknown or unsafe (script / iframe / etc.).
 *
 * 1.15.61 - Flexbox: Inline Flex display + exact Grow / Shrink factors. Display adds
 *          inline-flex (an inline-level flex container via the new fw-inline-flex class, with
 *          every flex arrangement control still applying). Grow to Fill / Prevent Shrinking
 *          gain optional Grow Factor / Shrink Factor number fields for an exact flex-grow /
 *          flex-shrink (e.g. grow 2) that override the on/off switch and emit a scoped value.
 *
 * 1.15.60 - A fourth responsive tier + more Flexbox layout controls. Every responsive
 *          control (Flexbox / Section / Column layout, Spacing, the shared Advanced tab)
 *          gains a Large Desktop (>= 1200px) layer alongside Phone / Tablet / Desktop, with
 *          a matching 4th device in the builder's preview toolbar; a blank xl inherits the
 *          desktop value, so nothing stored before this needs migrating. Flexbox adds the
 *          Display values inline-block / inline / none, direct Height / Max Width / Max
 *          Height (per device), and makes Prevent Shrinking per device. Position, Z-Index and
 *          Overflow on the shared Advanced tab are now per device too (e.g. sticky on desktop,
 *          static on phone): the base layer stays an inline style while the per-device overrides
 *          ride the page's scoped CSS; a value saved before this folds into the base layer.
 *
 * 1.15.57 - Flexbox: grid spans, row tracks, an exact gap and a whole-box link. A Grid
 *          could set its columns and an item's column START, but not how many rows or
 *          columns an item covers, so a bento layout (a 2x2 tile beside two stacked
 *          ones) needed custom CSS. Grid items now have Grid Column Span (1-12 or Full
 *          row), Grid Row Start and Grid Row Span, all per device and composed into one
 *          grid-column / grid-row rule with Column Start; the Grid gains Grid Rows (a
 *          count or a raw template) and Row Height (grid-auto-rows). Custom Gap takes an
 *          exact length the spacing scale lacks. Box Link makes the whole box clickable
 *          as a stretched link (one covering <a>), so links and buttons inside stay
 *          valid and clickable. A collapsing grid resets row spans as well as column
 *          spans on phones (frontend-grid.css, builder 1.3.12).
 *
 * 1.15.53 - Theme-override choices are now scoped to the THEME they were made about. Both stores
 *          (the per-element "use the framework version" choice, and the list of elements kept
 *          after a theme removed them) were a flat tag list, so switching themes silently applied
 *          one theme's decisions to the next: a choice about the old theme's Section quietly
 *          governed the new theme's, with no notice and nothing in the UI to reveal it. Each is
 *          now keyed by stylesheet, so switching themes re-asks, switching back remembers, and no
 *          decision leaks between themes. A flat map found on read is attributed to the active
 *          theme -- the only theme it could have been made about -- and rewritten in place, so
 *          existing sites keep their settings with no action needed.
 *
 * 1.15.52 - Layout elements are PINNED to their framework tab, and a new `fw_shortcode_get_config`
 *          filter makes that possible. A theme's override supplies the whole config, including
 *          which page-builder tab the element appears under, so a predecessor-era theme filing
 *          its Section under its own tab left Classic Layout looking empty -- and every tutorial,
 *          screenshot and doc page that says "open Classic Layout and pick a Section" wrong, with
 *          nothing naming the cause. The three layout primitives (`section`, `column`,
 *          `container`) now keep the tab the framework declares; only the `tab` key is touched,
 *          so the theme keeps every other config choice, and it is independent of whose view
 *          renders -- "where do I find it" and "whose markup does it emit" are separate questions
 *          with separate controls. The line is deliberately narrow: where a theme files its
 *          buttons, headings, media or its own elements is the theme's business and is left
 *          alone. The pinned set is filterable via `fw_upw_pinned_layout_tags`, and the framework
 *          tab is READ from the framework's own config.php rather than hardcoded, so it stays
 *          correct and translated. The Theme overrides tab notes any element that was pinned
 *          back, naming the tab the theme asked for, so the behaviour is visible rather than
 *          mysterious. (`column` is in the set for completeness but is a no-op: its width tiles
 *          register via Page_Builder_Column_Item, not from config.)
 *
 *          NEW FILTER: `fw_shortcode_get_config( $config, $tag )` -- mirrors the existing
 *          `fw_shortcode_get_options`, letting code adjust a shortcode's config after it is read
 *          from config.php.
 *
 * 1.15.51 - Theme overrides: the tab now also covers elements a theme REMOVES, not just ones it
 *          replaces. A theme can call the public `fw_ext_shortcodes_disable_shortcodes` filter to
 *          drop framework elements from the builder entirely -- predecessor-era themes do this
 *          routinely, to hide elements they ship their own equivalents of. That is the more
 *          damaging of the two: an override changes how an element renders, but a removal makes
 *          it cease to exist, so every page already using it renders "shortcode not found" with
 *          nothing in the UI naming the cause. The tab gains a "Removed by your theme" section
 *          listing each one with a "Keep this element available" toggle, and the notice reports
 *          removals FIRST because broken content outranks a dropped setting. Attribution is
 *          deliberate: the framework hooks that same filter twice itself (the Shortcodes settings
 *          screen, and the Theme Builder element scoping), so each callback is traced via
 *          Reflection to the file that declared it and only callbacks living inside the active
 *          theme are run to see what they contribute -- the framework's own removals are never
 *          reported as the theme's doing. Restoring is a filter at priority 9999 that strips the
 *          user's chosen tags back out, late enough to see everything regardless of registration
 *          order, and matching both the hyphenated and underscored spellings since themes use
 *          them interchangeably.
 *
 * 1.15.50 - Shortcodes settings: a "Theme overrides" tab, shown only when the active theme
 *          replaces framework elements. An active theme may ship its own copy of an element at
 *          framework-customizations/extensions/shortcodes/shortcodes/<name>/ and its files win --
 *          a deliberate, supported customization. It stops being deliberate when the theme was
 *          written for the predecessor framework: those themes ship whole folders under names
 *          this framework also uses (section, button, column, accordion and more), and their
 *          views predate the wrapper API, so they never call sc_build_wrapper_attr(). Everything
 *          riding on the wrapper -- the responsive "Hide on <device>" classes above all -- is
 *          then dropped with no error at all: the option saves, and simply never reaches the
 *          page. The new tab lists every override the active theme supplies, flags the ones
 *          whose view lacks the wrapper call as "Outdated", and lets the user switch an
 *          individual element to the framework's version. Switching drops that shortcode's
 *          rewrite paths in the loader, so locate_path() falls through to the framework's own
 *          files. Default is unchanged -- the theme keeps winning until the user says otherwise,
 *          so deliberate child-theme overrides are untouched. Detection lives in core
 *          (framework/includes/theme-overrides.php), is filesystem-only, and is cached against a
 *          fingerprint of the active theme plus its version, so switching or updating a theme
 *          re-scans. A dismissible admin notice announces only the outdated overrides, because
 *          warning about a current, intentional one would be noise.
 *
 * 1.15.47 - Icon Box: the "Overline" option is REMOVED (BREAKING). The element no longer has an
 *          eyebrow slot: the option is gone from the Content tab, the view no longer renders
 *          <div class="icon-box__overline">, and the default .icon-box__overline rule is dropped
 *          from styles.css. A page with a saved overline value keeps the value in the database but
 *          renders nothing for it; use the Title, or a Special Heading above the box, instead.
 *          The Site Converter stops filling it on both twins — a card's eyebrow is now DROPPED,
 *          not folded into the body copy (goldens pin the non-leak). Measured before removal: 6 of
 *          122 converted icon boxes across 57 captures carried one.
 *
 * 1.15.34 - Pricing Table: a third layout, BARS — stacked full-width bands that are still cards.
 *          It sits between the two that existed: Grid compares plans side by side, List is a flush
 *          price-list row with no card at all, and Bars takes the list's reading order with the
 *          grid's card treatment — name and description left, price and button right, the Design
 *          skin painting each band. It suits two or three plans with short feature lists, where
 *          side-by-side cards leave a lot of empty column and a flush row is too plain for
 *          something carrying a button. The featured band drops the grid's raise/enlarge (a lifted
 *          full-width band overhangs its siblings and shoves its button past the right margin —
 *          measured at 936px against 900px) and keeps the accent border instead; highlight, glow
 *          and badge emphasis still apply. On a phone each band unstacks into name, price, then a
 *          full-width button. Unlike Grid and List this layout is NOT auto-selected by the Site
 *          Converter: re-measuring the capture corpus for stacked skinned-box pricing returned 0 of
 *          43 classifiable groups, so there is no source population to detect and a detector rule
 *          could only put the correctly-gridded ones at risk. It is a layout you choose by hand.
 *
 * -----------------------------------------------------------------------------
 * 1.15.31 - Pricing Table: LAYOUT is now its own option, separate from Design. Design (classic /
 *          modern / minimal / ...) is a SKIN on one fixed card grid, so a price LIST — name and
 *          description on the left, price on the right, a rule between rows, which is how a salon,
 *          restaurant or trade writes its prices — could not be built at all. Layout picks the
 *          STRUCTURE (Grid or List) and reveals only its own settings; the six designs stay exactly
 *          as they are, as skins of the Grid layout, so nothing already saved changes. Columns also
 *          gains "1" for a single centred plan (the renderer always clamped to 1; only the option
 *          withheld it). Measured across the capture corpus, list-shaped pricing is a large share of
 *          the priced sections a conversion meets, and the Site Converter now reads the source's own
 *          geometry — layout, column count, the rule between rows, their spacing and the price's own
 *          type — instead of guessing columns from the number of plans.
 *
 * 1.15.19 - Gallery: a "Corners" option (Style tab) — Square / Rounded 6px / Rounded large 12px —
 *          replacing the undeclared internal `rounded` att, and square by default for the same
 *          reason as the Image Box change below: the Image Style preset owns the corners, and a
 *          shortcode default it cannot remove is a bug. Ignored when an Image Style is applied.
 *          The Site Converter sets it from the source tile's measured radius.
 *
 * 1.15.18 - Image Box media corners default to square. The media frame's 6px `--imgbox-radius`
 *          clipped every image, and because the Image Style preset renders INSIDE that frame a
 *          preset with sharp corners could never remove it (larger radii showed; zero was
 *          overruled). The base is now `--imgbox-radius: 0`, so the Image Style preset (Theme
 *          Settings -> Components -> Image Styles) fully owns the corners; the `card` and `badge`
 *          designs still read the variable, and a theme can set it in Custom CSS. Sites relying
 *          on the old implicit 6px rounding get it back with a 6px Image Style preset.
 *
 * 1.15.12 - Newsletter: a "Capsule" design. ONE pill — the field row takes the Field Background,
 *          a hairline, a 6px inset and a 999px radius; the input rides transparent and borderless
 *          inside it and the submit button sits inside the pill at its right edge (the hero
 *          "enter your email → Open account" form). Registered in views/parts/registry.php with
 *          its own static/css/design/capsule.css + thumb; the pill restyles through
 *          `selector .fw-nl__fields{…}`. The Site Converter selects it when a source's skinned
 *          field wrapper holds the button too.
 *
 * 1.15.11 - Icon Box: an "Overline" option (Content tab). A short eyebrow label rendered
 *          ABOVE the title inside the same head slot, so every layout keeps it with the
 *          title ("Digital Architecture" over a project tile title, "01" over a step).
 *          Renders as <div class="icon-box__overline">, styled small / uppercase /
 *          tracked / muted by default (.icon-box__overline in styles.css) and restyled
 *          through the element's Advanced CSS. The Site Converter fills it from a card's
 *          eyebrow (a short small or uppercase leaf before the heading). Empty = no markup.
 *
 * 1.15.7 - Newsletter: a Field Icon (icon-v2 picker) + Field Icon Color. A glyph rendered INSIDE the
 *          email field before the placeholder (a mail envelope, a user mark), the input padded past it.
 *          The Site Converter fills it from a converted signup form (an inline svg, a Lucide / FA id, or
 *          a semantic fallback for another icon set). The submit's Button Preset value may now carry
 *          a size preset too ("btn-silk btn-lg"), and the live-region message takes no room while
 *          empty, so a converted form measures like its source.
 *
 * 1.15.4 - Newsletter: the "Button Color" picker is replaced by a Button Preset — the same
 *          button-style-picker the Button element uses, sourced from Theme Settings → General →
 *          Buttons — so the signup button matches the site's real buttons instead of wearing a
 *          one-off colour. With a preset the submit carries `btn {preset}` and the preset owns
 *          colour, padding, radius and hover; the element's own button CSS steps aside through
 *          `:not(.fw-nl__btn--preset)` rather than an override, because a higher-specificity
 *          reset would have beaten the theme's `.btn.btn-primary` and stripped the very preset it
 *          was meant to reveal. None (the default) keeps the accent button on the theme's primary
 *          colour. The old `accent_color` att is removed outright — the page builder re-derives
 *          atts from the current options at render, so it simply no longer applies.
 * 1.14.95 - Image Box: the "Button" call-to-action can now use the framework's Button Preset +
 *          Size (the same pickers as the Button element, sourced from Theme Settings → General →
 *          Buttons), so an Image Box CTA matches the site's real buttons. Style = Button now emits
 *          `imgbox__btn btn {preset} {size}` (the base class only positions it; the `btn` classes
 *          carry the look); Link / Arrow styles are unchanged. Also: fixed low-contrast paragraphs
 *          on every dark/coloured design (overlay + split-panel now colour the <p> light, beating a
 *          theme's `.entry-content p`), fixed the Split Panel layout (its row was missing
 *          `display:flex`, so image + panel stacked instead of sitting side by side), and reorganised
 *          the Styling tab into Presets / Colors / Typography / Spacing groups.
 * 1.14.93 - Media Image: three new capabilities. FOCAL CROP — an Aspect Ratio (1:1 … 9:16) drops the
 *          image into a ratio box and Fit (Cover/Contain) + Crop Position (a 9-point object-position,
 *          "like a background-image position") choose which part shows. CAPTION — an optional caption
 *          wraps the image in a semantic <figure>/<figcaption>. LIGHTBOX — a toggle opens the full
 *          image in the shared, dependency-free lightbox (click to zoom; takes precedence over the
 *          Image Link). The lightbox overlay CSS was extracted from the Gallery stylesheet into a
 *          shared gallery/static/css/lightbox.css behind a neutral `fw-lightbox` handle, and the new
 *          sc_enqueue_lightbox() helper lets any shortcode reuse it (loaded once). The Gallery keeps
 *          its `fw-shortcode-gallery` script handle as a dependency-only alias so design-JS deps still
 *          resolve. (Pairs with core fw_image_tag focal-crop args + a new "Pill" Image Style preset.)
 * 1.14.87 - Posts: flattened the wrapper DOM. The .posts__layout-wrap and .posts__main divs only
 *          exist to place a sidebar filter bar beside the grid, so they are now emitted ONLY for the
 *          left/right-sidebar filter layouts. Without a sidebar (the common case) the grid and
 *          pagination sit directly inside .posts — two fewer nesting levels. NOTE: custom CSS that
 *          targeted .posts__layout-wrap / .posts__main on a non-sidebar posts block should retarget
 *          .posts / .posts__grid.
 *
 * 1.14.86 - Testimonials: the card renderer no longer emits Bootstrap-style utility classes
 *          (img-fluid / mx-auto / text-center / flex-shrink-0 / mb-3 / fw-semibold / d-flex / w-100 /
 *          flex-md-row / gap-3 / flex-grow-1 / mt-2). Those are replaced by semantic, self-contained
 *          .testimonial-* classes styled in the shortcode CSS (avatar, author, quote spacing, the
 *          legacy stacked/split layouts), so the output markup carries no "bootstrappy" class names.
 *          NOTE: custom CSS that targeted those utility classes inside a testimonial should retarget
 *          the .testimonial-* classes.
 *
 * 1.14.85 - Gallery: the optional Container width wrapper no longer emits the Bootstrap-style
 *          .fw-container / .fw-container-fluid — it uses a self-contained .fw-gallery__container
 *          (same stepped max-widths, --fluid for full width). Default is unchanged (None → the gallery
 *          fills its parent). No fw- container classes remain in the markup.
 *
 * 1.14.84 - Bleed Section: the content|image split now lays out with a native CSS Grid instead of the
 *          Bootstrap-style .fw-container > .fw-row > fw-col-md-N markup. The ratio drives the grid
 *          tracks (e.g. 5fr 7fr, mirrored for Image Left) via a --bs-cols custom property; the width
 *          wrapper is a self-contained .bleed-section__container (stepped max-widths, or --fluid for
 *          Full Width) rather than .fw-container. The full-bleed image and mobile stacking are
 *          unchanged. No fw- grid classes remain in the markup.
 *
 * 1.14.83 - Table (pricing mode): the pricing layout now lays its plan columns out on a native CSS
 *          Grid instead of the Bootstrap-style fw-col-sm-N class on each package. One grid track per
 *          column (the feature-label desc-col stays narrow; plan columns share the rest equally, via a
 *          --pt-tracks custom property the view emits), packages are equal-height flex boxes, and the
 *          grid collapses to a single column on phones. The old fw-col-sm-N sat on a non-flex parent,
 *          so the columns did not reliably sit side by side; the grid fixes that too. No fw- grid
 *          classes remain in the pricing markup.
 *
 * 1.14.81 - Testimonials: the Classic "grid" layout now renders as a native CSS Grid instead of the
 *          Bootstrap-style fw-row / fw-row-cols-N / fw-col markup. The column count drives
 *          grid-template-columns via a data-cols attribute, and the saved gutter maps to the grid
 *          gap. Unlike the old .fw-row-cols-* (a fixed N columns at EVERY width), the grid now
 *          collapses responsively — one column on phones, two on tablets, the chosen N on desktop —
 *          so a 3/4-up testimonial grid is no longer unusable on small screens. Cards keep equal
 *          height (each cell is a flex box; the card is width/height:100%). Only the Classic grid
 *          changed; the carousel and the CSS designs (masonry, bubble, split, zigzag, …) were already
 *          self-contained. NOTE: custom CSS targeting the old .fw-row / .fw-col inside a testimonials
 *          grid should retarget .testimonials-grid / .testimonials-grid__cell. The outer width wrapper
 *          (container_type option) also dropped its Bootstrap-style .fw-container / .fw-container-fluid
 *          class for a self-contained .testimonials-container / --fluid (same stepped max-widths), so
 *          none of the element's markup carries a "bootstrappy" class name any more. That container now
 *          also honours the bare-wrapper merge (as Image + Content does): when the element has no
 *          styling of its own the outer wrapper and the width container collapse into a single div
 *          (and "None" emits no inner div at all, instead of an empty one). The Container option now
 *          DEFAULTS to None — the element fills its parent and the section/column owns the width, like
 *          every other element (testimonials was the only one shipping its own container). Container /
 *          Fluid remain as an opt-in escape hatch for full-width placements with no containing
 *          section; instances that explicitly saved a container keep it. Avatars gained
 *          loading="lazy" + decoding="async". Three further trims: the grid layout now MERGES onto
 *          the .testimonials wrapper when the grid is its direct child (one div, like Image + Content,
 *          instead of wrapper > grid); the dead `design-default` class is no longer emitted (it scoped
 *          nothing — only non-default designs get a design-<key> hook); and the hardcoded
 *          `.testimonials { margin: 2.5rem 0 }` is gone so the section/column (or the Spacing option)
 *          owns vertical rhythm like every other element.
 *
 * 1.14.80 - Tabs: the Media-panel and Vertical layouts now lay out with CSS Grid instead of the
 *          Bootstrap-style fw-row / fw-col grid. The list | image split (Media panel) and the
 *          nav | panes split (Vertical orientation) are grid-template-columns (1fr 2fr and 1fr 3fr);
 *          the media ratio flips for Image Left, and both collapse to a single column on mobile — no
 *          fw-row / fw-col / fw-col-md-* in the markup. The tab nav itself was already flexbox.
 *          Visually identical (verified media both sides + vertical, desktop + mobile). NOTE: custom
 *          CSS that targeted the old .fw-row / .fw-col inside a media/vertical tabs should retarget
 *          .tabs-media__row / .tabs-vertical.
 *
 * 1.14.79 - Image + Content: a Margin & Padding option (Styling tab) for outer spacing, plus a
 *          wrapper collapse. When the element carries nothing that needs a dedicated wrapper — no
 *          Margin/Padding, no entrance Animation, and no Advanced-tab option (CSS ID/Class, Custom
 *          CSS, Custom Attributes, Responsive Hide, Overflow, Position) — its identity now merges
 *          onto the single CSS-grid div, so a bare element renders as ONE div instead of a wrapper
 *          around the grid. Any of those options restores the standard wrapper. Adds a reusable
 *          sc_wrapper_is_bare() helper (extends sc_needs_wrapper() with the three Advanced-tab items
 *          it doesn't check) so other shortcodes with their own layout container can adopt the same
 *          collapse. Output is visually identical (verified bare -> 1 div, styled -> wrapper + grid).
 *
 * 1.14.78 - Image + Content now lays out with its OWN CSS Grid instead of the Bootstrap-style
 *          framework grid. The element's markup no longer emits .fw-row / .fw-col-* / .fw-order-* /
 *          .g-* / .align-items- / .img-fluid / .rounded-* / .shadow-* utility classes — the two
 *          columns, ratio, gap, vertical alignment, breakpoint and source-order are all driven by a
 *          scoped stylesheet (static/css/styles.css) reading data-attributes + custom properties, so
 *          the element is self-contained and renders correctly anywhere without depending on the
 *          framework grid sheet for its structure. Visually identical across every layout / ratio /
 *          alignment (verified desktop + mobile). NOTE: any custom CSS that targeted the old
 *          .fw-row / .fw-col-* inside an image-content should retarget .image-content__grid /
 *          .image-content__media / .image-content__body. First step of a broader move to give
 *          shortcodes modern, self-contained (non-"bootstrappy") markup.
 *
 * 1.14.69 - Flexbox (Div) gains three compositing options: Blend Mode, Clip Shape and Edge Fade.
 *          A Div could carry a background, a blur and a border, but nothing expressed how it
 *          COMBINES with what sits behind it, so three common source motifs had no native home and
 *          the Site Converter had to keep them as raw markup: an image wash tinted into the band
 *          colour (mix-blend-mode), a band cut to a diagonal / chevron / circle (clip-path), and a
 *          logo strip or image dissolving at its edges (mask-image). Blend Mode is the 15 CSS
 *          blend modes; Clip Shape offers six named silhouettes plus a Custom clip-path value; Edge
 *          Fade fades the chosen edges by a Fade Size (percent, px or rem), intersecting both axes
 *          for "All edges". All three render as one scoped rule keyed to the box's fx-* class -- no
 *          extra markup and no library -- alongside the existing Backdrop Blur. Values are
 *          whitelisted (blend mode, edge set, named shapes) or character-filtered (the custom
 *          clip-path, the fade size), so a hostile value emits no rule rather than escaping the
 *          declaration. Options live in Styling -> Box Style; defaults are off, so existing Divs
 *          render unchanged.
 * 1.14.66 - Tabs gain a Content Frame option. The tab content panel always drew a bordered, rounded,
 *          padded white box; a source whose panel is frameless (its content brings its own cards /
 *          layout, like a menu grid) then sat inside an unwanted box. Content Frame = Frameless drops
 *          the border, radius, background and SIDE padding (a top gap below the nav is kept) via a
 *          `tabs--content-frameless` wrapper class, decoupled from the nav design so any style can be
 *          frameless. Framed stays the default. The Site Converter reads the source panel's own box and
 *          sets it automatically.
 * 1.14.65 - Divider gains Line Thickness + a Width unit. The Standard (Solid) line was a fixed 1px
 *          hairline and its Width was percent-only, so a common design motif — the short, bold,
 *          coloured accent bar under a heading (e.g. a 64px x 4px rule) — could not be expressed and
 *          the Site Converter had to fall back to a plain styled box. Line Thickness (px) drives the
 *          std line via a `--fw-divider-thickness` CSS variable; a Width Unit (Percent / Pixels) lets
 *          the rule be a fixed length instead of a container fraction. The converter now translates
 *          those accent bars — and semantic `<hr>` rules — into a real, editable Divider element.
 * 1.14.64 - SVG uploads are now per-role configurable. The Media-Library SVG upload support (always
 *          sanitised on the way in via the icon allow-list sanitiser) was previously hardcoded to
 *          administrators; a new "Allow SVG uploads for" setting (Page Builder settings) exposes a role
 *          checklist so a site can also permit Editors/Authors, or uncheck every role to switch SVG
 *          uploads off entirely. Defaults to Administrator only, so existing behaviour is unchanged.
 *          sc_svg_upload_allowed() now reads sc_svg_upload_roles() (the fw_get_db_ext_settings_option
 *          'page-builder'/'svg_upload_roles' value); the trusted-flow filter fw_sc_svg_upload_allowed and
 *          the on-upload sanitiser are unchanged.
 *
 * 1.14.48 - Flexbox Section gains a "Full-Width Band" toggle. A section-tag Div is contained to the
 *          site width by default (background and content both); turning this on stretches the band —
 *          its background — edge-to-edge across the window while the CONTENT stays inset to the
 *          Content Width (or the site container if that's empty). That's the classic full-bleed hero /
 *          colour-band pattern, which previously needed nesting a contained Div inside a full-width
 *          one. Implemented as the shared `.fw-full-bleed` class (symmetric padding to a `--fw-cw`
 *          variable, keeping at least the site gutter) so it needs no per-element style and works
 *          whatever the section's Display is.
 *
 * 1.14.45 - The Flexbox Div's HTML Tag gains the full semantic set on Pages. Previously a page-level
 *          Div could only be div / section / article / aside; it can now also be nav / header /
 *          footer (main stays Theme-Builder-only, since the theme already provides the page's single
 *          <main>). So a card can render as <article>, a callout <aside>, an in-page menu <nav>, and a
 *          band's <header> / <footer> — accessible, SEO-friendly output instead of generic <div>s.
 *
 * 1.14.36 - A Section-tag Flexbox Div is now always a full-width band. The Width control is hidden
 *          in the editor for a Div tagged `section`, and any stored Width is ignored on the front
 *          end, so a section can no longer render narrower / left-aligned by accident (matching the
 *          classic Section). To constrain a band's content use Content Width, which keeps the band
 *          full-width and centres its content. Width stays available on div / article / aside Divs,
 *          which are genuine columns / flex items.
 *
 * 1.14.35 - Flexbox gains Responsive Collapse (on by default). A multi-column Grid or Flex row now
 *          steps down on smaller screens with no per-device setup — a numeric Grid goes to 2 columns
 *          on tablets (768–991px) and a single stacked column on phones (<768px); a 12-track spanning
 *          Grid and a Flex row stack to one column on phones (spanned cells reset to their own row).
 *          A Grid using Auto-fit already reflows, so it is left untouched. Emitted as scoped @media
 *          rules keyed to the box's fx-* class with !important, so they override the inline
 *          grid-template-columns / child widths while an explicit per-device Width still wins. A new
 *          "Responsive Collapse" switch turns it off to keep the exact column count at every size.
 *
 * 1.14.32 - Flexbox Width gains Fifths + content-sizing keywords. Four new fraction tiles — 1/5, 2/5,
 *          3/5, 4/5 — cover five-column layouts a twelfths grid can't express in lowest terms; they
 *          render as an exact 20 / 40 / 60 / 80% width (via the existing scoped-CSS path, since a
 *          fifth is not a clean twelfths span). Three intrinsic-sizing keywords — Fit / Max / Min
 *          (content) — let a Div size to its own content: they emit width:fit-content / max-content /
 *          min-content with flex:0 0 auto instead of a fixed fraction. The canvas Width stepper shows
 *          the new labels; the popover picker offers all seven alongside the twelfths + Custom.
 *
 * 1.14.17 - Flexbox gains a Display mode: Flex (default) / Grid / Block. Grid turns the element into
 *          a CSS grid (a column count, a raw grid-template-columns value, or breakpoint-free
 *          auto-fit with a min column width) and reuses the existing Gap / Justify / Align controls
 *          (all valid grid properties); Block drops it to normal flow. Flex is unchanged — the
 *          d-flex utility class and every existing option render exactly as before, so this is
 *          purely additive (existing flexboxes keep working). First step toward one universal
 *          layout primitive (Block / Flex / Grid) replacing the rigid Section > Row > Column grid.
 *
 * 1.14.6 - NEW "Parallax Scene" element (Media Elements). A layered diorama: an addable list of image
 *          layers, each absolutely anchored (h/v anchor + offset + width + z-order + flip + opacity) and
 *          carrying three independent motions — PARALLAX depth on scroll/pointer, an ENTRANCE reveal as the
 *          scene enters view (rise/drop/from-side/fade/scale, with a per-layer delay for staggering), and an
 *          idle SWAY (rotate/bob/drift) for foliage. The scene sits in-flow, fixed to the viewport bottom
 *          (content scrolls over it), or sticky, with pointer-events passthrough. Self-contained runtime
 *          (scripts.js) — no Animation Engine dependency — and each layer nests four transform sources
 *          (anchor / parallax / sway / entrance) so they never collide. Honours reduce-motion. The Site
 *          Converter's decorative image-layer scenes map here (editable diorama) instead of a code_block.
 *
 * 1.13.88 - Entrance + Hover: two new "auto-detect a collection" options.
 *          ENTRANCE ANIMATION gains "Sequence Items" + "Stagger (ms)": on a collection (gallery,
 *          logo grid, feature list, pricing table, the 3D gallery, ...) the entrance cascades across
 *          the items one-by-one instead of animating the whole block together; the toggle (default
 *          on) switches back to "Together", the stagger is user-tunable. The runtime (sc-animations.js)
 *          gained a data-sc-anim-defer path + window.upwScAnimBind() so a collection whose items are
 *          built by JS after load (the 3D gallery's Mosaic Marquee) releases its sequencing once the
 *          items exist rather than animating an empty wrapper.
 *          HOVER INTERACTION gains a "Hover Target" choice (Each item / Whole element): on a collection
 *          the hover lands on each card (only the hovered one reacts) instead of the whole grid. The
 *          narrow hover-collection registry now covers gallery + logo grid + feature list + pricing
 *          table (each view stamps its item via the shared sc_hover_item_markup() helper); "Whole
 *          element" falls back to hovering the block. The wrapper-skip is now scope-aware.
 *
 * 1.13.87 - Icon Box: "Full Height" is now ON BY DEFAULT (was an opt-in toggle in 1.13.86).
 *          A card grid almost always wants uniform heights, and the option is a harmless
 *          no-op on a lone box or one with no background, so defaulting it on gives consistent
 *          cards without any setup. The switch remains for the rare box you want at its natural
 *          content height. The Site Converter now sets it unconditionally on every converted
 *          card (class-based h-full/flex-1 detection proved fragile - most sources get equal
 *          heights from the grid itself, with no h-full on the card).
 *
 * 1.13.86 - Icon Box: NEW "Full Height" option (Layout tab). When on, the box fills the
 *          full height of its column so side-by-side cards in a multi-column grid line up
 *          to the tallest one instead of ending raggedly. Adds an icon-box--full-height
 *          class -> height:100% + flex-column on the wrapper; relies on the row keeping the
 *          Column default "Stretched" vertical alignment (which it does out of the box), so
 *          no other setup is needed. No visible effect on a single box or one without a
 *          background.
 *
 * 1.13.84 - Testimonials: NEW per-testimonial "Extra Texts" field — a repeatable list of
 *          label + value rows (e.g. "Total savings" -> "$14,200", or a lone "40% more
 *          closes") rendered as a stat/result footer on the card (muted label over an
 *          emphasized value). Exposed as a new "Extra Texts" slot in Card Rows (defaults
 *          to a divider + the rows at the card footer), so it can be positioned like any
 *          other slot; renders only when a row has content. The Site Converter now maps a
 *          source card's bordered footer stat into this field (label + value split) instead
 *          of cramming it into the author role line, and pins Card Rows to surface it.
 * 1.13.67 - Steps / Process: the Cards design now supports the Connector line (it was
 *          previously Horizontal / Vertical / Alternating only) — a short line bridges
 *          the gap between cards at the marker's height when Connector = Solid / Dashed,
 *          so a "connected cards" flow is possible. The Site Converter drives it: it
 *          detects a source line between step cards and sets Connector accordingly
 *          (off when the source has none), and emits Card Rows that include the step
 *          NUMBER so a numbered source no longer drops it.
 *
 * 1.13.66 - Steps / Process shortcode gained the shared Card Rows slot designer (new
 *          Card tab) — the same drag-to-reorder row/slot layout + live wireframe
 *          preview used by Posts, Testimonials and wc_products. Card Rows govern the
 *          step BODY interior: pick & order the Icon / Number / Title / Description
 *          slots per row with inline-or-stacked + distribute + align, so a step can
 *          read as e.g. [Number · Title] then [Description]. The marker chip +
 *          connector SPINE stay owned by the Design + Marker options, so the flow
 *          layouts (horizontal / vertical / alternating / cards) are untouched — the
 *          body renders through the shared sc_card_rows_render() under a `steps-card`
 *          CSS prefix. Box Style moved onto the same Card tab alongside it. Steps with
 *          no saved rows keep the classic Title-then-Description body.
 *
 * 1.13.65 - Steps / Process shortcode gained a Box Style option (Design tab) — apply
 *          a reusable Box Preset (border / corners / shadow / fill + hover) to every
 *          step card, matching the shared card-skin system used by icon-box,
 *          testimonials and wc_products. Most visible on the Cards design, where each
 *          step is its own box; the `.boxp-{slug}` class is stamped on every
 *          `.fw-steps__item`. The Site Converter now assigns it automatically: a boxed
 *          source process is detected from measured computed styles (not just Tailwind
 *          classes) and matched to a clustered Box Preset, and each step's icon glyph
 *          + marker shape + accent colour are captured too, so an icon-driven process
 *          reproduces instead of a flat number list.
 *
 * 1.13.64 - Text Styles (Theme Settings -> Components -> Text Styles) gained a Color
 *          field and a Custom CSS escape hatch, and the Size + Letter-spacing fields
 *          became unit-inputs (px/rem/em) instead of plain text. A Text Style can now
 *          set a colour (a Color Preset or a custom value) and carry freeform CSS
 *          (text-shadow, gradient text, etc.) via a `selector` placeholder, on top of
 *          the existing size/weight/line-height/tracking/transform. The consumer
 *          (core css-tokens) resolves the new fields and still tolerates legacy
 *          bare-number sizes / "0.5px" tracking, and the unit-input option type now
 *          coerces a legacy scalar length for display so promoted fields never show
 *          blank. Every field stays optional (blank inherits).
 * 1.13.40 - REMOVED: the "Post Carousel" content element ([post_carousel], added in
 *          1.6.93). It was retired from the plugin some time ago but the deletion
 *          never reached the published extension repository — the copy-to-clone
 *          release workflow copies files and never deletes them — so anyone
 *          installing or updating the Shortcodes extension kept receiving a
 *          shortcode that no longer exists upstream. The repo now matches the
 *          product. Sites still using [post_carousel] will render nothing for it;
 *          the Carousel and Posts elements cover the same ground.
 *
 * 1.13.17 - Shape Dividers are now a reusable preset library. Theme Settings -> Components ->
 *          Shape Dividers is a new addable-box (each shape authored with the `svg-code` field —
 *          paste an <svg> or upload a .svg read client-side) that seeds the four built-ins
 *          (Tilt / Curve / Wave / Triangle) and lets users add their own SVG edges. The Section's
 *          Top / Bottom Shape Divider are now visual popover image-pickers whose thumbnails are
 *          oriented per placement (the Top picker previews the shape rotated 180 degrees, exactly
 *          as it renders), with Color / Height / Flip set per section in the same panel. Existing
 *          sections keep their saved shape — the built-ins reuse the old tilt/curve/wave/triangle
 *          slugs, so the render resolves unchanged. Geometry lives in the preset; colour stays
 *          per-instance (one shape serves many sections in different colours).
 *
 * 1.12.94 - Tabs shortcode — the remaining robustness follow-ups. Deep-link (open a tab from the URL
 *          #hash and update the hash as tabs switch, so a tab is shareable/bookmarkable) and Remember
 *          Last Tab (localStorage) — both use the element's CSS ID for stable ids that survive reloads.
 *          The Underline design now has an animated sliding indicator bar (JS-positioned; falls back to
 *          the static per-tab border with no JS). "Justified Tabs" (switch) is replaced by a Tab Width
 *          select — Auto / Fill (proportional grow) / Equal width; the legacy justified=yes maps to
 *          Equal. Autoplay no longer rewrites the URL/last-tab (only user activation does).
 *
 * 1.12.93 - Tabs shortcode overhaul — design-capable + more robust & accessible. The Tab Style is now
 *          a visual Design picker (image-picker) backed by the shared design registry, so tabs is
 *          skin-pack-extensible like the other elements. Ships eight designs: Underline (new default),
 *          Bordered, Pills, Segmented, Boxed/Folder, Minimal, Buttons, and a new floating Popover panel.
 *          New options: per-tab Icon + Disabled state; Keyboard Activation (automatic on-focus vs manual
 *          Enter/Space, per WAI-ARIA); On Mobile (collapse-to-accordion, horizontal-scroll, or wrap).
 *          Accessibility hardened: server-rendered roving tabindex (correct before JS), aria-orientation
 *          on vertical tablists, and orientation-aware arrow keys that skip disabled tabs. The three
 *          duplicated render branches were consolidated into shared markup builders. Legacy `tab_style`
 *          values (tabs/pills/underline/segmented) map to the same design keys, so existing tabs render
 *          unchanged. Accent colours track --color-primary.
 *
 * 1.12.87 - Pricing Table billing polish: the plan editor is now grouped (Plan / Pricing / Features /
 *          Highlight / Button), and Price · Period · Original Price are each ONE `multi-inline` field
 *          with a Monthly and a Yearly input side by side (value shape { monthly, yearly }) instead of
 *          six separate fields — clearer, and each yearly input falls back to its monthly value per
 *          field so a yearly-only struck-out "was" price swaps even on free ($0) plans. The "Button
 *          Style" solid/outline select is replaced by a "Button Preset" (Theme Settings → Buttons)
 *          picker; when set the plan buttons wear the themed preset. Back-compat: plans/tables saved
 *          before these changes (scalar price/period, legacy button_style) still render. Also fixed the
 *          builder title_template (was throwing on escaped quotes → blank preview) and enriched it to
 *          show the billing labels/note, struck-out originals and yearly prices.
 *
 * 1.12.83 - Pricing Table: a Monthly / Yearly billing toggle. Turn on "Monthly / Yearly Toggle"
 *          (Content tab) and each plan gains a Yearly Price (+ its own yearly period and struck-out
 *          "was" price); a switch above the plans swaps every card's monthly price for its yearly one.
 *          Editable Monthly/Yearly labels, a default-period choice, and an optional savings note
 *          (e.g. "Save 20%"). A blank yearly price falls back to the monthly figure so no card ever
 *          blanks. Dependency-free: the price is rendered in both --monthly / --yearly variants and a
 *          tiny event-delegated script flips `is-yearly` on the table (CSS-driven; monthly is the
 *          no-JS default). Fully inert when the toggle is off — existing tables are unchanged.
 *
 * 1.12.73 - Arbitrary-value spacing (Tailwind-style pt-[40px], mb-md-[3.5rem]). The fixed spacing
 *          scale is Bootstrap-aligned (0-5 match Bootstrap on purpose) and can't express every value
 *          (e.g. 40px falls between the 24px and 48px steps), which made the converter snap captured
 *          padding with up to 12px of error. Rather than renumber the scale (breaking: it would need
 *          a migration and would diverge from the Bootstrap-5 foundation), a spacing option may now
 *          hold an ARBITRARY token and the per-page dynamic CSS emits a matching escaped rule
 *          (.pt-\[40px\]{padding-top:40px}), breakpoint-aware for md/lg. sc_sanitize_class() preserves
 *          only the strict arbitrary pattern (no XSS surface); the responsive-infix builder handles
 *          both slugs and arbitrary values. Non-breaking: the scale, containers, gutters and every
 *          existing pt-N are untouched. The Site Converter now emits a preset slug when the captured
 *          px lands on the scale, else an exact pt-[Npx] — so converted sites capture spacing losslessly.
 *          The editable Spacing Scale (Theme Settings -> Components -> Spacing) doubles as the "custom
 *          value" UI: a spacer NAMED as an arbitrary value (e.g. [40px]) produces that same pt-[40px]
 *          class (dropdown keeps the bracket form; css-tokens skips it since the per-page dynamic CSS
 *          renders it), so a converter-set value shows as a selected scale option and survives re-save
 *          — no per-field multi-picker needed.
 *
 * 1.12.71 - New shared Button STYLE helpers so any element can wear the theme's button presets.
 *          sc_button_style_field() returns the Style-tab option group (Button Style preset, Size,
 *          Shape, Width, Alignment, Hover Animation — the same Theme Settings → Buttons sources as
 *          the [button] shortcode) and sc_button_style_atts() turns the saved values into button
 *          classes + inline width + alignment. The WooCommerce Add to Cart element is the first
 *          consumer, so a standalone buy button can carry any button style without hand-CSS.
 *
 * 1.12.63 - Custom CSS can no longer leak into wp-admin. misc_custom_css is folded into the shared
 *          presets stylesheet that the page builder also loads in wp-admin (for canvas WYSIWYG), so an
 *          unscoped top-level `body` / `html` rule (background, overflow, …) used to repaint the EDITOR
 *          chrome. upw_ts_custom_css() now runs the CSS through fw_admin_safe_custom_css(), which
 *          rewrites global body/html selectors to front-end-only variants (`body:not(.wp-admin)`,
 *          `html:not(:has(.wp-admin))`) while leaving class/id/descendant rules (.pb-*, .upwc-*) alone so
 *          they still skin the builder canvas. Idempotent + applies to ALL Custom CSS — hand-written OR
 *          emitted by the Site Converter — so this can't recur regardless of who wrote the CSS.
 * 1.12.59 - Testimonials: the STRUCTURAL designs now consume the Card Rows too, via per-design slot
 *          filters. Split & Zigzag keep the image as their fixed media column, Thumbnail-Nav keeps the
 *          avatar in its thumbnail rail, and Speech-Bubble keeps the quote in its balloon — those slots
 *          are filtered from the Card Rows body (sc_render_card 'filter_slots') so they never double up,
 *          and the rest of each card composes from the rows. So the row designer drives every design's
 *          body (card-grid + structural), each design just owning its signature fixed piece. Also: the
 *          live-preview composites render correctly (Author = Name stacked over Role; Identity = image +
 *          byline) and the image chip is a square thumbnail (was a wide banner).
 *
 * 1.12.58 - Testimonials: the shared live Card preview on the Card tab (a wireframe that redraws as
 *          rows/slots change, same as Products / Team Member / Posts), plus the foundation for
 *          per-design slot FILTERS. A structural design can declare slots it renders in its own fixed
 *          position (e.g. Split fixes the image to the media column) — those are filtered out of the
 *          Card Rows body via sc_render_card's new `filter_slots`, so they don't double up; card-grid
 *          designs filter nothing. The preview JS learned the testimonials slots (quote / avatar /
 *          author / identity / quotemark / site). (Wiring each structural design's view to consume the
 *          filtered rows is a per-design follow-up.)
 *
 * 1.12.57 - Card Rows shared system: composite "molecule" slots + a per-row Reverse toggle, and the
 *          Testimonials Card Rows moved to their own dedicated "Card" tab (with Box Style), matching
 *          Products. New composite slots let a row hold a grouped unit instead of only flat siblings:
 *          "Author" = Name + Position stacked, and "Identity" = Image + Name + Position — so an inline
 *          row [ Image, Author ] gives the classic avatar-left with the name/role stacked beside it
 *          (previously impossible in a flat row). A row's new Reverse switch flips an inline row (e.g.
 *          avatar left <-> right) without re-ordering slots. Testimonials' Card Rows + Box Style now
 *          live on a cross-design "Card" tab instead of inside the Classic design's options.
 *
 * 1.12.55 - Posts: the flat "Element Order" list is replaced by the Card Rows designer + live preview.
 *          Arrange each post card's blocks (image, categories, title, meta, excerpt, read-more) into
 *          inline or stacked rows with distribution + alignment — a block is "visible" simply when it's
 *          in a row (no separate toggles). The rows drive block order + visibility across every card
 *          style, and the standard flow card renders true rows (inline grouping + alignment); a card
 *          with no rows falls back to the classic flat stack. Same shared Card Rows system as Products /
 *          Testimonials / Team Member.
 *
 * 1.12.54 - Team Member: a Card Rows designer + live preview. The element now builds its card from
 *          the shared Card Rows system — arrange the image / name / job title / description slots into
 *          inline or stacked rows with distribution + alignment — with the schematic live preview in
 *          the builder (a wireframe that redraws as rows/slots change). The default rows reproduce the
 *          classic centered stack, so existing team members render unchanged. Also extracts that Card
 *          Rows LIVE PREVIEW into a shared engine (includes/card-preview) so any card element
 *          (wc_products, team_member, …) gets the same preview from one sc_card_preview_mount_html() call.
 *
 * 1.12.53 - Testimonials: a Card Rows slot designer for the Classic (default) design — the same
 *          composable card model as the Products element, via a shared helper (sc_card_rows_field /
 *          _value / _render). Each card is built from an editable, drag-sortable list of ROWS, and in
 *          each row you pick & order the SLOTS (Quote, Quote Mark, Image, Name, Position, Rating,
 *          Website Link) and set direction (inline / stacked), distribute and align. Avatar position
 *          now falls out of which row the avatar is in (inline = beside, stacked = above/below), so the
 *          old "Avatar Position", "Card Style" and "Show Rating Stars" options were REMOVED (never
 *          used): presence is "is the slot in a row", and the card SKIN comes from the Box Preset. The
 *          default design's grid/single/carousel cards render from these rows; structural designs
 *          (split / bubble / marquee / masonry / …) keep their bespoke layout. This is the shape the
 *          Site Converter can emit from a captured testimonial card.
 *
 * 1.12.50 - Special Heading: an "Overline Icon" and a new "Icons" tab. The Content tab now holds
 *          just Overline / Title / Subtitle / Title Tag; the Overline Icon and Title Icon moved to a
 *          dedicated "Icons" tab, each with a Placement control (Before / After the text). The
 *          overline icon renders inside the overline label (recolours via Overline Color when it uses
 *          currentColor). Both icons use the shared icon picker (font / emoji / SVG / upload), and the
 *          Site Converter now maps a source overline's SVG into the native Overline Icon (kept out of
 *          the text). Replaces per-site ::before CSS masks for overline icons.
 * 1.12.49 - Builder: broken-image artifacts fixed. WordPress's emoji feature rewrote emoji in
 *          element previews (badge / eyebrow text, emoji icon picks) into <img> tags from s.w.org,
 *          which rendered as broken images inside the page-builder canvas. The emoji detection script
 *          is now dropped in wp-admin (native emoji render fine there); the frontend is unchanged and
 *          still governed by the "Disable WordPress emojis" performance setting.
 * 1.12.47 - "Announcement Pill" shortcode renamed to "Badge" (slug announcement_pill
 *          becomes badge). "Badge" is the discoverable, industry-standard name for the
 *          badge / pill / chip primitive; the description still names pills, chips and
 *          announcement bars so search finds it. It had never been used in saved
 *          content, so this is a DIRECT rename with no migration/alias: the folder,
 *          enqueue handles (fw-shortcode-badge) and JS (badge.js) follow the new slug,
 *          the builder derives the tag from the folder name so [badge] is the new tag,
 *          and the Site Converter now emits the badge shortcode. Internal CSS classes
 *          (.fw-announce / .ap-pill) are intentionally unchanged to avoid a bare
 *          .badge clash with Bootstrap and to keep existing scoped CSS working.
 *
 * 1.12.17 - Shortcode Design Presets (NEW, MVP on Image Box). An uploadable,
 *          per-element "design": a JSON envelope { unysonplus_design, shortcode,
 *          name, atts } carrying the element's option VALUES (content + design +
 *          styling, incl. the per-element custom_css which emits scoped to the
 *          element). A "Design" bar in the edit modal (Upload design / Export
 *          current / Browse Library) applies it via the builder's proven
 *          item.set(atts)+modal.set(values) path, so every option stays editable.
 *          Values-only (no markup/JS) = safe to share; new markup remains a
 *          child-theme concern. Enabled shortcodes are filterable
 *          (unysonplus_design_enabled_shortcodes); Browse Library will reuse the
 *          Template-Library importer next.
 * 1.12.16 - Tabs: new "Media panel" layout — a list of tabs on one side and a
 *          switching image on the other (a feature / product showcase). Each tab
 *          gains an Image field; its Content becomes the caption under the image;
 *          Image Side picks left/right. Two new interactions apply to every tabs
 *          layout: Activate On (Click / Hover) and Auto-rotate (with an interval,
 *          pausing on hover/focus, honoring reduce-motion). Responsive srcset
 *          images. For the scroll-pinned cinematic version, the Animation Engine
 *          Scrollytelling module remains the tool (cross-referenced in the help).
 * 1.12.15 - Animated Heading: enriched (kept standalone, no Animation Engine
 *          dependency). New playback controls — Loop (forever / play once & stop
 *          on the last word), Pause on Hover, Randomize Order. New Typewriter
 *          caret controls — show/hide, style (bar / block / underscore) and color.
 *          Two new rotation styles — Blur in and 3D Rotate. Two new Word Highlight
 *          styles — Gradient text and Pill. Colours are now preset-aware. The
 *          Animation picker desc cross-references the Animation Engine Text Effects
 *          (for applying effects to ANY element) and warns against stacking both.
 * 1.12.14 - Button Style now defaults to the first real preset (Primary) instead
 *          of the bare `.btn` base, so a freshly-added Button / flip-box back
 *          button / posts read-more (in button mode) looks intentional out of the
 *          box. New shared helper sc_get_button_style_default() skips the leading
 *          blank "Default" row (which stays selectable; the Site Converter still
 *          sets it explicitly). Only affects NEW instances — saved buttons keep
 *          their stored value.
 * 1.12.13 - Bleed Section: correctness fixes + new options. Fixes: the Mobile
 *          Stacking Order now actually works (the section stacks as a real flex
 *          column and reorders the image/content — previously the image always
 *          rendered first on mobile); Image Side = Left no longer overlaps the
 *          content over the image on desktop (the leaked grid order classes are
 *          gone — DOM order + a spacer column place each side); the empty spacer
 *          column no longer shows as a blank block on mobile. New: Minimum Height
 *          (Auto / 40 / 60 / 80 / 100vh) to make it a hero, an Image Overlay
 *          (color + opacity scrim), responsive srcset image markup via
 *          wp_get_attachment_image (with a Lazy-load toggle, off by default for
 *          LCP), and an Image Alt Text override.
 * 1.12.10 - Feature List: fix the confusing marker model. A per-item Icon now
 *          ALWAYS overrides the marker (matching Elementor / Divi / Bricks), so
 *          adding an icon to an item shows it regardless of the list's marker —
 *          previously icons were silently ignored unless you also switched the
 *          global style to "Per-item icons". "Marker Style" is reframed as the
 *          "Default Marker" fallback for icon-less items, with choices Checkmark,
 *          Checkmark + icon (shows both), Numbered, Bullets, and Icons only. The
 *          old "Per-item icons" / "Badge" designs fold into back-compat aliases
 *          (→ Checkmark, and Checkmark + square Icon Style) so existing lists are
 *          unchanged. Font-icon markers now honor the Icon Size.
 * 1.12.9 - Feature List: a substantial layout + styling expansion. New Design
 *          options — Orientation (Vertical list vs Horizontal strip, the latter
 *          flowing items in a wrapping inline trust/feature bar), Icon Position
 *          (Left of text vs Above text, centered), Icon Style presets (Plain /
 *          Soft tint / Solid circle / Outline / Square badge, a chip drawn around
 *          the checklist / per-item icon markers), and Alternating (zebra) Rows.
 *          Per-item additions — a right-aligned Value field for spec/stat rows
 *          (e.g. "RTP 96%") and a per-item Marker Color override (e.g. a single
 *          red cross). The list/text/sub colour emission is now preset-aware
 *          (resolves palette presets to var(--color-*), not just custom hex).
 *          The item row preview in the builder now shows the chosen icon inline.
 * 1.12.7 - Full brand-SVG pipeline. The shared inline-SVG sanitiser
 *          (sc_icon_sanitize_svg) now accepts complete logo artwork, not just
 *          simple icons: defs, linear/radial gradients + stops, text/tspan,
 *          use/symbol, mask/clipPath and opacity/transform are allowlisted
 *          (scripts, event handlers and any non-#fragment href are still
 *          stripped, and case-sensitive attributes like gradientUnits are
 *          restored after wp_kses lowercases them). NEW
 *          sc_icon_flatten_svg_css() inlines an SVG's internal CSS - Adobe
 *          Illustrator's <style> block of .stN classes plus inline style=""
 *          lists - as presentation attributes before sanitising, so AI exports
 *          no longer render black when the style block is stripped. NEW:
 *          Media-Library SVG uploads (administrators only) - upload_mimes /
 *          wp_check_filetype_and_ext allow .svg for admins and
 *          wp_handle_upload_prefilter rewrites the file through the same
 *          sanitiser+flattener before it is stored, so SVG logos ride the
 *          normal user-replaceable media flow (Simple Logo, Footer Logo, any
 *          image element) with no special uploader. Note: sanitisation happens
 *          at save/upload time, so icon values stored before this version must
 *          be re-saved to regain stripped markup.
 *
 * 1.12.4 - Gallery: "Open Link" click action + On Image Click becomes a multi-picker (NEW
 *          `click` key, legacy `click_action` scalar honoured as a fallback) — Open Link
 *          follows each image's own URL: its post's page with the Post Type source, or the
 *          image's Media-Library "Link URL" field, which now pairs with an "Open link in a
 *          new tab" CHECKBOX on the same media screen (meta _upw_link_new_tab) so one
 *          gallery can mix internal and external links per image; external hosts always
 *          open a new tab automatically. The Link URL media field (meta _upw_link_url)
 *          moved here from the Animation Engine so it exists wherever a gallery does;
 *          Images now lives inside the Source picker's Media Library choice (flat-key
 *          fallback kept). All designs covered incl. the bespoke flipcards/showcase click
 *          paths via the sc_gallery_item_link() helper.
 *
 * 1.12.0 - Gallery: a "Source" picker on the Content tab — Media Library (the images
 *          option, unchanged at its original path so every existing gallery is untouched)
 *          or Post Type, which builds the gallery from a post type's featured images
 *          (public types with thumbnail support listed dynamically, so e.g. Portfolio
 *          appears when that extension is active; count 1-200 + order controls). The
 *          posts branch feeds attachment IDs into the existing sc_gallery_get_items
 *          pipeline, so captions, lightbox and every design work unchanged and the
 *          gallery stays fresh as posts are published. Mirrors the 3D Gallery's source.
 *
 * 1.11.96 - Posts: per-part color options (Styling tab) — Title, Excerpt, Meta,
 *          Category Chip Background + Text, and an Accent that themes the interactive
 *          bits in one stroke (text-link Read More, current pagination page, active
 *          filter chip). All compact color presets resolving to --posts-* custom props;
 *          every fallback equals the previous default, so nothing changes until a colour
 *          is chosen. A chip background also gives the chips a pill padding/radius (class
 *          emitted only when set). Card SURFACE colors stay the Box Preset's job.
 *
 * 1.11.92 - Image Box: the per-instance Image Mask option is removed — image masking is
 *          now the shared Image Style preset's job (Styling → Image Style), which carries
 *          the same shape library. Image Box was the only shortcode with a bespoke mask,
 *          so this consolidates masking to one system. Non-breaking: existing image boxes
 *          with a saved mask still render via the view + `.imgbox--mask-*` CSS (kept as a
 *          back-compat shim); only the builder option is gone.
 *
 * 1.11.83 - Image Styles component gains two things. (1) A per-preset "Custom CSS
 *          (advanced)" field — raw CSS scoped to the style via a {{SELECTOR}} token
 *          (→ .imgs-{slug}), sanitised like the Box Preset custom CSS — so a reusable
 *          custom treatment (e.g. a hover, an exotic filter) rides along with the preset.
 *          (2) A first-class Shape / Mask control: the old 4-mask select is replaced by
 *          the FULL shape library (rounded / circle / squircle / arch / leaf, geometric
 *          hexagon / diamond / triangle / pentagon / star / chevron / octagon / shield,
 *          organic heart / blob / flower / brush / …) plus Custom (inline SVG / URL /
 *          clip-path) — sourced from a new SHARED mask library (includes/image-mask-
 *          library.php) that is the single source of truth for image masking (the Image
 *          Box shortcode's shape set, now reusable). Shape masks force a square crop. The
 *          separate Corners field was folded into the mask control (a simple custom radius
 *          remains for mask = None). Also: the gallery Corner Radius option was retired —
 *          image shaping now lives in Image Style (existing galleries keep their saved
 *          radius; an Image Style, when set, owns the shape).
 *
 * 1.11.81 - Posts: "Side — image left" and "Side — image right" are now a single "Side"
 *          card style with an Image Position (Left / Right) option — two redundant tiles
 *          collapsed into one. Non-breaking: the old side-left / side-right values still
 *          render (kept as hidden registry entries the renderer dispatches, and the
 *          Alternating design's per-row style), and the new "Side" resolves to them via
 *          the option. The same Image Position option was added to the other horizontal
 *          card styles — Postcard, Compact News List and Numbered Listicle — so their
 *          image can sit on either side (Postcard moves its dashed divider accordingly;
 *          Listicle keeps its rank number leading). Registry gains optional `has_position`
 *          and `hidden` flags.
 *
 * 1.11.78 - The Image Style option is now a live-preview popover picker
 *          (`image-style-picker` option type) instead of a plain dropdown — mirroring
 *          the Box Style / Button preset pickers. Each row (and the trigger) renders a
 *          sample "photo" wrapped in `.imgs-wrap .imgs-{slug}`, so the already-enqueued
 *          Image-Style CSS crops / masks / filters / scrims a CSP-safe gradient stand-in
 *          live — always accurate even for custom user presets, with zero baked
 *          thumbnails. A single swap in the shared sc_image_style_field() upgraded all
 *          consumers (media-image, posts, image-box, image-content, featured-image,
 *          gallery, post-carousel) at once; the saved `imgs-{slug}` value is unchanged.
 *
 * 1.11.77 - Posts: the Card Style picker is now GROUPED into "Layouts" (structural — where
 *          the image/content sit) and "Decorated" (a skin reproducible via Box / Image
 *          Style presets: gradient, polaroid, tile, accent, cover, badge, diagonal, glass).
 *          The image-picker renders each group as a category header. Presentational only —
 *          every style stays selectable and the saved `card/style` value is unchanged (no
 *          migration). Registry entries now carry an optional `'category' => 'decorated'`.
 *          Also rolled the Image Styles preset out to more consumers (image-box,
 *          image-content, featured-image, gallery — all designs via the shared tile
 *          renderer — and post-carousel).
 *
 * 1.11.74 - NEW: Image Styles component preset (Theme Settings → Components → Image
 *          Styles). A reusable library of image treatments — crop/aspect, corner
 *          radius / circle, clip-path + SVG masks (diagonal / hexagon / arch / blob),
 *          CSS filters (grayscale / sepia / contrast / saturate / blur + a blend-mode
 *          duotone tint), and a legibility scrim — each producing a `.imgs-{slug}`
 *          class pickable on any element with an image (Styling → Image Style). Built
 *          on the token-bundle model: a preset emits ONLY CSS custom properties and one
 *          shared `.imgs-wrap` base rule consumes them, so it's robust (one base rule),
 *          composable (any combination), and customizable (override a single var in an
 *          element's Custom CSS). Consumed via the shared sc_image_style_field() /
 *          sc_image_style_class() helpers; wired into media-image and posts as the first
 *          two consumers (Tier-1 elements roll out next). Animated hover stays with the
 *          Animation Engine. SVG masks are self-contained data-URIs (CSP-safe).
 *
 * 1.11.73 - Posts: the AJAX Load More, Infinite Scroll, and Live Filter features now
 *          actually work. They previously posted to admin-ajax actions
 *          (fw_sc_posts_loadmore / fw_sc_posts_filter) that had NO server-side handler,
 *          so WordPress returned 0 and the buttons/chips did nothing. Added
 *          class-fw-shortcode-posts.php (FW_Shortcode_Posts) registering both endpoints
 *          (priv + nopriv, nonce-verified). An AJAX-enabled instance now gets a stable
 *          wrapper id and stores its resolved atts in a transient; the JS posts back only
 *          that id (+ page / term), so the client never sends query atts (nothing to
 *          tamper with). Both endpoints reuse a new shared sc_posts_render_cards() helper
 *          so all render paths emit identical markup. As part of the same audit: the
 *          front-end script + nonce now load ONLY for instances that use a JS behaviour
 *          (slider / AJAX pagination / filters) — static grids ship no JS; the transient
 *          cache key now includes the per-request context (fixing wrong cached output with
 *          Exclude Current / Use Current Query); seven card styles that ignored an
 *          image-overlay category position now collapse it to above-title; the column-ratio
 *          template is emitted only when the segment count matches the column count and
 *          under 5 columns; and the builder canvas preview label reads the current card
 *          option again.
 *
 * 1.11.68 - Column gains a Max Width option (Layout tab, Sizing group). A unit-input
 *          (px / rem / ch / %) that caps how wide an AUTO-width column can grow. Auto-only:
 *          it applies only to auto columns (a cap would break a fixed-fraction grid), and the
 *          field is HIDDEN in the modal for non-auto columns — since the base width is set on
 *          the canvas width-changer (not a modal field to reveal off), the modal is tagged and
 *          a CSS :has() rule hides the field regardless of the lazy Layout tab's paint timing.
 *          Emitted as an inline max-width on the outer .fw-col (the flex item), mirrored in the
 *          builder canvas, and value-sanitized (numeric value + whitelisted unit). Centering a
 *          capped column is handled by the Section's existing Columns Horizontal Alignment,
 *          since the cap creates the free space it centers into.
 * 1.11.58 - Accordion gains design-style presets. The Styling tab now opens with a Design group:
 *          an "Accordion Style" image-picker (Bordered / Separated / Filled / Flush / Ghost),
 *          plus Corner Radius, Elevation (shadow), an Open-Item Accent color, and a Title Hover
 *          toggle. Previously the accordion had only functional + raw-color options and one fixed
 *          "bootstrappy" look (square grey stacked boxes). The presets route through CSS custom
 *          properties on the wrapper (accordion-style-* / -radius-* / -elev-* classes + an
 *          --acc-accent var), so a style is a small set of token overrides rather than a fork,
 *          and the existing per-element color pickers (emitted as high-specificity !important
 *          preset utilities) still win over the defaults. The open-item accent is a full-width
 *          underline plus a soft tint (never a side stripe). Default look is now Bordered + Medium radius (rounded, softer
 *          borders); existing saved accordions pick that up automatically. Backend/front-end both
 *          honour prefers-reduced-motion.
 * 1.11.47 - Container element gains the Animations + Advanced tabs. Completes the Container's
 *          element surface so it matches the Section's 4-tab shape (Layout / Styling / Animations
 *          / Advanced): entrance Animations plus the shared Advanced tab (CSS ID / class / custom
 *          CSS / position / overflow / responsive-hide / display conditions / custom attrs). Both
 *          apply through the existing sc_build_wrapper_attr filters, which the Container view
 *          already calls, so no view/CSS changes were needed — the atts simply now exist. This
 *          makes the Container a first-class element (distinct from the Section in WHAT it styles,
 *          but no longer stripped of the generic capabilities every other element has).
 * 1.11.46 - Container element gains a curated subset of the Section's styling. The Container
 *          shortcode — previously just a Boxed / Full-width switch — now carries a Layout tab
 *          (Min Height, Columns Horizontal / Vertical Alignment, Column Order) and a Styling tab
 *          (Background via background-pro, Top / Bottom Spacing, and Gap / Gap X / Gap Y), so a
 *          nested container can be styled like a lightweight section without being a clone of one
 *          (Section Variant, Shape Dividers and per-section Container Width are intentionally left
 *          out to keep the two distinct). The alignment fields come from a new shared helper,
 *          sc_section_align_fields( $noun ), which emits the Section's exact image-picker glyphs +
 *          the class-only .section--cols-* / .section--rev* / .section--gap-* modifier classes, so
 *          the Container reuses them for free; only the "Default / Stretched" vertical alignment
 *          needs a container-scoped CSS rule (the Section's keys on a `> .fw-container` child the
 *          Container lacks). The Container view now also runs sc_build_wrapper_attr(), so it picks
 *          up the Spacing utility classes and the Live Editor selection stamp automatically. Its
 *          modal grows small → medium to fit the new panel. All new options default to "off"
 *          (no background, auto height, default alignment), so existing containers render identically.
 * 1.11.42 - Box Style control rolled out to the card shortcodes + Testimonials joins the stagger. A
 *          shared "Box Style" field (sc_card_box_style_field(), read via sc_card_box_style_class())
 *          now applies a Box Preset (.boxp-{slug}) to: Icon Box, Image Box, Team Member, Flip Box,
 *          Blockquote and Call To Action (on the card wrapper); and per item on Posts (.posts__card,
 *          via the existing article-class splice), Pricing Table (.fw-pt__plan), Feature List
 *          (.fw-fl__item) and Testimonials (.fw-tst-item, grid/card designs). Testimonials also gains
 *          a shared .fw-tst-item item class on its grid designs (bento / bubble / masonry / stacked /
 *          zigzag) and is registered for the per-child entrance stagger (grid designs only; its
 *          Splide slider designs are excluded). Testimonials Box Style currently covers the grid/card
 *          designs; the slider designs (default / pullquote / spotlight / split / marquee / thumbnav)
 *          are a follow-up.
 * 1.11.41 - Per-child entrance stagger rolled out to more collections. Adding an Entrance animation
 *          to Posts, Logo Grid, Feature List, Pricing Table, Timeline or Steps now cascades the reveal
 *          across their items (like the Gallery) — each is registered in sc_anim_collection_items()
 *          with its item selector (.posts__card / .fw-lg__item / .fw-fl__item / .fw-pt__plan /
 *          .fw-tl__item / .fw-steps__item). The registry was SPLIT to avoid coupling: the broad
 *          sc_anim_collection_items() drives the stagger (+ Card Stack skip-guard), while a narrow
 *          sc_hover_collection_items() (wired views only — currently just the Gallery) governs the
 *          per-card Hover skip, so registering a stagger collection no longer risks breaking its hover.
 *          Testimonials is deferred: its per-design item markup (ts-*__item / __card) has no single
 *          selector and needs a shared item class first.
 * 1.11.40 - Per-card Hover Interaction on collections (Gallery). Adding a Hover Interaction on the
 *          Gallery's Animations tab now lands the effect on EACH card instead of the whole grid
 *          (previously the entire gallery tilted/animated as one block). The engine Hover module skips
 *          stamping the wrapper for a registered collection and instead exposes the class/attrs via
 *          upw_hover_collection_item_attr(); the Gallery view stamps them on every card <figure>
 *          (sc_gallery_render_tile item_hover). Same shared sc_anim_collection_items() registry that
 *          drives the entrance stagger + Card Stack, so Posts / Testimonials light up the same way.
 * 1.11.39 - Unified card system: Box Style + per-child entrance stagger (Gallery first). The Gallery
 *          Style tab gains a "Box Style" control (sc_card_box_style_field(), a Box Preset
 *          border-style-picker -> a .boxp-{slug} class on each card <figure>, engine-independent, so
 *          the preset's border / shadow / fill + its structured hover effects apply per card). NEW
 *          per-child entrance STAGGER: when an Entrance animation is set on a registered collection
 *          element, the reveal now cascades across its ITEMS instead of animating the whole grid as one
 *          block. A shared registry sc_anim_collection_items() maps base_class -> item selector
 *          (fw-gallery -> .fw-gallery__item; Posts / Testimonials follow); a wrapper filter stamps
 *          data-sc-anim-children + data-sc-anim-stagger (ms, filter sc_anim_stagger_ms), and
 *          sc-animations.js moves the animation onto each item with an incremental --animate-delay
 *          (items pre-hidden before the already-hidden wrapper is revealed = no flash; capped so a big
 *          grid isn't glacial; honours reduce-motion). The same registry also drives the Card Stack
 *          effect's per-collection item selection. (Removed the short-lived per-card engine-Hover
 *          select from the Gallery — redundant with the Animations tab, which now applies per item.)
 * 1.11.36 - Section: new "Container Width" option (Layout tab). Constrains a single section's content
 *          band to a narrower max-width than the global Container Width (General → Layout) — presets
 *          Narrow (768) / Medium (896) / Wide (1024), or Custom (unit-input). Default "Inherit" leaves
 *          the section using the global width, so existing sections are unaffected. The section
 *          background still spans as usual; only the centered content band narrows. Removes the need
 *          to fake per-section widths with per-element max-widths or child-theme CSS (e.g. a narrow
 *          CTA/prose band inside a full-width page).
 * 1.11.34 - New "Scroll Indicator" shortcode (Content Elements). The common hero "scroll to descend"
 *          cue: a small label + an animated chevron that smooth-scrolls to a target section on click
 *          (or scrolls down one screen when no target is set). Options: label text, icon (defaults to
 *          a lucide chevron-down), scroll target (#anchor), layout (label above/below icon, inline, or
 *          icon-only), animation (bounce/pulse/nudge/none), label + icon color, Icon Size, spacing.
 *          Ships its own CSS (keyframes, paused under prefers-reduced-motion) + a dependency-free
 *          delegated smooth-scroll handler.
 * 1.11.32 - New "Icon Size" option on the Icon, Feature List + Icon Box shortcodes (Styling tab). A
 *          unit-input (px/rem/em) that sets the glyph/marker/icon size, scaling BOTH font icons AND
 *          inline-SVG icons. Icon: the SVG-wrapper `.sc-icon-glyph` is normalised to 1em so one
 *          font-size lever resizes either kind — previously the icon's own help text promised
 *          "resized via the Styling tab" but no such control existed (fixed inline SVGs stayed 24px).
 *          Feature List: drives a `--fl-marker-size` var the marker svg/img read for width+height.
 *          Icon Box: sets font-size on `.icon-box__icon`; the glyph now inherits it and the SVG is
 *          1em (was a fixed 2rem), so the size flows through. Empty = default. Legacy unaffected.
 * 1.11.26 - Animations tab: much lighter builder modal (~7MB → ~4.4MB of options HTML).
 *          (1) Entrance settings de-duplicated: the Trigger/Speed/Advanced panel used to be
 *          mapped onto all ~56 Animate.css effect keys (rendered 56×); it now renders ONCE as a
 *          shared `animation_settings` panel attached inside the Entrance card. Trade-off: the
 *          tweaks are now shared across effects (no per-effect memory). Saved value moves from
 *          animation[<effect>] to animation_settings; the wrapper reader falls back to the legacy
 *          per-effect location so existing elements keep animating until re-saved.
 *          (2) Multi-instance animation slots capped at 2 (was 4): each pre-declared slot renders
 *          its full picker eagerly even when inactive, so a 43-choice module like Hover cost
 *          ~0.7MB per slot. Two instances (e.g. Hover Lift + Ripple) covers the realistic case.
 *
 * 1.11.22 - Entrance Animation: the "Trigger" control is now MULTI-SELECT — a row of toggleable
 *          image-picker tiles (Scroll into view / Page load / Click / Hover) instead of a single
 *          dropdown. One animation can now fire on several events at once, e.g. reveal on scroll
 *          AND replay on click. Entrance triggers (view / load) hide the element until it plays;
 *          interaction triggers (click / hover) keep it visible and replay on each event; if both
 *          view and load are on, load wins (fires immediately). Saved value is now an ARRAY of
 *          keys; a legacy single-string save is tolerated (falls back to "view", no error). The
 *          wrapper emits a space-separated data-sc-anim-trigger list and sc-animations.js binds
 *          every selected trigger (playing the entrance "replayably" when an interaction trigger
 *          is also present, so click/hover restart it cleanly).
 *
 * 1.11.17 - Entrance Animation: new "Trigger" control decouples WHEN the reveal plays from the
 *          effect itself. The classic "Scroll into view" stays the default; Page load, Click the
 *          element, and Hover the element now fire the same Animate.css entrance on other events
 *          (the unified-trigger pattern, mirroring Confetti). For Click / Hover the element stays
 *          visible and interactive (it is not hidden until play) and re-fires on each event;
 *          Scroll-into-view / Page load keep the hide-until-play behavior. Wired end-to-end:
 *          a data-sc-anim-trigger attribute on the wrapper + routing in sc-animations.js
 *          (IntersectionObserver for view, immediate for load, event listeners for click/hover).
 *
 * 1.11.16 - Media Video: now plays SELF-HOSTED files, not just oEmbed URLs. A new "Video
 *          Source" picker (Content tab) toggles between Embed (paste a YouTube/Vimeo/oEmbed
 *          page URL — the original behavior) and Self-hosted (upload/link an MP4 + optional
 *          WebM). Self-hosted mode renders a real HTML5 <video> with poster, autoplay, muted,
 *          loop, controls, plays-inline, preload, and object-fit (contain/cover) controls —
 *          the only way to get a muted, looping, autoplaying background/hero clip (this is what
 *          demo sites previously had to fake with a raw <video> in a text_block). Embed mode
 *          gains two page-speed/privacy options: "Privacy Mode (no-cookie)" routes YouTube
 *          through youtube-nocookie.com, and "Lazy-load (click to play)" shows a lightweight
 *          poster + play button and only loads the heavy provider iframe on click (a big Core
 *          Web Vitals win; the YouTube thumbnail is used as the poster when none is set). A
 *          new front-end script handles the facade click-to-load and pauses autoplay videos
 *          for visitors who prefer reduced motion. Legacy instances (a bare URL, no source
 *          picker) keep working — they resolve as an Embed automatically.
 * 1.11.11 - Special Heading: new "Title Max Width" option (Styling tab). Previously only the whole
 *          block (Heading Max Width) and the subtitle (Subtitle Max Width) could be capped; the
 *          title had no independent measure. The new unit-input caps the title element only
 *          (overline/subtitle unaffected) — e.g. 16ch to force a clean 2-line headline — and
 *          centers when the title is center-aligned, mirroring the subtitle's behavior.
 * 1.10.99 - Entrance Animation: full anime.js-style Easing picker (new `easing-picker` option type).
 *          The Advanced Tweaks "Easing Function" select (7 CSS values) becomes a curve picker of
 *          ~40 easings — Spring (default/snappy/bouncy/strong), Bezier / Power / Sine / Expo / Circ
 *          / Back / Elastic / Bounce (in/out/inOut/outIn each), Irregular (light/heavy) and Steps
 *          (start/end) — right where the old select lived. Each easing is SAMPLED once into a CSS
 *          `linear()` string (or `steps()`), and the same samples draw the curve thumbnail so tile
 *          and behaviour always match; sc_easing_css()/sc_easing_gsap() resolve a key for CSS or
 *          GSAP consumers so other modules can reuse it. Value = a scalar easing KEY (drop-in for
 *          the old select — no migration; legacy raw-CSS values pass through). MEMORY: the Entrance
 *          panel is duplicated onto all ~56 Animate.css effect reveals, so a 41-tile image picker
 *          there rendered ~56×41 tiles per element and exhausted the PHP memory limit in the editor.
 *          The `easing-picker` renders only a LIGHT trigger (thumbnail + name) per instance; the
 *          41-tile grid is a SINGLE shared palette built client-side and opened by any trigger — so
 *          it stays cheap inside the 56× reveal and is reusable everywhere. Also fixes a latent
 *          no-op: easing was written as an unused `--animate-easing` var; it now applies as an
 *          inline `animation-timing-function` (fully on the simple entrances, layered on the
 *          multi-keyframe attention-seekers). Curve thumbnails are our own style (blue curve, no
 *          background). `linear()` needs a 2023+ browser; older ones fall back to Default.
 *
 * 1.10.86 - Pricing Table: composable Featured Plan Emphasis. The old single "Raise the Featured
 *          Plan" switch (which merely SCALED the plan) becomes a "Featured Plan Emphasis"
 *          multi-select where any combination of treatments applies to the featured plan: raise /
 *          lift (translateY — the correct raise, not a scale), enlarge (scale), highlight border,
 *          glow shadow, accent background, top-center badge / banner, accent button, and emphasize
 *          plan name. Treatments compose (raise + enlarge share one transform via CSS vars; glow /
 *          fill / highlight use a doubled .fw-pt.fw-pt--feat-* prefix so they outrank per-design
 *          .is-featured rules). A featured plan with the "badge" treatment renders a centered pill
 *          (its Ribbon text, or "Most Popular"). Back-compat: a legacy featured_raise='yes' maps to
 *          'enlarge' so existing tables keep their look; new tables default to the source-style set
 *          raise + highlight + glow + badge + accent button. Also adds a Button Style select
 *          (Solid / Outline) for the plan buttons — a featured plan's "Accent button" emphasis
 *          re-fills the outline via a higher-specificity rule, so outline-regular + solid-featured
 *          (the common SaaS pricing look) needs no per-site CSS.
 * 1.10.83 - Gallery: single "Columns" control + auto responsive + featured ratio. The Grid design's
 *          three separate Columns (Desktop / Tablet / Mobile) selects collapse to ONE "Columns"
 *          control. For the grid it is a footer-style multi-picker (like the theme Header/Footer
 *          column field): picking N REVEALS a Column-Ratio split-slider LOCKED to N panes (pick 4
 *          → a 4-pane slider) for a dominant / featured tile; value is { count, '<count>':{ col_ratio } }.
 *          Tablet & phone counts are now derived automatically (phone = 1; tablet = desktop − 1 for
 *          5–6 columns, else capped at 2) instead of being hand-set. Design views resolve it via a
 *          new $g_cols reader that tolerates the LEGACY shape (columns:'3' + sibling
 *          columns_tablet/columns_mobile/col_ratio) so galleries saved before this open with no
 *          migration. Built as a reusable $g_opt_columns_rwd() helper (with_ratio flag) and applied
 *          across every column-based design — grid (with the ratio slider), masonry, cards,
 *          flipcards, polaroid, metro, honeycomb — so the whole gallery shares one Columns control.
 * 1.10.82 - Gallery: Column Ratio control (featured / dominant tile). The Grid design gains a
 *          "Column Ratio (Desktop)" split-slider — drag the dividers to give columns UNEQUAL
 *          widths (e.g. 1 : 2 : 1) so one tile reads as the bigger, dominant image. The design
 *          template emits an explicit `--gal-tpl` (fr-unit grid-template-columns) only when the
 *          split is meaningfully unequal (an even split falls back to the plain --gal-cols grid),
 *          and the widest tile keeps its aspect-ratio to set the row height while the narrower
 *          tiles get fw-gallery__media--fill so they stretch to that height (no dead space).
 *          Segment count = the desktop column count; tablet / phone stay evenly split.
 * 1.10.77 - Inline-SVG fixes + per-logo label opt-out. Two correctness fixes for pasted
 *          inline SVGs: (1) sc_icon_sanitize_svg() now restores the case-SENSITIVE
 *          `viewBox` / `preserveAspectRatio` attributes that wp_kses lowercases — a
 *          lowercased `viewbox` is ignored by browsers, collapsing the SVG's aspect
 *          ratio; (2) logo-grid gives inline SVG marks `max-width:none` so a global
 *          `svg{max-width:100%}` can't create a circular width constraint inside the
 *          flex item (which shrank square-viewBox marks to a sliver). Also: a per-logo
 *          "Hide Name Label" switch so a wordmark logo doesn't duplicate its Name.
 * 1.10.76 - Logo Grid: inline-SVG logos + name labels. Each logo can now be pasted
 *          &lt;svg&gt; markup (rendered INLINE and sanitised — crisp, recolourable, and
 *          usable without an SVG-upload plugin) as an alternative to an uploaded image;
 *          a new "Show Names" switch renders each logo's Name as a visible text label
 *          beside the mark (the "trusted by [logo] Brand" pattern), and a "Logo / Label
 *          Color" picker drives the labels + any currentColor SVG marks. Grayscale/opacity
 *          now fades the whole item so labels dim with their marks. A name-only logo (no
 *          image/SVG) renders as a bold wordmark. Reuses sc_icon_sanitize_svg().
 * 1.10.74 - Text Styles (formerly "Font Size Presets"). Theme Settings → Components →
 *          Text Styles now defines named typographic styles, not just sizes: each style
 *          carries a size PLUS optional weight, line-height, letter-spacing and
 *          text-transform. Every property is OPT-IN — a style emits only the fields you
 *          fill in (scoped to its own .font-{slug} or literal class), so a blank field
 *          INHERITS from the element's tag token (a blank weight keeps the heading's
 *          weight, it does not thin it). Size is optional too, so a style can set only
 *          weight + tracking + transform (e.g. an eyebrow / overline). The Styling-tab
 *          picker is relabelled "Text Style". Stored under the legacy font_sizes key
 *          (a size-only Text Style), so no migration. Emission is in the core css-tokens
 *          bridge; pairs with the 1.10.73 weight-preserving fix (a blank-weight Display
 *          size inherits the tag weight, a Text Style that sets a weight wins by
 *          specificity).
 * 1.10.73 - Title Display Size no longer thins the heading weight. Picking a Display
 *          Size on a Special Heading applies Bootstrap's .display-1..6, which ALSO
 *          hardcode font-weight:300 — so a "size" choice silently rendered the heading
 *          thin (a bold h1 became light once sized up). A Display Size is a SIZE control:
 *          the special-heading CSS now re-asserts the heading's OWN weight at higher
 *          specificity than Bootstrap's class (hN.heading-title), reading the per-heading
 *          weight token the theme emits (--h1-font-weight … --h6-font-weight) and falling
 *          back to the heading's natural (UA bold) weight under themes that set none.
 * 1.10.66 - Button Shape control. The Button element gained a Shape option — a visual
 *          IMAGE PICKER (Default / Pill / Rounded / Square, each tile showing the corner
 *          silhouette) that overrides ONLY the border-radius the Button Size preset would
 *          apply — so a pill CTA is one click at any size, without duplicating a size preset
 *          or re-shaping "Large" globally. Emits a `.btn-shape-{pill|rounded|square}` class;
 *          the rule (button styles.css) wins over the size radius via higher specificity +
 *          !important. Default keeps the size preset's radius, so nothing existing changes.
 *
 * 1.10.64 - Responsive Section spacing. The Section's Top Spacing, Bottom Spacing,
 *          Gap X and Gap Y options are now per-device (Phone / Tablet / Desktop tabs),
 *          matching the existing responsive Gap — so a section can breathe on desktop
 *          while staying tighter on phones. Top/Bottom Spacing gained a `responsive`
 *          flag on `sc_spacing_field()`; `sc_apply_styling_classes()` now emits one
 *          utility per device (base at all widths; md/lg inject the Bootstrap infix,
 *          e.g. `pt-3` -> `pt-lg-3`); the section view emits per-device
 *          `section--gap-{x,y}-{md,lg}-{slug}` classes, and css-tokens generates the
 *          matching single-axis gutter overrides (schema 17). Migration-safe: a legacy
 *          scalar folds into `base` (the `responsive` option type normalises it), so
 *          existing sections and saved values keep rendering unchanged.
 *
 * 1.10.60 - Fifth column widths everywhere. The Column element's Width Override and
 *          Offset pickers now include 1/5..4/5 (20/40/60/80%) interleaved with the
 *          twelfths, and the canvas live-preview handles fifth per-device overrides.
 *          The Column-Split slider (Image / Content Split, Content / Button Split) now
 *          snaps to twelfths AND fifths: its stored value became a self-identifying
 *          "n/d" fraction (e.g. "2/5"), so a legacy integer span still reads correctly
 *          with no migration. image-content maps the fraction to fw-col-*-{n5} classes;
 *          call-to-action uses it as a flex-grow ratio.
 *
 * 1.10.39 - Retired the per-element "Custom Icon (Emoji / SVG)" text field on
 *          icon-box, image-box and notification — the unified icon picker now
 *          handles emoji, Lucide and pasted/uploaded SVG for every element, so the
 *          separate field is redundant. The field is kept as a HIDDEN option (never
 *          removed) so any value saved before the picker gained those kinds is
 *          preserved through re-save and still renders. The three views now give the
 *          PICKED icon precedence when set and fall back to the legacy custom_icon
 *          only when the picker is empty (safe because the picker default is `none`);
 *          notification keeps its per-Type default below that.
 *
 * 1.10.38 - Icon renderer gains two new kinds: `emoji` ({ type:'emoji', char }) →
 *          an escaped <span role="img">, and `svg` ({ type:'svg', svg-id | markup |
 *          url }) → inline sanitised SVG (currentColor-colourable) or an <img> for a
 *          URL-only upload. Because every consumer already routes through
 *          sc_icon_render(), they all render the new kinds automatically once the
 *          picker can create them (Phase 2B). Added a SINGLE shared inline-SVG
 *          sanitiser — `sc_icon_svg_allowed()` / `sc_icon_sanitize_svg()` and the
 *          emoji-or-SVG `sc_icon_custom_markup()` — replacing the three copy-pasted
 *          wp_kses allowlists that icon-box, image-box and notification each carried
 *          (one allowlist to audit now). `sc_icon_svg_library_markup()` resolves a
 *          library id like 'lucide/star' (filterable; the Lucide set is bundled in
 *          Phase 2B).
 *
 * 1.10.36 - Central icon renderer `sc_icon_render( $value, $args )` (plus
 *          `sc_icon_enqueue_pack()` and `sc_icon_join_classes()`) added to
 *          shortcode-styling-helper.php — one source of truth that turns an
 *          icon-v2 value (or a legacy class string) into HTML and auto-enqueues
 *          the pack CSS it needs. This replaces the per-shortcode hand-rolled
 *          `<i class>` / `<img>` blocks so that new icon kinds (SVG, emoji,
 *          Lottie planned) light up across every consumer from one place. All
 *          17 icon consumers now render through it — icon, feature-list,
 *          flip-box, modal-popup, pricing-table, steps, timeline, tooltip,
 *          progress, scroll-to-top, social-icons, announcement-pill, button,
 *          icon-box, image-box, notification, image-hotspots — each keeping a
 *          local fallback if the helper is unavailable. The two elements that
 *          also expose a separate Custom Icon (emoji / inline SVG) field
 *          (icon-box, image-box) route only their picked-icon branch through
 *          the helper; folding that field into the icon type itself is planned
 *          next. Verified byte-for-byte output parity across all call patterns.
 *
 * 1.10.3 - Section-Background effects are now pluggable from a child theme's functions.php.
 *          New `sc_section_background_effects` filter registers named effects
 *          (`id => [ label, css, js, ver, deps, class, render ]`); `sc_section_background_render(
 *          $id, $args )` outputs the backdrop (`.sc-bg-fill .sc-bg-effect--<id>` + the effect's
 *          `render` markup) to drop inside a <section>, and the shared runtime lifts it to fill
 *          the Section. Each effect's CSS/JS load ON DEMAND (only when used) via the existing
 *          wp_footer/priority-5 pass, depending on `sc-bg-fill`. So a developer can add a custom
 *          animated background (canvas/SVG/DOM) without touching the plugin. Documented on the
 *          new "Section backgrounds (developers)" manual page.
 *
 * 1.10.2 - Reusable "Use as Section Background" helper + Before/After gains it for
 *          BOTH types plus an Invisible design. New shared helper
 *          includes/shortcode-background-helper.php exposes sc_section_background_field()
 *          (a drop-in Yes/No option), sc_section_background_use() (flags the page) and a
 *          wp_footer/priority-5 on-demand enqueue of the shared runtime
 *          static/js/sc-bg-fill.js + static/css/sc-bg-fill.css: window.scBgFill(el) turns
 *          any element carrying `.sc-bg-fill` into a full-bleed backdrop of its nearest
 *          <section> (moved in as the first child, inset:0) and lifts the Section's own
 *          content above it — so any image-type shortcode can become a Section background
 *          in one line. Before/After now uses this: the background toggle moved to the
 *          Design tab and works for the Comparison slider as well as Spotlight, and a new
 *          "Invisible" design hides the divider line + handle for a chrome-less wipe that
 *          pairs with the Follow-the-cursor interaction (a hero whose backdrop wipes under
 *          the cursor). Comparison background mode binds its interaction to the whole
 *          Section. No migration (dev-stage element).
 *
 * 1.9.8 - Before / After: new "Spotlight" type. The element now has a TYPE inline
 *         image-picker multi-picker (Design tab) — "Comparison" (the classic slider,
 *         default) or "Spotlight", a cursor-following circular reveal (the Lithos
 *         effect): the top "before" layer carries a soft inverse radial mask so a
 *         circular hole under the pointer reveals the "after" beneath. Options: radius,
 *         edge softness, smooth follow (rAF lerp) and idle reveal. Spotlight can also
 *         FILL its Section as a background (Use as Section Background) — the element is
 *         moved to be the Section/row's backdrop (absolute, inset:0) and the Section's
 *         own content is lifted on top, mirroring the Animated Backgrounds host pattern.
 *         Comparison/Spotlight options are nested under type/<type>/... ; view.php
 *         dispatches to sc_bac_render_comparison / sc_bac_render_spotlight. No migration
 *         (the shortcode had no live usage).
 *
 * 1.8.97 - More Section / Column options. (1) OVERFLOW on the shared Advanced tab (every element):
 *          Default / Hidden / Auto / Scroll / Clip, applied by sc_build_wrapper_attr() as a
 *          whitelisted inline style — pairs with the Position control (clip decorative overflow,
 *          contain absolute children). (2) SHAPE DIVIDERS on the Section (Styling tab): an SVG-shaped
 *          edge at the top and/or bottom — Tilt / Curve / Wave / Triangle, each with Color (preset or
 *          custom), Height and Flip, revealed by a per-edge shape multi-picker. Rendered as an
 *          absolutely-positioned, clipped SVG band (preserveAspectRatio none), with the section
 *          content lifted above it; the top divider is the shape rotated 180deg. (3) The Column's
 *          Mobile Order now kicks in below 768px (was 576px) to match the new Column / Content Order
 *          reverse — via fw-order-md-0 instead of fw-order-sm-0.
 *
 * 1.8.96 - Column gains a "Content Order" control (Layout tab) — the element-level counterpart to the
 *          Section's Column Order, with the same three responsive levels: Reversed (all screens),
 *          Reversed on tablet and mobile (<992px), and Reversed on mobile only (<768px). Shows the
 *          column's own elements in reverse order without changing the markup, adapting to Content
 *          Direction: Stacked → column-reverse, Inline → row-reverse. Emitted with the grid's own
 *          Bootstrap flex utilities — the base -reverse class plus a flex-lg-* (tablet) or flex-md-*
 *          (mobile) reset. Crucially, reversing KEEPS the content's alignment: because reverse flips
 *          the main axis, the justify-content is compensated (start<->end swapped, per breakpoint) so
 *          e.g. left-aligned inline content stays left instead of jumping to the right — it only
 *          changes the order, not the position. Reflected live on the builder canvas, device-aware.
 *          Handy for e.g. an image above the text on mobile without splitting the elements into
 *          separate columns.
 *
 * 1.8.93 - Section gains a "Column Order" control (Layout tab) — show the columns in reverse order
 *          without changing the markup. Three responsive levels: Reversed (all screens), Reversed on
 *          tablet and mobile (<992px), and Reversed on mobile only (<768px). Where columns sit side by
 *          side it swaps them (row-reverse); where they stack full-width on phones it flips the stack
 *          (column-reverse) — the classic image-above-text-on-mobile pattern, previously only possible
 *          with a Flexbox. Routed through .section--rev / .section--rev-tablet / .section--rev-mobile
 *          row rules, and reflected live on the builder canvas at every level — keyed to the builder's
 *          device-preview toggle (Desktop / Tablet / Phone), since the frontend @media rules can't
 *          fire in the un-resized canvas.
 *
 * 1.8.88 - Section Min Height now previews live on the builder canvas (WYSIWYG). Picking Full
 *          Viewport (100vh), one of the vh presets, or a Custom height makes the section item show
 *          that real height while editing, instead of only applying on the front end — the canvas
 *          render mirrors the frontend's min-height resolution (preset value or the Custom
 *          {value, unit}) and stamps it as an inline min-height on the section item. Skipped while
 *          the section is collapsed so a collapsed section doesn't stay tall, and the value is
 *          whitelisted to safe CSS lengths.
 *
 * 1.8.87 - Section "Columns Vertical Alignment" gains "Default / Stretched" — and it's now the
 *          default. In a taller (min-height) section the columns now FILL the section height by
 *          default, instead of sitting at the top with empty space below; Top / Center / Bottom
 *          still position the content-height columns block as before. Implemented with a
 *          .section--valign-stretch modifier that makes the section a flex column and grows the
 *          container + row to fill it (the row's columns already stretch to each other, so they now
 *          reach the full section height). Backward compatible: existing sections have an explicit
 *          Top/Center/Bottom saved so they're unchanged, and a legacy/empty value still falls back
 *          to Top — only newly-added sections pick up the Stretched default. The vertical-alignment
 *          thumbnails were also corrected to show the whole columns block moving as a unit (matching
 *          the Column's own Vertical Alignment), and the horizontal-alignment thumbnails now use
 *          thin, even container padding so Space Between / Around / Evenly read clearly.
 *
 * 1.8.82 - Distribute alignment for Section columns and Column content. The Section's "Columns
 *          Horizontal Alignment" and the Column's "Content Alignment" pickers gain Space Between /
 *          Space Around / Space Evenly (with matching distribute thumbnails), so a row of columns —
 *          or a column's inline content — can be spread apart the way the Flexbox already allowed,
 *          without dropping to a Flexbox. Section routes them through its .section--cols-{between,
 *          around,evenly} row rules (frontend + builder-canvas preview); Column emits the
 *          justify-content-* Bootstrap utility. Axis-aware: the distribute values only apply on the
 *          main axis (justify-content), so the Column ignores them when Content Alignment lands on
 *          the cross axis (stacked/default direction) where align-items has no space-* values.
 *
 * 1.8.81 - Flexbox gains a full Background (background-pro). The Styling tab's compact Background
 *          Color field is replaced by the same color / gradient / image / video background control
 *          the Section uses, so a Flexbox can now carry an image or gradient background on its own
 *          (previously only a solid colour, or a wrapping Section). Rendered in the view via
 *          sc_bg_pro_style() + sc_bg_pro_video_attr(), stacked under the flex gap / width / min-height
 *          styles. Existing flexboxes are migrated automatically: a saved bg_color is resolved to a
 *          concrete colour (its preset slug → var(--color-{slug})) and rendered as the background-pro
 *          colour layer, so no colour is lost. (Min Height already existed on the Styling tab.)
 *
 * 1.8.78 - Combine effects: multi-instance modules in the Animations inserter. A module can set
 *          anim_meta['multi'] => true to be added to an element MORE THAN ONCE — its inserter tile
 *          stays available and each click drops a new configurable card (e.g. Hover = Lift + Ripple,
 *          both run). sc_get_animation_fields() pre-declares up to N slots per multi module
 *          (<key>__2 … __N) so each instance persists under its own key; the animation-stack
 *          container groups the slots under one tile and reveals the next empty one on Add, while a
 *          single-instance tile still hides once used. Hover is the first multi-enabled module (its
 *          wrapper + runtime now loop over instances and apply every effect). The inserter search
 *          also matches a module's style/effect names (not just its title — e.g. "letter jump" finds
 *          Text Effect), and the inserter tile icons render a little larger.
 *
 * 1.8.75 - Animations tab reorganized as an "Add Animation" inserter + card stack. As the
 *          Animation Engine grows (Entrance, Scroll, Hover, Physics, Parallax, Marquee, Text,
 *          Scroll Loop, and more to come), the tab was becoming an ever-longer wall of always-
 *          visible "None" rows. The module fields are now wrapped in a new "animation-stack"
 *          container: each renders as a collapsible card that is HIDDEN until used, and a
 *          searchable, category-tabbed "+ Add Animation" grid (one tile per module) reveals a
 *          card on demand and opens its effect picker. Removing a card resets its picker to the
 *          off value. Because a container renders/collects its children without namespacing (like
 *          group/box/tab), every module keeps saving under its own key — zero value migration, the
 *          output contract is unchanged. Modules advertise their inserter category + icon via an
 *          optional 'anim_meta' on their field. Multiple animations still stack on one element.
 *
 * 1.8.70 - Position & Z-Index on every element (Elementor-style). The shared Advanced tab (below
 *          the CSS classes) carries a Position control: a multi-picker select (Default / Static /
 *          Relative / Absolute / Fixed / Sticky). Choosing a positioned value reveals an Offset row
 *          plus a Z-Index — kept hidden for Default and Static since offsets and stacking only affect
 *          positioned elements. The Offset row is one compact inline strip of four unit inputs
 *          (Top / Right / Bottom / Left), like the spacing control — each side a number + a unit
 *          dropdown (px / % / em / rem / vh / vw) with an "auto" entry that outputs the CSS keyword.
 *          It is a new framework option type, position-box. The shared wrapper builder applies the
 *          result as an inline style through a new sc_position_style() helper, which whitelists
 *          offsets to safe CSS lengths so nothing arbitrary reaches the style attribute. Every
 *          element built on the shared wrapper gets it automatically — the Column included, so its
 *          old Layout-tab Position/Z-Index was retired in favour of this one — and the four elements
 *          that render their own root (Counter, Countdown, Carousel, Progress) call the helper directly.
 *
 * 1.8.66 - Image Box gains three new customisation axes. The Stacked family drops its
 *          redundant Alignment option (Content Alignment already does that) and instead offers
 *          a Stacking Order picker — reorder image / heading / text (image-title-text,
 *          title-image-text, title-text-image, text-image-title) via CSS order. Two universal
 *          controls were added on the Design tab: Image Size (a compact short-select — full /
 *          large / medium / small / x-small, shrinks + centres the media on image-top families)
 *          and Image Mask, a 23-shape picker that clips the image to a shape (rounded, circle,
 *          squircle, arch, hexagon, diamond, triangle, pentagon, star, chevron, octagon, leaf,
 *          shield, heart, flower, brush, water splash, grunge frame and two organic
 *          blobs — plus a clear None and a Custom tile where you can paste inline SVG / an SVG
 *          URL, upload an SVG, or enter a raw CSS clip-path, all sanitised on save). The mask +
 *          size axes replace the old `icon-feature` and `circle-side` designs and the Side
 *          family's Shape sub-option (a round image is now Circle mask [+ Small size] on any
 *          family); those keys stay only as legacy aliases.
 *
 * 1.8.65 - Image Box design system reworked into 5 layout FAMILIES (Stacked, Side, Overlay,
 *          Card, Frame) shown in a compact popover picker, replacing the flat 21-tile grid
 *          (the old Flip design was dropped — the dedicated Flip Box shortcode owns that).
 *          Picking a family reveals only that family's variations (e.g. Overlay → reveal
 *          style + colour/opacity; Side → image side / shape / colour panel / width), which
 *          collapse back to the existing looks at render time, so a magazine-style overlapping
 *          title-on-image is now the Overlay family (scrim / editorial cover / overlapping
 *          panel / caption bar). This makes the catalog future-proof: a new variation is front-end
 *          only, and a genuinely new look is one designs entry + a gated CSS file. The saved
 *          value moved to a nested `design_settings` att (a legacy `design` scalar still
 *          resolves). The Gallery and Posts design pickers also adopt the same popover mode.
 *
 * 1.8.64 - Flip Box overhaul. The back-face button now uses your Theme Settings → General →
 *          Buttons presets (a Button Style + Size picker that previews the real button),
 *          replacing the single "Button Color" field. BOTH faces now take a Background Image
 *          (front + back), shown on ANY design with a dark legibility overlay — not only the
 *          "Image front" design. Added a Back Icon (the front already had one). Background
 *          Images and the Button Style / Size now live on the Styling tab (next to the face
 *          colors), keeping the Content tab to text + icons. The builder title preview is
 *          richer too — it shows the front icon / title / text and the back icon / title /
 *          text / button instead of just the two titles. Front / Back Text are now rich-text
 *          (WYSIWYG) editors instead of plain textareas. Eight distinct Designs (Solid,
 *          Elevated, Minimal, Outline, Gradient, Glass, Dark, Neumorphic) replace the old four
 *          look-alikes, chosen from a future-proof popover multi-picker built from the design
 *          registry (add a registry entry + swatch + CSS and it appears; a design can reveal its
 *          OWN options via the picker's `choices`). The Flip Direction option became an "Effect" picker — five 3D flips
 *          (left / right / up / down / diagonal) plus six 2D reveals (fade, zoom, slide
 *          up / down / left / right). New "Hover + click" trigger (flips on hover and also
 *          toggles on click/tap) and an optional Parallax Tilt that leans the card toward the
 *          cursor in 3D (composes with any effect; skipped on touch + reduced motion). Front
 *          and Back titles now have a Title Tag selector (h1–h6 / span / p) for semantic level.
 *          The Effect is now a visual popover image-picker (swatches, no migration — the
 *          `popover` option type passes the scalar through). Adjustable flip Speed + Easing.
 *          Optional Front button (e.g. "Details") that flips the card to the back — good for
 *          touch. Optional Parallax Depth that floats the content forward in 3D (translateZ)
 *          so it lifts off the background — a layered depth, most visible during the flip. Corner
 *          Radius is now a popover swatch picker (Square → Extra Large) and FIXED: it applies
 *          via a scoped --fb-radius variable straight on the faces, so Bootstrap's !important
 *          .rounded utilities no longer override it and the parallax layer no longer flattens
 *          it to square.
 *
 * 1.8.34 - New "Announcement Pill" element (Content Elements tab) — a compact, highly
 *          customizable badge / chip: an optional sub-tag ("New"), a message, a leading
 *          marker (dot / pulse "live" dot / icon) and a trailing icon, across seven
 *          styles (Soft / Outline / Solid / Subtle / Ghost / Gradient / Glass), three
 *          shapes & sizes, and per-part colours (pill / message / sub-tag / gradient).
 *          A dedicated "Link & SEO" tab makes it search-friendly: it renders a crawlable
 *          <a> when linked (plain <span> otherwise — never role="alert"), auto-opens
 *          external links in a new tab with rel="noopener noreferrer", and adds optional
 *          rel="nofollow/sponsored/ugc", an aria-label, a title tooltip, a remembered
 *          (localStorage) dismiss button, and opt-in schema.org SpecialAnnouncement
 *          JSON-LD. Decorative dots / icons are aria-hidden. The Site Converter maps
 *          hero "what's new" pills straight to this element instead of verbatim code.
 *
 * 1.8.22 - New Flexbox layout element (Structure tab) — a self-contained, nestable
 *          flex container that outputs a chosen semantic HTML tag, exposed as seven
 *          per-tag palette tiles (Div / Main / Article / Header / Footer / Aside /
 *          Nav). Each tile drops the SAME item type but presets html_tag via a
 *          data-fxtag on the thumbnail. Row by default: a child given a Width
 *          (1/12…12/12, a custom percentage, or the canvas drag-stepper) flows
 *          side-by-side like a column; a child with no width stacks full-width.
 *          Full flex control — direction (+reverse), wrap, gap (spacing presets),
 *          justify / align / align-content (image-pickers), align-self, order (1–12),
 *          grow-to-fill — plus background, a border/shadow preset, min-height and
 *          spacing. It holds content elements and nests one level (the fw_inner_flexbox
 *          alias sidesteps WordPress' same-tag shortcode limit), and is root-droppable
 *          so it needs no Section wrapper. Scoped to the Theme Builder part editors
 *          (the Structure tab sits left of Dynamic Content). Renders clean Bootstrap
 *          flex markup; the editor canvas mirrors the real layout.
 * 1.7.77 - New Avatar shortcode (Components). A user-avatar element with two
 *          modes: Single (one avatar, optional status dot, optional Name +
 *          Subtitle "user chip") and Group (an overlapping row with a
 *          configurable overlap, a Max Visible cap, and a "+N" counter — auto
 *          from hidden avatars or a manual social-proof label like "2K+").
 *          Image-or-initials fallback: library images are server-side cropped
 *          to a sharp 2x square via fw_resize (retina, cached on disk) and
 *          displayed at the chosen Size; with no image, initials are derived
 *          from the Name (auto per-name color, or a Fixed color from the Style
 *          tab). Five pure-CSS designs (plain / bordered / accent ring / soft
 *          shadow / soft tint), three shapes, a px Size slider, and presence
 *          dots. Sizing is driven by a single --av-size custom property so the
 *          box, initials, dot, ring and overlap all scale from one number.
 * 1.7.75 - Text Block: typography options added, plus rendering hardening. New
 *          Styling-tab controls — Line Height, Paragraph Spacing, Lead Paragraph,
 *          Link Underline (all preset CLASSES on the wrapper), a per-block Link
 *          Color (--tb-link, gated by a tb-linkcolor class so the theme link color
 *          is untouched unless picked), and a Drop Cap Color (--fw-dropcap-accent,
 *          recolors the accent/boxed/outline caps). All are new option ids, so no
 *          legacy save can feed them and no migration is needed. Rendering now runs
 *          the content through WP's own pipeline order — do_shortcode(shortcode_unautop(
 *          wpautop())) — so Text/HTML-mode blank-line paragraphs auto-format while
 *          block-level nested shortcodes don't gain stray <p> (idempotent on the
 *          <p>-tagged HTML TinyMCE already stores). The drop-cap wrapper now treats a
 *          leading HTML entity (a smart quote, &ldquo;) as one atomic unit so it can't
 *          be split mid-entity. Also a cross-element fix: the GSAP module hooks the
 *          sc_needs_wrapper filter, so an element whose only non-default setting is a
 *          GSAP scroll effect still emits a wrapper for its data-upw-g* attributes
 *          (previously such a block — e.g. a plain text-block with only a Reveal —
 *          rendered wrapper-less and silently never animated; also fixes media-image).
 *
 * 1.7.71 - Special Heading: the overline and subtitle now render as semantic <p> tags
 *          instead of <div> (cleaner SEO/markup; the heading tag and the load-bearing
 *          .heading-overline__label span are unchanged). Styling targets the classes,
 *          so themes are unaffected unless they used tag-qualified selectors like
 *          div.heading-subtitle. CSS zeroes the <p> UA margins so spacing is identical.
 *
 * 1.7.69 - Calendar: complete modernization rewrite. Replaced the old client-side
 *          bootstrap-calendar engine (Bootstrap 3 + jQuery + Underscore + jstimezone-
 *          detect, ~6,600 lines, AJAX) with a dependency-free, SERVER-rendered month
 *          grid + a small vanilla-JS month navigator. New builder-driven events model
 *          (title / date / end date / time / all-day / url / colour), an optional
 *          upcoming-events list, and five designs (classic / minimal / cards /
 *          bordered / dark). Legacy saved events (data_provider/custom_events) are
 *          still read, so existing calendars keep their data.
 *
 * 1.7.67 - Highlight Text: optional "Prefix" and "Suffix" plain-text fields around the
 *          highlighted phrase, so the effect (marker / gradient / underline / glow /
 *          outline) can be scoped to ONE phrase inside a heading (e.g. "Build it
 *          [visually] today"). Empty prefix/suffix = the previous single-phrase output.
 *
 * 1.7.54 - New "Lottie Animation" media element ([lottie]). Plays a Lottie .json vector
 *          via a bundled lottie-web (SVG / light build, ~168 KB, vendored and
 *          enqueued only when used; src filterable via fw_shortcode_lottie_library_src).
 *          Triggers: autoplay, play-in-viewport, hover (with optional rewind-on-out)
 *          and click; plus loop, speed (0.25-2.5x), direction, max-width and alignment.
 *
 * 1.7.53 - Tabs: new "Segmented Toggle" nav style -- a compact pill switcher (e.g. a
 *          Monthly / Yearly pricing toggle), full-width when Justified. Added an
 *          optional per-tab Badge (e.g. "Save 20%") and upgraded the tab Content
 *          field from a plain textarea to the WP visual editor (so the toolbar's
 *          insert-shortcode button works); existing tabs are unaffected. This folds
 *          the basic content switcher into Tabs.
 *
 * 1.7.51 - Progress: three new styles -- pie chart, vertical bars and a segmented
 *          (stepped) bar -- added to the Progress Style picker, each with its own size/
 *          per-row/segment-count controls. Pie reuses the animated SVG ring as a
 *          full disc; vertical bars grow on scroll; segmented fills N blocks.
 *
 * 1.7.50 - Divider: new "Shape / SVG" ruler type. Renders a full-width decorative
 *          silhouette (waves, single wave, curve, tilt, triangle, zigzag, arrow)
 *          with adjustable height and horizontal/vertical flip; fill follows the
 *          Line Color. Great as a section boundary.
 *
 * 1.7.49 - Notification: "Display Mode" -- render inline (default) or as a pinned
 *          announcement bar (top/bottom) or floating toast, with an optional
 *          "Remember Dismissal" that hides it on future visits (localStorage, keyed
 *          to the message so edits re-show it). Pinned modes always get a close button.
 *
 * 1.7.48 - Accordion: optional "FAQ Rich Snippet (Schema)" toggle (Behaviour tab). When
 *          on, the accordion emits FAQPage JSON-LD (each item title a Question, its
 *          content the Answer, shortcodes expanded + tags stripped) so search engines
 *          can show it as an FAQ rich result. Off by default; use on one accordion
 *          per page.
 *
 * 1.7.47 - New "Scroll to Top & Progress" element ([scroll_to_top]). A fixed back-to-top
 *          button (icon-v2 + arrow fallback, position/shape/size, fade-in after N
 *          px) and/or a reading-progress bar (top or bottom) tied to page scroll.
 *          One shared rAF-throttled scroll handler drives every instance.
 *
 * 1.7.46 - New "Comparison Table" element ([comparison_table]). A feature matrix with
 *          plans as columns (name + price + badge + highlight + CTA button) and
 *          features as rows; each row's cells are one-line-per-column tokens
 *          (yes/no/dash/text) rendered as checks, crosses, dashes or values.
 *          Supports section-heading rows, a highlighted featured column, sticky
 *          header, and bordered/striped/minimal styles; scrolls horizontally.
 *
 * 1.7.45 - New "Steps / Process" element ([steps]). A numbered process flow in five
 *          pure-CSS designs (horizontal, vertical timeline, alternating, cards,
 *          circles) with number or icon markers, solid/dashed connectors and full
 *          colour styling. Steps are an addable repeater (title + description + icon
 *          + number override); collapses to one column on narrow screens.
 *
 * 1.7.43 - New "Audio Player" media element ([audio_player]). A custom HTML5 audio
 *          player for self-hosted or remote tracks — single track or playlist with
 *          cover art — in four designs (classic bar / card / minimal / playlist).
 *          A self-contained controller handles play/pause, a draggable seek bar
 *          (pointer + keyboard) with buffered progress, time, volume/mute, prev/next
 *          and clickable playlist rows, advancing on track end (or looping). Tracks
 *          are an addable repeater (audio file or URL + title + artist + cover).
 *
 * 1.7.39 - New "Tag List" element. Renders a list of short items as pills / chips
 *          or an inline dot-separated list — one item per line in a single textarea,
 *          with optional per-line links ("Label | URL"). Replaces the anti-pattern of
 *          hand-coding pill spans inside a Text Block. Five designs (Soft / Outline /
 *          Solid / Subtle / Inline) plus shape, size, alignment, gap, a leading-dot
 *          marker and a hover lift; one Tag Color (a Color Preset or a custom hex)
 *          drives the fill, border and text through a --tl-color variable + color-mix(),
 *          so a single pick restyles the whole list. Clean .fw-tag markup, no per-item
 *          classes. Tag: [tag_list].
 *
 * 1.7.38 - Smooth Scroll: site-wide default. Added a "Smooth Scroll site-wide"
 *          switch to the Shortcodes extension Settings page (read via
 *          fw_get_db_ext_settings_option) so inertia scrolling can be enabled
 *          for the whole site at once. The per-page control is now a 3-state
 *          select — "Use site default" / On / Off — that overrides the global:
 *          On/Off win per page, otherwise the page inherits the site default.
 *          Migration-safe: existing per-page "yes"/"no" saves stay valid On/Off
 *          choices; the new default "" means inherit.
 *
 * 1.7.37 - Smooth Scroll (Lenis), a per-page toggle. New "Smooth Scroll" switch
 *          in the Page/Post editor (added via the fw_post_options filter,
 *          default Off) that turns on buttery inertia scrolling for that page.
 *          Bundles the Lenis library (static/js/vendor/lenis/) + an initializer
 *          that bridges Lenis into GSAP's ticker and ScrollTrigger when present,
 *          so pinned / scrubbed effects stay in sync; otherwise it runs on its
 *          own RAF loop. Same-page anchor links scroll smoothly via lenis.scrollTo.
 *          Loaded ONLY on singular pages where the switch is On
 *          (sc_smooth_scroll_enqueue + fw_get_db_post_option), respects
 *          prefers-reduced-motion, and is disabled inside the builder.
 *
 * 1.7.36 - GSAP "Split Text" headline-reveal effect. New Scroll Motion option
 *          that splits an element's headings (or paragraphs) into characters,
 *          words or lines and reveals them in sequence as they scroll into view
 *          — the signature "award-site" headline animation, no code. Bundles
 *          GSAP's now-free SplitText plugin (static/js/vendor/gsap/SplitText.min.js)
 *          and loads it ONLY on pages that use the effect: a new per-effect
 *          registry (sc_gsap_used()) gates the conditional wp_footer enqueue, so
 *          pages using only reveal/stagger never download SplitText. Reveal
 *          direction + the shared Style preset (Subtle/Standard/Dramatic) drive
 *          the per-piece motion; the split is reverted on completion to restore
 *          clean, selectable, accessible markup.
 *
 * 1.7.35 - GSAP Reveal/Stagger "Premium" upgrade. Replaced the flat
 *          duration + easing knobs with a single "Style" preset (Subtle /
 *          Standard / Dramatic) that drives COMPOUND motion — the element now
 *          rises AND scales up from a slightly smaller size AND clears a blur,
 *          on a per-style refined ease + duration (e.g. Dramatic = expo.out,
 *          1.2s, scale 0.90, 10px blur). Turns a basic fade into crafted,
 *          "award-site" motion with one dropdown; the JS maps the style to the
 *          tween (upw-gsap.js STYLES) and the PHP filter stamps data-upw-g-style.
 *          Default travel distance nudged 40 -> 50px. Existing saves with the
 *          old duration/ease keys simply fall back to the Standard style.
 *
 * 1.7.32 - GSAP "Scroll Motion" engine — a second, independent animation engine
 *          on every shortcode's Animations tab, sitting alongside the existing
 *          Animate.css "Entrance Animation" block (separate saved-value key
 *          `gsap_motion`, so no migration of existing animation saves). Adds
 *          scroll-driven effects CSS keyframes cannot do: Reveal (fade + move in),
 *          Stagger children (cascade), Parallax, Pin (sticky-while-scrolling) and
 *          Scroll Scrub (progress tied to scroll). Authored entirely from option
 *          dropdowns/sliders — no code. The shared `sc_build_wrapper_attr` filter
 *          (priority 25) stamps clean `data-upw-g*` attributes; the bundled
 *          GSAP 3.13.0 + ScrollTrigger + initializer (static/js/vendor/gsap/ +
 *          upw-gsap.js) and the failsafe CSS are conditionally enqueued in
 *          wp_footer only when a page actually uses an effect (sc_gsap_flag()),
 *          so un-animated pages ship zero GSAP bytes. Effects that start hidden
 *          carry an `.upw-g-pending` guard (mirrors `.sc-anim-pending`) for a
 *          flash-free, JS-failure-safe, reduced-motion-aware reveal.
 *
 * 1.7.11 - "List style" button in the WYSIWYG editor (Text Block + any wp-editor
 *          field). Turns a plain bullet / numbered list into a styled list by adding a
 *          single, clean fw-list-* class to the <ul> / <ol> — Pros / Cons (check / cross
 *          in plain, solid or outline), numbered Steps, or Arrow — with no wrapper divs
 *          or per-item classes (better, leaner SEO markup). Marker colors come from the
 *          Color Presets (--color-green / --color-red, the latter the Danger preset) and
 *          are overridable in a child theme; the menu is extensible via the
 *          `unysonplus_editor_list_formats` filter. Styles load on the front end and into
 *          the editor iframe for a live preview.
 *
 * 1.7.9 - Export / Import for Component Presets. A new "Export / Import" tab on the
 *         Component Presets page downloads selected component libraries (Color Presets,
 *         Typography, Spacing, Buttons, Box Presets, Tables) as a portable .json, and
 *         imports them back on another site — you tick exactly which libraries to apply,
 *         with a pre-apply summary (file origin, date, plugin version, per-library set
 *         count) and a version-mismatch warning. Import replaces a library wholesale
 *         (not a merge); only known preset keys are written. Files carry a _meta block
 *         (plugin version / site / date) so they're self-describing.
 *
 * 1.6.96 - New "Business Info" content element ([business_info]). Opening hours with
 *          a live Open/Closed status computed from the site timezone (overnight
 *          ranges supported), plus contact details (address, phone, email, website,
 *          directions), in four layouts (hours table / card / split / compact). Hours
 *          are an addable repeater (per-day open/close/closed/note); today's row is
 *          highlighted and times render in 12- or 24-hour format.
 *
 * 1.6.95 - New "Newsletter" content element ([newsletter]). An AJAX email-signup form
 *          wired to the site mail (the Mailer extension's SMTP via wp_mail) and to a
 *          fw_newsletter_subscribe hook for list integrations (Mailchimp, etc.), in
 *          three designs (inline / stacked / boxed). A dedicated shortcode class
 *          registers the admin-ajax endpoint in _init(); the recipient is always the
 *          site admin (filterable) so it can't be an open mail relay, and a nonce +
 *          honeypot guard the endpoint.
 *
 * 1.6.94 - New "Author Box" content element ([author_box]). Avatar, name, bio, social
 *          links and a "view all posts" link for the current post author, a chosen
 *          user, or fully custom content, in four designs (card / centered / banner /
 *          minimal). Name/bio/avatar fall back to the user's profile; a shared icon
 *          catalog renders the profile links.
 *
 * 1.6.93 - New "Post Carousel" content element ([post_carousel]). A Splide slider of
 *          posts (any post type, taxonomy/term filtered) with image, title, excerpt,
 *          date, meta and read-more, in three card designs (standard / overlay /
 *          minimal). Per-view / autoplay / loop / arrows / dots are configurable and
 *          auto-disable when there are too few posts.
 *
 * 1.6.92 - New "Logo Grid" content element ([logo_grid]). Client / partner logos in
 *          a grid, boxed grid, Splide carousel, or seamless marquee, with an
 *          optional grayscale-to-color hover, configurable columns, Gap-Scale gap
 *          and logo height. Each logo is an addable-popup entry (image + name +
 *          link); the marquee renders the set twice for a seamless loop and the
 *          carousel pulls in the vendored Splide only when used.
 *
 * 1.6.91 - New "Highlight Text" content element ([highlight_text]). A short text
 *          styled with a typographic effect — marker highlight, gradient fill
 *          (background-clip:text with a solid fallback), underline, outline
 *          (text-stroke), glow, or a ::first-letter drop-cap — on any heading tag.
 *
 * 1.6.90 - New "Star Rating" content element ([star_rating]). A rating display with
 *          partial (half / decimal) fill — stars, hearts, circles or a bar — plus an
 *          optional label, value and count, on a 5- or 10-point scale.
 *
 * 1.6.89 - New "Feature List" content element ([feature_list]). An icon-led list
 *          (checklist with available/unavailable rows, per-item icons, numbered,
 *          bullets, or boxed badge icons) with optional sub-text and links, in 1–3
 *          columns with optional dividers.
 *
 * 1.6.88 - New "Blockquote" content element ([blockquote]). A styled quote / pullquote
 *          with optional author + source link, in six editorial designs (classic
 *          accent border, large centered pullquote, boxed card, big background quote
 *          mark, minimal italic, top-&-bottom rules). Distinct from testimonials.
 *
 * 1.6.87 - New "Modal / Popup" content element ([modal_popup]). A trigger (button /
 *          text / icon / image) opens custom HTML content in a modal — centered
 *          card (sm/md/lg), left/right drawer, or fullscreen — with fade/zoom/slide
 *          open animations, optional open-on-load + delay, and overlay-click /
 *          Esc / close-button dismissal. The overlay is reparented to <body> so its
 *          position:fixed can't be clipped by a transformed ancestor; includes a
 *          focus trap, scroll lock and focus return.
 *
 * 1.6.86 - New "Animated Heading" content element ([animated_heading]). A heading
 *          with static before/after text and a rotating word set, animated with one
 *          of six effects (typewriter / fade / slide / flip / zoom / clip), three
 *          speeds and four highlight styles. Non-typewriter effects swap the word
 *          and retrigger a CSS @keyframes; typewriter types/deletes. Honors
 *          prefers-reduced-motion.
 *
 * 1.6.85 - New "Image Hotspots" media element ([image_hotspots]). An image with
 *          positioned pins (x/y %) that each reveal a tooltip card (title, text,
 *          link), in four pin styles (pulsing dot / dot / numbered / icon), hover
 *          or click, with auto-flip so the tooltip never clips the top of the
 *          viewport.
 *
 * 1.6.84 - New "Tooltip" content element ([tooltip]). An inline trigger (text /
 *          button / icon) reveals a positioned tooltip on hover-focus or click, in
 *          four positions (auto-flips on overflow) and four themes (dark / light /
 *          accent / gradient).
 *
 * 1.6.83 - New "Video Popup" media element ([video_popup]). A poster + play button
 *          that opens a YouTube / Vimeo / self-hosted video in a lightbox, in five
 *          play-button designs (classic / pulse / outline / soft / minimal). URL is
 *          parsed to an autoplay embed (iframe) or a <video>; the lightbox clears
 *          the media on close to stop playback.
 *
 * 1.6.82 - New "Social Share" content element ([social_share]). Share-to buttons
 *          (Facebook, X, LinkedIn, Pinterest, WhatsApp, Telegram, Reddit, Email,
 *          Copy link) chosen + ordered via a multi-select, in five styles (brand /
 *          mono / outline / soft / minimal) × three shapes × three sizes, inline or
 *          stacked. Networks live in a single catalog (parts/networks.php: label,
 *          brand color, inline SVG, share-URL template); the share URL defaults to
 *          the current page (or a custom URL) and the text to the page title. A
 *          tiny script opens networks in a centered popup and handles Copy-link via
 *          the Clipboard API (textarea fallback + a "Copied!" flash). Distinct from
 *          social-icons (profile links).
 *
 * 1.6.81 - New "Timeline" content element ([timeline]). A milestone sequence (date,
 *          title, text, marker icon, image, link) in four layouts — vertical
 *          alternating / left / right, and a horizontal scroll-snap rail. Marker
 *          style (dot / per-item icon / auto number) and card style (card / outline
 *          / plain) are options; the alternating layout collapses to a left rail on
 *          phones. Registry-driven layout picker.
 *
 * 1.6.80 - New "Flip Box" content element ([flip_box]). A two-sided 3D card that
 *          flips on hover or click (icon/title front, text + button back), in four
 *          directions and four designs (solid / gradient / outline / image-front).
 *          One CSS custom property (--fb-rot) drives the direction; click trigger is
 *          keyboard-operable and lets a real back-side link work without re-flipping.
 *
 * 1.6.79 - New "Pricing Table" content element ([pricing_table]). Comparable plans
 *          (icon, name, subtitle, currency/price/period, feature list with available/
 *          unavailable rows, ribbon, CTA) as a responsive 2–5 column grid with a
 *          featured highlight, in six card designs (classic / modern / minimal /
 *          gradient / dark / outline). Gap from the Spacing → Gap Scale presets;
 *          per-element colors as CSS vars on the Styling tab.
 *
 * 1.6.78 - New "Before / After" media element ([before_after]) in the Media
 *          Elements tab. An interactive image-comparison slider: two stacked
 *          images where the top "before" layer is clipped (clip-path) to reveal
 *          the "after" beneath it, with a draggable handle. One shared structure +
 *          a dependency-free engine drive three interactions (drag the handle /
 *          follow the cursor on hover / click to crossfade), both orientations
 *          (horizontal & vertical), keyboard accessibility (role="slider", arrows/
 *          Home/End) and an optional one-time intro sweep when scrolled into view
 *          (rAF + IntersectionObserver). Registry-driven Design picker offers six
 *          handle skins (Classic, Circle, Arrows, Minimal line, Labeled, Framed),
 *          and cross-design options cover start position, image crop ratio, max
 *          width, corner radius, handle size and Before/After labels. The Styling
 *          tab exposes custom divider / handle / label colors as CSS vars. Modeled
 *          on image-box (registry + per-design CSS gating). See the shortcode's
 *          AGENTS.md for the atts schema.
 *
 * 1.6.75 - New "Container" layout element. A section can now hold a SECOND container
 *          (Boxed or Full-width) alongside its own, so one section can pair a
 *          contained band (e.g. a heading) with a full-bleed band (e.g. a gallery)
 *          — matching source markup that nests `.container` + `.container-fluid` in
 *          one `<section>`. Drag a Container into a section and add columns to it; it
 *          renders as a sibling injected after the section's default container (the
 *          items-corrector lifts it out so it is never nested). Sections WITHOUT a
 *          Container are completely unaffected — same code path, identical output.
 *          Holds columns only; cannot nest in a column or another container.
 *
 * 1.6.74 - Gallery gains three more designs (18 total): Image Accordion (panels
 *          that expand on hover, collapsing to a stacked column on mobile), Flip
 *          Cards (each card flips in 3D on hover to reveal the caption + a "view"
 *          cue on the back — the whole card is the lightbox trigger, built from
 *          custom front/back faces), and Stack / Banners (full-width stacked
 *          strips cropped to a wide cinematic ratio with a hover zoom). The ratio
 *          helper learned the wide ratios (2:1 / 21:9 / 3:1 / 4:1) for the banner
 *          crop. All reuse the shared tile/lightbox and Gap-Scale gap.
 *
 * 1.6.73 - Gallery gains eight more designs (15 total) via its registry: Cards
 *          (shadowed card + caption panel), Slideshow / Fade (full-width crossfade
 *          with optional Ken-Burns zoom), Thumbnail Slider (main slider synced to a
 *          thumbnail nav), Coverflow (centred slide large, neighbours scaled back),
 *          Marquee / Ticker (continuously scrolling row, seamless loop, pause on
 *          hover), Filmstrip (native scroll-snap row, no library), Spotlight (first
 *          image large + the rest in a grid), and Honeycomb (hexagon clip-path
 *          tiles). The three extra slider designs reuse one shared Splide mount
 *          (data-fw-splide) and the shared arrow/pagination chrome now in the base
 *          stylesheet; Thumbnail Slider ships a small sync script. All reuse the
 *          shared tile + dependency-free lightbox and the Gap-Scale gap option.
 *
 * 1.6.72 - Image Box gains five more designs (21 total) via the registry. Two add
 *          their own structure: Split Panel (image + a solid accent content panel,
 *          equal-height 50/50 feature row — new `split` part) and Flip Card (image
 *          front that does a CSS-only 3D flip on hover to a colour back panel with
 *          the title / text / button — new `flip` part). Three are CSS-only variants
 *          of existing parts: Circle Side (round image beside text — team / author
 *          row, on the `side` part), Photo Stack (layered offset photo frames behind
 *          the image via pseudo-elements, on the `frame` part) and Editorial Cover
 *          (full-bleed image with the title anchored at the TOP under a rule — the
 *          inverse of the bottom scrim, on the `overlay` part). Split and Flip back
 *          panels colour from the Accent Color (--imgbox-accent); the flip animation
 *          is dropped under prefers-reduced-motion. Added purely through the design
 *          registry (entry + thumbnail + reuse/add a part), so existing designs and
 *          saved boxes are unaffected.
 *
 * 1.6.71 - New "Image Box" media element ([image_box]) in the Media Elements tab.
 *          The Elementor-style image box: one image paired with an eyebrow, title,
 *          text, optional icon and a call-to-action, rendered in one of 16 designs
 *          across four families — structural (stacked / centered / feature / side
 *          left+right), hover overlays (fade / slide-up / centered / frame-draw /
 *          always-on scrim — the portfolio-tile look), captions & cards (bordered
 *          card / clean caption / solid caption bar) and frames (polaroid / postcard
 *          / badge). Built on the same registry-driven dispatcher as Posts / Gallery
 *          (views/parts/registry.php → an image-picker of SVG thumbnails → a
 *          box-<part>.php template), so adding a design is one entry + a thumbnail +
 *          (maybe) a part + optional gated CSS. Three axes compose instead of
 *          multiplying: the Design, a Hover Effect (zoom / grayscale→color / shine /
 *          lift / 3D tilt / blur) that layers on any design, and a Link Behavior
 *          (URL / image lightbox / video lightbox) served by a dependency-free
 *          lightbox (YouTube / Vimeo / mp4). Per-element colors, crop ratio, side
 *          media-width, content alignment, overlay tint/opacity and an accent color
 *          (CSS custom properties) round it out. Per-design CSS auto-gates by
 *          filename so pages stay lean. Self-contained leaf shortcode (no class /
 *          no page-builder item) — auto-discovered by the loader. See the image-box
 *          shortcode AGENTS.md for the full atts schema.
 *
 * 1.6.66 - New "Gallery" media element ([gallery]) in the Media Elements tab.
 *          A flexible, multi-design image gallery built on the same registry-driven
 *          design dispatcher as Testimonials / Posts: images are picked with the
 *          multi-upload (images-only) option type and captions / alt / titles are
 *          read from the Media Library. Ships seven self-contained designs — Grid,
 *          Masonry, Justified Rows (computed server-side from each image's real
 *          aspect ratio, so no layout shift), Metro / Bento, Carousel (vendored
 *          Splide), Polaroid Scatter, and Showcase (featured stage + thumbnail
 *          strip) — chosen via an image-picker multi-picker that reveals only the
 *          active design's options. A dependency-free lightbox (keyboard, swipe,
 *          counter, captions, prefers-reduced-motion) is shared by every design and
 *          scoped per instance; the Showcase design reuses it through hidden source
 *          anchors. Cross-design Style options cover the click action (lightbox /
 *          file / attachment / none), caption placement + source, corner radius,
 *          hover zoom, colors and spacing. Adding a new design stays a one-file-set
 *          change (registry entry + template + css + thumbnail). See the gallery
 *          shortcode AGENTS.md for the full atts schema.
 *
 * 1.6.65 - New "Table of Contents" content element ([toc]). Auto-builds a clickable
 *          outline of the page's headings and anchor-jumps to each one. Because the
 *          page builder scatters headings across many shortcodes/sections, the list
 *          is assembled client-side: the view emits a config-only <nav> + empty list
 *          carrying every setting as data-* attributes, and a vanilla-JS scanner
 *          (static/js/scripts.js) resolves the scan scope (auto-detected content
 *          area, whole page, or a custom CSS selector), collects the chosen heading
 *          levels, assigns de-duplicated slug ids to them (preserving any existing
 *          id so manual anchors keep working), and renders an optionally nested,
 *          optionally numbered (decimal / nested-decimal / roman / alpha / bullets)
 *          link list. Smooth-scroll honours a configurable top offset for sticky
 *          headers; optional scrollspy highlights the in-view heading; the box can
 *          be collapsible, floated, sticky, and width-constrained. Color picks
 *          resolve to CSS custom properties on the wrapper so hover / active states
 *          are stylable. SEO toggles add rel="nofollow" and a <!--noindex--> wrap.
 *
 * 1.6.62 - Classic-editor "Unyson Shortcodes" visual elements now render a live content
 *          preview, not just the shortcode name. The inline TinyMCE element renders the
 *          shortcode's page-builder title_template (the same one the Page Builder canvas
 *          uses) against its saved values — so an inserted Accordion shows its tab titles
 *          + text, a Button shows its label, etc. The rendered template is flattened to
 *          inline-safe markup (headings/<strong> become bold, blocks become <br>-separated
 *          lines, long content is length-capped) so it nests validly inside the inline,
 *          contenteditable=false element without the browser hoisting block tags out of it.
 *          The preview re-renders whenever the options modal is saved and after a freshly
 *          inserted/duplicated shortcode's values resolve. Purely visual — serialization
 *          still rebuilds each shortcode from its stored values, so saved content is
 *          unchanged. Shortcodes without a title_template are unaffected.
 *
 * 1.6.60 - Posts Design-tab refinements. Column Gap / Row Gap now use the theme Gap Scale
 *          presets (a select sourced from sc_get_gap_select_choices(), consistent with the
 *          Section/Row/Column containers) instead of raw px inputs; the view resolves the chosen
 *          preset slug to its size for the grid CSS vars, with a back-compat path that still
 *          honours legacy numeric-px saves (empty = the base default gap). The Layout / Card
 *          Style / Pagination image-pickers now show a native hover tooltip with each option's
 *          name (a `title` rides through data-small-img-attr onto the rendered thumbnail). The
 *          Card Style picker now sits ABOVE Layout on the Design tab so it's no longer buried
 *          under Grid's column/gap options, with copy clarifying it applies to any layout.
 *
 * 1.6.59 - Posts card CSS is now loaded PER-DESIGN — only the card style actually used by each
 *          instance loads its CSS. Each design's CSS moved out of the bundled styles.css into
 *          static/css/card/<style>.css; the base keeps only shared/structural CSS (grid modes,
 *          card base, side-layout, meta, pagination) used by every design. static.php's new
 *          per-instance hook (fw_ext_shortcodes_enqueue_static:posts) auto-detects and enqueues
 *          the used design's file by name — so pages stay lean no matter how many designs exist,
 *          and adding a design with its own static/css/card/<key>.css needs no enqueue list.
 *          Also adds six more card designs (23 total): Quote-Led (excerpt as a pull-quote),
 *          Postcard (dashed perforation divider), Bordered Badge (corner ribbon notch), Filmstrip
 *          (sprocket-hole frame), Diagonal Split (clip-path image edge) and Glassmorphism (frosted
 *          blurred content panel with a solid fallback). Existing designs and saved instances
 *          render unchanged.
 *
 * 1.6.58 - Posts shortcode gains six more card designs via the registry (17 total): Polaroid
 *          (white-framed, slightly tilted photo that straightens on hover), Circular (round image
 *          centered, centered text), Accent Bar (coloured top strip), Timeline (vertical rail +
 *          dot marker, date-led — best in List mode), Magazine Cover (image-fill with a solid
 *          title band) and Tile / Hover Reveal (square image whose content slides up over a scrim
 *          on hover/focus). All are added purely through the card registry (one entry + a
 *          card-<part>.php + an SVG thumbnail each); CSS-only, motion gated by
 *          prefers-reduced-motion. No changes to existing designs or saved instances.
 *
 * 1.6.54 - Posts shortcode reworked around visual, registry-driven design. Card Style is now an
 *          extensible REGISTRY (views/parts/registry.php): adding a card design is one entry + a
 *          card-<part>.php template + an SVG thumbnail. Four new card designs ship with it —
 *          Gradient Overlay (Magazine: image-fill + gradient scrim + hover zoom), Numbered
 *          Listicle (big rank number beside a horizontal card), Compact News List (small thumb +
 *          dense rows) and Editorial Big-Title (oversized title leads) — for 11 card designs
 *          total. The options are reorganised around image-picker multi-pickers that reveal only
 *          the chosen value's controls: a Design (layout-mode) picker, a Card Style picker, and a
 *          Pagination picker (the old "Layout & Positioning"/Navigation sprawl + always-visible
 *          slider/carousel options are folded in), plus a Read-More picker whose Button choice
 *          reveals color/size reusing the theme button presets (no duplicated Button tabs). Every
 *          tab is wrapped in group containers. Implemented with NEW option ids so legacy scalar
 *          saves never feed a multi-picker (no blank-modal, no migration); view.php normalises
 *          moved options new-path-then-legacy-flat so existing Posts render unchanged (the builder
 *          shows moved options at defaults until re-saved).
 *
 * 1.6.41 - Testimonials adds four more designs to the picker (11 total), each distinct from the
 *          existing set: Spotlight Coverflow (center-focused slider — the active card is full
 *          size while neighbours scale down and dim), Bento Featured Grid (asymmetric tiles with
 *          one large featured testimonial + smaller cells), Zigzag Alternating (full-width rows
 *          whose photo alternates left/right, with a First-Photo-Side option) and Pull-Quote
 *          Editorial (one oversized, type-led statement crossfading between items). Spotlight and
 *          Pull-Quote reuse the shared Splide mount (focus:center+padding, and type:fade
 *          respectively) so they ship no extra JS; Bento and Zigzag are CSS-only. Added via the
 *          registry, so existing designs and saved instances are unaffected.
 *
 * 1.6.39 - Testimonials options reorganised around the Design picker to cut clutter. The Design
 *          selector is now a multi-picker (driven by the SVG image-picker): choosing a design
 *          reveals ONLY that design's options, so the old always-visible Layout + Carousel tabs
 *          are folded into the picker (Classic keeps Slider/Grid/Single + carousel controls;
 *          Split/Thumbnail-Nav show the relevant carousel subset). New per-design controls:
 *          Marquee scroll speed + direction, and Columns for the Masonry and Speech-Bubble walls
 *          (these no longer borrow the Classic grid value). Tabs collapse 7→5 (Content, Design,
 *          Style, Animations, Advanced) — the near-identical "Style"/"Styling" tabs are merged,
 *          and cross-design appearance (container, text align, avatar shape/size, rating, colors,
 *          spacing) lives on Style. Implemented as a new option id (design_settings) so legacy
 *          saves never feed a scalar into the multi-picker (no blank-modal, no migration); the
 *          frontend reads moved options new-path-then-legacy-flat-path, so existing testimonials
 *          render unchanged. Note: an existing instance shows the moved options at their defaults
 *          in the builder until it is re-opened and re-saved (the rendered page is unaffected).
 *
 * 1.6.38 - Testimonials quote field now allows light inline formatting. The Quote stays a
 *          plain textarea, but is rendered through a wp_kses subset (<strong>, <em>, <a>,
 *          <br>; newlines become <br>) instead of esc_html, so authors can bold/italicise,
 *          link or line-break a quote without a full editor. Block-level and styling markup is
 *          stripped on output to protect each design's typography. Applies to every design
 *          (the shared sc_testimonial_quote_html helper + sc_render_card). Note: a pre-existing
 *          quote that contained a literal "<" now has that fragment sanitised rather than shown
 *          verbatim.
 *
 * 1.6.37 - Testimonials shortcode gains a registry-driven, swappable Design system. A new
 *          "Design" SVG image-picker on the Layout tab lets you choose the whole layout/skin:
 *          Classic (the original Slider/Grid/Single), Marquee Wall (CSS-only infinite scroll),
 *          Masonry Wall, Image Split Slider, Speech Bubble, Stacked List, and Thumbnail Nav
 *          Slider. Each design is a self-contained template under views/designs/ with its own
 *          stylesheet (and JS where needed), and a single source of truth — views/designs/
 *          registry.php — drives the picker choices, the view dispatcher, and the per-instance
 *          asset enqueue. Only the chosen design's CSS/JS loads (via the
 *          fw_ext_shortcodes_enqueue_static:testimonials action), so pages stay lean. Adding a
 *          new design is one registry entry + a template + a CSS file + an SVG thumbnail; no
 *          other file changes. Fully back-compatible: legacy saved testimonials have no `design`
 *          att, so they resolve to Classic and render byte-identical with no migration.
 *
 * 1.6.33 - Progress shortcode gains two new styles beyond the horizontal bar: a circular
 *          ring and a semi-circle gauge (a "Progress Style" multi-picker on the Bars tab,
 *          each revealing its own diameter/width, stroke thickness and per-row column count).
 *          Circles and gauges are inline SVG and animate their stroke-dashoffset into view on
 *          scroll, mirroring the bar's fill animation. Also added: an optional per-bar icon
 *          (icon-v2), a Gradient second colour that fills bars and rings with a linear gradient
 *          (presets resolve to hex so they work on the SVG strokes too), a count-up animation of
 *          the % number, a value-position toggle (beside the label or inside the bar), an
 *          item-spacing control, and a prefers-reduced-motion guard that jumps to the final
 *          state. Fully back-compatible — legacy saved bars default to the horizontal style and
 *          prior behaviour, so no editor migration is required.
 *
 * 1.6.32 - New "Progress Bars" shortcode (tag `progress`). Labelled skill / progress bars
 *          that fill to their percentage when scrolled into view (IntersectionObserver, no
 *          dependencies). Bars are configured fields — label, a 0–100 percent slider and an
 *          optional per-bar colour — over section-level Style controls: bar height, rounded
 *          ends, striped texture, show/hide the % value, and an animate-on-scroll toggle
 *          (off = bars render at their final width immediately). Fill / track / label colours
 *          are preset-backed (theme Color Presets) or custom. Degrades gracefully without JS.
 *
 * 1.6.31 - New "Carousel / Slider" shortcode (tag `carousel`), built on Splide (vendored,
 *          no jQuery). Slides are configured fields — image, heading, text and a button —
 *          with an Image Mode per slide: Background (full-bleed image with the text overlaid,
 *          for hero sliders) or Inline (image above the text). Background mode renders a real
 *          absolutely-positioned <img> (not an inline CSS background) so the Pages importer
 *          can re-point it to an imported attachment and it lazy-loads. Layout controls cover
 *          slides-per-view per breakpoint (desktop / tablet / mobile), gap and a fixed slide
 *          height; Behavior covers autoplay + interval, transition speed, loop, drag/swipe,
 *          pause-on-hover and a Slide/Fade transition; Style adds a legibility overlay and
 *          preset-backed heading/text colours. All runtime options serialize to the element's
 *          data-splide JSON (Splide reads it natively on mount). splide-core supplies the
 *          structural CSS; the shortcode skins the arrows/dots. Degrades to the first slide
 *          with no JS.
 *
 * 1.6.23 - New "Countdown Timer" shortcode (tag `countdown`). A live count down to a
 *          target date & time — days / hours / minutes / seconds, ticking once a second
 *          in the browser. The target is a datetime-picker parsed in the site timezone
 *          to an absolute UTC timestamp (data-target ms), so the deadline is the same for
 *          every visitor. Each unit can be toggled and re-labelled; at zero it can show a
 *          message, keep zeros, or hide. Numbers and labels each carry their own
 *          Typography V2 (Script + Color sub-controls disabled) plus a preset-backed
 *          colour, and the unit cards take an optional Box Color — the same option shapes
 *          as the Animated Counter. Boxed (cards) or Plain layout, with image-picker
 *          alignment. Degrades to `--` placeholders with no JS.
 *
 * 1.6.13 - Call-to-Action: new "Content / Button Split" using the column-split
 *          option type — drag a divider to set how the row is shared between the
 *          content and the button (shown as a lowest-form fraction). The layout moved
 *          from a CSS table to flexbox (the split drives each side's flex-grow), and
 *          the content + button now stack vertically on narrow screens (≤ 575.98px).
 *          Existing CTAs with no saved split default to a 3/4 + 1/4 share. Second
 *          adopter of the reusable column-split control (after Image Content).
 *
 * 1.6.7 - Image-Content shortcode upgrades. The Layout control is now a visual
 *          image-picker and gains a new "Image Top" stacked layout (image full
 *          width above the content) alongside Left / Right. The image-vs-content
 *          split is now a drag Slider on the familiar 1-12 column scale (the handle
 *          is capped at 11 via ion.rangeSlider from_max so the content always keeps
 *          at least one column; shown as "N / 12") instead of the 11-swatch picker;
 *          the view still reads legacy "4-8" saves so existing blocks keep working. The rendered image now carries
 *          loading="lazy" + decoding="async" (parity with media_image) and a
 *          noopener rel on new-tab links, and the columns gained a base col-12 so
 *          they stack cleanly on mobile. Added Layout-tab controls: Content
 *          Alignment (a visual L/C/R image-picker via sc_alignment_field), Content
 *          Max Width (a readability measure in ch/px/etc., auto-centred when the
 *          content is centred), and a "Stack Below" breakpoint (sm/md/lg) making the
 *          side-by-side collapse point configurable (was hardcoded to md). Vertical
 *          Alignment also became a visual image-picker (top/center/bottom swatches).
 *          The Gap option now draws from the Gap Scale presets (via
 *          sc_get_gap_select_choices, with a "Use Default Gap" inherit option) so it
 *          shares one vocabulary with section/column and respects a customized scale
 *          — rendered as g-{slug} side by side and gy-{slug} on the stacked row
 *          (legacy g-4 saves still read). Added an Image Aspect Ratio (1:1 / 4:3 /
 *          3:2 / 16:9 / 3:4) for predictable cropping, and Stacked Image Max Width +
 *          Alignment so the Image-Top layout is not forced full-bleed. Added a
 *          Content Background + per-side Content Padding (the spacing composite in
 *          padding mode — all/top/right/bottom/left + responsive, from the Spacing
 *          Scale presets) so the text side can read as a tinted "card" panel, and the
 *          Layout tab is now organized into three border-less groups (arrange /
 *          align / responsive). Removed the per-instance Image Alt Text field — alt
 *          now comes solely from the Media Library (matching media_image; one source
 *          of truth), with the view's _wp_attachment_image_alt fallback unchanged.
 *          Note: a leaf shortcode has no editor-load
 *          JS hook to migrate a value-shape change, so the layout intentionally
 *          stayed an image-picker (a multi-picker would have broken existing items).
 *
 * 1.5.91 - New "Header/Footer Elements" builder tab with five navigation/site-chrome
 *          shortcodes: Navigation Menu ([nav_menu]), Site Logo ([site_logo]),
 *          Search ([site_search]), Social Icons ([social_icons]) and Menu Toggle
 *          ([menu_toggle]). These are the building blocks for authoring headers and
 *          footers with the visual page builder (the Header & Footer Builder
 *          extension), but work in normal page content too. [nav_menu] reuses the
 *          theme's `.primary-menu` / `.menu-item-has-children` markup contract so the
 *          theme's navigation JS (dropdowns, accordion, off-canvas drawer) drives
 *          builder-authored menus unchanged; [menu_toggle] emits the theme's
 *          `.menu-toggle` + `aria-controls` markup so it opens the existing drawer with
 *          no extra JS. The tab name comes from each shortcode's config.php `tab` key.
 *
 * 1.5.52 - New Shortcodes settings page (wp-admin → Unyson → Shortcodes). It lists
 *          every discovered shortcode (core + user-installed) with an enable/disable
 *          checkbox, a live search filter, Enable-all / Disable-all, an enabled/total
 *          count, and a source badge (Core / Uploaded / GitHub). Disabling is wired
 *          through the existing fw_ext_shortcodes_disable_shortcodes filter (the new
 *          FW_Extension_Shortcodes::_filter_disabled_from_settings() turns the saved
 *          "enabled_shortcodes" set into a disabled list), so a turned-off shortcode
 *          is never registered with WordPress, the page builder, or the editor data.
 *          The page can also INSTALL new shortcodes from a .zip upload or a GitHub
 *          repository URL: the archive is unzipped, validated (must contain config.php
 *          and views/view.php, sane folder name, no tag collision), and moved into a
 *          new update-safe uploads directory (wp-content/uploads/unysonplus-shortcodes/,
 *          via FW_Extension_Shortcodes::get_user_shortcodes_dir()) which the loader now
 *          scans alongside the bundled folder. User-installed shortcodes get a Delete
 *          button (core ones can only be disabled). All AJAX actions are gated by
 *          manage_options + nonce (and super-admin on multisite). New files:
 *          includes/class-fw-shortcodes-settings-page.php, static/js/admin-settings.js,
 *          static/css/admin-settings.css.
 *
 * 1.5.44 - Column: Styling → Border now uses a "Border Preset" picker. The old
 *          manual Border / Color / Width / Rounded / Shadow selects are replaced by
 *          a single dropdown sourced from the new Border Presets (Theme Settings →
 *          General → Borders) via sc_get_border_preset_choices(); the chosen preset
 *          applies a `.colb-{name}` class (with a Hover state) to the column's inner
 *          card wrapper. Columns saved with the old manual fields still render them
 *          (view.php back-compat). New helper sc_get_border_preset_choices().
 *
 * 1.5.43 - Column: Mobile Order now goes 1–12 (a row can hold twelve 1/12 columns),
 *          up from 1–5 — needs the extended .fw-order-6..12 base utilities in
 *          builder/frontend-grid.css. Mobile Order and Position are now compact
 *          "short-select" dropdowns instead of full-width selects.
 *
 * 1.5.41 - Column Layout options cleanup. Dropped the rarely-used "Width — Large
 *          (xl, ≥1200px)" override (Phone / Tablet / Desktop remain — they cover
 *          the real responsive cases; the xl token was removed from view.php too).
 *          Every Layout field's description is now a short one-liner with the
 *          detail moved to the "?" help tooltip (widths, offsets, alignment,
 *          position). Z-Index is now a proper numeric input (number option type)
 *          instead of a text field. Breakpoint tags moved out of the Tablet/Desktop
 *          labels into the help text.
 *
 * 1.5.39 - Column content alignment: fixed + tidied.
 *          • Space Between (and Middle/Bottom) now work when an Inner Wrapper is
 *            present (Inner Wrapper Class / Border / Background / Full Height). The
 *            content-align flex used to sit on the OUTER column, where the wrapper
 *            was its single flex child — so Space Between had nothing to distribute.
 *            view.php now routes the flex onto the element that directly holds the
 *            content (the inner wrapper when present, else the outer column) and
 *            adds h-100 so vertical alignment has room to work.
 *          • Content Vertical Align: dropped the redundant "Top" choice and relabeled
 *            the (no-flex) default as "Top / Default" — Default already meant top.
 *          • Added/clarified help notes on Column/Content Vertical & Horizontal Align
 *            (incl. that Horizontal Align only moves non-full-width content) and the
 *            Tablet/Desktop Offset pickers. Alignment thumbnails set to 50px (40px
 *            for Horizontal).
 *
 * 1.5.36 - Cache-busting fix: the column page-builder item's editor CSS/JS were
 *          versioned by the THEME's version, so plugin-side edits to them never
 *          busted the browser/CDN cache — stale builder scripts kept loading after
 *          a plugin update (this is why the 1.5.35 preview fix appeared to "not
 *          work"). They're now versioned by the shortcodes extension version, so
 *          plugin bumps cache-bust correctly.
 *
 * 1.5.35 - Column editor preview no longer applies CONTENT VERTICAL alignment in
 *          the canvas (it still applies on the published page). Pairs with the
 *          page-builder empty-column drop fix (page-builder 1.6.24): once an empty
 *          column fills its equalized height, a "Space Between"/"Bottom" content
 *          alignment would spread the elements apart in the editor, making the
 *          canvas awkward to edit. The editor now always stacks elements at the
 *          top (horizontal content alignment is still previewed); vertical content
 *          alignment renders on the live page as before.
 *
 * 1.5.33 - Column + Masonry editor previews are now device-aware, driven by the
 *          new builder device toggle (page-builder 1.6.19). The column item's
 *          canvas preview resolves Width/Offset for the active device
 *          (window.fwPbDevice): Phone → w_phone (else full-width), Tablet →
 *          w_tablet (else base), Desktop → w_desktop → w_tablet → base; it also
 *          re-previews on the `fw:builder:device-preview` event. The Masonry
 *          Section's editor grid switches to its Tablet/Phone column count under
 *          the `fw-device-md`/`fw-device-sm` classes. Editor-only.
 *
 * 1.5.29 - New "Masonry Section" Layout Element. A section-like shortcode
 *          (sibling to Section / Hero Section, with its own icon) that arranges
 *          its child columns in a left-to-right CSS-grid masonry: items keep
 *          source order reading across and pack vertically to fill gaps, so short
 *          columns tuck up beside taller ones (Pinterest-style) instead of leaving
 *          the gaps a normal column grid produces. Responsive column count
 *          (Desktop/Tablet/Phone) + gap in the Layout tab; column widths are
 *          uniform inside it (the grid controls width). Frontend uses CSS Grid +
 *          a small dependency-free JS that sets each item's grid-row-end from its
 *          measured height (ResizeObserver-driven, re-packs on resize/image load).
 *          The editor canvas previews the same masonry packing (the item's editor
 *          JS runs the row-span engine on the canvas, re-packing on any change via
 *          a MutationObserver). Pairs with the page-builder factory change
 *          (page-builder 1.6.18) that tags section-like items per type.
 *
 * 1.5.26 - Column: responsive layout now previews in the page-builder canvas. The
 *          width overrides, offset, column self-alignment and content alignment used
 *          to apply only on the live page; the editor canvas ignored them. The column
 *          item view now mirrors them on the canvas via inline styles (Desktop-lg
 *          preview, falling back lg → md → phone → base), updating live as options
 *          change. Inline styles avoid relying on Bootstrap/frontend-grid utilities
 *          (absent in admin); a property is only set when its option is set (resetting
 *          otherwise), so columns with no responsive settings are unchanged. Editor-only
 *          — the frontend (view.php) is untouched. Vertical alignment still needs the
 *          column to have height to show, same as on the frontend.
 *
 * 1.5.21 - Column: Width/Offset pickers collapsed into popovers (declutter). The four
 *          Width and three Offset image-pickers were a wall of thumbnails in the modal.
 *          Each is now wrapped in the new `popover` option type (framework 2.8.66): a
 *          compact field showing the current selection (e.g. "1/2 (Half)", "None") that
 *          expands the thumbnail grid only when clicked. The picker is the single inner
 *          option, so the value passes straight through — the saved data and the view
 *          (fw_akg('w_phone', …) → 'fw-col-6' etc.) are unchanged. Alignment pickers,
 *          with only 4–5 tiles, stay inline.
 *
 * 1.5.20 - Column: Width/Offset back to (crisp) image-pickers; 2x hover preview.
 *          Restored the visual SVG picker for the responsive Width (×4) and Offset
 *          (×3) fields, now drawn on the same crisp 60-unit / crispEdges grid as the
 *          builder thumbnails (the 12-cell bars no longer blur). Every column image-
 *          picker (width, offset, and the alignment glyphs) now renders its large
 *          hover preview at 2x the thumbnail height via the shared $pick() helper.
 *          Values/keys are unchanged, so the view and saved data are unaffected.
 *
 * 1.5.19 - Builder icons: crisp width thumbnails + a Section icon. The column-width
 *          SVGs are redrawn on a 60-unit grid (divisible by 2/3/4/5/6/12 so every bar
 *          lands on a whole pixel) with shape-rendering="crispEdges", fixing the blur
 *          on the many-bar icons (1/12, 5/12, 7/12). The Section element gains an SVG
 *          icon — a thick-outline 1/1 box (gray outline, #f8fdff fill) — and the
 *          section item now loads its icon by URL (<img src>) like the column
 *          thumbnails instead of inlining file contents (which relied on builder
 *          inline-icon support).
 *
 * 1.5.18 - Column: page-builder width thumbnails are now crisp SVGs. The Layout
 *          Elements column-width icons (1/1, 1/2, 1/3 … 11/12) change from PNGs to
 *          inline-styled SVGs that scale sharply on any display. Each redraws the
 *          original design — the column as one bar plus the remainder split into
 *          1/denominator bars — in the same gray. The item icon still resolves via
 *          locate_URI('/thumbnails/{key}.svg'); the old PNGs were removed.
 *
 * 1.5.17 - Column: Width/Offset back to compact dropdowns with descriptive labels.
 *          The thumbnail grids for the responsive Width (×4) and Offset (×3) fields
 *          were cluttered and their hover preview was redundant, so they return to
 *          plain select dropdowns — but each label now spells out the fraction, the
 *          common name, and the exact emitted class, e.g. "1/2 (Half) — fw-col-md-6"
 *          (per-breakpoint: fw-col- / fw-col-md- / fw-col-lg- / fw-col-xl-; offsets
 *          fw-offset[-bp]-N). The Alignment fields keep their compact SVG image-
 *          pickers. Defaults: Width = Default (inherit), Offset = None. Values are
 *          unchanged, so rendering is unaffected.
 *
 * 1.5.16 - Column: visual fraction/alignment pickers. The responsive Width (×4) and
 *          Offset (×3) selects, and the Column/Content vertical-align + Content
 *          horizontal-align selects, are now image-pickers with little SVG thumbnails
 *          — a 12-cell column bar (chosen cells highlighted, fraction baked in) for
 *          width/offset, and text-align / vertical-box glyphs for alignment. The
 *          thumbnails are generated inline as data-URI SVGs in options.php, so no
 *          asset files ship. Picker values are the same strings the view already
 *          whitelists (`default`/`none` are the unset sentinels), so rendering is
 *          unchanged. Also removed the rarely-used md/lg Order fields — Mobile Order
 *          is the only column order control now (existing saved values are ignored).
 *
 * 1.5.15 - Column: responsive layout + visual controls. The Column element gains a
 *          batch of Bootstrap-backed options. Layout tab: per-breakpoint width
 *          overrides (Phone/Tablet/Desktop/Large, layered on the width picker which
 *          stays the small/default width), offset (phone/md/lg), order at md/lg
 *          (complementing the existing mobile order), column self vertical-alignment
 *          (align-self-*), content alignment (makes the column d-flex flex-column with
 *          justify-content/align-items), and position + z-index (sticky also gets
 *          top-0). Styling tab: border (sides/color/width), rounded corners, and box
 *          shadow, which land on the inner card wrapper alongside background + spacing.
 *          All values are whitelisted in the view and map to existing theme/Bootstrap
 *          utilities (fw-col/fw-offset/fw-order in frontend-grid.css, plus Bootstrap
 *          align/position/border/shadow) — no new CSS/JS. Layout utilities go on the
 *          outer column (the flex item); visual styling on the inner wrapper. Columns
 *          left at Default emit nothing, so existing pages are unchanged.
 *
 * 1.5.14 - Column: per-column mobile ordering. A new "Mobile Order" select on the
 *          Column's Layout tab (Default / First / 1–5 / Last) lets a column be
 *          reordered on phones (< 576px) without touching its order on larger
 *          screens. The row is a flexbox grid, so the view emits `fw-order-{v}` on the
 *          outer column (the flex item) plus `fw-order-sm-0` to reset to the natural
 *          authoring order from `sm` up. Reuses the existing fw-order-* utilities in
 *          builder/static/css/frontend-grid.css — no new CSS/JS. Columns left at
 *          Default emit nothing (unchanged markup). The desktop editor canvas does not
 *          preview the mobile order.
 *
 * 1.5.13 - Image (media-image): Width & Height are now unit-inputs. Both fields gain
 *          a unit picker (px / % / vw|vh / rem / em). They apply as inline CSS so any
 *          unit scales the display; when BOTH are px the source is still cropped via
 *          fw_resize and the unitless px values populate the HTML width/height attrs
 *          (for CLS). Legacy bare-number saves are read as px, so existing images are
 *          unaffected. The canvas preview applies the dimensions via inline style.
 *
 * 1.5.12 - Video (media-video): Max Width is now a unit-input. The field changes
 *          from a plain pixel number to a number + unit picker (px / % / vw / rem /
 *          em), so a video can be capped at e.g. 80%. Saved as array('value','unit')
 *          and compiled to a CSS length applied as the wrapper's max-width; the canvas
 *          preview now derives aspect-ratio from the ratio directly (unit-independent).
 *          Legacy bare-number saves auto-migrate to "<n>px". The Content tab fields are
 *          also wrapped in a single flattening group (att paths unchanged).
 *
 * 1.5.9 - Map: Map Style is now a provider multi-picker; Content tab grouped. The
 *          OpenStreetMap "Map Style" field becomes a nested multi-picker keyed by
 *          provider (OSM, CARTO, OpenTopoMap, CyclOSM, HOT, Esri, Stadia,
 *          Thunderforest, MapTiler) — picking one reveals only that provider's style
 *          variant select and, for keyed providers, its single API-key field, instead
 *          of showing all three key fields at once. PHP resolve_osm_style() maps
 *          provider+variant back to the existing OSM_TILES id, so the front-end JS is
 *          unchanged; a legacy flat style id still resolves. The Content tab fields
 *          are also wrapped in a single flattening group (att paths unchanged).
 *
 * 1.5.8 - Map: height is now a unit-input. The Map Height field changes from a
 *          plain pixel number to a number + unit picker (px / vh / % / rem / em),
 *          so a map can be sized to e.g. 50vh. Saved as array('value','unit') and
 *          compiled to a CSS length server-side; the front-end applies it via
 *          .css('height', …) so non-pixel units work. Legacy bare-number saves are
 *          auto-migrated to "<n>px", so existing maps are unaffected.
 *
 * 1.5.7 - Map: multiple free tile styles + restructured engine picker. The "Map
 *          Engine" select becomes a multi-picker — choosing OpenStreetMap vs Google
 *          now reveals only that engine's fields. The OpenStreetMap engine gains a
 *          "Map Style" dropdown covering many providers: keyless ones (OSM Standard,
 *          CARTO Positron/Dark/Voyager, OpenTopoMap, CyclOSM, Humanitarian/HOT, and
 *          Esri World Imagery for satellite) plus key-required ones (Stadia/Stamen,
 *          Thunderforest, MapTiler) wired to three site-wide API-key fields, each
 *          with a signup link. Tile URLs/attribution live in a JS registry
 *          (OSM_TILES in static/js/scripts.js); a keyed style with no key falls back
 *          to keyless OSM Standard. All free providers require visible attribution
 *          (kept in each layer) and have fair-use limits. Google's Map Type / API
 *          Key now live under the picker's Google branch. Existing maps default to
 *          OSM Standard.
 *
 * 1.5.6 - Image (media-image): Styling & Animations tabs now actually apply. The
 *          element previously emitted a bare <img> and silently discarded its
 *          Background Color, Margin & Padding, and animation picks (there was no
 *          element to hang them on). The view now renders a wrapping <div> when —
 *          and only when — sc_needs_wrapper() reports a wrapper-affecting att is
 *          set (styling, animation, CSS id/class, custom attrs), carrying the
 *          base/unique/styling classes + inline style; the <img> keeps img-fluid.
 *          Images with no such atts still render as a plain <img> (or <a><img></a>),
 *          so existing markup is unchanged. Padding on the new wrapper is what makes
 *          a background color visible as a frame around the image.
 *
 * 1.5.4 - Map: selectable map engine. The [map] element gains a "Map Engine"
 *          option — OpenStreetMap (the new default, free, no API key or billing
 *          required) or Google Maps (still needs a key). The front-end renders
 *          with Leaflet for OpenStreetMap and the Google Maps JS API for Google;
 *          the chosen library is loaded per-element via data-map-engine, so a page
 *          only pulls in what its maps actually use. Leaflet ships from CDN
 *          (pinned to 1.9.4). The pin data shape (lat/lng/title/url/description) is
 *          unchanged, so existing maps keep working when switched between engines.
 *          Editor-side pin picking without a Google key is handled by the framework
 *          map option type (see framework changelog).
 *
 * 1.4.98 - Special Heading: overline style split into independent controls. The
 *          single "Overline Style" preset picker is replaced on the Layout tab by
 *          three composable controls — an Uppercase switch, a Marker select (None /
 *          Line / Dot / Lines-both-sides / Vertical bar) with a Leading/Trailing
 *          Position, and a Container select (None / Pill / Outline pill / Underline).
 *          This decouples the looks that were previously bundled, so combinations
 *          the presets couldn't express now work — e.g. a pill with no dot, or an
 *          underline without uppercase. New looks added: vertical-bar marker, outline
 *          pill, and trailing marker position. The pill tint / outline border still
 *          auto-derive from the Overline Color via color-mix. The retired
 *          `overline_style` preset values (including legacy kicker / kicker-rule) are
 *          still resolved by the view and mapped onto the new axes, so existing
 *          headings render unchanged. Paired with framework 2.8.59.
 *
 * 1.4.97 - Icon Box: visual layout + alignment pickers. "Icon Position" becomes an
 *          image-picker with a small diagram of each of the six layouts (icon above /
 *          inline / to the side / as a divider) instead of a text dropdown, and the
 *          Icon / Title / Content alignment selects are replaced by the shared
 *          sc_alignment_field() image-picker (Left / Center / Right + Inherit) used by
 *          Special Heading. Stored values are unchanged for the layouts; the alignment
 *          fields now save left/center/right but the view still resolves the legacy
 *          start/end values, so existing icon boxes render identically. Paired with
 *          framework 2.8.58.
 *
 * 1.4.96 - Special Heading: overline format presets. The Overline Style control
 *          becomes a visual image-picker offering curated looks beyond the original
 *          dash — a leading dot, lines flanking the label, an underline accent, and
 *          a tinted "pill / badge" container (the "● FIND YOUR MATCH" look), each
 *          with normal or uppercase case. The overline text is now wrapped in a
 *          .heading-overline__label span: the outer element is a flex row that
 *          carries alignment (justify-content) while the inner label shrink-wraps and
 *          carries the case / marker / pill, so a pill or underline hugs the text and
 *          aligns correctly. The pill background auto-tints from the Overline Color
 *          via color-mix (one colour drives the dot, text and pill), with an rgba
 *          fallback. Existing values — including legacy kicker / kicker-rule — still
 *          resolve, so saved headings are unaffected. Paired with framework 2.8.57.
 *
 * 1.4.91 - Special Heading: Layout tab + reusable alignment field. Overline Style
 *          and Alignment move out of Content into a dedicated Layout tab, which
 *          also adds per-element alignment (Overline / Title / Subtitle) on top of
 *          a master Alignment — each per-element picker defaults to "Inherit" and
 *          falls back to the master. Alignment now uses a new shared image-picker
 *          built by sc_alignment_field() (swatches in static/img/alignment/, mapped
 *          to text-* utilities by sc_alignment_class()) so other shortcodes can
 *          adopt the same control instead of hand-rolling a select. Two more layout
 *          controls land in the tab: Element Spacing (Tight / Normal / Relaxed
 *          vertical rhythm) and Heading Max Width (constrain the block to a readable
 *          measure, auto-centered when centered). Alignment is now emitted per
 *          element rather than on the wrapper. Paired with framework 2.8.51.
 *
 * 1.4.90 - Special Heading: editorial controls. The shortcode gains an optional
 *          "Overline" label rendered above the title (with Plain / Kicker /
 *          Kicker-plus-rule styling and its own color + advanced class) for the
 *          common section-label pattern (e.g. a small "FAQs" over a headline).
 *          The old Centered yes/no switch is replaced by a 3-way Alignment select
 *          (Left / Center / Right) — back-compatible: content saved with the
 *          legacy `centered:"yes"` still centers when `alignment` is unset. New
 *          typography controls decouple presentation from semantics: a Title
 *          Display Size (Bootstrap display-1..6) renders a tag like h2 visually
 *          larger without changing it, the subtitle gets its own font-size preset,
 *          and a Subtitle Max Width constrains long descriptions to a readable
 *          measure. Render order is now overline, title, subtitle. Paired with
 *          framework 2.8.50.
 *
 * 1.4.87 - Per-element Custom CSS field. Every shortcode's Advanced tab now has a
 *          "Custom CSS" code editor (shared sc_get_advanced_tab()). Authors write
 *          rules using the `selector` keyword, which resolves to the element's
 *          prefix-independent `.u{hash}` scope class — added to the wrapper only
 *          when the field is non-empty (sc_element_scope_class() in
 *          shortcode-build-helper.php, the single source of truth shared with the
 *          per-page CSS aggregator). Because the value lives in the builder JSON it
 *          travels with template export/import automatically and renders wherever
 *          the element is placed, so reusable section/column templates no longer
 *          need their CSS pasted into Theme Settings or per-page fields. The
 *          section/column export envelopes are bumped to format_version 2 to mark
 *          that styling now ships inside the template. Paired with framework 2.8.46.
 *
 * 1.4.83 - Page-Builder Templates: Section + Column import / export. Both
 *          template kinds get a per-row Export download icon and a
 *          top-of-list "Import…" button matching the Full Templates UI.
 *          On import, the inner JSON is validated against the
 *          component's shortcode type (`section` / `column`) — the same
 *          check the existing save handlers run — so a column file can't
 *          be smuggled into the Sections list and vice versa. The two
 *          new AJAX actions per component
 *          (`wp_ajax_fw_builder_templates_{section,column}_export` and
 *          `_import`) follow the existing capability-only gate these
 *          components use (no nonce — matches their save / load / delete
 *          handlers). Paired with framework 2.8.38 + builder ext 1.2.43.
 *
 * 1.4.79 - Drag-helper drift hunt round 2 (see framework 2.8.26). The
 *          1.4.78 diagnostic — disabling the three new section-sorter /
 *          section-like-factory admin assets — did NOT eliminate the
 *          cursor-vs-helper drift, so those files are not the cause.
 *          Restored their enqueues in
 *          `extensions/page-builder/includes/page-builder/class-fw-option-type-page-builder.php`.
 *          The page-builder sub-extension's `static/css/styles.css` now
 *          has its CURRENT-vs-OLD additions commented out (see
 *          page-builder 1.6.10): `border-radius: .25rem;` and
 *          `margin: .25rem;` on `.fw-option-type-builder.fw-option-type-page-builder
 *          .builder-item-type` — the latter being the prime suspect because
 *          `.builder-item-type` is the source element jQuery UI clones as
 *          the drag helper, and a non-zero margin on the source shifts the
 *          cursor-to-helper offset every time the helper crosses into a
 *          connected sortable (per-column `.builder-items` sortables).
 *
 * 1.4.78 - TEMPORARY DIAGNOSTIC for the residual page-builder drag-helper drift
 *          (see framework 2.8.25). The three admin enqueues added earlier this
 *          session in the page-builder option type
 *          (section-like-factory.js, section-sorter.js, section-sorter.css)
 *          are commented out so the user can verify whether disabling them
 *          eliminates the cursor-vs-helper drift seen when crossing columns.
 *          Sort Sections UI will be hidden from the page-builder header while
 *          this is active. The PHP registry / base classes stay loaded so
 *          saved [hero_section] markup keeps parsing. Restore in the next
 *          patch once we know which side the regression is on.
 *
 * 1.4.77 - Button Style now defaults to the first preset (Primary) and no longer
 *          offers a "None" option (allow_none => false on the picker) - a styleless
 *          button is rarely intended; use the Link preset for text-only. The default
 *          tracks whichever preset is listed first. Existing buttons saved without a
 *          style still render unchanged (bare .btn); the editor shows the picker
 *          placeholder so a style can be chosen. Needs framework 2.8.17.
 *
 * 1.4.76 - Added a Button Alignment option (Styling tab): Default / Left / Center /
 *          Right. The view wraps the button in a text-align div only when a non-
 *          default alignment is set (default and existing buttons stay wrapper-free).
 *          Inline text-align keeps it independent of Bootstrap version. No effect when
 *          Width is Full Width, as noted in the field description.
 *
 * 1.4.75 - Button shortcode Width is now a multi-picker (Select), so the Custom Width
 *          field only appears when "Custom" is chosen (previously it always showed).
 *          Saved shape is now width => [ mode => ''|w-100|custom, custom => [
 *          custom_width => {value,unit} ] ]; the view reads the nested value and keeps
 *          back-compat with older saves (flat string width + separate custom_width,
 *          and the legacy block value).
 *
 * 1.4.74 - Fixed the new Fill / Ripple / Split / Shade-sweep effects not animating
 *          (preview and live). They were built with background-image + background-size
 *          growth, which didn't render reliably on the .btn (Bootstrap drives the
 *          button background via CSS variables). Rebuilt them as translucent dark
 *          ::before overlays revealed by transform - the same proven technique as the
 *          other effects - so they now work on solid, outline AND gradient presets.
 *          The overlay sits above the background and dims the label slightly (.2) as
 *          the fill passes, which reads as the button filling.
 *
 * 1.4.73 - Added 13 more built-in button hover effects (ported from the demo set,
 *          adapted to be universal): Offset shadow, Liquid blob, Fill (slide right /
 *          slide up / from center / center vertical / diagonal), Ripple, Split wipe,
 *          Shade sweep, Border corners, Border lines-meet, and Neon glow - bringing
 *          the fixed menu to 35. Fills / ripple / split / sweep darken via a
 *          background-image overlay that sits behind the label (no markup change), so
 *          they work on solid and outline presets without assuming a color; they are
 *          intentional no-ops on gradient presets (which own background-image).
 *          Corners / lines-meet / neon follow the button's own color via currentColor;
 *          offset and blob are motion-only and work on any preset. Excluded the
 *          markup-dependent demo effects (label swap, icon slide-in/through) and
 *          gradient-shift / color-swap (they fight the preset system). Loaded from the
 *          shared hover-fx.css as before.
 *
 * 1.4.72 - Theme Settings → Buttons → Hover Animations rows now show a real primary
 *          button preview that plays the effect on hover. New admin_head emitter
 *          sc_emit_button_hover_animation_preview_css() replays each saved row's CSS
 *          with {{BTN}} -> .btnfx-preview-{id} and {{ANIM}} -> a per-id keyframes
 *          name (same scrub as the front-end generator), keyed by the box id like
 *          the Sizes preview. Needs framework 2.8.16 (which fixes the custom-animation
 *          CSS not generating).
 *
 * 1.4.71 - The Button shortcode's Hover Animation dropdown now also lists the user's
 *          Custom Hover Animations (Theme Settings to Buttons to Hover Animations) as
 *          `btnfx-c-{slug}` entries after the built-ins. sc_get_hover_animation_choices()
 *          appends them via the shared slug map, skipping empty entries; the generated
 *          CSS (from css-tokens) makes them preview in the grid and work on the front
 *          end. Needs framework 2.8.15.
 *
 * 1.4.70 - Button hover effects: fixed two that appeared broken, and added eight
 *          more. Glow pulse used a white halo that vanished on light backgrounds -
 *          it now pulses a soft two-tone halo AND a slight scale, so it reads on any
 *          background. Letter spacing did nothing when a preset set a font
 *          letter-spacing (emitted !important by css-tokens) - the hover value is
 *          now !important so it wins. New effects (all motion-only, preset-agnostic):
 *          Underline (center-out, uses the text colour), Skew, Rotate, Pop, Bounce,
 *          Float, Heartbeat, Shake - bringing the menu to 22. The disabled-button and
 *          reduce-motion guards now also cover ::after (for Underline).
 *
 * 1.4.69 - The Button shortcode's Hover Animation field now uses the dedicated
 *          `button-hover-animation` option type instead of button-style-picker — a
 *          dropdown with the effects in a 3-column grid of buttons that animate on
 *          hover. This fixes previews never animating (the shared picker's per-field
 *          effect CSS never enqueued, because option-type instances are singletons).
 *          The field passes its hover-fx.css URL via `fx_css`; the saved value is
 *          still a btnfx-* class appended to the button (view.php / hover-fx.css /
 *          static.php unchanged). Needs framework 2.8.14.
 *
 * 1.4.68 - Button Size picker previews now ride on a primary button
 *          (preview_base 'btn btn-primary'), so each size option shows a real
 *          coloured button at that size instead of a background-less .btn. Combined
 *          with framework 2.8.13, every Style/Size row now reads the preset name on
 *          a properly-styled, uniform-width preview button. Needs framework 2.8.13.
 *
 * 1.4.67 - The Button shortcode's Hover Animation field now passes its hover-fx.css
 *          URL to the picker via the new `demo_css` config, so the dropdown previews
 *          actually animate inside the page-builder options modal (previously the
 *          effect CSS only loaded with the rendered button). Needs framework 2.8.12.
 *
 * 1.4.66 - Button shortcode gained a Hover Animation field (Styling tab, under
 *          Button Size). It's a button-style-picker in demo_hover mode, so each
 *          option previews a real button that plays the effect on hover; the saved
 *          value is a CSS class (btnfx-*) appended to the button. The effects ship
 *          in a new static stylesheet (button/static/css/hover-fx.css, enqueued via
 *          static.php on front end + builder preview) and are MOTION-ONLY (transform
 *          / shadow / radius / text), so they layer over any button style — solid,
 *          outline, or gradient — without touching its colors, and the preset's own
 *          hover colors still apply. 14 effects: Lift, Grow, Shine, Glow, Ring, Long
 *          shadow, Pill morph, Letter spacing, Tilt, 3D push, Inset, Jelly, Wobble,
 *          Glitch. New sc_get_hover_animation_choices() helper supplies the list;
 *          disabled buttons and reduce-motion users get no animation. Needs
 *          framework 2.8.11 for the picker's demo_hover mode.
 *
 * 1.4.65 - Button shortcode Style and Size fields switched from plain <select>
 *          to the new `button-style-picker` option type — a dropdown that
 *          previews each choice as a real button (live colors / outline / size).
 *          Same saved value (btn-{slug}), so view.php is unchanged. The old
 *          select-tinting admin emitters (sc_emit_button_*_select_admin_css) now
 *          target selects that no longer exist and are harmless no-ops. Pairs
 *          with framework 2.8.02.
 *
 * 1.4.64 - Button Style dropdown now stores readable name-based class values
 *          (btn-primary, btn-primary-outline) instead of btn-{numeric-id}, via
 *          the shared unysonplus_button_preset_slug_map(). The option value, the
 *          generated CSS class and the dropdown color-preview all use the slug.
 *          Re-pick the Style on buttons saved before this. Pairs with framework
 *          2.7.164.
 *
 * 1.4.63 - sc_needs_wrapper(): no longer always-true. The color compact-picker
 *          atts are always a non-empty array even when unset, so the wrapper
 *          check tripped on every Text Block / Special Heading. Colors now use
 *          sc_normalize_color_value(); added an Animations-enabled check. A Text
 *          Block with no styling now renders unwrapped. Pairs with framework
 *          2.7.163.
 *
 * 1.4.62 - Text Block shortcode: restored the Styling tab (color / font size /
 *          spacing) that was removed in 1.4.57 by mistake. The view already
 *          renders unwrapped when no styling is set (sc_needs_wrapper), so the
 *          tab can stay. Pairs with framework 2.7.162.
 *
 * 1.4.61 - Button shortcode: icon centering fix that actually applies. The view
 *          adds a `has-icon` class to the button; CSS centers the icon via
 *          `.btn.has-icon` flex layout instead of a :has() selector (which
 *          no-op'd on some browsers, making the earlier 1.4.59/1.4.60 edits look
 *          ineffective). Pairs with framework 2.7.161.
 *
 * 1.4.60 - Button shortcode: icon vertical centering fix - icons inherit the
 *          button line-height (not line-height:1, which dropped them low in
 *          1.4.59) so icon + label baselines coincide. Pairs with framework
 *          2.7.160.
 *
 * 1.4.59 - Button shortcode: icons are now vertically centered cleanly. A button
 *          containing an icon lays out as an inline-flex row (align-items:center)
 *          with gap for icon/label spacing, replacing the slightly-low
 *          vertical-align approach. Pairs with framework 2.7.159.
 *
 * 1.4.58 - Button shortcode: the Styling-tab spacing field is now MARGIN only
 *          (was Margin & Padding). Its padding classes collided with the Size
 *          preset's padding on the same element; padding now belongs to the Size
 *          preset. Pairs with framework 2.7.158.
 *
 * 1.4.57 - Text Block shortcode: removed its Styling tab (color / font size /
 *          spacing). Content is styled in the WP editor; the separate styling
 *          layer was redundant. No view change (only wraps when a CSS ID/Class
 *          is set). Pairs with framework 2.7.157.
 *
 * 1.4.56 - Button shortcode: enqueue icon-v2 pack CSS on the front end when an
 *          icon is used (fixes Linecons/Entypo/Linearicons/Typicons/Unycon not
 *          showing); button stylesheet is now actually enqueued and normalizes
 *          icon sizing/line-height across packs (Dashicons no longer stuck at
 *          20px). The Style dropdown preview emitter was rewritten to read the
 *          nested button-preset states shape (so each option previews again).
 *          Pairs with framework 2.7.156.
 *
 * 1.4.55 - Button shortcode Styling tab: removed the redundant Outline Style
 *          picker and the Link/Label/Icon Color overrides (the Button Style
 *          preset now owns colors per state; outline presets are normal Style
 *          choices; icons inherit the text color). Added a Margin & Padding
 *          (spacing) field that auto-applies utility classes to the wrapper.
 *          Old saved outline/color atts are ignored gracefully. Pairs with
 *          framework 2.7.154.
 *
 * 1.4.54 - Button shortcode: replaced the binary "Full Width" switch with a
 *          "Button Width" select - Auto (fit content) / Full Width / Custom -
 *          backed by a Custom Width unit-input (px/%/rem/em/vw) emitted as an
 *          inline width. Back-compatible: buttons saved with the old `block`
 *          value still render full-width. Pairs with framework 2.7.153.
 *
 * 1.4.53 - Icon Box "Icon Badge" (Layout tab) converted from a select dropdown
 *          to an image-picker so users see an SVG thumbnail of each badge shape
 *          (None / Solid|Outline × Square|Rounded|Circle). Seven new SVGs in
 *          icon-box/static/img/badge/; choices built via
 *          fw_ext('shortcodes')->get_declared_URI(...) mirroring the
 *          image-content column-ratio picker. Choice keys/slugs are unchanged,
 *          and image-picker stores the plain slug (like select), so view.php
 *          and styles.css are untouched and existing saved boxes keep their
 *          badge. Hover tooltips carry the original text labels. Pairs with
 *          framework 2.7.138.
 *
 * 1.4.52 - Styling tab reorganized into option groups across all 24 shortcodes.
 *          Each tab_styling now wraps its colour presets + Font Size preset in
 *          a "Colors" group (`group_colors`) and its spacing field(s) in a
 *          "Spacings" group (`group_spacings`). Section's column-gap + padding
 *          controls go to the Spacings group; bg_color to Colors. The three
 *          shortcodes with non-colour/non-spacing styling fields keep them in a
 *          dedicated group: button → `group_options` (style/outline/size/
 *          block/state), image-content → `group_options` (image fit/radius/
 *          shadow), text-expander → `group_options` (toggle icon / initially
 *          open). `group` is a visual-only container in the framework
 *          (renders a `<div class="fw-backend-options-group">` with no value
 *          nesting), so all option keys remain flat — no view.php or storage
 *          changes, existing saved content renders identically. Pairs with
 *          framework 2.7.137.
 *
 * 1.4.51 - Icon Box: renamed "Icon Fill" → "Icon Badge" (the term covers both
 *          the solid and outline variants, where "fill" only fit the solid
 *          ones). Full rename across options.php (keys icon_fill → icon_badge,
 *          icon_fill_color → icon_badge_color; labels + descriptions),
 *          views/view.php (internal vars + emitted classes), and
 *          static/css/styles.css selectors (.icon-box__icon--has-fill →
 *          --has-badge, --fill-{variant} → --badge-{variant}). Choice values
 *          and the custom-icon SVG `fill` attributes are unchanged. A
 *          clearly-marked TEMP MIGRATION block in view.php falls back to the
 *          legacy icon_fill / icon_fill_color values so existing boxes keep
 *          their badge until re-saved (removable afterwards). Also updated a
 *          stale `icon_fill_color` mention in the sc_extract_styling_atts
 *          docblock (includes/shortcode-styling-helper.php) to icon_badge_color.
 *          Pairs with framework 2.7.136.
 *
 * 1.4.50 - Icon Box: added Icon / Title / Content alignment selects to the
 *          Layout tab. Each outputs a Bootstrap text utility class
 *          (text-start / text-center / text-end); the "Default" choice emits
 *          nothing so saved boxes render exactly as before. Icon alignment is
 *          only meaningful for the block layouts ("Icon above title" and
 *          "Icon between title and content"), as noted in the field help —
 *          inline / side positions lay the icon out with flexbox. View wraps
 *          the icon in a full-width `.icon-box__icon-align` block (top-title)
 *          or tags `.icon-box__divider` (between layout) so the inline-flex
 *          icon obeys text-align; title / content classes are appended to the
 *          respective elements. styles.css: removed `align-items: center` from
 *          the two block layouts (children now stretch full-width so their
 *          text-* classes win; default stays centered via inherited
 *          text-align), turned `.icon-box__divider` into a block, and added
 *          scoped `.icon-box__wrapper .text-{start,center,end}` fallbacks
 *          because the frontend grid CSS doesn't carry Bootstrap text
 *          utilities. Pairs with framework 2.7.135.
 *
 * 1.4.49 - Inlined every shortcode's Styling tab; removed the
 *          `sc_get_styling_fields()` aggregator. The aggregator bundled
 *          text_color / bg_color / font_size_preset / spacing into two
 *          `group` wrappers and only allowed per-shortcode tweaks through
 *          `skip` / `extras` / `compact_colors` args — awkward indirection
 *          for a tab that genuinely differs per shortcode. Each of the 20
 *          shortcodes that used it (text-block, code-block, widget-area,
 *          table, team-member, posts, map, media-image, media-video,
 *          column, accordion, calendar, call-to-action, divider, icon,
 *          icon-box, notification, special-heading, tabs, testimonials)
 *          now declares its Styling-tab `options` array literally in its
 *          own options.php, so the fields can be edited directly. The
 *          per-field builders (`sc_color_field_compact()`,
 *          `sc_font_size_field()`, the `'type' => 'spacing'` composite,
 *          `sc_styling_help_text()`) are kept and composed inline — they
 *          pull choices from the live palette, so expanding them would
 *          have duplicated the palette in every file.
 *          The two visual `group` wrappers (Typography & Colors / Spacing)
 *          are GONE — fields now sit flat directly under the tab. Unyson
 *          groups already flattened to top-level att keys, so saved values
 *          are unchanged and existing pages render identically; only the
 *          two section headers disappear from the editor.
 *          Also dropped the wrapper-level Text Color from `[special-heading]`
 *          (per request) — its Title Color + Subtitle Color already cover
 *          every visible text element. `sc_get_styling_fields()` itself is
 *          deleted from shortcode-styling-helper.php; `sc_styling_att_keys()`,
 *          `sc_apply_styling_classes()`, and `sc_needs_wrapper()` are
 *          untouched (filter-side, key-list driven). The 4 shortcodes that
 *          already hand-built their Styling tab (button, image-content,
 *          text-expander, section) were not affected.
 *
 * 1.4.48 - Fix: `[icon-box]` Icon Fill Color (Styling tab) now emits a
 *          utility class on the `.icon-box__icon` span for preset picks
 *          instead of an inline `style="background-color:#…"`. The
 *          previous behaviour — preserved from before the compact-
 *          picker migration — resolved every pick (preset OR custom) to
 *          a hex via `unysonplus_color_preset_slug_map()` and emitted
 *          inline style unconditionally. That looked correct in the
 *          preview but was strictly worse for theming (no `bg-{slug}` /
 *          `text-{slug}` class on the element means cascade overrides
 *          via stylesheets are impossible, and the dynamic-CSS preset
 *          machinery has nothing to hook onto). New split:
 *           - preset pick on a SOLID variant   → `bg-{slug}` class
 *           - preset pick on an OUTLINE variant → `border border-{slug}
 *             text-{slug}` classes (Bootstrap utilities — border-{slug}
 *             paints the ring, text-{slug} paints `currentColor` so the
 *             inner SVG / font-icon picks up the same tone)
 *           - custom-hex pick → inline style unchanged (no class can
 *             express an arbitrary hex):
 *               solid   → `background-color:#hex`
 *               outline → `border-color:#hex; color:#hex`
 *          Saved values unchanged. Existing icon-box instances with
 *          preset picks now render the utility class instead of the
 *          inline style — a behaviour change visible in the DOM but
 *          intentional (and the visible appearance is identical when
 *          the theme defines the utility class as expected).
 *
 * 1.4.47 - Bulk rollout of the `predefined-colors-color-picker-compact`
 *          option type to every remaining shortcode's Styling tab. After
 *          text-block (1.4.45) and icon-box (1.4.46) had proved the
 *          pattern, the rest of the catalogue follows the same recipe:
 *          a one-line `compact_colors => true` flag on
 *          `sc_get_styling_fields()` for the wrapper Text / Background
 *          Color fields, plus `sc_color_field()` → `sc_color_field_compact()`
 *          for every named per-element color in the `extras` array.
 *          Per-shortcode summary:
 *           - Options-only (no view edits): `[code-block]`, `[widget-area]`,
 *             `[table]`, `[team-member]`, `[posts]`, `[map]`, `[media-image]`,
 *             `[media-video]`, `[section]` (the inline `bg_color` field).
 *           - Options + view (also threads custom-hex inline styles onto
 *             inner elements via the new `sc_extract_styling_atts()`
 *             helper from 2.7.130): `[column]`, `[button]`, `[divider]`,
 *             `[icon]`, `[call-to-action]`, `[special-heading]`,
 *             `[notification]`, `[image-content]`, `[calendar]`, `[tabs]`,
 *             `[accordion]`, `[testimonials]`, `[text-expander]`.
 *          Saved values across every shortcode stay class-string compatible:
 *          the preset half of the new picker stores the same
 *          `text-{slug}` / `bg-{slug}` strings the legacy `<select>`
 *          produced, so existing instances render unchanged. Editors now
 *          get a custom color picker alongside the presets on every
 *          color field; the option type's `_render`/`_get_value_from_input`
 *          legacy-string back-compat shim coerces pre-migration string
 *          values into the new `{predefined, custom}` array on first load
 *          + save without manual data migration.
 *          Special cases:
 *           - `[accordion]` icon-state colors (icon_closed_color /
 *             icon_open_color) route through CSS custom properties on the
 *             wrapper. Refactored to use the picked hex directly when a
 *             custom-color is picked (skipping the `var(--color-{slug})`
 *             theme-palette lookup that only makes sense for preset slugs).
 *           - `[testimonials]` per-card colors (quote, author name, author
 *             job, site link) flow through `sc_render_card()` in
 *             `static.php` — extended to accept the new `*_color_style`
 *             args alongside the existing `*_color_class` args, both
 *             threaded into the same inner-element markup.
 *           - `[calendar]` background-color routes through scripts.js
 *             (applied to the dynamically-rendered calendar box). That
 *             pathway still only carries a class, not an inline style;
 *             custom-hex bg picks on calendar silently degrade — preset
 *             picks work as before.
 *           - `[text-expander]` Visible/Hidden colors are threaded into
 *             per-paragraph `<p>` tokens via a class-only helper; custom-
 *             hex picks for those two fields are accepted but not yet
 *             emitted onto the tokens. Preset picks continue to work
 *             unchanged. Tokenizer refactor deferred.
 *
 * 1.4.46 - `[icon-box]` Styling tab — every color field migrated to the new
 *          `predefined-colors-color-picker-compact` option type. Five
 *          fields in total: the wrapper-level Background Color (via the
 *          `compact_colors => true` flag on `sc_get_styling_fields()`),
 *          plus the four per-element pickers (`title_color`,
 *          `content_color`, `icon_color`, `icon_fill_color`) now built
 *          with `sc_color_field_compact()` directly. Editors get a
 *          compact preset dropdown + inline custom color picker on the
 *          same row for each field. Saved values stay class-string
 *          compatible — the preset half keeps the same `text-{slug}` /
 *          `bg-{slug}` shape the legacy `<select>` produced, so
 *          existing icon-box instances render unchanged.
 *          View-side updates:
 *           - Inner-element extractions (title / content / icon) now use
 *             the new `sc_extract_styling_atts()` helper, which returns
 *             both the class list AND any inline-style fragment, so a
 *             custom-hex pick actually paints the title / content / icon
 *             with an inline `color: …` style instead of silently
 *             dropping the custom half the way `sc_extract_styling_classes()`
 *             does.
 *           - `icon_fill_color` resolution refactored to accept both
 *             saved shapes (legacy string `'bg-primary'` OR new array
 *             `{predefined: 'bg-primary', custom: '#abc123'}`). When the
 *             user picks a custom hex it's used directly; otherwise the
 *             preset slug is looked up in
 *             `unysonplus_color_preset_slug_map()` as before. The
 *             resulting hex still gets emitted as inline
 *             `background-color` for solid fills / `border-color + color`
 *             for outline fills.
 *           - The icon's per-element Icon Color custom-hex (when used)
 *             and Icon Fill custom-hex (when used) are merged into a
 *             single inline `style="…"` on the icon span so we don't
 *             emit two `style` attributes on one tag.
 *
 * 1.4.45 - `[text-block]` Styling tab — Text Color and Background Color
 *          now use the new `predefined-colors-color-picker-compact`
 *          option type (compact preset dropdown + inline custom color
 *          picker) in place of the legacy plain `<select>`. Opted in
 *          via the new `compact_colors => true` flag on
 *          `sc_get_styling_fields()`. Saved values stay class-string
 *          compatible: the preset half stores `text-{slug}` /
 *          `bg-{slug}` exactly like the old select did, so existing
 *          text-block instances render unchanged. Editors get a custom
 *          color picker alongside the presets — picking a custom hex
 *          now emits an inline `style="color: …"` / `style="background:
 *          …"` on the wrapper instead of needing the Advanced tab's
 *          CSS Class field. The `sc_build_wrapper_attr` filter pathway
 *          (`sc_apply_styling_classes()`) handles both shapes via the
 *          new `sc_normalize_color_value()` helper, so the text-block
 *          view itself stays unchanged. First shortcode in the rollout
 *          — other shortcodes flip the same flag one at a time.
 *
 * 1.4.44 - Renamed `includes/shortccode-helpers.php` (double `c`) to the
 *          correctly-spelled `includes/shortcode-helpers.php`. Pure
 *          cosmetic — the file is loaded via the framework's
 *          `include_extension_directory_all_locations()` glob over
 *          `extensions/shortcodes/includes/*.php`, so no `require_once`
 *          / autoload / manifest entry referenced the typo'd filename
 *          and renaming changes zero runtime behavior. Function
 *          definitions inside (`sc_get_option()` and the deprecated
 *          `c_get_option()`) are byte-identical; every existing caller
 *          of `sc_get_option()` continues to resolve. Pairs with the
 *          framework-side bump documented in plugin manifest 2.7.128.
 *
 * 1.4.43 - `[icon-box]` gains an Icon Fill option (Layout tab) and an Icon
 *          Fill Color picker (Styling tab). Seven Icon Fill variants — None
 *          plus Solid / Outline × Square / Rounded / Circle — let editors
 *          wrap the icon in a coloured chip without resorting to a custom
 *          CSS class. The view normalises the picked colour preset slug
 *          (stripping the `bg-` prefix produced by
 *          `sc_color_field( kind=bg )`), looks up the hex via
 *          `unysonplus_color_preset_slug_map()`, and emits it as an inline
 *          style on the `.icon-box__icon` span — `background-color` for
 *          solid variants, `border-color` + `color` for outline variants
 *          (the latter so a font-icon / SVG with `stroke="currentColor"`
 *          picks up the ring tone instead of staying the default green).
 *          A new `sc_iconbox_render_icon_container()` parameter accepts a
 *          pre-built attribute fragment (with caller-side escaping) so the
 *          inline style can be threaded through without breaking the
 *          existing 3-arg call shape. Shape geometry ships in the icon-box's
 *          own static.css under `.icon-box__icon--has-fill` /
 *          `.icon-box__icon--fill-{variant}` modifier classes — no
 *          theme-side CSS needed.
 *
 * 1.4.42 - `[section]` Spacing & Style tab gains three new fields — Gap,
 *          Gap X (override), Gap Y (override) — letting editors override the
 *          site-wide Default Gap (Theme Settings → General → Spacing → Gaps)
 *          for every Bootstrap row inside that section. Fields are
 *          short-selects pulling from the new `sc_get_gap_select_choices()`
 *          helper added to `shortcode-styling-helper.php`, which reads
 *          `unysonplus_get_gap_scale()` so they stay in sync with the
 *          site-wide Gap Scale. Empty values inherit (per-axis X/Y inherit
 *          from the section's Gap; Gap inherits from Theme Settings'
 *          Default Gap; Theme Settings' Default Gap inheriting blank leaves
 *          Bootstrap's stock 1.5rem-horizontal / 0-vertical alone). The
 *          section view appends matching modifier classes
 *          (`section--gap-{slug}`, `section--gap-x-{slug}`,
 *          `section--gap-y-{slug}`) to its wrapper — the CSS rules that
 *          turn those into actual `--bs-gutter-x` / `--bs-gutter-y`
 *          overrides ship from `framework/includes/css-tokens.php`
 *          (plugin 2.7.120). The view sanitises the slug before
 *          appending so a tampered POST can't inject arbitrary class
 *          tokens.
 *
 * 1.4.41 - Pair with plugin 2.7.118's "make the spacing option type
 *          self-contained" refactor. The option type itself no longer
 *          calls into `sc_get_spacing_select_choices()` — it generates
 *          dropdown choices from its own internal scale and exposes the
 *          `fw_option_type_spacing_scale` filter as the override hook.
 *          `shortcode-styling-helper.php` now hooks that filter and
 *          returns `unysonplus_get_spacing_scale()` when available, so
 *          editing the scale in Theme Settings → General → Spacing still
 *          propagates to every Margin & Padding dropdown — but the
 *          coupling is now explicit and one-directional (helper → option
 *          type via filter), not the other way around.
 *          `sc_get_spacing_select_choices()` and `sc_spacing_field()` are
 *          unchanged — section's `padding_top` / `padding_bottom` and
 *          accordion's `item_spacing` keep using them.
 *
 * 1.4.40 - Fix `[column]` losing its spacing after the 1.4.39 / plugin-2.7.116
 *          switch to the composite `spacing` option type. Column is the only
 *          shortcode that pushes styling-tab classes onto its INNER div
 *          (the outer is the Bootstrap grid slot — only the width class
 *          belongs there), and it did that by listing the legacy flat keys
 *          in a `sc_extract_styling_classes()` call. Those keys no longer
 *          exist; the spacing now lives under one nested `$atts['spacing']`.
 *          Added `sc_extract_spacing_classes( &$atts )` to
 *          `shortcode-styling-helper.php` — a mirror of
 *          `sc_extract_styling_classes` that flattens the nested spacing
 *          att and unsets it from `$atts` so the wrapper-class filter
 *          doesn't re-apply the same classes to the outer column.
 *          `column/views/view.php` updated to use both helpers together
 *          (one for `bg_color`, one for spacing). All other shortcodes
 *          that use `sc_get_styling_fields()` were already correct — they
 *          put picks on the outer wrapper, and `sc_apply_styling_classes`
 *          already knows the nested shape.
 *
 * 1.4.39 - `sc_get_styling_fields()` now emits a single `spacing` composite
 *          option (the new option type added to the framework in plugin
 *          2.7.116) instead of two nested `group_margins` / `group_paddings`
 *          containers holding 10 individual short-select fields. The new
 *          widget renders a plus-cross layout (Margin on the left, Padding
 *          on the right, all-sides above each `+`) — the same dropdown
 *          choices and Bootstrap utility class output as before, but
 *          consolidated into one reusable control with a `mode` attribute
 *          and per-folder README. The wrapper-class filter
 *          `sc_apply_styling_classes` and `sc_needs_wrapper` learned to
 *          flatten the new nested `spacing` att, and both still honour the
 *          legacy flat keys (`margin`, `margin_top`, `padding_bottom`, …)
 *          — saved posts pre-dating this change continue to render their
 *          classes correctly. Two new helpers exposed for view-side use:
 *          `sc_flatten_spacing_value( $spacing )` returns the flat class
 *          list, and `sc_spacing_has_value( $spacing )` checks for any
 *          non-empty leaf (used by `sc_needs_wrapper` because `! empty()`
 *          on the default value tree is misleading — every slot is keyed
 *          but empty). `sc_spacing_field()` and `sc_get_spacing_select_choices()`
 *          stay in place for narrow single-slot callers (section's
 *          `padding_top` / `padding_bottom`, accordion's `item_spacing`)
 *          — those don't benefit from the plus-cross layout. The `extras`
 *          group keys `group_margins` and `group_paddings` are replaced by
 *          `group_spacing`; the legacy keys are unused by any shipping
 *          shortcode and the field-builder API documents the new key.
 *
 * 1.4.38 - `[section]` Styling tab trimmed to three fields: preset Background
 *          Color (`bg-{slug}`), Top Spacing (`pt-{n}`), Bottom Spacing
 *          (`pb-{n}`). The previous `sc_get_styling_fields()` set (text color,
 *          font size, all-sides + per-side margins and paddings) was noise
 *          for a page-level layout block — the Section Variant on the Layout
 *          tab already handles light/dark text and sections normally stack
 *          edge-to-edge without per-side margins. Tab renamed to "Spacing &
 *          Style". Field keys stay as the standard `bg_color` / `padding_top`
 *          / `padding_bottom` so saved values on existing sections continue
 *          to emit their classes via the `sc_apply_styling_classes` filter;
 *          removed-field atts (text_color, font_size_preset, margin*, padding,
 *          padding_start, padding_end) are silently ignored. The Layout tab's
 *          legacy Unyson `background_color` color-picker is untouched, with
 *          a new `help` attribute pointing editors toward Section Variant
 *          and the preset Background Color for theme-aware choices.
 *
 * 1.4.37 - `[section]` gains a Section Variant select (Default / Alt /
 *          Light / Dark) at the top of the Layout tab. Picking a non-Default
 *          option appends `section--{slug}` to the wrapper. CSS defaults
 *          ship in `section/static/css/styles.css`:
 *          alt = `#f7f7f7`, light = white bg + dark text, dark = `#1a1a1a`
 *          + light text + readable blue links. Every default is wrapped
 *          in a `var(--color-section-*, fallback)` lookup so themes can
 *          override the palette site-wide on `:root` without forking
 *          shortcode CSS. The Background Color picker still wins on top
 *          of any variant (inline style attribute beats class). Existing
 *          sections without a variant are unchanged.
 *
 *          Also restructured `section/options.php`: Layout and Bleed Layout
 *          tabs are now wrapped in `group_*` containers (matching the
 *          Advanced tab) and use modern `[]` array syntax throughout.
 *
 * 1.4.36 - `[accordion]` cascade interval tightened from 500 ms to 200 ms
 *          per item. Tighter sequential reveal that still reads as a
 *          cascade. Math: `base_delay + 0.2s × index`.
 *
 * 1.4.35 - `[accordion]` cascade fix: items were animating simultaneously
 *          because the delay was set via `--animate-delay` CSS variable
 *          which Animate.css v4 only honours through its
 *          `.animate__delay-Ns` utility classes (verified by grep against
 *          `static/css/animate.min.css`). Plain `.animate__animated`
 *          ignores the variable. Switched to setting `animation-delay`
 *          + `-webkit-animation-delay` directly inline on each
 *          `.accordion-item`, bypassing the variable entirely. Same
 *          cascade math (base + 0.5s × index), now actually applied.
 *          Also removed the "Stagger Item Reveal" switch + its pure-CSS
 *          keyframe (the cascade now happens automatically when the
 *          Animations tab is enabled, so the standalone switch was
 *          redundant).
 *
 * 1.4.34 - `[accordion]` cascades the Animations-tab effect across items
 *          automatically. When an entry animation is picked in the
 *          Animations tab, the view strips `sc-anim-pending` +
 *          `data-sc-anim` + `--animate-delay` off the wrapper and
 *          attaches them to each `.accordion-item` with a per-item
 *          `--animate-delay` of `(user delay) + 0.5s × index`. Each
 *          item triggers its own intersection-driven reveal via the
 *          shared `sc-animations.js`, producing a 500 ms cascade.
 *          The Stagger Item Reveal switch (pure-CSS reveal) is now
 *          gated to the case when no Animations effect is set — it
 *          would conflict with the cascade otherwise.
 *
 * 1.4.33 - `[column]` new "Full Height" switch in a new Layout tab.
 *          Adds Bootstrap `h-100` to the inner wrapper (consistent with
 *          1.4.32's routing) so styled cards stretch to the column's
 *          row-height — the standard equal-height-cards pattern. If
 *          Full Height is on but no other Styling pick is set, the
 *          inner div is force-created with just `h-100`.
 *
 */
