# Changelog

## 1.0.2 - 2026-12-31
- Fixed: restoring a revision made for a store view that was deleted since put the page or block into all store views, so content of one store could show in every store. The page or block now keeps the store views it has. If some of the store views still exist, those are used, as before.

## 1.0.1 - 2026-12-18
- Revision list: a search or type filter with no results now says "No revisions match this filter." instead of "No revisions recorded yet".
- Revision list: the count reads "1 revision" instead of "1 revisions".

## 1.0.0 - 2026-12-18
- First release.
- Records a revision of a CMS page or block on every save that goes through the Magento resource model (admin form, inline edit, mass enable and disable, REST API, custom code), with admin user, Magento area, note and time, in the table `mconnect_cms_revision`.
- Before a save, stores the version that is in the database when the history does not have it yet (content saved before install or changed by direct SQL), as "Earlier version".
- Stores the last version as a "Deleted" revision when a page or block is deleted (configurable).
- "Revision History" button on the CMS page and block edit forms.
- Admin page Content > Elements > CMS Revision History: all revisions, filter by type, search by identifier or title, 50 rows per page.
- Revision view: changed fields, line diff of the content against the current version or the previous revision, full content to copy.
- Restore through the core page and block repositories, with a confirm checkbox, form key and its own ACL resource. The current version is stored before every restore. Deprecated layout XML fields are never restored, design fields only for admins with Magento_Cms::save_design.
- Daily cron job keeps the newest 30 revisions per page or block (configurable) and can delete revisions older than a set number of days.
- Errors are written to `var/log/cms_revision_history.log` and never stop a CMS save or delete.
