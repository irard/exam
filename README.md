# Exam System — MCQ + Fill-in-the-Blank (.docx upload)

This build supports both multiple-choice (MCQ) and fill-in-the-blank (short answer) questions imported from .docx.
- MCQ format (same as before):
  1. Question?
  A) Option A
  B) Option B
  C) Option C
  D) Option D
  Answer: B
- Fill format:
  1. tool tips and mouse settings.
  Answer: Tooltips
or without answer (for manual grading):
  2. comes up automatically...
  (no Answer: line) -> teacher must manually grade

If any of the 50 selected questions in an attempt require manual grading, the attempt will be marked `needs_manual_grading` and raw/transmuted scores will be blank until teacher grades it.

Setup: import `schema.sql` and configure `db.php`. For an existing installation
created from the previous schema, run
`migrations/2026-12-14-add-attempt-scores-and-resources.sql` once. To create the
first admin, run `php bootstrap_admin.php` from an interactive terminal on the
server after configuring the database. It prompts for a password of at least
12 characters and refuses to run if an admin already exists. Restrict or remove
the script after setup. On Windows XAMPP, Command Prompt can run it with
`cd /d D:\xampp\htdocs\exam-main` followed by
`D:\xampp\php\php.exe bootstrap_admin.php` (adjust the project path if needed).
