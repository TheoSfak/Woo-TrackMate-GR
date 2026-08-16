# Woo TrackMate GR

WooCommerce order-tracking plugin for the Greek courier market (ACS, Γενική Ταχυδρομική, ΕΛΤΑ Courier, Speedex, Courier Center, Easy Mail + custom carriers). Manual tracking numbers per order/item, a customer tracking page, tracking emails, a push webhook, CSV import/export, and COD settlement reconciliation.

Zero Composer/external dependencies by design — keep it that way unless explicitly asked to add one.

## Two copies — sync manually, no symlink

- **Working copy (edit here):** `C:\Users\User\Desktop\Woo TrackMate GR`
- **Live copy (WordPress actually runs this one):** `C:\xampp\htdocs\wordpress\wp-content\plugins\woo-trackmate-gr`

Desktop is the source of truth. After editing files here, copy the changed ones to the htdocs path before testing — WordPress only ever sees the htdocs copy, and edits made directly in htdocs will be silently lost the next time this copy is synced over.

Check what actually changed before copying everything blindly:
```bash
diff -rq "/c/Users/User/Desktop/Woo TrackMate GR" "/c/xampp/htdocs/wordpress/wp-content/plugins/woo-trackmate-gr"
```
Then copy just those files, e.g.:
```bash
cp "/c/Users/User/Desktop/Woo TrackMate GR/<path>" "/c/xampp/htdocs/wordpress/wp-content/plugins/woo-trackmate-gr/<path>"
```

## Testing locally (no wp-admin login needed)

XAMPP (Apache + MySQL) runs as local Windows services; WordPress lives at `http://localhost/wordpress/` with WooCommerce active. I don't have wp-admin credentials and won't enter account passwords per my operating rules, so prefer WP-CLI over browser login for verification:

```bash
/c/wp-cli/wp.bat plugin status woo-trackmate-gr --path="/c/xampp/htdocs/wordpress"
/c/wp-cli/wp.bat eval-file "path/to/test.php" --path="/c/xampp/htdocs/wordpress"
```

`eval-file` boots full WordPress (the plugin's `plugins_loaded` hook runs, so its classes are live) without any admin session — good for smoke-testing classes/methods directly, including creating-and-deleting a throwaway `wc_create_order()` to exercise a real flow end to end. Always fully clean up test orders afterward (`$order->delete( true )`, HPOS-safe).

For a quick syntax check only: `/c/xampp/php/php.exe -l <file>` (there's no PHP on the general system PATH, only XAMPP's bundled copy).

If the user wants something checked in the actual browser/wp-admin UI, ask them to log in and either drive it themselves or unlock a specific verification step — don't attempt the login.

## Git

Desktop is the git root (confirmed 2026-08-16). Remote `origin` → https://github.com/TheoSfak/Woo-TrackMate-GR.git, branch `main`. The htdocs copy stays a plain synced folder, not a clone — keep syncing it manually as described above, don't `git init` it too.

## Current state

Version 0.8.0 — first public release, marked beta. Earlier internal versions (1.0.0, 1.1.0) existed only during local dev before anything was published, so the changelog in `readme.txt` starts fresh at 0.8.0 rather than showing a version number that appears to regress. Don't resurrect the 1.0.0/1.1.0 numbering — the next release after this one is 0.8.1 or 0.9.0, decided normally from here.
