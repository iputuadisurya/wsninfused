---
version: alpha
name: Shopify Polaris
description: "White canvas (#FFFFFF) design system built for merchants who run their businesses from this interface eight hours a day. Shopify Green (#008060) is reserved for primary actions and positive states — everything else yields to data density, predictable form layouts, and zero-surprise interactions. The restraint is the design."

colors:
  primary: "#008060"
  on-primary: "#FFFFFF"
  primary-hover: "#00A47C"
  ink: "#202223"
  ink-muted: "#6D7175"
  canvas: "#FFFFFF"
  canvas-subdued: "#F6F6F7"
  surface-1: "#FFFFFF"
  surface-2: "#F6F6F7"
  border: "#C9CCCF"
  border-subdued: "#E4E5E7"
  status-active: "#008060"
  status-draft: "#6D7175"
  status-archived: "#C9CCCF"
  critical: "#D82C0D"
  warning: "#FFC453"
  highlight: "#5BCDDA"

typography:
  display:
    fontFamily: "Inter, -apple-system, BlinkMacSystemFont, sans-serif"
    fontSize: 26px
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: -0.01em
  body:
    fontFamily: "Inter, -apple-system, BlinkMacSystemFont, sans-serif"
    fontSize: 14px
    fontWeight: 400
    lineHeight: 1.6
    letterSpacing: 0em

spacing:
  base: 4px
  scale: [4, 8, 12, 16, 20, 24, 32, 40, 48, 64]

radius:
  sm: 4px
  md: 8px
  lg: 12px
  pill: 9999px

shadows:
  card: "0 1px 3px rgba(63,63,68,0.15), 0 0 0 1px rgba(63,63,68,0.05)"
  elevated: "0 4px 16px rgba(63,63,68,0.15)"

motion:
  duration-fast: 100ms
  duration-base: 200ms
  easing: cubic-bezier(0.4, 0, 0.2, 1)
---

## Rationale

**Merchants work here, they don't browse here** — Polaris is engineered for sustained professional use. A merchant opening their Shopify admin at 8 a.m. is not seeking inspiration — they are checking overnight orders, updating inventory, reviewing fulfillment queues, and processing refunds. The white canvas and restrained color palette eliminate cognitive load. There are no decorative gradients, no hero imagery, no ambient motion. Every design decision is optimized for the task at hand, not the first impression.

**Predictability over personality** — Shopify serves merchants ranging from first-time Etsy competitors to enterprise retailers processing thousands of orders per minute. A consistent, boring interface is a feature. When a merchant learns that the primary action button is always green and always sits in the top-right of a card, that pattern holds true whether they're on the Orders page, the Inventory page, or a third-party app built with Polaris. Predictability compounds into trust over hundreds of daily interactions.

**Data density without clutter** — The 14px base font size and tight 4px grid enable rich data tables — the backbone of merchant workflows. Order lists, product catalogs, and customer records pack substantial information without feeling cramped, because every spacing decision is deliberate: 4px between inline elements, 16px between form fields, 24px between card sections. The system communicates hierarchy through spacing and weight alone, not color.

**Token-first, scalable to thousands of surfaces** — Polaris publishes a complete CSS custom property token system (`--p-color-bg`, `--p-color-text-critical`, `--p-space-4`, etc.) because Shopify's platform extends to thousands of third-party apps in the App Store. Every merchant-facing app using Polaris tokens automatically inherits theme changes and stays visually coherent — a technical investment with enormous UX dividends at ecosystem scale.

## 1. Visual Theme & Atmosphere
Polaris presents a white professional workspace. The canvas is pure #FFFFFF with a very light gray (#F6F6F7) used for page backgrounds behind cards, creating the subtle card-surface distinction that merchants rely on to parse layout. There is no dark mode in the main Polaris system — merchants need accurate color representation for product imagery, and consistent light conditions matter for photo-intensive workflows.

Cards are the primary layout unit: white surface, 8px radius, a 1px border at #E4E5E7 and a subtle box-shadow. Every page section is a card. Navigation is a persistent left sidebar on desktop, dark navy (#1A1A1A) to create a stable wayfinding anchor against the white content area.

## 2. Color System
**Canvas and surface**:
- Page background: #F6F6F7 — off-white, prevents harsh full-white on large monitors
- Card surface: #FFFFFF — pure white for content areas
- Border: #C9CCCF — medium gray for card edges and input outlines
- Border subdued: #E4E5E7 — lighter, for internal card dividers

**Primary action**:
- Shopify Green: #008060 — used exclusively for primary buttons and active status badges
- Hover: #00A47C — brightens on interaction to confirm intent

**Text**:
- Default ink: #202223 — near-black, not pure black; softer on white backgrounds
- Subdued: #6D7175 — secondary labels, help text, placeholder text

**Status badges** (pill-shaped, used throughout merchant data):
- Active: #008060 background (or green text on light green tint)
- Draft: #6D7175 — neutral gray
- Archived: #C9CCCF — desaturated gray

**Semantic**:
- Critical/error: #D82C0D — destructive actions, error states, fraud alerts
- Warning: #FFC453 — inventory warnings, payment holds
- Highlight/info: #5BCDDA — informational callouts

## 3. Typography
Polaris uses Inter — a typeface engineered for screen legibility. At 14px body and 13px for dense table data, Inter maintains legibility at the sizes Polaris requires. The typeface's consistent character width at small sizes prevents the optical inconsistency that plagues many professional admin interfaces.

Display headings (page titles, section headers): 20–26px, weight 700, letter-spacing -0.01em. These headings are landmarks, not decoration — the merchant's eye uses them to orient within a complex admin.

Label text in forms: 14px, weight 600. Form labels must read as clearly distinct from their input values even when the two are vertically adjacent with only 4px spacing.

Monospace is used in one specific context: order numbers, SKUs, and API keys — any value where character-level accuracy matters for scanning and copying.

## 4. Components & Patterns
**Data table**:
- Striped or bordered rows, sortable column headers with directional chevrons
- Bulk action checkbox column (leftmost) — selecting rows reveals a sticky action bar at the bottom with "Archive", "Delete", "Tag" etc.
- Inline status badges (Active / Draft / Archived)
- Pagination controls at the bottom; row count selector (25 / 50 / 100)

**Card with section header**:
- White card with a section title in 14px 600-weight text, a horizontal rule, and the content below
- Optional "Edit" link in the header right — secondary link style (#2C6ECB), never a button

**Form layout**:
- Full-width inputs on mobile, 50% / 33% grid on desktop for related fields
- Inline validation error text in #D82C0D below the affected input
- Required fields indicated by "(required)" text suffix, never by an asterisk

**Page header**:
- Breadcrumb navigation above title for deep pages (Orders > #1001)
- Primary action button (green) top-right; secondary actions in a "More actions" dropdown

**Status badge component**:
- Pill shape, 4px radius, 12px font size, padding 4px 8px
- Uses semantic color tokens: `--p-color-bg-success-subdued` + `--p-color-text-success`
- Never uses raw hex values directly in components

**Index filter bar**:
- Persistent filter pills above data tables
- "Add filter" dropdown with search
- Saved views as tabs above the filter bar (All, Open, Closed, etc.)

## 5. Spacing & Layout
The 4px base grid runs throughout Polaris. Internal card padding is 16px (4 × 4px). Between sections within a card: 24px. Between cards on a page: 16px. The sidebar navigation width is fixed at 240px.

Form fields stack at 16px vertical gap. Related fields sit in a 12px-gap horizontal grid. Page content area has a max-width of 800px for single-column forms (to prevent overly wide input fields) and extends to full width for data tables.

The layout is primarily a centered content column with the persistent left nav. No right sidebar exists in the core admin — any contextual help uses slide-in panels from the right.

## 6. Motion & Interaction
Polaris motion is functional, not expressive. Interaction feedback is immediate (100ms) to prevent merchants from double-clicking. State transitions (loading spinners, skeleton screens) are 200ms.

Toast notifications slide in from the bottom-right at 200ms and auto-dismiss after 5 seconds. They do not animate out dramatically — they fade (opacity 0) over 100ms.

Dropdown menus open at 100ms with a short upward translate. Modals fade in at 200ms. There are no bouncy easings, no spring physics, no sequenced entrance animations. The motion vocabulary communicates "responsive and reliable."

Skeleton loading states use a subtle shimmer animation on gray placeholder blocks — 1.5s linear cycle. This prevents layout shift and signals that content is loading without being distracting.

## Accessibility

### Contrast Ratios
- **#202223 text on #FFFFFF canvas**: 17.2:1 — passes AAA
- **#6D7175 subdued text on #FFFFFF**: 5.7:1 — passes AA
- **#FFFFFF on #008060 primary button**: 4.6:1 — passes AA
- **#FFFFFF on #D82C0D critical**: 5.1:1 — passes AA
- **#202223 on #F6F6F7 subdued background**: 16.1:1 — passes AAA

### Minimum Requirements
- **Touch targets**: 44×44px minimum for all interactive controls
- **Focus indicator**: 2px solid #005BD3 outline with 2px offset — visible against both white and card surfaces
- **Form labels**: always visible; never placeholder-as-label pattern
- **Error messages**: text description below the field, never color-only indication

### Motion
- Respects `prefers-reduced-motion`: yes — all transition durations collapse to 0ms
- Skeleton shimmer animation paused under reduced-motion preference

### Notes
- Shopify Green (#008060) on white achieves 4.6:1, passing AA but not AAA — acceptable for large button text (18px+ or 14px bold)
- Status badge tints (subdued green/yellow/red backgrounds with matching text) must be tested at each combination — the tint backgrounds are very light and text contrast must meet 4.5:1
- The left navigation (dark background #1A1A1A) needs white or light-gray (#E4E5E7) text — verify all nav item states including hover and active
