# ADR-013 — Every course is a notebook

- **Status:** Accepted
- **Date:** 2026-12-28
- **Context:** Release 3 UI work. Courses, plans, materials and discussions were white cards that looked alike: nothing told one subject from another at a glance, and the site had no look of its own.

## Decision

1. Every course is a **notebook** with its own colour, a technical drawing of its subject and a white label with its name. The colour comes from the id (`id % 8`), the drawing from the first rule of `App\Support\CourseCover` that matches the name.
2. The same notebook follows the course everywhere, in three sizes: cover (catalogue, course page, dashboard), tile (plans, materials, discussions) and chip (lists that mix several courses).
3. The colours live in `resources/scss/_covers.scss`; the soft and text shades, in both themes, are derived from them. People get their avatar colour from the same list.
4. Colour is never the only sign: the name of the course is always written next to it.
5. Squared paper lies only behind the main panel of a page, so it keeps its meaning.
6. The sections of the site have a notebook too, next to the page title: the icon of the menu and the colour of the guide. The progress of a plan has the colour of its course, and an empty list shows two blank sheets.
7. The emails and the picture shown when somebody shares the link are drawn with the same notebook. The styles of the emails are in `resources/views/vendor/mail/html/themes/recapp.css` and Laravel copies them into the tags when it sends, so no view holds an inline style, as `BladeViewSecurityTest` asks. An email uses `<x-mail::notebook>` and `$theme = 'recapp'`.

## Alternatives

- **A picture for each course:** 252 images to find, license and load, and none for a course added later.
- **A colour column on `courses`:** a migration and a form for a choice nobody has asked to make.
- **A colour for each degree program:** all the courses of a student would look the same.

## Consequences

- **Positive:** no migration, no image and no script; a new course has its notebook at once. White text on every colour and the derived shades passed the contrast audit in both themes.
- **Trade-off:** with eight colours two courses of the same student can share one: the drawing and the name tell them apart. Renaming a course can change its drawing, and the same course can have another colour in another database.
- **Trade-off:** `public/images/share.png` and `public/apple-touch-icon.png` are still pictures: if the covers or the logo change, they must be drawn again.
- A subject without a rule gets the generic drawing. New rules go in `CourseCover::SUBJECTS` (the first match wins) and in `CourseCoverTest`.
