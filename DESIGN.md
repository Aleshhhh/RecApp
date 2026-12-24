---
name: RecApp
description: Sober polytechnic active-learning system modeled on an Italian academic transcript and ledger (Libretto & Registro Accademico).
colors:
  bottle-green: "#0e3329"
  bottle-green-active: "#1d5a49"
  bottle-green-ink: "#edf5f2"
  bottle-green-muted: "#9bc0b4"
  bottle-green-accent: "#f2b454"
  archival-paper: "#f2f4f1"
  archival-subtle: "#e7ece8"
  folio-white: "#ffffff"
  deep-ink: "#111b18"
  slate-muted: "#475a53"
  hairline-rule: "#d2dcd6"
  hairline-strong: "#aebfb6"
  input-border: "#7b8f87"
  academic-emerald: "#0e5a45"
  academic-emerald-hover: "#094233"
  academic-emerald-soft: "#e1f0ea"
  academic-emerald-border: "#a8cebf"
  prussian-slate: "#1b4f7a"
  prussian-slate-soft: "#e4eff7"
  prussian-slate-border: "#b1cee4"
  pass-green: "#126347"
  pass-green-soft: "#def3ea"
  pass-green-border: "#99d1bb"
  exam-amber: "#924a0b"
  exam-amber-soft: "#fdf2e1"
  exam-amber-surface: "#fffbf3"
  exam-amber-border: "#e7c48b"
  fail-crimson: "#ad1f29"
  fail-crimson-hover: "#8b1720"
  fail-crimson-soft: "#fceaea"
  fail-crimson-border: "#eab3b7"
  study-dark-rail: "#081411"
  study-dark-ground: "#0d1513"
  study-dark-panel: "#131e1b"
  study-dark-emerald: "#34b88e"
  study-dark-ink: "#e8f0ec"
typography:
  display-editorial:
    fontFamily: "Literata, Georgia, serif"
    fontSize: "3.5rem"
    fontWeight: 600
    lineHeight: 1.08
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Source Sans 3, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.875rem"
    fontWeight: 700
    lineHeight: 1.2
    letterSpacing: "-0.02em"
  title:
    fontFamily: "Source Sans 3, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.3
    letterSpacing: "-0.015em"
  body:
    fontFamily: "Source Sans 3, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.45
    letterSpacing: "0em"
  label:
    fontFamily: "Source Sans 3, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.25
    letterSpacing: "0.04em"
  mono-data:
    fontFamily: "JetBrains Mono, ui-monospace, monospace"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.35
    letterSpacing: "0em"
    fontFeature: "'tnum' 1"
rounded:
  sm: "4px"
  md: "6px"
  lg: "8px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "20px"
  xl: "24px"
components:
  button-primary:
    backgroundColor: "{colors.academic-emerald}"
    textColor: "{colors.folio-white}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.academic-emerald-hover}"
  button-secondary:
    backgroundColor: "{colors.folio-white}"
    textColor: "{colors.deep-ink}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "44px"
  button-danger:
    backgroundColor: "{colors.fail-crimson}"
    textColor: "{colors.folio-white}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "44px"
  button-danger-hover:
    backgroundColor: "{colors.fail-crimson-hover}"
  pill-info:
    backgroundColor: "{colors.prussian-slate-soft}"
    textColor: "{colors.prussian-slate}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "2px 8px"
  pill-warning:
    backgroundColor: "{colors.exam-amber-soft}"
    textColor: "{colors.exam-amber}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "2px 8px"
  input-field:
    backgroundColor: "{colors.folio-white}"
    textColor: "{colors.deep-ink}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
    height: "44px"
  folio-panel:
    backgroundColor: "{colors.folio-white}"
    textColor: "{colors.deep-ink}"
    rounded: "{rounded.lg}"
    padding: "20px"
  nav-rail:
    backgroundColor: "{colors.bottle-green}"
    textColor: "{colors.bottle-green-ink}"
    width: "248px"
---

# Design System: RecApp

## Overview

**Creative North Star: "Libretto & Registro Accademico"**

RecApp serves Politecnico di Bari students through long daylight and evening exam-prep sessions, so the visual system treats the browser like an Italian polytechnic *Libretto & Registro Accademico* — calm archival bond paper framed by a deep bottle-green navigation rail, crisp single-pixel rules, and tabular exam-session strips. Every screen prioritizes scanability under exam pressure: headings come first, metadata sits cleanly below, and numerical indicators line up in tabular columns without decorative noise.

The identity deliberately rejects the generic purple-on-white SaaS dashboard template, puffy rounded card grids, pastel KPI tiles, and playful gamification ornament. Entry surfaces (landing and authentication) carry editorial warmth through Literata serif display headlines alongside a bottle-green specimen folio, while the authenticated workspace shifts to sober, high-legibility Source Sans 3 ergonomics backed by a coordinated low-glare pine-slate dark study theme (`html[data-theme='dark']`).

**Key Characteristics:**
- Archival bond-paper ground (`#f2f4f1`) paired with pure white reading sheets (`#ffffff`) and hairline rules (`#d2dcd6`) in light mode, inverted coherently to pine-slate (`#0d1513` / `#131e1b` / `#23352f`) in dark study mode.
- Committed collapsible bottle-green navigation rail (`#0e3329`, `248px` expanded / `72px` compact) with warm brass-amber active icon highlight (`#f2b454`).
- Three self-hosted variable font families (`Source Sans 3`, `Literata`, `JetBrains Mono`) with strict role separation between Operate prose, Persuade serif headlines, and tabular data tokens.
- Flat, architectural geometry (`4px`, `6px`, and `8px` radii) with zero drop shadows on standard workspace sheets and strict reservation of exam-call amber (`#924a0b`) for due Spaced Retrieval reviews and elective courses.

## Colors

A restrained botanical-archival palette rooted in bottle-green ink, cool paper neutrals, Prussian slate metadata, and disciplined semantic signals — mirrored across both light and dark study themes to maintain at least 4.5:1 text contrast.

### Primary
- **Bottle Green** (#0e3329): Persistent desktop navigation rail, mobile drawer ground, landing specimen folio, and authentication split panel.
- **Bottle Green Active** (#1d5a49): Active navigation link surface and brand seal fill inside the rail.
- **Academic Emerald** (#0e5a45): Primary action buttons, active scope toggles, focus outlines, inline navigation links, and default progress fills (brightens to `#34b88e` with `#071a14` contrast text in dark study mode).
- **Academic Emerald Hover** (#094233): Hover fill for primary actions in light mode (`#2aa07a` in dark mode).
- **Brass Rail Accent** (#f2b454): Active icon accent, wordmark period dot, and specimen highlights exclusively inside the dark bottle-green rail.

### Secondary
- **Prussian Slate** (#1b4f7a): Academic course codes (`INF-101`), open Q&A state, and the `Quesiti irrisolti` community callout register (`#7bb5e8` in dark mode).
- **Prussian Slate Soft** (#e4eff7): Subtle chip and unresolved-thread wash paired with `#b1cee4` borders (`#14283a` / `#264a69` in dark mode).

### Tertiary (Semantic Status)
- **Pass Green** (#126347): Passed quizzes (at or above the 75% threshold), completed study plans, resolved Q&A threads, unlocked badges, and enrolled status (`#4cd4a3` in dark mode).
- **Exam-Call Amber** (#924a0b): Strictly reserved for due Spaced Retrieval review alerts, the `Ripassi in scadenza` register cell, and elective course (`Esame a scelta`) badges (`#f2b454` with `#171005` ink on dark-mode solid buttons).
- **Fail Crimson** (#ad1f29): Failed quiz attempts, destructive action buttons, and form validation errors (`#f27b82` foreground and `#b92933` solid button fill in dark mode).

### Neutral
- **Archival Paper** (#f2f4f1): Main workspace canvas ground (`#0d1513` in dark mode).
- **Archival Subtle** (#e7ece8): Table hover tint, progress tracks, neutral chips, and subtle button hover wash (`#192622` in dark mode).
- **Folio White** (#ffffff): Reading panels, form inputs, topbar surface, and `Fascia Libretto & Appelli` strip (`#131e1b` in dark mode).
- **Deep Ink** (#111b18): Primary headings, body text, and table values (`#e8f0ec` in dark mode).
- **Slate Muted** (#475a53): Secondary descriptions, table column headers, inactive navigation text, and metadata prose (`#9bb0a7` in dark mode).
- **Hairline Rule** (#d2dcd6): Standard `1px` panel borders, section dividers, and table row rules (`#23352f` in dark mode).
- **Hairline Strong** (#aebfb6): Table header rules, quiz chart baseline, secondary button borders, and dashed 75% threshold line (`#365148` in dark mode).
- **Input Border** (#7b8f87): Higher-contrast `1px` outline for text fields, textareas, and selects (`#4f6d63` in dark mode).

### Named Rules
**The Exam-Call Amber Rule.** Amber (`#924a0b` light / `#f2b454` dark) signals only time-sensitive Spaced Retrieval reviews and elective courses (`Esame a scelta`). Never spend amber on level badges, unresolved community questions, format tags, or decorative highlights.

**The Hairline Ledger Rule.** Separate sibling entries, KPI cells, and table rows with single-pixel structural rules (`#d2dcd6`) inside one unified folio sheet instead of floating nested cards inside cards.

## Typography

**Display (Persuade):** `Literata` (self-hosted variable serif, weights 500–700, fallback `Georgia, serif`), used strictly on the landing hero/workflow headings, authentication split statement, and the `RECAPP.` wordmark to give institutional entry points calm print authority.

**Body & Workspace Display (Operate):** `Source Sans 3` (self-hosted variable humanist sans, weights 400–700, fallback `ui-sans-serif, system-ui, sans-serif`), delivering crisp legibility across dense study plans, Q&A threads, filter bars, tables, and Italian prose labels.

**Data & Codes:** `JetBrains Mono` (self-hosted variable monospace, weights 400–600, fallback `ui-monospace, monospace`), paired with `tabular-nums` for exact vertical alignment of scores, dates, percentages, course codes, CFU credits, and handles.

### Hierarchy
- **Display Editorial** (600, fluid `2.25rem–3.5rem`, line-height `1.08`, tracking `-0.025em`): Landing page hero `<h1>` and `2rem` auth split statement in `Literata`.
- **Headline** (700, `1.5rem–1.875rem`, line-height `1.2`, tracking `-0.02em`): Workspace page `<h1>` titles in `Source Sans 3` with balanced wrapping.
- **Title** (700, `1rem–1.125rem`, line-height `1.3`, tracking `-0.015em`): Section headers, course card titles, and plan headings; always placed first inside each row or card, ahead of metadata chips.
- **Body** (400–500, `0.875rem`, line-height `1.45`, measure `60–75ch`): Core workspace copy, descriptions, button text, and form controls.
- **Label** (600, `0.75rem`, line-height `1.25`, tracking `0.04em` uppercase on table headers and `0.1em` on rail group headers): Rail group headings, table column labels, and chip text.
- **Mono Data** (600, `0.75rem` inline / `1.5rem` inside KPI cells, `tabular-nums`): Course codes (`INF-101`), quiz percentages (`75%`), timestamps (`24/12/2026`), file sizes, ranks (`#01`), and `@username` handles.

### Named Rules
**The Mono-For-Data-Only Rule.** Wrap only machine or numeric tokens — course codes, CFU counts, dates, timestamps, percentages, ranks, sizes, and `@handle` strings — in `JetBrains Mono`. Keep surrounding Italian prose labels (`Media quiz`, `Streak`, `Immatricolazione`, `Ottenuto il`) in `Source Sans 3`.

## Layout

RecApp uses a fluid shell capped at `1480px` inside the authenticated workspace (`max-w-6xl` / `1152px` on the public landing page). Desktop (`≥1024px`) mounts a sticky left rail (`248px` expanded, collapsing to `72px` compact via Alpine store persisted in `localStorage`) next to a `60px` topbar (`64px` on the public landing header). Mobile (`<1024px`) swaps the rail for a native `<dialog>` slide-over (`min(86vw, 296px)`).

The workspace main padding scales cleanly from `16px` on phones to `28px` on tablets and `36px` on wide screens, with `24px` (`gap-6`) vertical rhythm between sections. On the dashboard, the 5-column *Fascia Libretto & Appelli* uses `grid-cols-2 sm:grid-cols-3 xl:grid-cols-5` divided by crisp rules, above a two-column split (`minmax(0, 1.85fr) minmax(320px, 1fr)` from `1110px` upward) pairing active syllabus rows with the quiz trend chart and upcoming reviews. Badge catalogs use `1 / 2 / 3` columns (`sm:grid-cols-2 lg:grid-cols-3`) with flex-column height locking (`mt-auto`) so every row shares a uniform progress-bar baseline.

## Elevation & Depth

Standard workspace surfaces are deliberately flat: separation comes from archival ground vs. folio-white surface contrast and single-pixel structural rules rather than ambient shadows. Elevation appears only where content truly floats over another layer — the landing page's dark specimen folio, the mobile navigation drawer, and modal dialogs.

**Shadow Vocabulary**
- **Workspace Sheet (`none`):** Flat `1px solid` border (`#d2dcd6` light / `#23352f` dark) on `#ffffff` / `#131e1b` ground.
- **Specimen Folio (`0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1)`):** Lifts the dark bottle-green illustrative study plan aside on the landing page.
- **Mobile Drawer / Modal (`0 25px 50px -12px rgb(0 0 0 / 0.25)`):** Separates native `<dialog>` overlays above a tinted backdrop (`55%` ink opacity).

## Shapes

RecApp favors architectural, book-trimmed corners over pill-shaped SaaS softness:
- **Chips & Progress Tracks (`4px` radius):** Rectangular academic status tags, course code badges, and `6px`-tall (`h-1.5`) progress bars.
- **Controls & Navigation Items (`6px` radius):** Buttons, text inputs, selects, textareas, avatars, brand seal, and active rail links.
- **Folio Panels & Strips (`8px` radius):** Outer reading sheets, *Fascia Libretto & Appelli*, callout registers, and landing specimen folio, with `overflow-hidden` clipping internal hairline dividers cleanly against the frame.

## Components

Every shared Blade primitive lives in `resources/views/components/ui/` or `resources/views/components/recapp/` and respects `BladeViewSecurityTest` (no inline styles, scripts, or unescaped markup; `@csrf` on every POST form; `data-safe-input` on inputs).

- **Buttons (`button.blade.php`):** Tactile `44px` minimum touch target, `6px` corners, `8px 16px` padding, semi-bold `14px` text with `150ms ease-out` color transitions. Variants: Primary (`#0e5a45` fill, `#ffffff` ink, hover `#094233`), Secondary (`#ffffff` fill, `#aebfb6` border, `#111b18` ink, hover emerald border & text), Subtle (transparent emerald text, `#e1f0ea` hover), Danger (`#ad1f29` solid fill, `#ffffff` ink, hover `#8b1720`), and Icon (`44×44px` muted hover tile). Disabled buttons drop to `60%` opacity with `not-allowed` cursor; focus uses a `2px solid` emerald outline offset `2px`.
- **Academic Pills (`pill.blade.php`):** Compact inline metadata flags (`4px` radius, `1px` tonal border, `2px 8px` padding, `12px` semi-bold). Tones map strictly to domain roles: `brand` (emerald), `info`/`blue` (Prussian slate), `success`/`teal` (pass green), `warning`/`orange` (exam-call amber — SR reviews and electives only), `danger` (crimson), `neutral`/`pink` (archival subtle).
- **Folio Panels (`panel.blade.php`):** Flat reading sheets (`8px` radius, `1px solid #d2dcd6`, `#ffffff` background in light / `#131e1b` in dark), housing hairline-divided rows (`divide-y`) without nested bordered boxes.
- **Inputs & Custom Inset Selects (`input.blade.php`, `select.blade.php`, `textarea.blade.php`, `password-field.blade.php`):** `44px` minimum height, `6px` radius, `#7b8f87` border darkening on hover and turning `#ad1f29` with `aria-invalid="true"` on validation error. Selects use `.recapp-select` (`appearance: none` with an inline data-URI chevron SVG pinned `12px` from the right edge and `40px` right padding, recolored automatically for dark mode).
- **Bottle-Green Navigation Rail (`sidebar.blade.php`):** `248px` sticky desktop rail (`72px` compact) anchored by the `RECAPP.` brand seal (`#1d5a49` square + `Literata` wordmark + `#f2b454` period dot), uppercase group headings (`WORKSPACE`, `ACCOUNT`), `44px` nav rows with `#1d5a49` active pill and `#f2b454` active icon, plus bottom help trigger, avatar row, and logout button.
- **Fascia Libretto & Appelli (Signature Component, `dashboard.blade.php`):** Unified 5-column horizontal registry strip (`8px` radius, `1px` rule, `divide-x` cells) replacing hero clipart and pastel KPI tiles. Each cell stacks a concise `12px` muted label over a `24px` tabular `JetBrains Mono` figure; the fifth cell switches to the `#fffbf3` exam-amber surface whenever Spaced Retrieval reviews are due.
- **Quiz Trend Chart with 75% Threshold Rule (`dashboard.blade.php`):** Pure CSS bar chart inside `Andamento quiz` with vertical bars capped at `max-w-14`, grounded flush on a `#aebfb6` baseline, colored Pass Green (`≥75%`) or Fail Crimson (`<75%`), and crossed by a dashed horizontal `.recapp-threshold-75` rule whose `75%` pill sits centered in the `40px` right gutter.

## Do's and Don'ts

### Do:
- **Do** lead every card, ledger row, and specimen block with its primary heading (`h2`/`h3`), placing course codes, CFU counts, and status pills beneath it.
- **Do** reserve Exam-Call Amber (`#924a0b` light / `#f2b454` dark) exclusively for due Spaced Retrieval reviews and elective course tags (`Esame a scelta`).
- **Do** restrict `JetBrains Mono` with `tabular-nums` strictly to numeric values, scores, dates, file sizes, course codes, and `@username` handles.
- **Do** verify every new token and component in both light archival paper mode and dark pine-slate study mode (`html[data-theme='dark']`) with ≥4.5:1 text contrast.
- **Do** keep all controls at least `44px` tall on touch screens and use `.recapp-select` for styled native `<select>` dropdowns.

### Don't:
- **Don't** reintroduce indigo/purple SaaS accents, gradient text, puffy `rounded-2xl`/`rounded-3xl` cards, or pastel KPI tile grids.
- **Don't** place eyebrow/kicker lines, numeric prefixes on non-sequential feature lists, or uppercase metadata chips above headings.
- **Don't** add colored left/top border stripes on rounded cards or nest bordered card boxes inside bordered folio panels.
- **Don't** inject inline `style="..."` attributes, `<script>` tags, `<style>` blocks, or unescaped `{!! !!}` output in Blade templates (enforced by `BladeViewSecurityTest`).
- **Don't** hardcode hex colors inside Blade views; always reference semantic Tailwind tokens from `resources/css/app.css`.
