=== Digiter Smart Cloud Lite ===
Contributors: digiterorg
Tags: file manager, document management, cloud storage, notes, private files
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give eligible WordPress users a personal document workspace with upload, private downloads, text editing, search and Trash.

== Description ==

[Website: digiter.org](https://digiter.org/) | [Full version / Shop](https://digiter.org/shop/?product=digiter-smart-cloud) | [Full-edition demo simulations](https://digiter.org/demo/)

Smart Cloud Lite gives each WordPress account with the upload_files capability its own document desk. Upload a PDF, photograph or text file from one device and retrieve it after signing in to the same website from another. Write a plain-text note, find it by filename and edit it in your browser. A revision check prevents an old tab from overwriting newer edits.

**Lite video overview**

https://www.youtube.com/watch?v=qbRXWButlfg

**Working with documents in Lite**

* Upload UTF-8 TXT, PDF, PNG and JPEG documents. Your site's allowed upload types also apply.
* Create, edit, rename and download notes as ordinary TXT files.
* Search your own filenames, browse paginated results and download individual originals.
* Move files to Trash, restore them or explicitly confirm permanent deletion.
* Place the shortcode [digiter_smart_cloud_lite] on a page to link to the authenticated workspace.

The workspace uses your WordPress sign-in. Its storage is a dedicated table in the site's MySQL or MariaDB database. File contents are served only as authenticated download attachments, never saved to the public Media Library. The plugin does not browse server directories or execute uploaded files. Content checks identify supported formats and are not malware scanning.

**Storage and privacy**

The file limit defaults to 1 MiB per document. A site developer can change the maximum bytes using the dgcloud_lite_max_file_bytes filter. The effective limit also respects WordPress's upload limit, the database packet capacity and the MEDIUMBLOB column size. This is a local host resource setting. Lite uses your WordPress account. It needs no Digiter account, license or paid quota.

The database stores the account ID, filename, file bytes, size, modification time, revision and Trash status. The workspace enforces access per owner. File bytes are not encrypted by the plugin. People with database or backup access can read them. Include this table in your site's protected backups. There are no public file URLs, analytics, external storage services or background network requests.

Trash is retained until its owner permanently deletes a file. Deactivation preserves data. Removing a WordPress user deletes their files, including Trash. Uninstall removes the plugin table and all accounts' workspace files. Download files you need to keep first. The Lite workspace supports single-site WordPress.

**What the separate Full version adds**

Full gives each authorized user a private browser desktop with folders, file previews, Writer, Calendar and Mail for existing IMAP/SMTP accounts. Administrators can set storage quotas and grant access for free. Lite has no customer billing.

* **Lifetime** gives you the self-hosted WordPress plugin for one licensed domain. You provide the server and storage, decide who has access and set each user’s quota. The license does not include hosted access on digiter.org.
* **Monthly** gives you access to the desktop hosted on digiter.org while the subscription is active. This plan has no plugin ZIP or license key and cannot be used to run your own service.

**Selling access to your own cloud service**

Customer subscriptions require **self-hosted Full 2.10.0 or later** on your own licensed domain. Check the version offered in Digiter Shop before buying for this purpose. Connect your own PayPal Business account, set your price, choose monthly or annual billing and define the storage allowance. You receive payments directly and manage your customer relationships.

The site owner can offer free and paid accounts on the same self-hosted installation. Grant free access and set individual quotas for some users while others pay for a subscription. Users with an active free grant cannot start a paid subscription.

Customers buy access to the service you host. You may not resell the plugin or license key. This billing option is disabled on digiter.org, which uses Digiter Shop.

**Before switching editions**

Lite and Full use separate storage. Back up the site, restore any files you need from Trash and download the documents you want to move. **Uninstalling Lite deletes every user's Lite files.** Each user should check their copies before you remove Lite.

Review the [Full documentation](https://digiter.org/digiter-shop-documentation/digiter-smart-cloud/) and plan terms in Digiter Shop. For Lifetime, download the ZIP and license from your order, test on staging, install through Plugins > Add New > Upload Plugin and activate the license. For Monthly, sign in to your hosted desktop on digiter.org. Upload your saved files to the new workspace manually. Lite never installs Full or transfers your files.

== Installation ==

1. Install and activate Digiter Smart Cloud Lite on a single-site WordPress installation.
2. Sign in with an account that can upload files, then open Smart Cloud Lite in the WordPress menu.
3. Upload a supported document or create a text note. Use Download, Edit text, Rename and Move to Trash from its row.
4. Optionally add [digiter_smart_cloud_lite] to a page as a sign-in entry point to the private workspace.

== Frequently Asked Questions ==

= Who can open my files? =
The workspace lists and downloads only the signed-in user's documents. On default WordPress roles, administrators, editors and authors can each use their own workspace. Subscribers have no upload permission. Site operators with direct database or backup access can read stored data.

= What happens if I save the same note in two tabs? =
A successful save advances the document revision. An older form receives a conflict. Copy any unsaved text you wish to keep, reopen the document and apply your changes to the current version.

= Can I recover a deleted document? =
Open Trash and select Restore. Permanent deletion from Trash and uninstall require a backup for recovery.

== Screenshots ==

1. The personal document workspace with file search, private downloads, text editing, upload and Trash.

== Changelog ==

= 1.0.2 =
* Explain Lite storage limits, hosted and self-hosted plans, and how Full site owners can offer free and paid accounts together.

= 1.0.1 =
* Count file-name limits in Unicode characters rather than bytes.
* Reject malformed UTF-8 file names while preserving valid multilingual names.

= 1.0.0 =
* Initial release with owner-scoped document storage, authenticated downloads, plain-text notes, search, revision checks and recoverable Trash.

