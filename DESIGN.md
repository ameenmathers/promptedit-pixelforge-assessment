---
name: Stillframe
description: A calm image workspace with estimates and traceable charges.
colors:
  rail: "#243c38"
  ink: "#18302d"
  muted: "#52665f"
  line: "#d3dfd9"
  accent: "#315c4e"
  paper: "#fff"
  workspace: "#f0f5f3"
  accent-hover: "#244638"
  accent-active: "#1b382d"
  focus: "#6c9c87"
  field-border: "#bacdc2"
  nav-active: "#37564b"
  nav-text: "#d3e2da"
  rail-text: "#e8f0ec"
  image-surface: "#e1ebe5"
  passive: "#d7e6df"
  success-bg: "#dcecdf"
  success-text: "#255233"
  failure-bg: "#f5e2dd"
  failure-text: "#8c3726"
  pending-bg: "#f3eacb"
  pending-text: "#66501c"
  field-error: "#a22d26"
typography:
  headline:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "29px"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.035em"
  title:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "18px"
    fontWeight: 700
    lineHeight: 1.4
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "12px"
    fontWeight: 650
    lineHeight: 1.6
  control:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "13px"
    fontWeight: 400
    lineHeight: 1.5
  action:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "13px"
    fontWeight: 650
    lineHeight: 1.6
  support:
    fontFamily: "Manrope Variable, sans-serif"
    fontSize: "12px"
    fontWeight: 400
    lineHeight: 1.6
rounded:
  tag: "4px"
  control: "7px"
  action: "8px"
  image: "10px"
spacing:
  xs: "7px"
  sm: "8px"
  field: "12px"
  md: "16px"
  action: "20px"
  section: "24px"
  lg: "28px"
  xl: "32px"
  workspace: "36px"
  page: "42px"
components:
  button-primary:
    backgroundColor: "{colors.accent}"
    textColor: "{colors.paper}"
    typography: "{typography.action}"
    rounded: "{rounded.action}"
    padding: "11px 20px"
  button-primary-hover:
    backgroundColor: "{colors.accent-hover}"
  button-primary-active:
    backgroundColor: "{colors.accent-active}"
  button-text:
    backgroundColor: "transparent"
    textColor: "{colors.accent}"
    typography: "{typography.label}"
    padding: "0"
  input:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    typography: "{typography.control}"
    rounded: "{rounded.control}"
    padding: "11px 12px"
    width: "100%"
  nav-item:
    textColor: "{colors.nav-text}"
    rounded: "{rounded.control}"
    padding: "11px 13px"
  nav-item-active:
    backgroundColor: "{colors.nav-active}"
    textColor: "{colors.paper}"
  status-success:
    backgroundColor: "{colors.success-bg}"
    textColor: "{colors.success-text}"
    rounded: "{rounded.tag}"
    padding: "3px 7px"
  status-pending:
    backgroundColor: "{colors.pending-bg}"
    textColor: "{colors.pending-text}"
    rounded: "{rounded.tag}"
    padding: "3px 7px"
  status-failed:
    backgroundColor: "{colors.failure-bg}"
    textColor: "{colors.failure-text}"
    rounded: "{rounded.tag}"
    padding: "3px 7px"
  image-surface:
    backgroundColor: "{colors.image-surface}"
    rounded: "{rounded.image}"
  estimate:
    textColor: "{colors.ink}"
    padding: "21px 0"
---

# Design System: Stillframe

## Overview

**Creative North Star: "Exhibition index"**

Exhibition index is the implemented metaphor: a dark green navigation edge, a cool pale working field, and images presented with captions and accounting details. Manrope, fine separators and standard controls keep the generation task direct. Depth comes from contrasting surfaces rather than simulated physical material.

This records the current code, not an approved brand identity. Grounded candidate 5, Exhibition index, was assigned by concept seed a9b2b624 and used as a reversible default after an unanswered optional preference. No user approval or standing visual preference is implied.

Evidence: extracted from `resources/css/app.css`, `resources/js/app.js`, `Components/AppShell.vue`, and the Studio, Auth and Report Vue pages, with the History extension checked against `Pages/History.vue`, `Components/HistoryTable.vue`, `Components/GenerationPreview.vue`, `Pages/Demo.vue` and `useGenerations.js`. `.impeccable/review/finish-review.md` clears only the earlier scored documentation provenance fix. The History extension adds `.impeccable/review/history-desktop-final.jpg` (1440 × 1581) and `history-mobile-final.jpg` (390 × 1823): synthetic records totaling 13 rows, with two loaded provider sample thumbnails. `.impeccable/review/history-finish-review.md` clears the scored image-containment fix only; the captures show complete portrait and landscape compositions. They do not establish new provider generations or billing activity, or blanket finish approval for History, Studio, Demo or Report. Asynchronous transitions, authentication and the revised Studio, Demo and Report remain outside rendered-finish clearance. No chosen-world quality board, hero or approved raster comp was supplied. This documentation adds no visual approval.

**Key Characteristics:**

- Dark green shell with a pale green working field.
- Quiet Manrope hierarchy and tabular money.
- Flat surfaces, fine rules and gently rounded controls.
- Estimates beside the action; charges stay with their result.

## Colors

The palette combines restrained forest greens with cool neutral greens. Frontmatter values are normative; descriptive names below explain use.

### Primary

- **Forest action** (`accent`): Generate image, report action, text actions and loading progress. Hover and active deepen the same green.
- **Deep green rail** (`rail`): navigation and the authentication introduction.
- **Rail selection** (`nav-active`): active and hovered navigation links.

### Neutral

- **Cool working field** (`workspace`): the application ground.
- **White field** (`paper`): inputs and primary-action text.
- **Green ink** (`ink`): primary reading text; **muted green** (`muted`): supporting labels and descriptions.
- **Fine green rule** (`line`): section, estimate, cost and table separators.
- **Field outline** (`field-border`) and **focus green** (`focus`): control boundaries and keyboard focus.
- **Pale image field** (`image-surface`) and **passive green** (`passive`): image placeholder and pagination selection.
- **Rail text** (`rail-text`, `nav-text`): light text against the dark shell.

Success, pending and failure pairs are semantic status colors, not additional decorative accents. Status badges also spell out their state. Inline validation uses the field-error tone. Banner colors have contextual variations in the source; do not replace them with a decorative color scale.

**The Working Color Rule.** Use the green accent for actions and navigation; reserve amber and red status fills for meaningful state.

## Typography

**Display and Body Font:** self-hosted Manrope Variable, with sans-serif fallback. The font is imported through `@fontsource-variable/manrope` in the application entry.

The operational hierarchy is a quiet grotesk with tight headings and modest labels. It has no decorative display face. Frontmatter records the reused desktop roles; responsive overrides and source-only roles are described here rather than promoted into global primitives.

- **Headline:** main page heading, reduced to (26px) at the narrower layout breakpoints.
- **Title:** section headings, including composer, history and report groups.
- **Body:** default application text.
- **Label / control / action:** compact, visible field labels and native controls, with medium weight on actions.
- **Support:** muted supporting text. The current implementation also contains smaller financial captions and status text (10–11px). The History captures show its compact labels and notes, but the review cleared only image containment; these sizes remain implementation observations, not a recommended minimum for new screens.
- Authentication has a source-only introduction heading (54px, weight 550, line-height 1.15) that reduces at the tablet breakpoint and disappears with its supporting introduction on mobile. It is specific to that surface.

**The Accounting Type Rule.** Use tabular numerals for balance, estimate, charge and report values. Preserve the full monetary value supplied by the formatter.

## Layout

The desktop shell uses a sticky full-height rail (208px) and a flexible main area with maximum width (1580px). Main padding is (36px 42px 20px). A header divider separates title and demo balance from the work area. The Studio workspace has a composer track (`minmax(280px, 340px)`) beside the latest result, separated by a rule and a gap (36px). The latest preview is source-defined at maximum width (620px), with a (4:3) image field. These measurements describe this surface, not a mandatory layout for every future screen; the revised Studio has not received rendered-finish clearance.

History is a separate navigation destination with a full-width paginated table, rather than the Studio result grid. Its toolbar places the total beside visible Status and Rows per page controls. The table preserves column width inside a horizontal scroll wrapper (minimum width 1060px, reduced to 1000px on mobile). At widths up to (650px), the toolbar and pagination stack, while the two filter fields share the available width. The mobile capture shows the table within its scroll region rather than compressed into the viewport. Legacy result-grid breakpoints remain in the stylesheet; they are not the History table's density rules.

At (1150px), main padding and workspace gap tighten. At (850px), the rail becomes a horizontal header and account detail is hidden. At (650px), navigation wraps into its own row, page header and balance stack, the composer/latest result become one column, and the dividing rule moves beneath the composer. Mobile main side padding is (18px). The reviewed empty workspace fits the mobile viewport; that evidence does not cover revised Studio result captions.

Source-only report tables scroll within a wrapper rather than compressing monetary columns. Mobile report actions span the width and reconciliation totals stack. Authentication switches from two columns to a compact brand header and centered form.

## Elevation & Depth

**The Flat Surface Rule.** Separate working areas with tonal surfaces, whitespace and fine rules. The implementation has no box shadows.

The rail supplies structural contrast; white fields and tinted image surfaces create local grouping. The empty-history motif is two simple outlined rectangles. It is interface geometry rather than an image asset.

Motion is limited to background state transitions (0.16s) and a circular in-progress marker (1.2s linear rotation). Reduced-motion preference removes animations and transitions. There is no launch animation.

## Shapes

Controls have gently rounded corners; buttons are slightly rounder, image surfaces rounder again, and status tags tighter. The frontmatter records those roles. Result articles remain unboxed: an image field, caption and cost rows rather than a padded enclosing card. Images use `object-fit: contain` and clipped rounded image surfaces. History thumbnails also preserve the whole composition within a fixed square field (64px), using the existing control corner treatment (7px). Circular brand dot, avatar and progress marker are local silhouettes, not a universal control shape.

Fine one-pixel borders define fields, section boundaries and table rows. Focus uses an outside outline (3px) with offset (3px), rather than a shadow.

## Components

### Buttons

Primary actions use Forest action, white text, a compact rounded shape and minimum height (45px). Hover and active deepen the background; transition duration is (0.16s). Disabled buttons use reduced opacity (0.55) and a not-allowed cursor. Text actions are underlined with an offset (4px); text-button hover darkens the foreground. All retain the global keyboard outline.

### Inputs / Fields

White fields use a fine green outline, control corners and internal padding from the input token. Textareas resize vertically; labels remain visible above controls and inline errors sit below. Native selects retain their semantics, with room on the right for the indicator. The focus ring is shared across inputs, selects, textareas, links, buttons and summaries.

### Navigation

Rail links use muted light green text, a softly rounded hit area and a green fill for both active and hover states. At the compact header breakpoint they become a horizontal row; at the mobile breakpoint they wrap below the wordmark. Signed-in users have Create images and History destinations. Assessment examples links to the public read-only view; Spend report is conditional on admin status. The History desktop/mobile captures show its filled active link within this incumbent shell. Preserve visible link names.

### History table

Fine rules and a lightly tinted header organize image and prompt, created time, status, settings, estimate, final charge and details. Text columns align left; monetary columns align right and preserve complete tabular values without wrapping. Prompt text may wrap, with a contained thumbnail beside it. Unavailable images retain a Failed, Expired or Pending placeholder, keeping the accounting row available.

Friendly scenario labels sit beneath the prompt as small outlined, muted tags; they describe assessment cases rather than replace the semantic status badge. Reuse prompt and native Token usage disclosure sit in the details column. The same table is source-defined for Assessment examples without reuse actions; that page remains outside rendered-finish clearance.

The scroll wrapper is keyboard focusable and names horizontal scrolling in its accessible label. A range summary sits below the table beside Previous, Page N of N and Next navigation. Unavailable directions render as disabled text, while the current page is identified semantically. Rows per page offers 10, 25 and 50. Preserve this pagination and scrolling model when extending History; the captures establish its rendered arrangement, while the review verdict remains limited to the containment fix.

### Status tags

Source-defined badges combine text with green for success, amber for in-progress states and red for failure. They are informational, not clickable chips. Pending placeholders add a circular marker; failed and expired results retain explanatory text. These populated states are source-supported, not visually approved.

### Image results

Source-defined latest-result articles keep the preview, status, prompt, parameters, estimate and charge together. Images are contained rather than cropped. Prompts are limited to three lines in the result caption; the underlying prompt remains the image alternative text. Reuse/open actions follow the financial detail. Full-cost strings may wrap. The revised Studio result requires visual verification before extending its current small-caption treatment; History uses the distinct table pattern above.

### Estimate

Fine rules bracket the estimate, with its total aligned against the label. Expected range and reservation information sit beneath. The main action follows immediately. A parameter change clears the prior estimate, waits (550ms), and replaces it inline; polite live-region semantics announce changes. This behavior is supported by source, while static captures establish only the visible quote.

### Empty history

A restrained outlined-frame motif precedes a short title and explanatory text. It sits in an unboxed region with minimum height (420px), reduced to (280px) on mobile. Desktop/mobile captures support this presentation.

### Reports and notices

Reports use fine row separators, lightly tinted headers, right-aligned numeric columns and tabular figures. Notices and error banners use semantic tonal fills with readable text. Report, validation, disconnected, expired-image and asynchronous states exist in source; their rendered finish is outside the captured review.

## Do's and Don'ts

### Do:

- **Do** keep the current dark rail and pale workspace relationship when extending this implementation.
- **Do** keep labels visible and preserve semantic buttons, links, selects and textareas.
- **Do** keep the estimate beside Generate image and preserve estimated and final costs under each result.
- **Do** keep a visible keyboard focus ring and respect reduced motion.
- **Do** verify populated history, asynchronous states, authentication and reports in the browser before treating their source patterns as visually reviewed.

### Don't:

- **Don't** describe the assigned Exhibition index default as a user-approved preference.
- **Don't** use status color as the only way to communicate a generation state.
- **Don't** crop generated images to fill a square; preserve the implemented contain treatment.
- **Don't** turn source-only dense caption sizing into a universal legibility standard.
- **Don't** infer approval of uncaptured states from the reviewed empty workspace.
