# ADR-017 — A video tutorial in every section

- **Status:** Accepted
- **Date:** 2026-12-28
- **Extends:** ADR-026 (guided tour), ADR-013 (every section is a notebook)
- **Context:** The guided tour says what a page is for, not how to use it. The request was a video in every section that shows how to do everything that can be done there.

## Options

| Way to make them | Verdict |
| --- | --- |
| **The real site filmed by a script** | **Chosen.** When a page changes, one command records its video again. Nobody has to be good at speaking or editing. |
| A person recording the screen | Better in one thing, a human voice. But fourteen videos to redo by hand at every change of the interface: they would soon show an old site. |
| An online service | A subscription, the videos outside the repository, and a third party that sees who watches them. |
| An interactive tour instead of a video | Already there (ADR-026), and it cannot show a whole operation, such as an email that arrives. |

| Voice | Natural (NISQA-TTS, 1 to 5) | Words understood (Whisper) | Verdict |
| --- | --- | --- | --- |
| **Qwen3-TTS 1.7B** | 4.51 | 100% | **Chosen.** Apache 2.0, runs on our computers. In the comparison published by its competitor VoxCPM2 it makes the fewest mistakes in Italian (0.95% of the words) [1]. |
| Kokoro 82M | 4.52 | 100% | Smaller, but its Italian voices need hand-made phonetics. |
| Voices of Windows | 3.08 | 98% | They sound like a machine. |
| Piper | not measured | 87-91% | Wrong on ordinary Italian words. |

Both columns were measured on 2026-12-28 on sentences of our scripts, by programs: they compare voices, they do not replace a person who listens.

## Decision

1. **One video per section, 14 in all**, opened by the same button in the header of the page. Pages of the same section share it (materials and their reviews; study plans and their reviews; the discussions).
2. **One source for everything.** `scripts/tutorials/scenes.mjs` holds what is done and what is said. Voice, captions, chapters and the text under the video all come from it, so they cannot disagree.
3. **Invented data.** `TutorialSeeder` fills a database of its own with eight students who do not exist, and refuses to run on any other.
4. **The voice belongs to nobody.** It was described in words to the VoiceDesign model ("Voce femminile italiana, madrelingua, circa trent'anni, timbro caldo e chiaro..."); `voice.flac` is the result, and the Base model [7] repeats it for every new sentence.
5. **Accessibility**, following the W3C guide to media [2]: captions [3], on from the start, and the whole text on the page [4], divided by chapter. The voice names what it does ("Premi Carica materiale"), so whoever cannot see the picture can still follow [5]. Nothing plays until the student opens the video.
6. **H.264 and AAC in MP4**, which all the main browsers play [6], at 1600 x 900: the player of the page is at most 1180 px wide, so the text stays sharp, and a video weighs half of what it weighed at 1920 x 1080. The browser asks for the video only when it is opened; the page itself loads a cover of about 6 KB.

## Extended on 2026-12-29: the showcase

A fifteenth video, `showcase`, presents RecApp in two minutes to who does not know it. It is in the home and in the pages to register and sign in, beside the tutorial that explains them, and it is also the video handed in with the project. It is a scene like the others (`scenes.mjs`), so it is recorded again with the same command. Two things are only its own: the site shown as wide as a phone (`device`), and the quiz written by the AI (`answer`), which is a real answer of the site kept in `scripts/tutorials/quiz.json`: only the wait is shorter.

## Consequences

- **Positive:** no new dependency for the site. Recording needs Chrome, ffmpeg and Python, only on the computer of whoever records; the voice model is downloaded the first time, then no text leaves the computer.
- **Trade-off:** the repository grows by the size of the videos (about 43 MB for these 14, fifteen minutes in all), and again every time one is recorded: record only the sections that changed (`node scripts/record-tutorials.mjs materials`).
- **To remember:** when a page changes in a way that is seen in its video, record the video again. No test can notice it; the recording stops by itself only if a button it uses has disappeared.

## Sources

1. https://arxiv.org/html/2606.06928v1
2. https://www.w3.org/WAI/media/av/planning/
3. https://www.w3.org/WAI/media/av/captions/
4. https://www.w3.org/WAI/media/av/transcribing/
5. https://www.w3.org/WAI/media/av/description/
6. https://developer.mozilla.org/en-US/docs/Web/Media/Guides/Formats/Video_codecs
7. https://huggingface.co/Qwen/Qwen3-TTS-12Hz-1.7B-Base
