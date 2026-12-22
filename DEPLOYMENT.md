# Publishing the website

Push reviewed website changes to `main`. The cPanel cron job runs the installed copy of `bin/colm-deploy.sh` once a minute from the account home directory. No GitHub Actions secrets are needed.

The first installation updates only the contact form files. Later runs compare the last deployed commit with the latest `main`. They publish changed PHP files from `app/` and public pages and assets from `public/`. A PHP syntax error stops the release before any file is published. File deletions and renames leave the old production path in place for manual review.

## What stays on the server

- Keep the existing `app/config.php`, `data/`, `public_html/uploads/` and hosting rules in place. Never force-add a database or credentials to Git.
- Keep the installed deployment script outside the public folder. Updates to the script itself require a separate review and installation in cPanel.
- The server first tries its repository-specific read-only SSH key. While initial approval is pending, it can read the public repository over HTTPS. After the first successful SSH fetch it requires SSH on subsequent runs.

## Checking a release

In cPanel File Manager, open the private `colm-deploy` folder. Compare `deployed` with the commit on GitHub. Check `last-run.log` for errors and `history.log` for completed releases. The `backups` folder holds copies of replaced code under the incoming commit ID.

To undo a code change, revert that commit on `main` and push. If a release was interrupted, pause the cron job and inspect the backups before restoring individual files. Leave the production database and uploads in place.

## Local setup

For a fresh clone, copy `app/config.example.php` to `app/config.php` and set the local site URL. Run `php -S 127.0.0.1:8000 -t public`. The first page request creates a separate local SQLite database. Use a local test mail service for form tests.
