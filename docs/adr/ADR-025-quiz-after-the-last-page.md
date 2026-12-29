# ADR-025 — The quiz comes after the last page of the PDF

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** A classmate saved page 67 of a PDF with 11 pages, and could do the quiz without finishing the file. Nobody counted the pages (`stored_files.page_count` was always empty), "Segna file come completato" worked from page 1, and the server asked only that the file was not locked before accepting a quiz.

## Decision

1. The server counts the pages with `pdfinfo` (Poppler, added to the Docker image) the first time a plan opens the file, and keeps the number in `stored_files.page_count`.
2. A page beyond the end is refused.
3. A file is completed only when the page reached is the last one. The student still writes the page by hand.
4. The quiz of a file opens when the file is completed. After completing it the student stays there, on the quiz, instead of moving to the next file. The next file is unlocked anyway: the quiz does not hold it back, and the index says "Quiz da fare" until it is passed.
5. Who wrote the plan can still correct its questions without studying the file.

## Alternatives

- **A PHP library to read the PDF:** the free ones do not open every PDF made after 2003 (compressed cross-references), or load the whole file in memory (up to 100 MB).
- **Count at upload:** the files already there would need a second way to be counted. Counting at the first opening is one way for all.
- **A PDF viewer of our own (PDF.js) that follows the reading:** the only way to know the page without asking the student, but a new viewer to build and keep for computers and phones.

## Consequences

- **Positive:** points for a file and for its quiz need the whole file, and the page saved always exists.
- **Trade-off:** the page is still the word of the student: who writes the last number without reading is believed.
- **Trade-off:** a PDF that is damaged, closed with a password, stops `pdfinfo` (15 seconds at most) or declares more than 10,000 pages cannot be counted. It is stored as 0 and keeps the old behaviour, with no limit, so that nobody gets stuck.
- **Trade-off:** the Docker image must be built again (`node scripts/dev.mjs up`). With an old image the plans stop with `pdfinfo: not found`.
- **Trade-off:** the tests on GitHub run without `pdfinfo`. The one that counts real PDFs is skipped there, and runs in the container with `node scripts/dev.mjs check`.
- **Existing data:** files and quizzes already done keep their state. A page saved beyond the end is shown as the last one.
