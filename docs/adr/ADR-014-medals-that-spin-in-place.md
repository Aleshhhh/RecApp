# ADR-014 — Medals that spin in place

- **Status:** Accepted
- **Date:** 2026-12-28
- **Changes:** ADR-011, point 2 (live models only in the dialog)
- **Context:** The badges of ADR-011 were liked, but they turned only in their dialog, half a turn at a time, and they were thin pins with a plain back. The request was a more modern 3D, to be spun by hand, choosing the technique after reading what the web says about it.

## Options

Sizes measured on 2026-12-28 on the published packages, compressed with gzip (1 KB = 1000 bytes).

| Technique | Weight | Verdict |
| --- | --- | --- |
| **three.js, one WebGL context for the page** | 163 KB, once | **Chosen.** Real light on real shapes, the drawings stay code, the engraving is made for each student. |
| `<model-viewer>` 4.4.0 | 289 KB, plus one model file per badge and per state | It contains three.js: more weight, for camera and AR controls we do not need. |
| three.js WebGPU renderer | its file weighs 288 KB instead of 134 KB | The manual calls it "still in an experimental state" and WebGLRenderer "the recommended choice for pure WebGL 2 applications" [1]. |
| Spline | runtime plus scenes made in its editor | The models would live in an external service, not in the repository. |
| Rive, dotLottie | 1.1 MB, 0.5 MB with their WebAssembly | Flat drawings: they cannot turn. |
| CSS 3D transforms | nothing | A photograph that turns is a sheet of paper: no thickness, and the light does not move on the metal. |
| Frames photographed in advance | about 10 KB each: 36 frames for 26 medals are 9 MB | Fixed light, no engraving. |

## Decision

1. The pins become **medals**: a thick body, enamel shaded from light to dark, a holographic metal for the hardest badge, and a back with its own enamel and a plate that carries the badge, the student's name and the date. On a badge not won yet the plate says how far it is.
2. A photograph marked `live` turns into its medal **where it is** (board, profile, home, notice of a badge just won): it looks at the mouse, a drag turns it, a flick spins it and it always stops on a face. A click still opens the badge.
3. **One WebGL context** draws every medal and each frame is copied to an ordinary canvas. The three.js manual counts about 8 contexts before the browser drops the oldest one, notes that contexts cannot share resources, and says of this method that "there is no limit on how you can composite each separate area" [2].
4. A medal is drawn **only while it moves**: drawing without need "wastes the user's battery" [3].
5. The code is fetched when the browser is idle and a badge is on the screen, never in advance if the browser asks to save data. Preparing the lights holds the page once, for about 0.2 seconds, while nobody is touching it; the shaders are compiled in the background.
6. **Accessibility:** WCAG 2.5.7 asks for a way that needs no dragging [4]: the dialog keeps its button "Guarda il retro". With "reduce motion" nothing spins by itself (WCAG 2.3.3 [5]). Moving a finger up and down still scrolls the page.

## Consequences

- **Positive:** no new dependency. Without WebGL the photographs stay, and the dialog says why.
- **Trade-off:** the pages with live badges fetch 163 KB of 3D code the first time, then it comes from the cache. The photographs must be taken again after changing a drawing (`node scripts/photograph-badges.mjs`).

## Sources

1. https://threejs.org/manual/pages/webgpurenderer.html
2. https://threejs.org/manual/pages/multiple-scenes.html
3. https://threejs.org/manual/pages/rendering-on-demand.html
4. https://www.w3.org/WAI/WCAG22/Understanding/dragging-movements
5. https://www.w3.org/WAI/WCAG22/Understanding/animation-from-interactions.html
6. https://threejs.org/docs/pages/MeshPhysicalMaterial.html (clearcoat and iridescence, whose "hue varies depending on the viewing angle")
7. https://vercel.com/blog/building-an-interactive-3d-event-badge-with-react-three-fiber (a badge to drag, built on three.js, that "rewards the user")
