---
name: Legazpi GAD Data Repository
description: House Glass look for the City of Legazpi GAD Data Repository demo. A calm grey room, white cards on soft shadows, monochrome chrome, one acid accent.
colors:
  primary: "#0f1113"
  canvas: "#e9e9e7"
  surface: "#ffffff"
  ink: "#0f1113"
  ink-2: "#5d6166"
  ink-3: "#9a9ea4"
  on-ink: "#ffffff"
  accent: "#d9f24a"
  male: "#0f1113"
  female: "#8a8e94"
  non-binary: "#d9f24a"
  chart-track: "#ebebe9"
  mesh-a-1: "#3f4a10"
  mesh-a-2: "#8fa61c"
  mesh-a-3: "#d9f24a"
typography:
  display:
    fontFamily: Outfit
    fontSize: 60px
    fontWeight: 300
    lineHeight: 1.04
    letterSpacing: -0.04em
  headline:
    fontFamily: Outfit
    fontSize: 30px
    fontWeight: 400
    lineHeight: 1.15
    letterSpacing: -0.03em
  figure:
    fontFamily: Outfit
    fontSize: 44px
    fontWeight: 300
    lineHeight: 1
    letterSpacing: -0.04em
  title:
    fontFamily: Outfit
    fontSize: 18px
    fontWeight: 500
  body:
    fontFamily: Outfit
    fontSize: 15px
    fontWeight: 400
    lineHeight: 1.5
  label:
    fontFamily: Outfit
    fontSize: 13px
    fontWeight: 400
rounded:
  panel: 40px
  object: 32px
  card: 28px
  tile: 18px
  pill: 999px
spacing:
  xs: 4px
  sm: 8px
  md: 12px
  lg: 16px
  xl: 24px
  xxl: 32px
  xxxl: 48px
components:
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.on-ink}"
    rounded: "{rounded.pill}"
    height: 44px
    padding: 10px
  button-outline:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.pill}"
    height: 44px
    padding: 10px
  card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.card}"
    padding: 24px
  chip-sample:
    backgroundColor: "{colors.accent}"
    textColor: "{colors.ink}"
    rounded: "{rounded.pill}"
    padding: 6px
  object-tile:
    backgroundColor: "{colors.mesh-a-1}"
    textColor: "{colors.on-ink}"
    rounded: "{rounded.card}"
    padding: 22px
---

# Legazpi GAD Data Repository

## Overview

The team's GAD system wears House Glass, the house default for app and web UI: a neutral light-grey room, white cards that float on one soft shadow, monochrome chrome and a single acid accent used only for small chips and dots. The look was approved as a preview canvas on 2026-12-14 ("PREVIEW look with the House Glass lime accent"). Nothing about the information architecture changed: the same seven pages, the same nav labels, the same class and id names the JavaScript uses.

## Colors

- **Canvas** `#e9e9e7` is the ground, with one faint white haze at the top. No coloured blooms.
- **Surface** `#ffffff` carries every card. **Ink** `#0f1113` is text, the primary button and the active avatar. **Ink-2** `#5d6166` is for labels (6.1:1 on white); **ink-3** is decorative only.
- **Accent** `#d9f24a` appears only as the "Sample data" chip, the status dot and the non-binary series. Ink always sits on it. It is never a fill on a card, panel or button.
- **Olive mesh** (`mesh-a-*`) is the only gradient: the login hero and the total-count tile on the dashboard. At most one per screen. Text on it is white on the dark olive part and is checked at 4.5:1.
- **Sex series** are data, not status: male ink, female grey `#8a8e94` (3.4:1 on white), non-binary lime with a 1 px ink outline (lime alone fails 3:1). Legends always print the word. `styles.css` is the only source; `app.js` reads `--male`, `--female`, `--nb`, `--chart-track`, `--ink`, `--ink-2` at render time.
- Status is shape and words, never a hue: a filled dot, a ring, a square and a half dot stand for imported, validated, rejected and in-progress.

## Typography

Outfit, self-hosted as a variable woff2 (SIL OFL 1.1, `assets/fonts/OFL.txt`), weights 300 to 600. Hero figures are weight 300 with -0.04em tracking and tabular numbers. Page titles are weight 400. Labels are 13px sentence case in ink-2. There are no caps eyebrows.

## Layout

Full width. A 272px labelled sidebar from 900px up (raised white row for the current page, `data-nav` on every link); below 900px the same sidebar is a glass slide-out drawer with a scrim, closed by a tap outside or Escape. The top bar holds the page title and the chips: the data driver ("SQLite demo data (JSON)" or "MySQL repository"), the "Sample data — changes may reset" chip on the JSON demo only (checked on a live MySQL stack: no reset chip, nothing disabled), and the date. Cards in a row share one height; tables scroll inside their card. The spacing base is 4px.

## Elevation & Depth

One depth strategy: `--shadow-card`. Cards have no border. The object tile uses `--shadow-object`. The mobile drawer and modal sheets add a larger soft shadow and a blurred scrim, with solid fallbacks for `prefers-reduced-transparency`.

## Shapes

Panel 40, object 32, card 28, tile 18, pill 999. Buttons, chips, selects and the search field are pills; text inputs are 16px; modals are 40px panels (a bottom sheet on phones).

## Motion & Micro-interaction

Cards rise 8px and fade in over 520ms with a 40ms stagger; the drawer and sheets slide with the same curve (`cubic-bezier(.2,.8,.2,1)`). Hover effects apply to fine pointers only. Under `prefers-reduced-motion` every animation and transition collapses to about 0ms.

## Components

- **Buttons**: one ink pill primary per card, white pills for everything else, an ink-outline pill for destructive actions. 44px target on touch for nav rows, the drawer toggle and the login form; the compact filter fields (year, event, sector and role selects, search inputs) are 40px and the repository Search and Reset pills are about 38px (see Known gaps). Press scales to .97.
- **Bar charts**: the label and value columns are sized from the card width (about 7.5px per character, capped), so labels ellipsize inside the card at 390px and the value stays whole; the full name is in the table beside or below. Nothing passes the card edge.
- **Cards and KPI tiles**: white, 28px, light 300-weight figures; the dashboard's first tile is the olive object tile.
- **Tables**: hairline rows inside a white card, header in ink-2 sentence case, numbers right-aligned and tabular.
- **Toasts**: an ink pill top-right; errors carry a white "!" mark, successes a lime dot.
- **Demo lock**: on the JSON demo the account and bulk-data controls are disabled and captioned "Disabled in the demo".
- **DRRM**: the active event card is the one dark work panel on its page.

## Do's and Don'ts

- Do keep colour rare: ink on white, the accent small.
- Do keep every class and id the JavaScript uses.
- Don't put a border and a shadow on one card, use a hue for status, add a second gradient to a screen, or set a caps eyebrow over a heading.
- Don't load fonts or images from another origin.

## Known gaps

Found by the final QA pass at HEAD c8ecc47 and left as they are, since QA changes no app code:

- Touch targets: compact selects and search inputs at 390px are 40px high, the repository Search and Reset pills about 38px, and the DRRM "only affected" checkbox 18px. The target above is 44px.
- The repository filter row cuts its own text at 1440px: the keyword placeholder reads "Barangay, indicato", and the category and sub-category selects read "All Categories (0" and "All Sub-Categorie".
- The report-module select in Reports cuts "(All Modules)" at the chevron.
- On a failed dashboard fetch the cards stay on their loading placeholders ("Loading records…") under the error toast. That is the original behaviour.
- `reports.php` still prints the seed admin's real-looking name in the "Noted by" signature line. It is the team's markup, not part of the restyle, and it needs a decision before the public demo.
