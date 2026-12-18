# License: 0BSD (Zero-Clause BSD)

Copyright (C) 2026 by Southern Maine Technology Initiative

Permission to use, copy, modify, and/or distribute this software for any purpose with or without fee is hereby granted.

THE SOFTWARE IS PROVIDED "AS IS" AND THE AUTHOR DISCLAIMS ALL WARRANTIES WITH REGARD TO THIS SOFTWARE INCLUDING ALL IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS. IN NO EVENT SHALL THE AUTHOR BE LIABLE FOR ANY SPECIAL, DIRECT, INDIRECT, OR CONSEQUENTIAL DAMAGES OR ANY DAMAGES WHATSOEVER RESULTING FROM LOSS OF USE, DATA OR PROFITS, WHETHER IN AN ACTION OF CONTRACT, NEGLIGENCE OR OTHER TORTIOUS ACTION, ARISING OUT OF OR IN CONNECTION WITH THE USE OR PERFORMANCE OF THIS SOFTWARE.

This license covers the original CLM code and documentation, including the guide images below. Bundled dependencies in `vendor/` have their own licenses and notices, which remain in their package folders. This disclaimer does not guarantee that any person or organization is immune from liability; seek legal advice for that question.

# CLM (Common Library Management)

A WordPress plugin for library events, room reservations, and staff scheduling, built for librarians by librarians. Developed by the Southern Maine Technology Initiative (a nonprofit) in partnership with the McArthur Library.

Reach out to cleclair@southernmainetech.org with questions, issues or feature requests.

The [CLM Guide](docs/index.html) is a standalone, searchable documentation site. To publish it with GitHub Pages, push these files to the repository, then under **Settings > Pages** select **Deploy from a branch** and choose the desired branch and the `/docs` folder. GitHub will publish the site at the URL shown in Pages settings. Update the guide alongside changes to plugin features and settings.

## Quick install

**Requirements:** WordPress 6.0 or later and PHP 7.4 or later. Newsletter and desk-schedule PDF generation also require the PHP DOM, mbstring, and GD extensions and the bundled Composer dependencies.

1. Download the versioned `CLM-{version}.zip` asset from the [latest GitHub release](https://github.com/cleclair-sudo/CommonLibraryManagement/releases/latest), then in WordPress go to **Plugins > Add New > Upload Plugin**, upload it, and activate **CLM**. Do not use GitHub's automatically generated source archive: it does not include the bundled dependencies. Alternatively, copy the `community-calendar-study-rooms` folder, including `vendor/`, into `wp-content/plugins/` and activate it.
2. Open **CLM > Settings** to add rooms, configure hours and booking rules, and choose your email notification settings.
3. Give staff WordPress accounts with the Editor role, or grant their role the `manage_calendar_system` capability. Administrators and Editors receive the capability on activation.
4. Add `[calendar_events]` to a public page for events only, or `[calendar_event_calendar]` for events and public room bookings. See [Shortcodes](#shortcodes) for other displays.
5. Use **CLM > Room Approvals** for pending room requests and **Event Registrations** to review event sign-ups. The **Home** dashboard links to event management.

The plugin creates its database tables on activation. Deactivating it does not delete events, registrations, rooms, or bookings.

## Everyday guide

CLM's modules can be used independently. Before accepting public requests, check the WordPress site time zone, opening hours, booking rules, privacy settings, and email delivery. Staff need their own WordPress accounts; Administrators and Editors get calendar-management access on activation.

1. **Set up the library:** Under **CLM > Settings**, add rooms, capacities, and colors. Set weekly hours and holiday exceptions, then choose public booking limits, time increments, and whether requests need approval. The **Home** dashboard summarizes today's activity and upcoming requests. Administrators can show, hide, or reorder dashboard links under **Settings > Dashboard menu** without removing module data.
2. **Publish a calendar:** Put `[calendar_events]` on a public WordPress page for events only, or `[calendar_event_calendar]` to include public room bookings. Visitors can browse day, week, or month views, filter events by category or series, print a view or event list, and subscribe to published events. The calendar never displays patron contact details.
3. **Run events:** Select a date on the event calendar as authorized staff to open the event editor. Create a draft or published event with a category, cover photo, room, equipment, and optional registration. The popup labels its expandable sections **Optional settings**. Enable flyer attachments in social media settings to add a separate flyer for posts. Recurrence repeats daily, weekly, or monthly; named series group events on different schedules. Staff review sign-ups and waitlists under **CLM > Event Registrations**. Registrations can ask up to 20 custom questions.
4. **Handle room requests:** Visitors can choose a room and time on a public combined calendar. Pending requests appear under **CLM > Room Approvals**. Staff can approve or deny with an optional comment, or configure valid requests to confirm immediately. If enabled, notification emails offer approval links; anyone who has a link can use it, so send them only to trusted staff.
5. **Use staff tools as needed:** The private staff calendar tracks meetings, time off, and room bookings. Personal calendars and tasks belong to individual staff accounts. The desk schedule is shared and can export a weekly PDF. Communication, Wiki, reports, newsletters, the online staff app, and alert banners are optional tools described below.
6. **Post jobs:** Administrators can publish listings and receive applications by email. See [Careers](#careers).

Event room reservations offer **Setup / cleanup time**: none, 30 minutes, or 1 hour both before and after. A 10–11 AM event with 30 minutes selected reserves the room from 9:30–11:30 AM, while event listings retain 10–11 AM. This applies to event-linked room reservations only, including recurring events and public events created through the room booking form. Room conflict checks include the extra time, even across midnight; equipment and ordinary room bookings are unchanged.

Each general-settings **Save settings** button saves the entire general settings form, even changes made in other sections. Rooms, equipment, and some optional modules have separate save controls. Email relies on the site's WordPress mail setup; test delivery and check spam filtering before relying on notifications. Reminders and waitlist processing also depend on WordPress scheduled tasks.

Administrators can use **Settings > Reset calendars** to reset **Events and rooms** or the **Staff calendar** separately. The events and rooms reset also removes registrations, waitlists, series, and related equipment reservations, and removes event links from tasks; it keeps staff entries and their linked room bookings. The staff reset also removes staff-linked room and equipment reservations but keeps events and other room bookings. Both keep tasks, personal calendars, room definitions, and settings. No cancellation emails are sent. Back up the database first and type the confirmation phrase for the selected reset.

Administrators can import a Brown Bear/McArthur migration ZIP under **Settings > Import calendars**. Select **Events**, **Rooms**, or **Staff calendar** for separate bundles, or **Events and rooms** for an older combined bundle. Back up the database, set the WordPress time zone, and create rooms with names matching the source first. The import needs PHP ZipArchive, JavaScript, InnoDB or MyISAM tables, and an upload limit large enough for the ZIP. Keep the page open and download the review report when it finishes or stops; common review reasons are also shown on the page. Room and staff bundles and the review report can contain private information.

Prepare a migration ZIP before importing; raw CSVs, report exports, and iCalendar feeds cannot be uploaded directly. Put files at the ZIP root without folders or extra files. Every bundle needs `migration-manifest.json` with `{"format":"CLM migration source bundle","version":1,"staff_types":[]}`; supply the source category names in `staff_types` for a staff import. Add `migration-meetingroom.csv` for Rooms, `migration-staff_calendar.csv` for Staff, or `public-calendar-source.json` for Events; the combined option requires the room CSV and event JSON. The ZIP and each uncompressed file may be at most 8 MB, subject to the host's lower upload limits.

Room and staff CSVs require `Start Date`, `Start Time`, `End Date`, `End Time`, `All day event`, `Subject`, `Description`, `Location`, `Contact`, `Categories`, and `ID` headers. Normalize dates to `YYYY-MM-DD`, times to 24-hour `HH:MM`, and all-day flags to `1`; separate categories with semicolons. The event JSON is an array of objects with string fields `title`, `displayed_date` (such as `Dec 31 2026`), `displayed_time` (such as `2:00 pm - 3:00 pm` or `All Day`), HTTPS `url`, `description`, `schema_start`, and `schema_end`. Schema dates start with `YYYY-MM-DD`; multi-day events also need `displayed_end_date` in that format. Optional event fields include `category`, `recurrence_group`, and `image`.

In the import panel, select the calendar and ZIP, click **Import calendars**, and confirm. When the batches finish or stop, check the inserted, updated, and review counts and save the review CSV if offered. Resolve the listed records, checking the calendar before manually adding uncertain entries. Reports under **CLM > Reports** offer separate date-filtered room, equipment, and event CSV downloads; they are summaries, not import bundles or full backups. Use a separate site and database backup for restoration or migration.

MyISAM does not support transactions: an interrupted import or failed reset may leave partial changes that cannot be rolled back automatically. Avoid editing calendars during either operation and keep a database backup. Retry an interrupted import with the same ZIP; an entry left in an uncertain state is reported for manual review rather than silently duplicated. If the database check fails, the importer identifies the affected table and whether it is missing, uses an unsupported engine, or could not be inspected. Neither operation changes table engines.

The importer processes records in batches, updates previously imported occurrences, and updates a single exact title-and-time match if one exists. Ambiguous matches and incomplete records are reported instead of guessed. Existing records linked to room or equipment reservations need review. Room bookings are imported as private, approved reservations and still block conflicts; an exact match to an ordinary existing booking is also made private. Bookings linked to another calendar entry require review. Named room categories must match CLM rooms; `Library Program/Community Rm` maps to `Community Room`, while entries with only `Walk in` or `Misc` require review. Multi-day room bookings are split into daily reservations, and missing room times are treated as full-day.

Staff categories become staff types; the first category is used and additional categories are kept in notes. Source colors are unavailable, so new types use the default staff color and can be changed in settings. Public events use their displayed local times and a link to the source. Bundles can include recurrence groups, multi-day end dates, and image links from the same site's uploads. Images are attached from the media library or added from the uploads URL; an unavailable image is reported for review instead of importing that event without it. Keep the original media files available during the import. Registration settings are not imported. Bundles with source categories use matching event categories, creating missing categories with the source color; unknown categories are reported for review. Existing matching categories keep their configured colors. Reimporting categorized events updates their category, while older bundles without category data use the first configured category for new events and leave existing categories alone. Ambiguous times and older potentially multi-day records are reported. Importing does not send emails. A changed source date or time may be treated as a new occurrence and require manual cleanup; each reset clears mappings only for its selected calendars. Reload settings after importing before saving other settings.

### Social media

Administrators can enable SMM in **Settings > Social media**, enter the Facebook Page ID and Page access token, and optionally configure a linked Instagram professional account and public calendar URL. SMM is disabled by default; disabling it stops publishing without deleting credentials or schedules.

Once Facebook is configured, the event popup's **Optional settings > Publish to Facebook** accordion can schedule a post 0–365 days before the event. Recurring events schedule each occurrence; single events schedule just one. Set the posting time in social media settings, in the site's timezone. Only published events post. WordPress checks every five minutes; low traffic can delay delivery, so use a server cron job for reliable scheduling. Overdue posts run on the next check, never after the event starts.

Review automatic results in **CLM > SMM**. Each occurrence gets one automatic attempt; failures or unknown results are not retried automatically. Editing does not repost attempted occurrences. Uncheck scheduling and save to cancel pending posts. Manual Facebook and Instagram publishing remains available in SMM, separate from automatic schedules; cancel pending schedules before posting manually to avoid duplicates. These are social posts, not Facebook Events. Existing social posts are not updated or removed when CLM events change.

### Careers

1. As an administrator, open **CLM > Settings > Careers** and save application email addresses, one per line or separated by commas. All listings use these recipients; without an address, the application form is unavailable. Customize the heading and instructions, using `{email}` to insert the first address, and optionally enable applicant copies. Use **Save Careers settings** to save this section.
2. Under **CLM > Careers**, add a title and description and publish the listing without a password. Only published, non-password-protected listings appear or accept applications. Return a listing to draft or trash to close it.
3. Add `[calsys_careers]` to a page. Visitors see the newest listings first, with excerpts and links to the full descriptions and application forms. The shortcode is also displayed under **Settings > Careers** and **Settings > Shortcodes**.

Careers follows available Elementor global or WordPress theme palette colors. Override individual colors for listing text and backgrounds, links and buttons, and the application section and form under **Settings > Careers**; clear a color and save to return to the theme default. Choose readable text and background combinations.

Applicants provide their name, email, and message and may attach a resume and cover letter in PDF, DOC, or DOCX format, up to 5 MB each; server upload limits may be lower. When enabled, an applicant can request an emailed copy with the attachments. Emails use the sender name “Career Application” and the configured CLM sender address or WordPress default; mail plugins may override sender details. Replies to the library notification go to the applicant, while replies to a copy go to the first application address. Recipients can see the other notification addresses. WordPress accepting email does not guarantee delivery. If a copy fails, the applicant is told whether the library's application was sent.

New applications and their attachments are saved privately in the WordPress database before the notification is sent. Administrators can review and delete them under **CLM > Careers > Saved applications**; closing or deleting a listing does not remove its applications. Earlier submissions cannot be recovered into the archive. If saving fails, the application is not sent; if email notification fails after saving, the applicant is asked to contact the library before submitting again.

Applications remain until manually deleted or erased through WordPress privacy tools; calendar retention does not remove them. Privacy exports include application details and attachment filenames, not attachment contents. Download files separately if needed before erasing them. Database backups contain applications and attachments, while sent email and backups are not removed by CLM erasure. Review the site's privacy policy, administrator access, backup protection, and email security before accepting applications.

### CLM in pictures

These screenshots from the program guide illustrate the workflow. Some screens show an earlier version; use the current settings and descriptions above when they differ.

#### Rooms and events calendar

![Month view of room bookings and events with category filters and add controls; patron details are omitted.](assets/guide/rooms-events-calendar.png)

#### Personal calendar controls

![Personal calendar with privacy notice, entry controls, filters, and print button.](assets/guide/personal-calendar.png)

#### Room booking limits

![Settings for booking limits, time increments, approvals, and room equipment.](assets/guide/room-booking-limits.png)

#### Opening hours and special dates

![Weekly opening hours and holiday exceptions used to determine public booking availability.](assets/guide/opening-hours.png)

#### Alert banner preview

![Preview of a closure announcement and its color controls.](assets/guide/alert-banner.png)

The banner screenshot predates scheduling and controls for multiple banners. The room booking screenshot predates the current equipment behavior: shortages are reported to staff but do not prevent saving requests.

## Features

### Public calendars and website displays

- **Unified calendar:** Show published events and public room bookings together, or use the event-only shortcode. Visitors can open event details and request a room directly from the combined calendar. The separate room calendar shortcode is for staff only.
- **Day, Week, and Month views:** Switch views and move between periods using the calendar toolbar. On narrow screens, event and combined calendars stack days for easier reading and room requests. The room calendar keeps the full week and month grids, like the staff calendar; swipe horizontally to see all days. Calendar dialogs initially focus their close button on narrow screens so they do not automatically open the keyboard or zoom into the first field.
- **Filters:** Filter events by category, recurring events, or named series. Selecting both event types shows matches for either; leaving both unchecked shows all event types. Category and event-type filters can be combined; room bookings remain visible in combined calendars. The **Filter by category** heading is hidden by default and can be restored in **Settings > Calendar display**.
- **Upcoming event cards:** Display the next three to five published events with images, dates, and a details button.
- **Alert banners:** Add or remove short announcements at the very top of every page — useful for closures or weather notices. Each banner has an optional internal name for organizing events or dates, plus its own enable switch, message, color selection, text styling, optional link, and optional start and end date and time in the WordPress site time zone. Names appear only in the settings; unnamed banners keep their numbered labels. Leave either date blank for an open-ended schedule; an end time is exclusive. Six editable preset colors are shared, with automatic black or white text for readability. One **Sticky** checkbox pins visible banners together while visitors scroll. Manage and preview the stack under **CLM > Alert banner**; the preview shows enabled banners even outside their schedules, and any save button saves all banners and shared settings. Adding and removing banners requires JavaScript. Very large forms may require a higher PHP `max_input_vars` limit; incomplete saves are rejected. On upgrade, named banners and unnamed banners with a message or schedule are retained; unused unnamed slots are removed. Pages check the live banner state, including scheduled changes while a page remains open.
- **Printing:** Print the selected calendar view or, in Month and Week views, a chronological list of published events for the selected period. The event list respects category filters and excludes room bookings. Printing opens a new window, so pop-ups must be allowed.
- **Calendar toolbar:** Public calendars have a bottom bar with labeled print and subscription buttons and an icon-only staff login button. Signed-in users get a logout icon instead, with existing staff actions kept available. The newsletter button opens a printable PDF in a new tab for the displayed month, including all published events rather than just the selected filters. Visitors can open it without signing in.
- **Calendar subscriptions:** Subscribe to the published-event iCalendar feed in Google Calendar, Apple Calendar, or Outlook. The feed excludes room bookings, registrations, and staff entries; refresh timing is controlled by the calendar app, and subscribing does not register anyone for an event.
- **Display settings:** Under **Settings > Calendar display**, change the combined calendar title, week start, initial month, calendar listing font, calendar and settings text size (10–20 px; default 14 px), entry time text size, and event category labels. Event category names on calendar entries are hidden by default and can be enabled separately from public event details. The shared time size can follow the calendar text size or be set separately from 10–20 px. Enable the white calendar background to override the chosen background color without changing entries. Leave the title blank to use the default. Listing fonts use fonts available on the visitor's device, with fallbacks if needed. Under **Settings > Calendar colors**, choose entry and action-button colors, plus calendar text, background and link colors and form text, background, border and button colors. For each staff booking type, event category, and room, apply its selected color to the background or text; the other is automatically black or white for contrast. Event, room and staff calendars can each override the shared link color; combined calendars use the shared color. Entry title links use the entry text color instead of the link color. Leave color fields blank to use their defaults and choose other text and background combinations with enough contrast. CLM screens use their own typography instead of the site's theme fonts and sizes.
- **Calendar entries:** Titles and times wrap within their day rather than overlapping neighboring days. Under **Settings > Calendar display**, choose rectangular or rounded entry corners. Staff can select an event or room booking title to open its details and editing controls; linked room reservations open the event editor and pending bookings retain their approval link.
- **Event category colors:** Events use their category colors in public and staff calendar views.
- **Privacy-aware display:** Public room entries never reveal patron contact details. Hide room names, pending status, or all room bookings from logged-out visitors. Approved bookings have no status label. When room names are hidden, public bookings use the default room color.
- **Theme integration:** Calendars and forms are native WordPress shortcodes that can be placed in pages, posts, or shortcode blocks. Calendar form outlines and buttons use the Elementor accent color when available, or maroon otherwise. Calendar pages send no-cache headers because staff controls depend on login status; clear page, host, or CDN caches after updating.
- **Alert-bar layout:** The public alert bar checks its width and horizontal position on load, resize, and mobile orientation/viewport changes, adjusting itself when theme margins or padding leave it inset or overflowing. Mobile sizing is capped by the visual viewport with pinch zoom accounted for, rather than trusting an already-stretched document width. Long messages wrap, and inline-size containment and clipping keep the banner's own contents from widening the page. Viewport correction requires JavaScript and does not change the theme's margins or hide horizontal overflow elsewhere on the site.

### Events, recurrence, and series

- **Event management:** Staff can create, edit, publish, and draft events; add descriptions, categories, cover photos from the WordPress Media Library, registration limits, rooms, and equipment. Before saving an event or staff entry with a room, CLM checks availability; if the selected room conflicts, a popup appears and the filled form stays open so staff can change the room or time. Cover photos appear on upcoming-event cards, listings, and event details. An optional flyer is used for social posts when enabled and present; otherwise posts use the cover photo.
- **Configurable categories:** Add, rename, and remove event categories. Categories still used by saved events are retained.
- **Recurring events:** Repeat an event daily, weekly, or monthly, ending on a date up to two years away or after up to 100 occurrences. Each occurrence has its own event and registrations.
- **Recurring edits:** Edit one occurrence, this and future occurrences, or all occurrences (the default). Chosen fields, including room and equipment, are applied to the selected occurrences; dates shift by the corresponding amounts and registrations stay with their original occurrences. Room conflicts reject the entire group edit; equipment shortages do not. Deleting an occurrence deletes only that occurrence.
- **Staff recurrence:** Newly created repeating staff entries can also be edited one at a time, from an occurrence onward, or as a whole; linked rooms are updated and room conflicts reject the group edit. Group edits require InnoDB for the staff, room, and booking tables. Previously created staff repeats are not automatically linked.
- **Named series:** Group individually scheduled events under a named series, independently of recurrence. Published series events appear together in event details, including past events; drafts remain private.
- **Linked rooms:** Reserve an active room for an event, including multi-day events. Conflicting room reservations for newly created recurring occurrences are skipped and reported; those event occurrences are still created.

### Event registration and waitlists

- **Online registration:** Collect attendee names and email addresses, prevent duplicate registrations for the same event and email, and use site-wide and event-specific capacity limits and registration cutoffs.
- **Per-event control:** Enable or disable registration for each event and optionally show attendee counts and capacity publicly. Site-wide registration is enabled by default, while new events do not enable registration by default unless that setting is changed. Public counts are enabled by default for new events; existing events retain their prior visibility setting on upgrade.
- **Custom forms:** Customize instructions, labels, privacy notice, button text, and result messages. Add up to 20 default or event-specific fields: short text, paragraph text, email, phone, dropdown, or checkbox. Fields can be required.
- **Staff review:** View registrations and custom answers under **Event Registrations**. Draft upcoming events are included there; past events remain accessible through the event manager.
- **Series sign-ups:** Attendees can select eligible events in a named series or select all. The current event is always selected; additional events must be open and have matching registration questions. Results show successes and individual failures; additional events are not automatically waitlisted.
- **Recurring sign-ups:** Staff can allow attendees to register for all upcoming occurrences of a recurring event. Unavailable, full, or question-mismatched occurrences are reported individually.
- **Waitlists:** Visitors can join a full event's waitlist using the same registration details. When a place opens before registration closes, the earliest waiting person is registered and emailed. Staff can cancel registrations and waitlist entries; patrons cannot cancel themselves.
- **Confirmations and reminders:** Optional immediate confirmations and 24-hour reminders are configured separately under **Settings > Event emails**. A registration remains saved if its confirmation cannot be sent, and the attendee is told to contact staff. Reminders require attendee opt-in and run through WordPress's hourly scheduled task; disabling the global reminder setting also disables previously opted-in reminders. Failed reminder sends are retried before the event; successful sends are not repeated. The hourly task also reconciles waitlists, even when reminders are disabled.
- **Registration alerts:** Send staff alerts to the staff notification address and optionally specify up to 10 event-specific addresses for registration updates.

### Room requests and bookings

- **Public requests:** Visitors choose an available room, date, and time and can include an optional reason. Public requests are for a single day and use the site's timezone.
- **Approval workflow:** Requests require staff approval by default; settings can instead confirm valid requests immediately. Review pending requests under **Room Approvals**, approve or deny them, and optionally include a comment in the requester's email. Staff enter their initials when approving a request, including through an email approval link.
- **Availability and conflicts:** Room forms show a live conflict warning, and availability is checked again on save. Overlapping pending requests and approved bookings are treated as conflicts; public requests cannot override them.
- **Booking rules:** Configure the maximum advance window, minimum notice, allowed time increment, and optional maximum public-request duration. A duration of zero means no maximum; staff bookings are exempt.
- **Opening hours:** Configure weekly hours and special dates, including annually recurring exceptions. A specific-date exception takes precedence over an annual one. Public requests follow the selected day's hours, and closed days do not show a request button.
- **Time choices:** Room-request dropdowns use 15-minute intervals and also enforce any stricter configured public increment. Existing staff bookings at other times remain editable.
- **Staff bookings:** Staff enter a title and initials for private confirmed bookings; contact details are only requested for public requests. The staff and room calendars show saved initials after the title. Staff may book outside opening hours with a warning. A staff double-booking requires acknowledgment; for a recurring public event created from the room form, that acknowledgment covers only the first occurrence.
- **Recurring rooms:** Staff can repeat private room bookings daily, weekly, or monthly, up to 100 occurrences or an end date within two years. Public requests remain single bookings. Conflicting occurrences are skipped and reported. Edit one, this and future, or all occurrences (the default); conflicts leave those occurrences unchanged. The shown title, room, and equipment apply to the selected bookings, and dates shift together. Deleting a booking removes only that occurrence. Group creation and editing require InnoDB for the room, booking, equipment, and equipment reservation tables.
- **Recurring room imports:** A room migration CSV may include a `recurrence_group` UUID for each occurrence. Without that column, repeated source IDs are linked only when their title, room categories, time, and status agree and the starts are unique; ambiguous IDs are imported separately and reported for review. Unrelated single rows do not clear existing recurrence links. Groups are linked separately for each room and multi-day segment. The provided 2026–2028 bundle uses repeated source IDs, not matching titles, and contains only source dates. As with other room imports, unrecognized rooms are reported for review and retries use the same import mappings.
- **Room directory:** Add rooms, set capacities and colors, and mark rooms unavailable for new reservations. Rooms with booking history or linked staff entries cannot be deleted; mark them unavailable instead.
- **Linked reservations:** Events and staff-calendar entries can reserve rooms for their scheduled time. Multi-day reservations are split into daily segments and block overlapping public requests.

### Equipment and staff scheduling

- **Equipment inventory:** Add equipment, set quantities, and mark items unavailable for new reservations. Quantities can be updated even when requests exceed the inventory; saved equipment requests are kept.
- **Equipment reservations:** Attach equipment to room requests, staff room bookings, or events, including events without a room. Requested quantities are recorded, but equipment shortages do not block requests, approvals, event saves, or recurring-event edits. Staff decide what equipment can be supplied. Items marked unavailable still cannot receive new requests or increased quantities. Staff calendar entries no longer reserve equipment; their previous equipment reservations are released on upgrade.
- **Room equipment requests:** Under **Settings > Room booking rules**, admins can turn equipment requests on or off for public and staff room booking forms. When enabled, equipment is in a collapsed section. Existing room reservations remain in place when disabled; event editors are unaffected.
- **Equipment email notifications:** Under **Settings > Email notifications**, enable alerts and enter up to 10 recipient addresses. New room or event equipment requests and edits to their equipment or date and time send a summary after saving; recurring-event changes are grouped into one email per recipient. Emails include quantities, dates, and the room when available. They do not send for room approval decisions or cancellations. Delivery failures are logged and reported without undoing the saved booking or event.
- **Private staff calendar:** Manage meetings, sick time, time off, and other configurable booking types in a separate calendar visible only to authorized staff. A single entry spanning multiple days appears as a bar above each affected week's daily entries; separate entries remain separate. Type labels are hidden on calendar entries by default but remain in entry details; enable them under **Settings > Calendar display**. Filter entries by type, add optional private notes, and use 15-minute time choices; existing entries at other times remain editable.
- **Recurring staff entries:** When creating a staff entry, select **Recurring entry** and repeat daily, weekly, or monthly, ending after up to 100 entries or on a date within two years. Repeats keep the same local time. Each saved entry can be edited or deleted separately. A selected room is booked on the same schedule, even when bookings overlap; staff see **Double bookings were found, please review the calendar**. A database failure rolls back the whole creation rather than leaving a partial schedule.
- **Desk schedule builder:** Open **CLM > Desk schedule** to manage a saved initials roster and three editable desk names, create a week from opening hours, select staff and click time slots to assign or clear them, and save or download a single-page landscape PDF with all three desks side by side. The schedule is shared by calendar staff and does not create staff-calendar entries or room reservations.
- **Personal calendars:** Each authorized staff user can create any number of personal calendars under **CLM > Personal calendars**, visible only to that account. They work like the staff calendar and use the shared booking types, colors, week start, and type filters, but entries are never shown to anyone else, have no shortcode, and do not reserve rooms or equipment. Users can add personal categories (name and color, private to the account) that appear alongside the company booking types, and set "Sync with initials" on a calendar to also display staff calendar entries and room bookings saved with those initials as read-only entries. Deleting a personal calendar removes its entries.
- **Personal tasks:** Each authorized staff user can enable their own task sidebar under **CLM > Settings > My tasks**, without administrator assignment. The setting is off by default and affects only that account. Once enabled, use the checkmark button in the dashboard, on calendars, or in the staff app. Tasks have either a due date with an optional time, or attached events (not both). The default time is 9:30 a.m. in the site time zone, including for existing date-only tasks. Select or clear the event checkboxes to attach or remove events; for multiple events, the earliest start determines the task's reminder and position in the list. Open **Add to calendar** to add the task to personal calendars as an all-day entry under a chosen category. Tasks remain tasks, never events. They are private to the account; disabling the sidebar does not delete them. Deleted events are no longer available to attach.
- **Task notifications:** Choose reminder times for each device using the settings icon in the staff app. Notifications say **Task due: [task text]** and may appear on the lock screen. See [Staff app push notifications](#staff-app-push-notifications) for setup and timing.
- **Staff controls:** Authorized staff can add, edit, and delete entries from the calendar or dashboard. Event, room-booking, and staff-entry creation or editing requires staff initials; the most recent initials are visible only to staff. Public room requests do not require initials.
- **Staff entry details:** Select a staff calendar entry to see its details, then use **Edit entry** at the bottom to change or delete it.
- **Quick event editor:** Title, initials, category, visibility, and start/end dates stay visible. Description and images, repeat and series, room and equipment, and registration and capacity are grouped in collapsed accordions in both event editors. Saving remains outside the accordions; invalid fields automatically reveal their section. Collapsing a section does not disable its options or discard entered values.
- **Staff dashboard:** The Home page summarizes events and staff entries scheduled in the next seven days, along with pending room requests and today's remaining and in-progress items. Separate **Event calendar**, **Room calendar**, and **Staff calendar** views keep entries distinct. An event's linked room reservation appears on the room calendar and can be edited through the event.
- **Dashboard menu:** Administrators can reorder or hide CLM links in **Settings > Dashboard menu**. By default, Event calendar, Room calendar, Room Approvals, Event Registrations, Reports, Staff calendar, Careers, Settings, and About are shown. Home and all other optional links start unchecked. Settings always remains available. Saved menu choices are preserved on updates; hiding a link does not disable its module or remove its data.
- **About:** Open **CLM > About** for project information, the support contact, and a **Donate** button linking to PayPal.

### Email notifications and approvals

- **Notification options:** Enable staff room-request alerts, room-requester receipts, event-registration confirmations, staff registration alerts, and event reminders independently. Registration confirmations are enabled by default for new settings; the other optional notifications are off by default. Existing saved preferences are preserved.
- **Room-request recipients:** Enter up to 10 notification addresses under **Settings > Email notifications**. Each receives a separate email. If the list is empty, the staff notification address is used; otherwise only the listed addresses receive room alerts. Staff event alerts and the test email continue to use the staff notification address.
- **Approve and deny links:** Staff emails for pending requests can include HTTPS links that work without a WordPress login. Opening a link displays a confirmation page with an optional requester comment; the request changes only after confirmation, and normal conflict checks and requester notifications still apply.
- **Link settings and security:** Turn the email links on or off and choose a validity period in days or **Never expires**. Links require an HTTPS WordPress admin URL and are enabled for seven days by default. Turning them off pauses previously sent links; re-enabling restores those that have not expired. Duration changes apply only to new links. Anyone holding or forwarded a link can make a decision, so send notifications only to trusted recipients. A never-expiring link remains usable until the request is decided or deleted. If links cannot be created, the staff email directs recipients to WordPress Room Approvals.
- **Custom templates:** Edit each notification's subject and plain-text message. Messages are sent as styled HTML, with labeled lines presented as form-style details. Templates support `{subject}`, `{message}`, and the additional placeholders listed for each email. Approval and denial templates must contain `{message}` or `{comment}` so staff comments are delivered.
- **Sender, logo, and testing:** CLM emails show the WordPress site title as the sender name (or CLM if the title is blank), except career applications, which use “Career Application.” Configure a plugin-only sender address and place the WordPress site logo at the top or bottom of supported emails. Leave the address blank to use the WordPress default address. Mail services or SMTP plugins may override sender details. Save settings before using **Send test email**, which sends to the staff notification address.
- **Cancellations:** Staff can include a message when deleting an event that has not ended or cancelling a public or staff-created private room booking. Event attendees, waitlisted people, or the room contact receive the applicable notice. Deleting an event also deletes its registrations and linked room reservation. Cancellation messages are not saved. Templates can use `{message}` and `{comment}`; standard details and any otherwise omitted staff message are appended when necessary. Waitlist and status emails use WordPress mail regardless of optional submission-confirmation settings.
- **Delivery:** Email uses the website's WordPress mail configuration. Configure and test your host's mail service, sender authorization, and spam filtering; WordPress accepting an email does not guarantee inbox delivery. Logo images may be blocked by email clients. Delivery failures are logged and, for staff actions, shown in a notice. Reminder and waitlist timing depends on site visits or a server cron triggering WordPress scheduled tasks.

### Staff communication

- **Administrator-assigned access:** Under **CLM > Settings > Communication**, administrators can turn the module off for everyone, including administrators, or assign access to individual calendar staff accounts. Existing messages and staff assignments are kept when the module is disabled. While enabled, administrators with calendar access can use communication; removing module or calendar access blocks further reads, posts, and attachment downloads without deleting previous messages.
- **Shared channels:** Administrators create named channels under **CLM > Communication**. All assigned staff can read and post in every channel. This release does not include private channels, direct messages, threads, unread badges, or voice/video calls.
- **On-page chatbox:** The **Communication** button beside the task checkmark and the staff app's Communication tab open a chatbox without leaving the calendar. The dashboard Communication page also provides this button. It is available even when personal tasks are disabled. Close the chatbox with its close button or Escape.
- **Load on demand:** Calendar pages render only an empty chatbox shell; channels and messages are requested after opening it. Closing it stops refresh polling and cancels pending reads. The initial message request loads only the latest 50 messages, without attachment contents. Files download separately when clicked.
- **Message history:** Messages are saved in WordPress and refresh every ten seconds only while the chatbox is open and the page is visible. Load older messages in batches of 50; reading history pauses automatic refresh until **Refresh messages** returns to the latest conversation. Reopening the chatbox or refreshing also loads newly created channels. Staff can delete their own messages; administrators can delete any message. Deleting a message also deletes its attachment.
- **Private attachments:** Attach one PDF, JPG, PNG, or plain-text file of up to 5 MB per message, subject to the host's upload limits. Files are stored in the plugin database, not the public Media Library, and download access is checked each time. Database backups include attachments, and base64 storage adds roughly one-third to file sizes. Do not post patron information; this is an internal coordination tool, not a confidential records system.

### Internal documentation wiki

- **Administrator-controlled module:** Enable the wiki under **CLM > Settings > Wiki**. It is off by default. When enabled, **CLM > Wiki** appears in the WordPress dashboard for calendar staff. All calendar staff can read and edit every wiki page and manage folders. Turning it off hides the menu and blocks the editor, folder management, and file downloads without deleting anything.
- **Dashboard only:** The wiki has no calendar button, public shortcode, public page, or staff-app tab. Its documents are not included in public site searches or exposed through WordPress REST endpoints.
- **Pages and editing:** Use **New page** to write documentation with WordPress's Visual/Text editor: headings, lists, links, formatted text, and HTML. Save or publish the page, then read it in the wiki's document view. Publishing a wiki page does not make it public. **Manage pages and revisions** opens the native page list and editors; WordPress revision history and its usual editing-lock behavior apply. Revision availability follows the site's WordPress configuration.
- **Nested folders:** Use **Manage folders** to create folders and select parent folders. Assign pages using the editor's Wiki folders panel; a page can belong to multiple folders. The wiki browser filters by folder (including its descendants) and searches page titles and text, with 20 pages per list page.
- **Private files:** The editor's **Private attachments** panel accepts PDF, JPG, PNG, GIF, WebP, plain text, DOC/DOCX, XLS/XLSX, and PPT/PPTX files, up to 5 MB each and subject to host limits. Attach one file per save and repeat to add more. Files are stored privately in the plugin database rather than the public Media Library. The native public-media upload button is disabled in wiki editors. Download links can be copied into documentation; they remain usable only while the reader has wiki access. Files are downloaded separately, not embedded as inline images.
- **Removal and storage:** Select **Remove on save** to delete attachments. Trashing a page blocks its file downloads but preserves files for restoration; permanently deleting it removes its attachments. Attachment errors are reported separately because WordPress may already have saved the document. Backups include wiki documents, folders, revisions, and files; base64 file storage adds roughly one-third to file sizes. Automatic calendar retention does not remove wiki documentation. Do not store patron or other confidential personal information.

### Reports, newsletters, and privacy

- **Reports and CSV:** Preview date-filtered room, equipment, and event reports and download separate CSV files. Dates are inclusive and use the site's timezone. Room and equipment reports show approved reservations, including private staff usage without personal contact details. Event reports include published and draft events overlapping the range and registration counts. Equipment usage predating the feature cannot be reconstructed.
- **Monthly newsletter PDF:** Under **Settings > Newsletter**, choose a month and download a two-column PDF of published events overlapping that month. Events are listed in chronological order with their titles, dates, times, and up to the first two sentences of their descriptions; longer excerpts are shortened. The newsletter continues onto additional pages as needed and does not include images. Drafts, registrations, and room bookings are excluded.
- **WordPress privacy tools:** **Tools > Export Personal Data** and **Tools > Erase Personal Data** include CLM records associated with the requested email address. Erasure anonymizes matching room bookings and registrations while retaining counts, and removes matching waitlist entries.
- **Optional retention:** Set a retention period in days, or leave it at zero to disable automatic cleanup. Older room bookings and registrations are anonymized after the booking or event ends; older waitlist entries are removed. Cleanup runs in batches through WordPress scheduled tasks and permanently removes contact details, request reasons, and registration answers.
- **Permissions:** Only users with `manage_calendar_system` can view staff schedules or manage calendar content. The staff login link uses the normal WordPress login; there is no separate plugin password system.
- **Time display:** Calendars, forms, reports, newsletters, and emails use 12-hour AM/PM display independently of the WordPress time-format setting. Opening hours are entered with AM or PM; stored times and calendar exports remain machine-readable.

## Shortcodes

Add these to a page, post, or shortcode block:

| Shortcode | Display |
| --- | --- |
| `[calsys_careers]` | Published, non-password-protected job listings and links to their application forms. |
| `[calendar_event_calendar]` | Unified calendar of published events and pending or approved public room bookings. |
| `[calendar_room_calendar]` | Compatibility alias for the unified calendar. |
| `[calendar_events]` | Published events, event details, and registration forms. |
| `[calendar_upcoming_events]` | Current and upcoming event cards; select a title for details and registration. Defaults to three. Use `count="4"` or `count="5"` to show more, up to five. |
| `[calendar_rooms]` | Staff-only room calendar, including event-linked room reservations. |
| `[calendar_combined]` | Combined events and public room bookings calendar. |
| `[calendar_staff_calendar]` | Staff-only monthly calendar. Visitors without staff access cannot view schedule details. |
| `[calendar_staff_app]` | Dedicated installable staff and room calendar app page; see [Staff calendar app](#staff-calendar-app). |
| `[calendar_system]` | Unified calendar, upcoming event listings, and registration forms. |
| `[calendar_room_request]` | Standalone public study-room request form; requests follow the configured approval process. |

Use only one calendar shortcode on a page. The calendar subscription URL is available on the public calendar and under **Settings > Shortcodes**.

## Staff calendar app

The staff app is an online-only progressive web app (PWA). It provides the staff and room calendars, personal tasks when enabled, and Communication when assigned, without the WordPress dashboard or site navigation. The room calendar shows room bookings, including event-linked reservations. Bookings, messages, permissions, and settings remain in WordPress.

1. Install or update the plugin, then confirm the website uses HTTPS and WordPress **Settings > Permalinks** uses a permalink structure that gives pages trailing-slash URLs (such as **Post name**).
2. Create and publish a new, public, non-password-protected page, not the site home page. Put `[calendar_staff_app]` on that page by itself. Use a dedicated page that is not a parent of other pages. Do not put other content or calendar shortcodes on it: the app replaces the page's normal theme and content.
3. Open the published page on each device and sign in with a WordPress account that has `manage_calendar_system` access. Visitors without access cannot open either calendar in the app. Exclude the app page and its query-string URLs from any page, host, or CDN cache.
4. On iPhone or iPad, open the app page in Safari, tap **Share**, then **Add to Home Screen**. On Android, open it in Chrome and use the browser menu's **Install app** or **Add to Home screen**. Desktop Chrome or Edge may offer **Install app** in the address bar or browser menu. Browser wording varies.

Open the installed icon to use the app. It requires an internet connection and a working WordPress site; it does not store staff or room calendar data for offline use. If offline, it displays a connection message rather than accepting bookings. Staff can sign out from the calendar; WordPress sessions and permissions still apply.

The app uses the WordPress theme's site logo as its icon when available. For the best compatibility across devices, use a square PNG or JPEG at least 512 pixels wide; some browsers may use the bundled CLM icon for smaller or non-square logos. Existing installed icons may not update immediately.

The staff app prevents touch zoom gestures and uses larger form text to avoid automatic zoom on mobile devices. Browser and system accessibility settings may override zoom restrictions.

### Staff app push notifications

Push notifications require HTTPS, PHP 8.2 or newer, and the PHP curl, mbstring, and OpenSSL extensions. The rest of CLM retains its PHP 7.4 minimum. The server must be able to reach supported browser push services. On iPhone and iPad, add the app to the Home Screen and open it there before enabling notifications.

1. Open the staff app on each device and use the settings icon beside the calendar tabs. Choose **Enable on this device** and allow notifications when prompted.
2. Choose and save notification preferences on that device; choices are separate for each registered device and are managed only in the staff app. Existing account preferences provide the initial choices for previously registered devices and newly registered devices. **Disable on this device** removes that device and its saved choices. Browser or operating-system settings can also block notifications; a permission prompt may not reappear if permission was already granted.
3. Choose any combination of task reminders 24 hours, 4 hours, 1 hour, or 15 minutes before the task. A task with a due date uses its chosen time, or 9:30 a.m. if no time is set, in the site's time zone. Tasks linked to events use the earliest linked event's start. Undated tasks without events have no reminder.
4. Optionally enter your initials and choose any combination of 24-hour, 4-hour, 1-hour, and 15-minute reminders for matching events, staff entries, and staff-created room bookings. Existing one-hour initials reminders stay selected after an update. Initials record the most recent editor, not an assignment. A room reservation linked to an event or staff entry does not produce a separate reminder.
5. If you have Communication access, optionally receive alerts for other people's new messages. Your own messages do not trigger alerts.

Task reminders say **Task due: [task text]**. Initials-based reminders show the event or staff entry title, or the room name for a room booking. These details may be visible on a device's lock screen. Communication notifications do not show message details; open the app and sign in to see them. Subscriptions are associated with your account and device, so disable them before sharing a device. Your preferences and registered-device count are included in WordPress privacy exports, and erasure removes preferences and subscriptions. Push service endpoints and encryption keys are stored in the database; protect backups and do not publish them.

Reminders are checked every five minutes by WordPress scheduled tasks. A reminder is sent only within 15 minutes after its chosen threshold and before the item starts; infrequent site visits or a stopped cron can cause it to be missed. Configure a reliable server cron and keep the site online. Communication notifications also depend on scheduled tasks; push service or device delivery is not guaranteed.

Check the site time zone under **WordPress > Settings > General > Timezone** if reminders arrive at the wrong time. A named city follows local daylight saving time; changing this setting affects the whole site.

To check the site's PHP version, open **Tools > Site Health > Info > Server** in WordPress. PHP is normally changed in the hosting control panel or by the hosting provider, not in CLM. [WordPress recommends PHP 8.3 or newer](https://wordpress.org/about/requirements/). Before changing it, back up the site and database and check theme and plugin compatibility. After switching, confirm the effective PHP version in Site Health and ask the host to confirm the required extensions are enabled.

## Settings

The main **CLM > Settings** page groups categories into expandable accordions. Section links open the matching category, and categories with status messages or invalid fields open automatically. Without JavaScript, the general settings remain expanded and usable; staff app notification preferences and device controls require JavaScript.

Each general-settings accordion contains a **Save settings** button. Any of these buttons saves all current changes in the general settings form, including changes in other accordions. Independently saved sections, such as module access, rooms, and equipment, keep their own controls.

## Desk schedules

1. In **CLM > Settings > Room booking rules**, set weekly opening and closing times and any holiday exceptions. Each day must have finite hours or be marked closed; **Unrestricted** cannot define a desk schedule.
2. Open **CLM > Desk schedule**, expand **Desk names and staff roster**, and save your three desk names and one initials entry per staff member. Initials use 1-10 letters or numbers and must be unique.
3. Choose a **Week beginning** date and click **Create this week**. The initial date follows the calendar's week-start setting; you can choose another start date. Blocks are normally 30 minutes, with shorter blocks where opening or closing times fall between half-hours. Closed days cannot be assigned.
4. Choose a desk, select one or more initials, and optionally enter a note of up to 60 characters. Click an empty time slot to apply the selected initials and note. Click an assigned slot again to clear it. Your selections remain ready for additional slots. A note can also be assigned without initials, for example **Staff meeting**. There are no browser confirmation or leave-page prompts; save before leaving.
5. Add optional **Programs this week** in the box below the schedule, one program per line (up to 2,000 characters). Programs are saved separately for each week and printed below the PDF grid; leave blank to omit them.
6. Click **Save week**, or **Save and download PDF** to save the current assignments and programs and download all three desks on one landscape letter page. Closed weekdays are omitted from the PDF grid and listed with the hours below it. Dense schedules use a slightly smaller font; if the content still cannot fit without clipping, the download reports an error rather than truncating assignments. The saved week is kept even if PDF generation fails.

Opening hours automatically follow the current settings whenever you open a saved week, including past weeks. Assignments keep their original time coverage; newly opened time is left blank. Assignments outside changed hours appear in a retained-assignment warning list instead of being deleted, are excluded from the grid and PDF, and return automatically if hours cover those times again. Extra block boundaries are kept where needed to preserve existing assignments precisely. If hours change while the editor is already open, reload the week before saving or downloading.

Weeks retain their own desk names and roster; later desk-setup changes apply only to newly created weeks. Use **Open week** to return to an existing schedule. All calendar staff can edit the shared schedule; stale saves are rejected if someone else saves first. JavaScript is required for the editor. Assignments are manual: the builder does not check staff availability, enforce rotations, or prevent choosing the same initials at multiple desks.

Desk schedules and the initials roster are stored privately in the WordPress database, not in public uploads or calendar feeds. Downloads require calendar-staff access. Database backups include them; the calendar's automatic retention cleanup does not remove desk schedules.

## Privacy considerations

An anonymized future reservation still occupies its room or event place; staff should cancel it separately if the person wants to free that place. Export and erasure cannot identify personal information entered in another person's free-text responses or remove information from emails, backups, logs, or other plugins. Review the site's privacy policy and retention requirements before enabling automatic cleanup.

Personal tasks and their notes are included in WordPress personal data exports and erasure requests for the account email. The automatic booking and registration retention cleanup does not remove tasks.

Communication exports include the account's messages, channel names, attachment filenames, and timestamps, but not attachment file contents. Download files separately while the account has communication access. WordPress erasure removes that account's messages and attached files; automatic booking and registration retention does not remove communication history. Erasure does not remove copies quoted by other users, downloaded files, or backups.

When room bookings are hidden from logged-out visitors, signed-in users can still see public bookings, and room requests and availability checks continue to work. Clear any page or CDN caches after changing this setting.

## Updates

Back up the site and database before updating. To update manually, upload the new ZIP under **Plugins > Add New > Upload Plugin** and select **Replace current with uploaded**. Keep the `community-calendar-study-rooms` folder name in the ZIP; plugin data is stored in the database.

Install the first CLM release manually when upgrading from CommonCalendar or CommonsCal: older versions expect the old plugin name and ZIP filename during automatic updates. CLM keeps the existing plugin folder, database settings, capabilities, and shortcodes.

Once [the GitHub repository](https://github.com/cleclair-sudo/CommonLibraryManagement) is public, an active CLM installation also checks its latest published GitHub release during WordPress's normal plugin update checks. Install updates from **Plugins** or **Dashboard > Updates**, or enable WordPress auto-updates. The repository must be public and the site must be able to reach GitHub. Use **Dashboard > Updates > Check again** to check again. If the check fails, WordPress displays a warning; uploading a ZIP remains available.

For each update, increment the final version component and create an updated plugin ZIP outside the repository; do not check ZIPs into Git. For each GitHub release, tag a stable version such as `v0.09.111`, publish the release (not a draft or prerelease), and attach a ZIP named `CLM-0.09.111.zip`. Its single top-level folder must be `community-calendar-study-rooms` and contain `community-calendar-study-rooms.php` with the same version and Update URI. The updater also accepts legacy `CommonCalendar-{version}.zip` releases, preferring the CLM ZIP when both are attached. The ZIP must contain the complete plugin, including `vendor/` and `push-vendor/`, not GitHub's automatically generated source archive. Do not reuse a release version; WordPress only offers newer versions. The first version with GitHub update support must itself be installed by ZIP.

## Developer notes

`community-calendar-study-rooms.php` is the WordPress plugin entry point; keep it at the plugin folder root. Feature code is organized under `includes/`:

- `core.php` and `updates.php`: database setup, settings, shared helpers, registration-field definitions, and GitHub release checks.
- `frontend-forms.php`, `calendars.php`, and `ical.php`: public and staff forms, calendar displays, shortcodes, and event subscriptions.
- `desk-schedule.php` and `desk-schedule-pdf.php`: shared weekly desk schedules, roster setup, staff-only editing, and landscape PDF layouts. The PDF renderer is shared with `newsletter.php`.
- `admin-settings.php` and `admin-management.php`: settings, dashboard screens, and staff management actions.
- `room-validation.php`, `room-actions.php`, and `room-hours.php`: room availability, conflicts, booking actions, and opening hours.
- `events.php`, `event-series.php`, `registrations.php`, and `waitlist.php`: event scheduling, series, registration, reminders, and waitlist promotion.
- `equipment.php` and `reports.php`: equipment inventory and reservations, report previews, and CSV exports.
- `privacy.php` and `newsletter.php`: privacy tools and monthly newsletter PDF export.
- `tasks.php` and `communication.php`: private personal tasks, administrator-assigned shared staff messaging, and protected attachments.
- `pwa.php` and `push.php`: the staff app, per-device push subscriptions, and notification scheduling.
- `wiki.php` and `files.php`: dashboard-only documentation, nested folders, native WordPress editing, and shared private-file handling.
- Dashboard styles are in `assets/calendar-system-admin.css`.

After changing PHP dependencies, run `composer install --no-dev` and include the resulting `vendor/` folder in the plugin ZIP.
The isolated push dependencies use `push-composer.json` and `push-composer.lock`: run `COMPOSER=push-composer.json composer install --no-dev` on PHP 8.2 or newer and include `push-vendor/` in the ZIP. In PowerShell, set `$env:COMPOSER = 'push-composer.json'` before running Composer, then remove that environment variable when finished.
