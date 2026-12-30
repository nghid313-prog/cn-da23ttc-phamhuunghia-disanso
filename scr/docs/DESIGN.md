---
name: Digital Heritage Archive
colors:
  surface: '#1b110f'
  surface-dim: '#1b110f'
  surface-bright: '#433634'
  surface-container-lowest: '#150c0a'
  surface-container-low: '#241917'
  surface-container: '#281d1b'
  surface-container-high: '#332725'
  surface-container-highest: '#3f322f'
  on-surface: '#f3deda'
  on-surface-variant: '#dec0ba'
  inverse-surface: '#f3deda'
  inverse-on-surface: '#3a2e2b'
  outline: '#a58b86'
  outline-variant: '#57423e'
  surface-tint: '#ffb4a6'
  primary: '#ffb4a6'
  on-primary: '#640d03'
  primary-container: '#9e3827'
  on-primary-container: '#ffc4b9'
  inverse-primary: '#a43c2b'
  secondary: '#ffb871'
  on-secondary: '#4a2800'
  secondary-container: '#764401'
  on-secondary-container: '#fbb46c'
  tertiary: '#89d1e4'
  on-tertiary: '#00363f'
  tertiary-container: '#006373'
  on-tertiary-container: '#94ddef'
  error: '#ffb4ab'
  on-error: '#690005'
  error-container: '#93000a'
  on-error-container: '#ffdad6'
  primary-fixed: '#ffdad4'
  primary-fixed-dim: '#ffb4a6'
  on-primary-fixed: '#3f0300'
  on-primary-fixed-variant: '#832516'
  secondary-fixed: '#ffdcbe'
  secondary-fixed-dim: '#ffb871'
  on-secondary-fixed: '#2d1600'
  on-secondary-fixed-variant: '#6a3c00'
  tertiary-fixed: '#a8edff'
  tertiary-fixed-dim: '#89d1e4'
  on-tertiary-fixed: '#001f26'
  on-tertiary-fixed-variant: '#004e5b'
  background: '#1b110f'
  on-background: '#f3deda'
  surface-variant: '#3f322f'
typography:
  headline-lg:
    fontFamily: Newsreader
    fontSize: 38px
    fontWeight: '500'
    lineHeight: 48px
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  margin: 2.5rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2.5rem
---

## Brand & Style

This design system establishes an authentic, institutional-grade editorial archive for the documentation, preservation, and curation of Vietnamese ethnic minority cultural heritage. The aesthetic fuses archival scholarship with high-craft editorial publishing: deliberate, dignified, and tactile.

Key brand values:
- **Reverence and Authenticity:** The interface acts as a silent gallery frame, deferring entirely to the textiles, oral histories, musical artifacts, and visual traditions of minority communities.
- **Editorial Clarity:** Generous whitespace, calculated typographic cadence, and restrained ornamentation replace synthetic gloss, aggressive gradients, and gimmicky transitions.
- **Archival Tactility:** Visual weight mirrors natural materials—fine rice paper, aged parchment, raw hemp weave, and earth pigments (lacquer terracotta, kiln-baked ochre).

Design style: Contemporary Archival Editorial. Built on precision grid systems, whisper-thin hairline boundaries, subtle document-grade micro-details (metadata stamps, accession numbering, field recording indicators), and zero gratuitous decoration.

## Colors

The palette derives from physical preservation media and organic Vietnamese mineral dyes, optimized here for a dark mode archival experience. 

### Core Palette
- **Canvas / Background (`#1F1F1F`):** Deep charcoal archival ground, offering high contrast and reduced eye strain for deep nighttime research and prolonged reading.
- **Surface / Cards (`#2A2A2A`):** Dark parchment cardstock, layered with subtle borders.
- **Primary Accent (`#9E3827`):** Earthy lacquer terracotta red (*đỏ đất truyền thống*). Used for primary calls-to-action, key active markers, and highlighted heritage classifications.
- **Secondary Accent (`#B87A38`):** Warm bronze and kiln ochre gold (*vàng đồng gốm*). Applied to curatorial badges, temporal tags, and secondary metadata markers.
- **Tertiary Accent (`#3E5C52`):** Forest indigo / highland pine green. Reserved for geographic classifications, ecological contexts, and field-recording markers.

### Neutrals & Dividers
- **Text Primary (`#F3F0EF`):** Soft warm white ink, avoiding stark harsh white for an aged, comfortable editorial feel.
- **Text Secondary (`#CBC5C2`):** Muted light gray for secondary metadata, captions, and curatorial annotations.
- **Text Tertiary / Muted (`#9C9790`):** Archival stamp tone for catalog IDs, footnotes, and timestamps.
- **Borders & Rules (`#424242`):** Hairline boundary tone, evoking delicate dark-room folios and preserved institutional binders.

## Typography

The typographic hierarchy juxtaposes the intellectual grace of **Newsreader** (used for high-level editorial headers, lead quotes, curatorial statements, and artifact titles) with the modern, native Vietnamese rendering fidelity of **Be Vietnam Pro** (for structural subheadings, UI controls, dense archival registries, and long-form research reading).

Rules for implementation:
- **Newsreader** headers should emphasize natural italic forms for indigenous native designations, oral poetry, or traditional idioms (e.g., *Hơmon*, *Khan*, *Then*).
- **Be Vietnam Pro** body copy maintains an optimal 60–75 character measure with balanced line-height to ensure frictionless legibility across multi-paragraph oral histories and research essays.
- **Label Caps** are strictly set in uppercase with `0.08em` tracking for accession metadata (e.g., `MÃ TƯ LIỆU: HM-2024-08`, `NGÀNH NGHỆ THUẬT`).

## Layout & Spacing

The layout is anchored to a maximum content container of **1200px**, framed by intentional, unhurried negative space that rejects high-density enterprise dashboard patterns in favor of museum catalog discipline.

### Grid & Canvas Structure
- **Desktop (>= 1024px):** 12-column grid, max-width `1200px`, centered with `2.5rem` (`40px`) outer margin and `1.5rem` (`24px`) gutters.
- **Tablet (768px - 1023px):** 8-column grid with `2rem` (`32px`) margin and `1.25rem` (`20px`) gutters.
- **Mobile (<= 767px):** 4-column fluid grid with `1.25rem` (`20px`) outer safety margin and `1rem` (`16px`) gutters.

### Vertical Cadence
- Standard editorial rhythm maintains **60px to 100px** (`space-2xl` to `space-3xl`) vertical spacing between major historical thematic modules.
- Within modular artifact cards and index blocks, internal padding respects a compact `1.25rem` to `1.5rem` hierarchy to maintain structural cohesion.

## Elevation & Depth

This design system leverages dark-surface tonal layering and delicate hairline boundaries rather than synthetic drop shadows to communicate depth in dark mode.

### Surfaces & Layers
- **Base Canvas:** `#1F1F1F` (deep archival dark ground).
- **Raised Card Layer:** `#2A2A2A` resting directly on the canvas, bounded by a 1px solid hairline border of `#424242`.
- **Card Shadow / Glow:** Subtly diffused ambient darkness or minimal elevation highlights to separate layered elements cleanly in low light.
- **Hover State:** Elevation lifts subtly without dramatic scaling with the border transitioning to `#5E5E5E`.
- **Modal / Floating Drawer Layer:** Elevated dark archival sheet with high-contrast borders and full `#000000/50` neutral backdrop curtain.

## Shapes

The shape system leverages subtle, deliberate geometric softening (`roundedness: 2`, standard radius `10px–12px`) evoking hand-trimmed archival folios, smooth lacquer panels, and natural ceramics. 

Shape hierarchy:
- **Cards & Enclosures:** `10px` to `12px` border radius (`rounded-lg`).
- **Interactive Buttons & Inputs:** `8px` border radius for a clean, tailored tactile footprint.
- **Taxonomy Tags & Status Badges:** Fully rounded pill silhouette (`9999px`) to create clear differentiation between rectangular content enclosures and contextual metadata tags.
- **Media Containers:** `8px` to `10px` radius with an inner protective frame to anchor vintage historical photography and field scans.

## Components

### Buttons
- **Primary Button:** Background `#9E3827`, text `#FFFFFF`, border `none`. Height `44px`, padding `0 20px`, border-radius `8px`, font-size `14px`, font-weight `600`. Hover state transitions to `#B54330`. Active state reaches `#822D1F`. Focus ring: `2px solid #9E3827` offset by `2px #1F1F1F`.
- **Secondary Button:** Background transparent, text `#F3F0EF`, border `1px solid #424242`. Hover transitions to background `#2A2A2A` and border `#F3F0EF`.
- **Tertiary / Text Button:** Background transparent, text `#C25442`, font-weight `600`, subtle arrow icon indicator with an underline on hover.

### Badges & Category Chips
- **Curatorial Badges:** Pill-shaped (`rounded-full`), height `24px`, padding `0 10px`, font size `11px`, font weight `600`, uppercase letter spacing `0.05em`.
  - Terracotta Accent: Background `rgba(158, 56, 39, 0.2)`, text `#E0725F`.
  - Ochre Accent: Background `rgba(184, 122, 56, 0.2)`, text `#D99C59`.
  - Sage/Indigo Accent: Background `rgba(62, 92, 82, 0.25)`, text `#8AB5A5`.
- **Filter Chips:** Height `32px`, border-radius `9999px`, background `#2A2A2A`, border `1px solid #424242`, text `#CBC5C2`. Selected state: background `#F3F0EF`, text `#1F1F1F`, border `#F3F0EF`.

### Cards & Artifact Folios
- **Structure:** Surface `#2A2A2A`, border `1px solid #424242`, border-radius `12px`, padding `1.25rem` to `1.5rem`.
- **Media Header:** Aspect ratio 4:3 or 16:10 with object-cover image, muted border-bottom `1px solid #383838`.
- **Header Elements:** Accession code and ethnic group pill badge aligned top.
- **Content:** Title in `Newsreader` (20px–22px), followed by short excerpt in `Be Vietnam Pro` body-sm (`#CBC5C2`), and a bottom metadata strip (location, date collected, media format tag).

### Form Inputs & Search Fields
- **Search & Filter Input:** Height `44px`, background `#2A2A2A`, border `1px solid #424242`, border-radius `8px`, padding `0 16px`, placeholder color `#9C9790`. Focus: border color `#9E3827` without colored drop-glows; clean outline ring of `2px rgba(158, 56, 39, 0.25)`.

### Selection Controls
- **Checkboxes & Radios:** `18px` square/circle, border `1.5px solid #5E5E5E`, background `#2A2A2A`. Selected state fills with `#9E3827` featuring a crisp white SVG check/dot.

### Specialty Cultural Components
- **Audio / Oral Storytelling Player Bar:** Subtle pinned or embedded player with a terracotta scrubber bar, minimalist monochrome play/pause button, ethnic dialect transcription toggle, and timestamp in `metadata-mono`.
- **Provenance / Field Notes Accordion:** Bordered by top/bottom hairline `#424242`, header styled in `Newsreader` italic with a subtle rotational indicator, opening to reveal informant name, recording village, GPS coordinates, and historical context notes.