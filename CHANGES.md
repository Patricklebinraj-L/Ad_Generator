# Changes in this update

## Root cause of "image generates but no preview in the form"
`ai.image` returned `url: "/media.php?file=..."` (absolute from the *domain root*). The app lives in a
sub-folder (`/Ad_Generator/public/`), so that URL 404'd and the `<img>` stayed blank. The Posts list used a
different, relative helper (`media.php?file=...`) - which is why images appeared after saving the post.
The composer now builds the URL with the same relative `mediaUrl()` helper, and the API returns a relative URL.

## Files changed
- `app/Controllers/APIController.php`  relative image URL; `set_time_limit`; release PHP session lock during
  long AI calls (they blocked every other request); dashboard returns the fields the popup needs.
- `public/media.php`, `media.php`      real MIME detection (files are JPEG saved as .png), ETag/304 caching,
  `&download=1` support, Content-Length.
- `public/assets/js/app.js`            new image studio in the composer, posts Gallery/List views, popup wiring,
  stale composer-modal fix, relative footer links, `fa-sparkles` (Pro-only icon) -> free icon.
- `public/index.php`                   loads the two new asset files.

## New files
- `public/assets/js/viewer.js`   reusable image popup (zoom, keyboard, swipe, copy, download, delete).
- `public/assets/css/viewer.css` styling for popup, image studio and gallery.

## Behaviour
- Composer: animated progress state -> instant preview with provider badge, hover View/Download, variations
  strip (every attempt is kept, click to choose), "Don't attach", friendly error + retry, review-step thumbnail.
- Posts: Gallery (default) and List views; click any card/row/thumbnail -> popup with big image, caption,
  hashtags, CTA, prompt, metadata, download, copy, delete; arrows move between posts.
- Dashboard "Recent content" rows open the same popup.
