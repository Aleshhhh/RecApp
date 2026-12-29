# ADR-022 — The questions of a saved quiz can be corrected

- **Status:** Accepted
- **Date:** 2026-12-29
- **Context:** Students can report a wrong question, but the author could only mark the report as resolved. The one way to fix a typo or a wrong solution was to delete the plan and write it again, losing the progress of everybody.

## Decision

1. Who may update a plan (its author or an administrator) may correct the text, the options, the solution and the explanation of each question. The type of the question and the number of questions stay as they are.
2. **Quizzes already done do not change:** score, points and next review date stay. An attempt keeps its own copy of questions and answers, so its review still shows what the student read that day.
3. Saving a correction closes the open reports on that question.
4. A student who answers with an option that no longer exists is asked to read the question again: nothing is recorded.

## Alternatives

- **Recalculate the old attempts:** fairer to who was right against a wrong solution, but it would take back points, badges and places in the leaderboard, days later and without a mistake of the student.
- **Correct only quizzes nobody has done:** no doubt about results, but reports come from students who have done the quiz.
- **Keep versions of a question:** the attempts already keep what is needed of the past.

## Consequences

- **Positive:** a report leads to a correction in two clicks.
- **Trade-off:** who failed because of a wrong solution has to do the quiz again. Copies of the plan imported by other students have their own questions and are not corrected with it.
