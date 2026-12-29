# ADR-024 — Study plans hold PDF files only

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** A plan could contain Word, PowerPoint and image files, but the player reads only PDF. The others were downloaded and read elsewhere: no page saved, no reading time, a step marked as completed on trust.

## Decision

A new plan accepts only PDF materials. The editor does not offer the others and the server refuses them. The catalogue of materials and the discussions still accept every format of the project.

## Alternatives

- **Convert the files to PDF on the server:** one more service to install and keep (LibreOffice), and pages that do not always look like the original.
- **Keep the download:** two ways of reading, one of which the server cannot follow.

## Consequences

- **Positive:** every step of a plan is read in the same way, with the page saved.
- **Trade-off:** who has a Word file must export it as PDF and upload that one.
