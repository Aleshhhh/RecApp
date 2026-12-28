# ADR-011 — Badges as 3D enamel pins

- **Status:** Accepted. Point 2 changed by ADR-014: the live models are also in the pages.
- **Date:** 2026-12-27
- **Context:** Release 3 UI work. The 13 badges were the same outline icon in a coloured square: nothing told an easy badge from a hard one, or made it worth winning.

## Decision

1. Every badge is an enamel pin with its own shape, drawn in code in `resources/js/badges/pins.js` and extruded with **three.js** (MIT). The metal tells how hard it is to win, the enamel what it is for; a pin not won yet is bare metal.
2. Pages show **photographs** of the models (`public/images/badges`, 39 WebP files, about 320 KB in all). The live model is loaded only when a badge is opened, as a separate chunk: pages that only list badges load no 3D code.
3. The photographs are taken by `node scripts/photograph-badges.mjs` from the same scene used on the site, so model and picture match.
4. `/badges#<slug>` opens a badge: it can be linked from the profile and from the notice shown when it is won, and the browser's back button closes it.

## Alternatives

- **Live 3D everywhere:** browsers allow about 16 WebGL contexts per page, and a list would need the 3D code (about 160 KB compressed) on every visit.
- **Pictures only:** no dependency, but the badge cannot be turned, and the engraving on the back (name and date) would be lost.
- **Ready-made models:** none matches the 13 badges, and each brings its own licence.

## Consequences

- **Positive:** without WebGL the photograph stays, with a line that says why. With "reduce motion" the pin does not spin.
- **Trade-off:** a new badge needs a drawing in `pins.js` and new photographs. Until then it shows its `icon_key`; `BadgePinsTest` fails for a badge of the seeder without a drawing.
