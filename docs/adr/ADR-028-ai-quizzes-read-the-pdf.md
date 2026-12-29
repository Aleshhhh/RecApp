# ADR-028 — The AI reads the PDF before writing a quiz

- **Status:** Accepted
- **Date:** 2026-12-29
- **Extends:** ADR-006 point 4 (OpenAI-compatible generator)
- **Context:** The team asked for a better system prompt. The prompt was not the main problem: the model received only title, course, type, description and notes of the material, never its text, so it invented general questions on the topic. The old prompt also said nothing about what makes a good question.

## Decision

1. **The text of the PDF goes with the request.** `FileStorageContract::pageTexts` reads it with `pdftotext`, from the same Poppler package that counts the pages (ADR-025), and each page carries its number, so an explanation can say which page to read again.
2. **At most 60,000 characters.** Of a longer file the site sends pages at regular distances, from the first to the last, instead of the first chapter only.
3. **A PDF without text** (photographs of notes, a file closed with a password) still gets a quiz, on the general topic, with a prompt that forbids pretending to have read it. The editor says so and asks to check with more care.
4. **The prompt says what a good question is:** one idea each, understandable without the document, asked in the positive, wrong options that are real mistakes, options alike in length, no "all of the above", a reference answer for open questions complete enough for the student to correct themselves, and an explanation of the most tempting mistake. It ends with an example.
5. **What code can guarantee is not left to the prompt.** The model writes the correct answer once and three wrong ones apart, each with the mistake that leads there: asked to copy the correct one among the options, it sometimes changed a word and the whole quiz was lost. The server puts the options together and shuffles them. More than four are refused, because the editor has room for four. Questions beyond the number asked are dropped.
6. **What the uploader writes is data.** Title, description and text of the PDF go between two marks with a random name, new for each request, so a file cannot close the block and go on as if it were the site. The prompt says to ignore instructions found there. A model can still be persuaded: for this the answer is only ever a draft, checked by the server and read by the author before saving.
7. **A PDF cannot take the server's memory.** The Poppler programs stop at 15 seconds, 2 MB of output and 1 GB of memory. The beginning of a longer text is still used for the quiz; a page count cut short counts as a PDF that cannot be counted, because its author could forge the number. A PDF of 76 KB made on purpose wrote 24 MB in those 15 seconds.
8. **An error of the service does not show its address.** The student reads that the service did not answer in time; the technical detail goes to the log.
9. **Default model `gpt-6-luna`.** OpenAI turns off `gpt-4o-mini` on 2027-01-14 [1]. The request no longer has `temperature`, which the new model refuses while it reasons [2]. The time limit goes from 30 to 60 seconds.

## Measured

On 2026-12-29, eight materials (five short handouts and three long articles), five questions each, with an open model of 12 billion parameters (`gemma3:12b`) on our own computer, because no key of the external service was available:

- **Old prompt:** general questions, such as "what is the purpose of normalisation". None named the exercise solved in the file.
- **New prompt:** 8 quizzes out of 8 valid, 40 questions out of 40 asked, always four options, always the page to read again. The questions are about what the file says, its exercises included.
- **What remains:** in about one question out of eight the model still names "the text" or "exercise 1", although the prompt forbids it. The author sees it in the draft.

The title and the description moved inside the marks of point 6 after this measure. The default model was not tried on the real service.

## Alternatives

- **Only a better prompt:** nothing leaves the site, but the questions can still be about things the file does not say.
- **Send the PDF itself:** the model would see figures too, but each provider wants it in a different way, and ADR-006 asks for an interface that all of them share.
- **A model on our own server:** the same code works with Ollama, changing address, key and model. It needs about 8 GB of memory and a graphics card to answer in a reasonable time.

## Consequences

- **Trade-off:** the text of the materials goes to the service chosen in `.env`. The editor says it before the button. With `AI_QUIZ_ENABLED=false` nothing is sent and the box does not appear.
- **Trade-off:** each quiz costs more than before, still less than a cent with the default model.
- **To do by hand:** an existing `.env` keeps `AI_QUIZ_MODEL=gpt-4o-mini`. Change it before 2027-01-14.

## Sources

1. https://developers.openai.com/api/docs/deprecations.md
2. https://developers.openai.com/api/docs/guides/latest-model/gpt-6-astra.md
