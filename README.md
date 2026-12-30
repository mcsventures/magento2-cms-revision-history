# Magento 2 CMS Revision History

Free Magento 2 module from M-Connect Media. It keeps a revision history of your CMS pages and blocks: who saved what and when, a line diff between versions, and a restore button that puts an earlier version back.

- Product page: [mconnectmedia.com/magento-2-cms-revision-history.html](https://www.mconnectmedia.com/magento-2-cms-revision-history.html)
- Background and setup notes: [Magento CMS page revision history](https://www.mconnectmedia.com/blog/magento-cms-page-revision-history/)

## The problem

In Magento Open Source a CMS page or block has one copy of its content. Each save replaces it. If someone pastes the wrong HTML into the homepage block, a Page Builder edit breaks a layout, or an agency overwrites a page, there is no undo. The only way back is a database backup, which rolls back the whole store, orders included.

Magento also does not record who changed a page. The `update_time` column in `cms_page` and `cms_block` holds the time of the last save and nothing else. Version history for content (Content Staging) exists only in Adobe Commerce.

## What this module does

- **Records a revision on every save** of a CMS page or block that goes through the Magento resource model: the admin edit form, inline edit in the grid, mass enable and disable, the REST API and any extension code that saves pages or blocks. Each revision stores the full saved state (title, identifier, status, store views, content, meta fields, layout and design fields) in the table `mconnect_cms_revision`, with the admin username, the Magento area (`adminhtml`, `webapi_rest` and so on) and the time.
- **Keeps the version from before the module.** Before a save, it checks the version in the database. If the history does not have that version yet, because it was saved before install or changed with direct SQL, it is stored first as "Earlier version". So the first edit after install can already be undone.
- **Keeps deleted content.** When a page or block is deleted, its last version is stored as a "Deleted" revision. You can read and copy the content later.
- **Revision History button** on the CMS page and block edit forms. It opens the list of revisions for that item.
- **Content > Elements > CMS Revision History** lists all revisions, newest first, 50 per page, with a Pages or Blocks filter and a search on identifier or title.
- **Revision view** shows the changed fields and a line diff of the content, against the current version or against the previous revision. Long single-line HTML, which Page Builder writes, is split at each tag so the diff stays readable. The full content of the revision is in a read-only box to copy.
- **Restore** puts a revision back through the core page and block repositories, so core validation still runs. Before saving, it stores the current version as a revision if the history does not already have it. The restore itself becomes a new revision ("Restored from revision #N"), so a restore can be undone too.
- A daily cron job keeps the newest 30 revisions per page or block and, if you set it, deletes revisions older than a number of days. It works in batches and stops after 60 seconds; the next run continues.
- Saves are recorded with identical content skipped, so pressing Save twice does not add a second row.

Nothing runs on storefront page views. All errors are caught and written to `var/log/cms_revision_history.log`. A database problem in the module never stops a page or block from saving.

<!-- mcm-screenshots:start -->
## Video guide

[![Cms Revision History for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Cms Revision History for Magento 2: Revision History on every block and page](docs/block-edit-button.png)
*Revision History on every block and page* The block and page edit screens get a Revision History button next to Save, so the history is one click away while you edit.

![Cms Revision History for Magento 2: Every save, with who made it and when](docs/revision-list.png)
*Every save, with who made it and when* Each save of a CMS page or block becomes a revision with the admin user, time and source. Earlier version rows keep what was there before the module recorded its first save.

![Cms Revision History for Magento 2: See exactly what changed](docs/revision-diff.png)
*See exactly what changed* Open any revision to compare it with the current version. Removed lines are red, added lines are green, and changed fields such as the title are listed above.

![Cms Revision History for Magento 2: Restore after a confirm](docs/restore-confirm.png)
*Restore after a confirm* Tick the box and restore to put an old version back. The current version is saved as a revision first, so a restore can be undone too.

![Cms Revision History for Magento 2: Settings](docs/settings.png)
*Settings* Record pages, blocks or both, keep a copy when one is deleted, allow or block restore, and set how many revisions to keep and for how many days.

![Cms Revision History for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- It does not see changes written straight to the database (SQL scripts, some import tools). The next normal save picks up that state as "Earlier version".
- It never restores the deprecated fields `layout_update_xml` and `custom_layout_update_xml`. Magento's `PageRepository` refuses new values for them, so they stay as they are.
- Design fields (layout, custom theme, custom layout update file, theme dates) are restored only for admins whose role has **Content > Elements > Pages > Save Page > Edit Page Design**. For other admins those fields stay as they are, and the restore form says so.
- It does not recreate a deleted page or block. It shows the content so you can paste it into a new one.
- If every store view of a revision was deleted since, the page or block keeps the store views it has now.
- It does not version widgets, Page Builder templates, product or category descriptions, or images in `pub/media`.
- On Adobe Commerce with Content Staging it records normal saves, but scheduled updates are not tracked as separate versions. The module is aimed at Magento Open Source.
- It sends nothing to any outside server.

## Settings

Stores > Configuration > M-Connect Media > CMS Revision History. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Enabled | `mconnect_cms_revision_history/general/enabled` | `1` |
| Record CMS Pages | `mconnect_cms_revision_history/general/track_pages` | `1` |
| Record CMS Blocks | `mconnect_cms_revision_history/general/track_blocks` | `1` |
| Keep a Copy When a Page or Block Is Deleted | `mconnect_cms_revision_history/general/track_deletes` | `1` |
| Allow Restore | `mconnect_cms_revision_history/restore/enabled` | `1` |
| Revisions to Keep per Page or Block | `mconnect_cms_revision_history/retention/max_revisions` | `30` |
| Delete Revisions Older Than (Days) | `mconnect_cms_revision_history/retention/days` | `0` (never) |

With Enabled set to No, nothing is recorded, the button and the restore form are hidden and the cleanup cron does nothing. Revisions already stored stay in the table.

Restore never runs on its own. An admin has to open a revision, tick the confirm box and submit the form. The admin role needs **CMS Revision History > Restore Revisions** plus the core **Save Page** resource for pages or **Blocks** for blocks. Viewing the history needs **Content > Elements > CMS Revision History**. If restore is allowed but recording for that content type is off, the restore form is hidden, because the current version could not be kept.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9. The changes in 1.0.2: 2.4.8 only |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Cms`, `Magento_Backend`, `Magento_Ui`, `Magento_User`, `Magento_Authorization`, `Magento_Config`, `Magento_Store` |

Magento cron must run for the cleanup.

## Install with Composer

```bash
composer config repositories.magento2-cms-revision-history vcs https://github.com/mcsventures/magento2-cms-revision-history
composer require mconnect/module-cms-revision-history:^1.0
bin/magento module:enable Mconnect_CmsRevisionHistory
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/CmsRevisionHistory`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module and its table:

```bash
bin/magento module:status Mconnect_CmsRevisionHistory
mysql -e "SHOW CREATE TABLE mconnect_cms_revision\G" your_database
```

2. Open **Content > Blocks**, edit any block, change one word in the content and click **Save**. Then click **Revision History** on the same block. On the first save after install you see two rows: "Earlier version" (the block before your edit) and "Saved" with your admin username.

3. Click **View** on the "Earlier version" row. The diff shows your word with `-` and `+`. Tick the confirm box and click **Restore Revision**. The block is back to the old text, and the history now has a "Restored" row.

4. Query the table:

```bash
mysql -e "SELECT revision_id, entity_type, entity_id, identifier, action, admin_username, source, created_at FROM mconnect_cms_revision ORDER BY revision_id DESC LIMIT 10" your_database
```

Times in the table are UTC. The admin pages show them in your store time zone. Errors and restores are logged in `var/log/cms_revision_history.log`.

5. Run the cleanup by hand if you want to see it work (it only deletes revisions above the limit):

```bash
bin/magento cron:run --group=default
```

## Uninstall

```bash
bin/magento module:disable Mconnect_CmsRevisionHistory
composer remove mconnect/module-cms-revision-history
bin/magento setup:upgrade
bin/magento cache:flush
```

If the `mconnect_cms_revision` table is still there afterwards and you do not need the history, drop it with `DROP TABLE mconnect_cms_revision;`. Export it first if you want to keep old content.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-cms-revision-history/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If content changes keep breaking your pages, or you want someone to check who can edit what in your admin, see our [Magento security audit](https://www.mconnectmedia.com/magento-security-audit), [Magento support plans](https://www.mconnectmedia.com/magento-support-services) or [contact us](https://www.mconnectmedia.com/contact).

Need history for product descriptions or other content too? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can extend it.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- CMS Script Watch: [GitHub](https://github.com/mcsventures/magento2-cms-script-watch), [product page](https://www.mconnectmedia.com/magento-2-cms-script-watch.html)
- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)
- Log & DB Cleaner: [GitHub](https://github.com/mcsventures/magento2-log-db-cleaner), [product page](https://www.mconnectmedia.com/magento-2-log-db-cleaner.html)

- Low Stock Digest: [GitHub](https://github.com/mcsventures/magento2-low-stock-digest) | [Product page](https://www.mconnectmedia.com/magento-2-low-stock-digest.html)

- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard) | [Product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)

- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log) | [Product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)

- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager) | [Product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)

- Category Mass Assign: [GitHub](https://github.com/mcsventures/magento2-category-mass-assign) | [Product page](https://www.mconnectmedia.com/magento-2-category-mass-assign.html)

- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold) | [Product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit) | [Product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)

- Order Comment Author: [GitHub](https://github.com/mcsventures/magento2-order-comment-author) | [Product page](https://www.mconnectmedia.com/magento-2-order-comment-author.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
