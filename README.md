# GCPlugin

GCPlugin is a standalone WordPress plugin. WordPress checks the public GitHub repository `MohammadZain/websiteGCPlugin` for its latest stable GitHub Release and offers a normal plugin update when the release tag is newer than the installed version.

## Install

1. Download a `gcplugin.zip` asset from the repository's GitHub Releases.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**, upload the ZIP, and activate GCPlugin.
3. Future releases appear under **Dashboard → Updates** (or **Plugins**) and can be installed from WordPress.
4. Open **GC-Plugin → Home** in the WordPress admin sidebar to see the installed version, latest GitHub release, update status, and update checker.
5. Use **GC-Plugin → Featured Game** to set the homepage game's title and photo, with an optional description and Google Play link. The Game Cure Studio theme displays the saved game in its homepage hero.
6. To check for a release from the installed plugins list, use **Plugins → GCPlugin → Check for updates**.
7. Edit the homepage hero's small heading, main and highlighted heading, description, primary button text and destination, note, and the manually maintained worldwide active-player display number in **GC-Plugin → Homepage Text**.
8. Use **GC-Plugin → Top Bar Buttons** to add or remove header text links, set their destination URLs, and choose each link's text color.
9. Use **GC-Plugin → Games** to add or remove homepage game cards with square photos, descriptions, Play Store links, Android/iOS/Steam platform icons, and optional privacy policy URLs.
10. Use **GC-Plugin → Pages** to create and edit theme-styled WordPress pages with a title, optional URL slug, HTML-enabled description, optional photos, and draft/publish status. Existing page content, photos, and slug load into the same plugin form; pages can also be moved to Trash.
11. Use **GC-Plugin → News** to create, edit, publish, or move news items to Trash. Add a cover image and multiple article images; article images are automatically spaced between paragraphs and resized to fit. Add a short description and HTML-enabled article content. The public `/news/` archive displays 10 published items per page with numbered pagination.

## Publish an update

1. Update the `Version` header in `gcplugin/gcplugin.php` and the `GCPLUGIN_VERSION` constant to the same `x.y.z` version.
2. Commit and push the changes to the `main` branch.
3. Push a matching stable tag, such as `v1.0.1`:

   ```sh
   git tag v1.0.1
   git push origin v1.0.1
   ```

4. The GitHub Actions workflow verifies the tag, creates a GitHub Release, and attaches `gcplugin.zip`. WordPress detects the release during its normal update checks.
5. After each future release, the workflow keeps the 15 newest published releases and removes older release entries. It does not delete their Git tags, and it does not prune existing releases until a future release is published.

Tags must use `vMAJOR.MINOR.PATCH` (for example, `v1.2.3`). Releases must be stable (not marked as prereleases), and the attached ZIP must be named exactly `gcplugin.zip`.
