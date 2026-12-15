# Exam content packages

Exam packages are JSON files containing the title, slug, duration, question prompts, answer options, answer key and source attribution. Do not put answer keys in student-facing output.

Import an authorized package from the project root using:

php bin/import-exam.php content/icdl-40-questions.fa.json

The importer creates or replaces the question set and deliberately leaves the exam unpublished. Review the content and then publish it through the future administration workflow or a controlled SQL operation.

The ICDL sample records the 40 questions, answer positions and source labels shown on the public reference page. Source: https://www.asrenokhbegan.com/a007/ex_lessons.php?id=32&name=ICDL (accessed 2026-12-15).
