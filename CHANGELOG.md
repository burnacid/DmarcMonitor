# Changelog

All notable changes to DMARC Monitor are listed here. Versions follow the [VERSION](VERSION) file and the Docker image tags.

## [Unreleased]

### Changed

- The Docker image and CI now build the front-end assets with Node.js 26 (was 22). Node.js is only used for building, so nothing changes in the running app.

### Fixed

- Adding a passkey on the profile page seemed to do nothing when the password had to be confirmed first: after confirming, the profile page came back with an empty name and a disabled "Add passkey" button. The name is now kept and the passkey registration carries on by itself after the password is confirmed.

### Security

- Updated two PHP packages with newly published vulnerabilities: `spomky-labs/cbor-php` (3.5.2) and `php-standard-library/php-standard-library` (6.5.0). Nothing changes in how the app looks or works.

## [1.10.1]

### Security

- All PHP and JavaScript dependencies are updated, which fixes every known vulnerability that `composer audit` and `npm audit` reported (about 50 PHP advisories, among them in the Laravel framework, Symfony, Guzzle and league/commonmark, and 7 npm advisories, among them a critical one in Vite).

### Changed

- Upgraded to Livewire 4 (from 3) and Tailwind CSS 4 (from 3). Pages look and work the same. Tailwind now builds through its Vite plugin, so `tailwind.config.js` and `postcss.config.js` are gone; the theme lives in `resources/css/app.css`.
- Also upgraded: laravel/passkeys 0.3, pragmarx/google2fa 9.1, the DMARC report parser 0.4 (more tolerant of unusual reports) and, for development, PHPUnit 13. Existing passkeys and two-factor codes keep working.

### Fixed

- "New domain discovered" alerts didn't show on the wallboard, because the wallboard leaves out inactive domains and a newly discovered domain is always inactive. These alerts are now listed and counted there. Other alerts of inactive domains are still left out.
- A short network problem, such as a DNS lookup timing out, no longer makes a Microsoft 365 mailbox poll fail right away. Signing in to Microsoft and reading the mailbox are now tried a second time when the connection fails.

## [1.10.0]

### Added

- **IP tester in the SPF editor**: type an IPv4 or IPv6 address under "Test an IP address" to see what the draft record gives mail from it: Pass, Fail, Soft fail, Neutral, None or Permanent error. It follows includes, redirects and the a and mx mechanisms, and shows the terms that decided it, for example `include:_spf.google.com › ip4:209.85.128.0/17`. When a ptr, exists or macro term decides it, the result is "Unknown", because those depend on the sender and can't be checked in advance. The test updates as you edit the record.
- **exists in the SPF editor**: the add row now offers the `exists` mechanism, with macros such as `exists:%{i}._spf.example.com`. Macro letters keep their case, because an uppercase letter means the value is URL-encoded.
- **Configurable SPF presets** under Settings > SPF Presets: add, edit or delete the services offered under "Add a service" in the SPF editor. A preset can add several mechanisms at once (include, ip4, ip6, a, mx and exists), for example `include:_spf.example.com ip4:192.0.2.0/24`. The six built-in services (Microsoft 365, Google Workspace, Mailchimp, SendGrid, Amazon SES and Mailgun) are added as presets on upgrade. Admins see a "Manage presets" link in the editor.
- **Add DKIM selectors by hand**: expand a domain and enter a selector under "Added by hand" in the DKIM section, for a selector that hasn't shown up in aggregate reports yet. It's checked in DNS right away, and on every later check, like the selectors seen in reports, and is marked "Configured" or "No record found". You can paste the full host name (`selector1._domainkey.example.com`); only the selector is kept. Remove it with the Remove link.
- **DMARC editor button**: an expanded domain's DMARC section now has a "DMARC editor" button, like the SPF section's "SPF editor". It opens the DMARC record generator on the domain's current record, so you can change it without going through the "Path to enforcement" step.

### Changed

- **Less cluttered Domains table**, so it fits without scrolling sideways. Recheck, Edit and Delete are now icon buttons, with a new pause/play button to deactivate or activate a domain. The Status column is gone: only inactive domains show an "Inactive" badge next to their name (click it to activate). The Organisation column only shows when domains from more than one organisation are listed; when you filter on one organisation it's hidden. Long organisation names, readiness hints and DKIM selectors now wrap or are shortened, and cells have less padding.
- The SPF editor's flatten suggestions ("Flatten include:…" and "Replace … with its addresses") are now collapsed under a "N flatten suggestions" toggle, so the other suggestions are easier to find. Click it to show them.

## [1.9.0]

### Added

- The PDF reports of an organisation (technical and management) can now cover a single domain. Pick it under "Domain" in the PDF Report dialog on the Organisations page; "All domains" is still the default. The report then shows that domain's name under the title, uses only its mail, and is named after the domain.

- On the Expected Sources page, the "Messages matched" number of a source is now a link. It opens the Records tab of the Reports page with only the records that source matched, so you can check whether it matches the right mail. The source shows as an "Expected source: <label>" chip there; its × removes the filter. The filter also applies to the CSV export.

- **Records tab on the Reports page**: switch from the list of reports to a list of their individual records, one row per source IP, across all reports you can see. The table is compact: a Report column (domain, period and reporting organisation), a Source column (IP with country, hostname and ASN organisation), the count, a Results column (disposition, DKIM and SPF), and an Addresses column (header from, envelope from and envelope to). The "Columns" menu shows or hides each column, and also offers an Authentication column with the DKIM domain and selector and the SPF domain and scope. Your choice is saved on your account, so it follows you to other devices; "Reset to default" brings back the standard set. The filters stay when you switch tabs, but in the Records tab they apply to each record. For example, SPF = Fail shows only the failing records, not every record of a report that has one. The search looks through the source IP, hostname, ASN (e.g. `AS13335`) and ASN organisation, the header, envelope, DKIM and SPF domains, and the reporting organisation. Tick "Hide expected sources" under Filters to leave out records that match an expected source. Click a column header to sort. "View report" opens the record's report filtered to its results, and Export CSV downloads exactly the listed records.

- Admins can stop the "No recent reports" flag for domains whose DMARC record sends its reports to an address this app monitors, under Settings > Settings > Dashboard > Ignore missing reports for domains reporting here (off by default). Such a domain then shows the remark "Quiet, reports here" instead, on the Domains and Overview pages, and is no longer listed in the management report (PDF) for missing reports. If the record stops pointing here, or `DMARC_RUA_ADDRESS` isn't set, the flag comes back.

### Changed

- **Tidier filters on the Reports page**: the search box now sits on top, next to Filters, Columns and Export CSV. "Filters" opens a panel with the organisation, domain, period, envelope, SPF, DKIM and disposition filters, and shows how many filters are in use. Filters in use are listed as chips under the search box, even while the panel is closed. The × on a chip removes that one filter, and "Clear filters" removes all of them. The organisation filter is new on this page: as on the dashboard, it narrows the domain list to that organisation's domains, and it also applies to the CSV export.
- **Shorter settings menu**: Dashboard Settings, Public Dashboard and Report Branding are now tabs of one Settings page. The Microsoft 365 Mailboxes, Sending Account and App pages are now tabs of one Microsoft 365 page, which keeps the failing-mailbox count. The old addresses redirect to the matching tab, so bookmarks keep working. "Connect with Microsoft" returns to the tab it was started from. The callback address registered in Microsoft Entra doesn't change.
- The dashboard's Sending sources table now lists every source, 25 per page, instead of only the 25 largest. Sorting on a column covers all sources, so sorting on DMARC Pass also brings small sources that fail to the top. Changing a filter, the period or the selected day goes back to the first page. While a page loads, the table is covered by a "Loading…" spinner, as it is while sorting.

### Fixed

- Long source names (for example "Compagnie Francaise d'Assurance pour le Commerce Exterieur S.A.") made the dashboard's Sending sources table scroll sideways. They are now cut off with "…"; hover over the name to see it in full.

## [1.8.0]

### Added

- Admins can choose how many days of reports the "Low pass rate" flag looks at: 7, 14 or 30 days (30 by default), under Settings > Dashboard Settings > Low pass rate period. This applies to the Domains page and the management report (PDF). The Overview page and the wallboard keep using the period picked on the page itself.
- The dashboard's sending-sources table can be sorted by clicking a column header: Domain, Source, Volume, DMARC Pass, SPF Pass, DKIM Pass or Enforced. Click the same header again to reverse the order. The table still shows the 25 largest sources and sorts those. The chosen order is kept in the page address, so it survives a refresh or bookmark. While the table is being sorted, it is greyed out and shows "Sorting…".
- Click a slice of the dashboard's "Why DMARC fails" chart (Both pass, SPF fail only, DKIM fail only or Both fail) to show only those messages. The stat tiles, the top failing sources, the sending-sources table and its CSV export then only count those messages. The chart itself keeps showing every slice, with the picked one highlighted. Click the slice again, or the × on the "Showing:" label, to show all messages again. The filter works together with a day picked in the trend chart, and is kept in the page address.
- **Null senders**: records of messages sent with an empty envelope sender (`<>`), such as bounces and automatic notifications, are labelled "Null sender" on a report's page. For these messages SPF is checked on the sending server's HELO name, which can't match the From domain, so only DKIM can make them pass. Existing reports are labelled too.
- **Expected sources**: under Settings > Expected Sources, admins and editors can mark a source they know about as expected, for example a mail security gateway such as INKY that sends notifications with your From domain. A source is matched on its SPF/HELO domain (including subdomains), hostname (PTR), IP address or range, or ASN, for all organisations, one organisation or one domain, and can be limited to null sender messages only. Its messages are labelled "Expected: <label>" on reports and in the dashboard's sending-sources and top-failing-sources tables, and are left out of the pass rate drop, SPF/DKIM fail spike and new sending source alerts unless you switch that off. They still count in the pass rates, unless "Hide from the dashboard and DMARC scores" is switched on for the source: its messages are then left out of the dashboard and its CSV export, the pass rates on the Domains and Overview pages, the wallboard and the PDF reports, and the dashboard says how many messages it hides. A null sender record on a report has a "Mark as expected" link that opens the form already filled in. Adding, changing or removing an expected source also updates existing reports. The sending-sources CSV export has new Null Sender, HELO Domain and Expected Source columns.

- Admins can choose what the wallboard's "Enforced" tile counts: domains on p=reject (the default), on p=quarantine, or both. The setting is under Settings > Public Dashboard > Enforced tile counts, and the tile's label follows the choice.

### Changed

- The public dashboard (wallboard) now offers the same periods as the dashboard, as set under Settings > Dashboard Settings, instead of always 7, 30 and 90 days. Its default range, under Settings > Public Dashboard, is picked from those periods. If the chosen default is switched off later, the wallboard opens with the closest period that is still offered.

## [1.7.0]

### Added

- The dashboard opens straight away with a loading indicator while its figures are worked out, instead of a blank wait. Changing a filter or clicking a day in the chart shows "Loading…" next to the filters until the update arrives.

- The dashboard now has a 14-day period. Admins choose which periods are offered (7, 14, 30, 60, 90, 180 and 365 days) and which one the dashboard opens with, under Settings > Dashboard Settings.
- Each user can pick the period their dashboard opens with on their profile page. A period in the address bar, for example from a bookmark, still wins.
- Microsoft 365 mailboxes: the folders for processed and failed messages are created automatically, at the top level of the mailbox, when they don't exist yet. Before, messages simply stayed in the inbox.

### Fixed

- Microsoft 365 mailboxes set up in another language than English failed with "Inbox folder [Inbox] not found", because Outlook shows the inbox under a translated name (for example "Postvak IN"). Standard folders such as Inbox, Archive, Junk Email and Deleted Items are now found in any language. "Test connection" also shows Microsoft's own error message when the folder lookup is refused, for example because of missing permissions.
- The dashboard's sending-sources and top-failing-sources tables could leave out or mix up rows after changing the period with "All domains" selected. This happened when the same source (for example Google) sent mail for more than one domain.
- Microsoft 365 and Proton Mail domains were reported as "DKIM selector missing". These providers only publish the keys they are currently using, so a selector that is set up correctly can still have no key. Microsoft 365 publishes one of selector1 and selector2; Proton Mail publishes some of protonmail, protonmail2 and protonmail3. Such a selector, with its CNAME in place, is now shown as "Standby" and is no longer reported as a problem, as long as DKIM works. A domain where no DKIM key is published at all is still reported as "DKIM missing".

### Changed

- The dashboard's "Pass rate over time" chart now shows how many messages were reported each day, as light grey bars with their own scale on the right. Days with far fewer messages than usual are drawn faded and dashed, so a few failures on a quiet day no longer look like a big drop. Hovering a day shows its message count.
- The management report's (PDF) "DMARC pass rate over time" chart works the same way: grey bars show the number of messages per day, with the highest count on the right, and days with few messages are drawn faded and dashed. A short note under the chart explains this.
- The dashboard uses far less memory and loads faster when there are many reports. Only the sending sources it shows are worked out in detail, and the sending-sources table is kept for up to 10 minutes. It is refreshed as soon as a new report arrives or source names are looked up. The CSV export, the organisation PDF report and the wallboard also use less memory.

## [1.6.0]

### Added

- **Install as an app**: DMARC Monitor can now be installed as an app on desktop and mobile. In Chrome or Edge, open the user menu (your name, top right) and click "Install app". The app opens in its own window with its own icon. The item only appears when the browser offers installing, and disappears once the app is installed. On iPhone and iPad, use Safari's Share > "Add to Home Screen". Pages and report data are never stored on the device: without a connection the app shows an "offline" page instead.

### Changed

- New logo: the envelope's flap is now a green check mark, so the logo reads as one shape instead of an envelope with a separate check underneath it. The logo is updated in the navigation, the login page, the wallboard, the browser tab icon and the app icons.

### Fixed

- The `favicon.ico` icon was an empty file, so browsers that ask for it showed no icon. It now contains the logo.

## [1.5.2]

### Added

- **View raw report data**: on a report's page, click "View" next to the raw XML download to read the report's XML on the page. You can also click a record in the table to fold out the raw `<record>` it came from. Only one record is open at a time; click it again to close it.
- **Sample reports for development**: `php artisan db:seed --class=SampleReportsSeeder` imports 30 days of realistic aggregate reports for every active domain. They come from several providers and mix legitimate senders, a forwarder and spoofers. The reports go through the normal parser, so their raw XML is stored. Running it again replaces the same days' reports instead of adding more.
- **Sortable tables**: click a column header to sort by it, and click again to reverse the order. This works on the Reports, Forensic Reports and Domains pages and on the records table of a report. The sort is kept in the page address, so a bookmarked or refreshed page keeps it. On the Domains page, DMARC, SPF and DKIM sort from healthy to missing instead of alphabetically. A report's records are now listed with the most messages first.

### Changed

- On a report's page, each record's disposition is now a coloured badge: green for `none`, orange for `quarantine` and red for `reject`.

## [1.5.1]

### Added

- **DKIM ready to enable**: when a selector your mail provider expects has no key yet but its CNAME record is already in place, the expanded domain on the Domains page now shows it as "Ready to enable" with the CNAME's target, instead of "Missing". The DNS side is done; turn on DKIM signing at the provider (for Microsoft 365: Defender portal → Email authentication settings → DKIM) to finish.

### Fixed

- On the Alerts page, long details (such as a list of IPs) now wrap inside the Details column instead of widening the table and pushing the Resolve button off the screen.
- Tables on every page (Domains, Overview, Reports, Users and the other admin pages) now scroll sideways when their content is too wide, instead of cutting off the columns on the right.

## [1.5.0]

### Added

- **Hide inactive domains**: tick "Hide inactive" on the Domains page to leave out domains that are switched off. The setting is kept in the page address, so a bookmarked or refreshed page keeps it, and "Clear filters" turns it off again.
- **SPF editor**: expand a domain and click "SPF editor" (or "Fix lookups" when the record needs more than 10 DNS lookups) to build or change its SPF record. The lookup count is shown as you type, and so is what each term costs, including the includes nested inside it. Add terms, add common sending services with one click, and choose how other senders are treated (`-all`/`~all`/`?all`). Suggestions give a complete replacement record that needs fewer lookups:
  - remove duplicate, broken or `ptr` terms;
  - remove includes that none of the source IPs in the last 90 days of aggregate reports belong to;
  - replace `a`/`mx` with their addresses;
  - flatten includes into their `ip4`/`ip6` ranges;
  - for a record over the limit, a combined fix that brings it within 10 lookups.

  A record over 255 characters is shown split into strings that receivers join correctly. Nothing is changed in DNS: copy the record and publish it yourself.
- **Mail provider detection**: the DNS check now recognises Microsoft 365, Google Workspace, Proton Mail, Fastmail and iCloud Mail from a domain's MX records. An icon next to the domain name on the Domains page shows the detected provider. The DKIM selectors that provider signs with (for example `selector1` and `selector2` for Microsoft 365, `google` for Google Workspace) are checked even before an aggregate report has shown them. Expand a domain to see each expected `<selector>._domainkey` record marked as found or missing. When DKIM works but one of the expected selectors is missing, the domain gets a "DKIM selector missing" issue.
- **Auto-scrolling wallboard**: when the organisations on the wallboard don't fit on the screen, the panel now scrolls slowly to the bottom and starts again from the top, pausing at both ends. Turn it off under Settings > Public Dashboard ("Auto-scroll organisations"); it is on by default.
- **Default wallboard range**: choose under Settings > Public Dashboard whether the wallboard shows 7, 30 or 90 days when opened without a range in its address (30 days by default). The 7d/30d/90d buttons on the wallboard itself still work as before.

### Changed

- DKIM for a domain whose mail provider was detected but whose expected selectors don't resolve now shows "Missing" instead of "Unknown", even before any aggregate report has arrived.
- The "Previous records" history of a domain's DMARC and SPF records is now collapsed: click it to show the older records.
- The SPF lookup count now uses the same evaluation as the SPF editor. It gives the exact number of lookups where it used to stop just past 10, and an include that loops back to the domain counts as too many lookups.
- The "new sending source" alert now names sources by their ASN organisation. A source whose IP has no ASN is only reported, by its hostname or IP, once 24 hours have passed without an ASN turning up for that IP.
- The organisation and domain dropdowns now have a search box: type to filter the list, then pick with the mouse or the arrow keys and Enter. This applies to the filters on the Dashboard, Reports, Forensic Reports and Domains pages, and to the organisation field when adding or editing domains, bulk adding domains and editing alert rules.

## [1.4.1]

### Added

- **Warning when a mailbox keeps failing**: when an active IMAP account or Microsoft 365 mailbox fails three polls in a row (about 15 minutes), for example because its password expired or access was revoked, every admin gets one email. The mailbox page shows a red banner with the error, the account's status shows "Failing", and the Settings menu shows a red count. Admins get one more email once the mailbox works again. Before, a failing mailbox only showed "Error" on its own page, so reports could stop arriving unnoticed.

### Changed

- Faster dashboard, overview, alerts and cleanup on large databases: aggregate reports are now indexed on the period they cover and on when they were received, and forensic reports on their arrival date. The indexes are added by the database migration when the container starts.

### Security

- **Organisation access is now explicit.** Users have an "Access to all organisations" setting. Without it they see only the organisations picked for them, and at least one must be picked. Before, a user without organisations could see everything, so deleting a client's organisation gave that client's users access to all data, and an editor restricted to one organisation could gain full access by deleting it. Existing users without organisations get "Access to all organisations" on upgrade, so nobody's access changes. The Users page shows each user's access, and the last admin with access to all organisations keeps it.
- **Oversized reports are rejected.** Anyone can mail the report address, and a small crafted gzip or zip file could expand until the server ran out of memory. Reports larger than `DMARC_MAX_REPORT_BYTES` (default 25 MB) after decompression are now counted as failed instead.
- **CSV exports can no longer run formulas.** Values from incoming reports (such as the reporting organisation or a hostname) that start with `=`, `+`, `-` or `@` are exported with a leading `'`, so a crafted report can't put a working formula in Excel.
- **Alert webhooks only go to public addresses.** A webhook to a loopback, private or link-local address (such as the cloud metadata service at `169.254.169.254`) is refused when the rule is saved and again when the alert is sent, and redirects are not followed.
- **Warning for `TRUSTED_PROXIES=*`.** With `*`, anyone who can reach the container directly can fake their IP address and get past the wallboard's IP allowlist. The Public Dashboard page now warns about this when an allowlist is in use, and the example configuration suggests the proxy's address instead.

### Upgrade notes

- Webhooks to hosts on your own network (for example an n8n or Teams relay on the LAN) are now blocked. Set `DMARC_WEBHOOK_ALLOW_PRIVATE=true` to allow them.
- If you use `TRUSTED_PROXIES=*`, change it to your reverse proxy's address or network range.

## [1.4.0]

### Added

- **DMARC and SPF record history**: when a DNS check finds that a domain's DMARC or SPF record has changed or been removed, the old record is kept. Expand a domain on the Domains page to see its previous records under the current one, each with the date it was replaced. They are deleted after the data retention period (`DATA_RETENTION_DAYS`). The history starts at the first change after this update.
- **SPF record checks**: the DNS check now flags SPF records that receivers can't evaluate, or may fail to fetch. Existing domains are checked at their next DNS check.
  - **DNS lookup limit**: counts the DNS lookups the record needs (`include`, `a`, `mx`, `ptr`, `exists` and `redirect`, through nested includes). Receivers allow at most 10; above that SPF fails for all mail. The domain gets a red "Too many lookups" SPF badge and the issue "SPF exceeds 10 DNS lookups". The Domains page shows the lookup count under the SPF badge.
  - **Broken split**: a TXT string holds at most 255 characters, so a longer record is split into several strings, which receivers join without adding spaces. When a string ends right before the next term starts (e.g. `"…include:a.example" "include:b.example"`), the two terms are glued together and SPF fails for all mail. The domain gets a red "Broken split" SPF badge and the issue "SPF record split incorrectly".
  - **Record length**: a record over 450 characters gets the issue "SPF record too long", as its DNS answer may not fit in a single UDP packet and some receivers fail to fetch it.
  - A domain with too many lookups or a broken split no longer counts as ready for a stricter DMARC policy.

### Changed

- The domain of an alert now links to the Dashboard filtered on that domain, on the Alert Events page and in alert emails. The "View Dashboard" button in alert emails opens that filtered view too.

### Fixed

- The "Updated" time on the wallboard showed UTC. It now shows the time in the wall screen's own timezone.

## [1.3.0]

### Added

- **Export DMARC records not reporting here**: the export menu on the Domains page can also download the DMARC record to publish for every active domain whose reports don't reach this app yet (no DMARC record, or a `rua` tag without `DMARC_RUA_ADDRESS` or an active ingestion mailbox), as a BIND zone file or a CSV. Each record keeps the current tags and adds `DMARC_RUA_ADDRESS`; a domain without a record gets `p=none`. Needs `DMARC_RUA_ADDRESS` to be set.
- **Management PDF report**: next to the existing (now "Technical") PDF, the Organisations page can download a short report for management. It gives an overall verdict, key figures compared with the previous period of the same length, a pass-rate chart, a scorecard per domain with its next step, and up to five recommended actions in plain language.
- **Report branding** (Settings > Report Branding, admins only): upload a logo (PNG or JPG, up to 2 MB) and pick an accent colour for both PDF reports, with a live preview. PNG logos need the PHP GD extension; without it they are left out of the PDFs.
- **User invitations**: when an admin creates a user, an invitation is mailed by default so the user can choose their own password. The link stays valid for 7 days. Until it is used the user shows as "Invite pending" and can't sign in, and "Resend invite" sends a fresh link that replaces the old one. Untick the option to set a password yourself, as before. Invitations are sent through the queue, so a queue worker must be running.
- **Wallboard** (`/wall`): a read-only overview for wall screens that fits on one screen without scrolling.
  - Tiles for active domains, domains needing attention, DMARC pass rate, enforced domains and open alerts.
  - Organisations with problems are listed first with only their problem domains; organisations where all is well are collapsed into a single line each.
  - Panels for the newest open alerts and the top failing sending sources. Use the 7, 30 or 90-day buttons to pick the period.
  - Inactive domains are left out completely.
  - Refreshes every 5 minutes, shows the report branding logo and the app name, and has its own dark mode button.
  - Switched off by default: an admin enables (or disables) it under Settings > Public Dashboard. While disabled, `/wall` returns a 404 for everyone and the "Open wallboard" link is hidden.
  - While enabled, logged-in users can always open it (limited to their own organisations), for example from the new "Open wallboard" link on the Overview page. Without logging in, it opens only from IP addresses and ranges on the allowlist under Settings > Public Dashboard (admins only); with an empty list, only logged-in users can open it. Behind a reverse proxy, set `TRUSTED_PROXIES` so the visitor's real IP is checked.
- **Activate or deactivate domains from the list**: click the Active/Inactive badge on the Domains page to switch a domain on or off without opening it.

### Changed

- The Overview page hides inactive domains by default; they are left out of the domain lists, tiles and organisation totals. Tick "Show inactive domains" to include them again (kept in the URL like the other filters).
- The "New sending source" alert now fires once per source name instead of once per IP address. A source is named as on the Dashboard: the ASN organisation, else the reverse-DNS hostname, else the IP. A known service sending from a new IP no longer fires it. The alert lists the source, up to 10 of its IPs and the IP count, and waits until the IP lookup for the report has run. Alerts that already fired per IP stay as they are.
- A domain is no longer flagged "No reports" when reports are only expected now and then. It gets a grey note instead: "Rarely sends mail" when, over the last 90 days, reports arrived on fewer than a quarter of the days (needs 30 days of history), or "No mail seen" when the DMARC record sends reports here but none have arrived yet.
- "Report authorisation missing" is now only flagged for report addresses that reach this app: the domain of `DMARC_RUA_ADDRESS` or of an active ingestion mailbox. Missing authorisations for other report services the domain also uses no longer count as a problem, although the Domains page and the export still list them.

### Fixed

- A domain is no longer flagged "Reports sent elsewhere" when its DMARC record sends reports to one of this app's active ingestion mailboxes (an IMAP account or a Microsoft 365 mailbox). Before, only `DMARC_RUA_ADDRESS` counted. The flag still needs `DMARC_RUA_ADDRESS` to be set.
- On the Dashboard, the domain filter now always lists only the domains of the selected organisation.
- Sending mail through a Microsoft 365 sending account failed with "Invalid base64 string for MIME content". This affected the test email, alert emails and the new user invitations.
- Mail sent through a Microsoft 365 sending account now always comes from that account's mailbox, keeping `MAIL_FROM_NAME` as the display name. Before, it used `MAIL_FROM_ADDRESS` as the sender, which Exchange refuses ("does not have the right to send mail on behalf of the specified sending account") unless it matches the mailbox.

## [1.2.2]

### Added

- **Delete old mailbox messages**: IMAP accounts and Microsoft 365 mailboxes have a new option, "Delete messages older than the retention period". When it's on, the daily cleanup deletes messages older than `DATA_RETENTION_DAYS` from the account's Inbox, Processed and Failed folders. Microsoft 365 moves them to Deleted Items. The option is off by default and can't be turned on when no retention period is set. If one mailbox fails (for example with wrong credentials), the others are still cleaned up.
- Help now covers the Overview page, the "Needs attention" flags, bulk add, search and the trash on the Domains page, organisation PDF reports and two-factor authentication. Users & Roles lists the pages each role can open.

## [1.2.1]

### Added

- **Report authorisation check**: when a domain's DMARC record sends reports to an address on another domain (for example `dmarc@burnacid.com` for `gameforce.nl`), every DNS check now looks up the `v=DMARC1` record that domain must publish (`gameforce.nl._report._dmarc.burnacid.com`). A missing record flags the domain with "Report authorisation missing". Expanding the domain shows each record as found or missing, and the DMARC record generator shows whether it was found at the last check. A wildcard record (`*._report._dmarc.<report domain>`) also counts.
- **Export missing report records**: the Domains page can download every missing authorisation record as a BIND zone file or a CSV, grouped by the domain they must be published in. This app's own report address is included even before a client's DMARC record lists it, so the records can be published ahead of the switch.

## [1.2.0]

### Added

- **Overview page** (new menu item, available to every role): one row per organisation with its domains, message volume, DMARC pass rate, mix of published policies, number of domains needing attention, when the last report arrived and open alerts. Organisations with problems are listed first. Filter by name, period (7, 30 or 90 days) or "Only needing attention", and expand an organisation to see its domains.
- **"Needs attention" flags** on domains. A domain is flagged when:
  - no report has arrived for 7 days (newly added domains get 3 days' grace);
  - its DMARC, SPF or DKIM record is missing;
  - its DMARC pass rate is below 95%;
  - it has open alerts;
  - its DMARC record sends reports to a mailbox other than this app's.

  The flags appear under each domain name, and the Domains page has a "Needs attention" filter.
- **Path to enforcement**: a new Policy column on the Domains page shows each domain's published policy (none, quarantine or reject) and whether it is ready for the next step. Expanding a domain shows a checklist, judged on the last 30 days:
  - at least 14 days of reports and 100 messages;
  - a pass rate of at least 98% before quarantine, or 99% before reject;
  - SPF and DKIM in place.
- **DMARC record generator**: builds the DMARC TXT record to give a client, with a copy button. It keeps the report addresses already in the domain's record and adds this app's. When reports go to an address on another domain, it also shows the authorisation record that domain must publish (`<domain>._report._dmarc.<report domain>`). Without that record, mailbox providers never send the reports.
- **Bulk add domains**: paste a list of domains (one per line, or separated by commas or spaces) and assign them to an organisation in one go. Pasted URLs, wildcards and trailing dots are cleaned up. You get a summary of what was added, what already existed, what is in the trash and what was not a valid domain. DNS records can be checked straight away. Each organisation has an "Add domains" link that opens this with the organisation already chosen.
- **Search and filters** on the Domains page (by name and by organisation, including unassigned domains) and the Organisations page (by name or notes). Filters are kept in the URL, so a filtered view can be bookmarked or shared.
- The domain count on the Organisations page links to that organisation's domains.
- Dashboard filters (organisation, domain, period) are kept in the URL, so links from the Overview open the dashboard already filtered.
- **Connect with Microsoft** for Microsoft 365 mailboxes and the sending account: a tenant admin signs in once and approves access, with no app registration or secret to create per client. Shared mailboxes are supported. Accounts that use their own app registration keep working, and each account can be switched either way.
- **Microsoft 365 App** settings page (admins only) for the shared app registration used by Connect with Microsoft, with a setup guide.
- Footer on every page with the version number and links to the release notes and the GitHub repository.
- Help: a "Moving to enforcement" section under DMARC, SPF & DKIM.

### Changed

- The shared Microsoft 365 app registration is now managed in the app instead of through `MICROSOFT365_CLIENT_ID` / `MICROSOFT365_CLIENT_SECRET`.
- The Microsoft 365 connection test now only uses the permissions the app is actually granted (Mail.ReadWrite for collecting mailboxes, Mail.Send for the sending account). For collecting mailboxes it also reports an inbox folder that doesn't exist.

### Fixed

- Microsoft 365 connection tests failing with "Insufficient privileges" even though collecting and sending worked, because the test asked for a directory permission the app doesn't need.
- Microsoft 365 mail collection failing on messages with attachments, because Graph rejected the way attachments were requested.
- A failed Microsoft 365 connection test no longer leaves a cached token behind, so testing again right after granting consent works.

### Upgrade notes

- New optional setting `DMARC_RUA_ADDRESS`: the mailbox your clients publish in their DMARC `rua` tag. The record generator fills it in automatically and domains that don't report to it are flagged. Without it, neither happens.
- If you set `MICROSOFT365_CLIENT_ID` and `MICROSOFT365_CLIENT_SECRET`, they are copied into the new Microsoft 365 App settings page by the database migration on first start. After that, the app registration is managed on that page and the variables can be removed.
- Database migrations run automatically when the container starts (unless `RUN_MIGRATIONS=false`).

## [1.1.0]

- PDF reports per organisation, including monthly reports.
- Two-factor authentication (TOTP) and further reporting and dashboard improvements.

## [1.0.2]

- Fixed marking processed messages as read.
- Build script for versioned releases.
