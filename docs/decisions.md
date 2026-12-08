Students join by room code and approved email, and only students can join.
A generic error is returned for every join failure.
Removing a member also removes their approved email.
A supervisor can have at most 20 active rooms.
Version 1 is published automatically, and later edits need supervisor approval.
Only one version can wait for review at a time.
Files are served through signed links that expire after 30 minutes.
Full papers are emailed and never stored.
Comments are one level deep, plain text only, and members only.
Likes are one per person, with no self-likes.
Ratings are 0 to 10, set by the room supervisor, private to the author and supervisor.
Archived rooms are read-only for comments and likes.
The public dashboard is visible to approved students, supervisors and experts only.
Public view hides emails, ratings, room code, institute and batch.
Public comments and likes are separate from room comments, and one like counter is shared.
Contact requests: one per expert per repost, emails revealed only after acceptance, no message text in emails.
Withdrawing a repost deletes its contact requests.
The post's author is emailed when an expert requests contact and when the supervisor accepts. No addresses are shared with the student. The supervisor arranges introductions.
One board per room per month, published in one step. There are no drafts, and the front-end holds the draft.
Entries store the score at publish time. Scores are visible to the supervisor only.
Only active, rated posts from the same room can be ranked. Ranks are 1..n with no gaps, at most 10.
A mistaken board can be deleted and republished, and the deletion is audited.
Video verification is required before an admin can approve any pending user. Python (OpenCV) gives an advisory check only, and the admin decides.
Random one-time 6-digit code, 15-minute expiry, explicit consent, private storage, signed 10-minute admin links, 30-day retention.
The automatic check never blocks an upload (not_run is allowed).
Only approved accounts can be suspended, and unsuspending returns them to approved. Pending and rejected users are never "suspended".
Posts are removed by status and can be restored. Comments are deleted with their replies.
Users report posts and comments they can see, once each. Admins dismiss or resolve, optionally removing the content.
Reports show display names only. All admin actions are audited.
The landing page content comes from three public, rate-limited, read-only endpoints. The About, Vision and Mission, Privacy Policy, Developer and gallery sections are static front-end content.
News reuses the Phase 1 news_updates table, extended with summary and timestamps. A draft is a row with no published_at. News is plain text and published by an admin.
Reviews: one per approved user, always moderated, shown with a display name and role only. A suspended user's review is hidden.
Resources reuse the Phase 1 resources table. Only the room's supervisor adds or removes them. Files are private with signed 10-minute download links. Links must be https.
Chat reuses the Phase 1 room_messages table, with polling instead of WebSockets (simpler and safer for this project). Archived rooms are read-only. Messages show name and role only.
Message removal: the sender, the room's supervisor or an admin, with moderation removals audited.
Consent is stored per purpose and policy version (consent_records), plus guardian consent for under-16 users (PDPA s.56) with hashed single-use links valid 7 days.
Deleting an account anonymises the row and erases personal files; withdrawing consent uses the same route; consent proof is kept; supervisors must archive active rooms first.
Audit logs are kept 12 months, then purged by audit:purge.
removed test-only probe routes; web/.env untracked; Symfony advisories fixed by composer update; DB password rotated; APP_DEBUG=false; README and deployment notes written."
Tailwind v4 tokens from the user's palette; teal and gold are fills with ink text only; darker text twins for coloured text on light backgrounds.
Inter font installed locally (no Google Fonts), to avoid sending visitor IPs to a third party.
Login token kept in localStorage (simple, survives refresh). The risk is theft through XSS, so the front end never renders raw HTML, and server tokens expire and are revoked on logout, password change and suspension. A safer design would use an httpOnly cookie, which is listed as future work.
CORS limited to the front-end origin.
One nav list drives menus and routes; guards are for display only and the API enforces permissions; redirect after login limited to /app paths; expired tokens clear the session automatically.
Privacy policy served from the API and rendered with react-markdown (raw HTML disabled); news bodies shown as plain text; public pages use only public endpoints; contact emails kept in src/config/site.js.
Consent pop-up has two separate ticks and creates the account only after agreement; policy version read from the API; guardian consent page uses POST only; no-referrer policy added to protect link tokens.
The forgot-password form shows the same message whether or not the account exists, to prevent account enumeration.
The reset page accepts the token from the link path or the query string, and asks for the email when the link has none. Reset links work once.
Email verification happens on the API through a signed link. The front end only shows the /email-verified result page and refreshes the user.
The password checklist is one shared component (PasswordRules) used by registration and reset, so both show the same rules.
Video verification is recorded in the browser with the standard MediaRecorder API. No paid tools are used, and recording stops after 20 seconds.
The camera is switched off when the recording stops, is cancelled, or the person leaves the page.
The account status page is one page that shows the current step (email, documents, video), a rejection reason, or the waiting state.
Account deletion needs the password and the typed word DELETE. The data export is downloaded as a JSON file.
Room tabs are links (?tab=members), so the address shows which tab is open and the back button works.
Only the room's supervisor sees the room code. The API sends it to the owner only, and the screen never shows it to students.
Join failures show one message for every cause, so codes and approved-email lists can't be probed.
Link resources open only when they start with https://, and they open in a new tab with noopener noreferrer.
A post edit is sent as a new version and waits for the supervisor's approval. The approved version stays visible until then.
User text (titles, descriptions, comments) is shown as plain text, and the screens also refuse text that looks like HTML tags before sending.
Image and abstract links are short-lived signed links from the API. The screens never build file paths themselves.
Likes use PUT and DELETE, so repeating a request is harmless.
Chat uses polling (every 5 seconds, asking only for messages newer than the last one) instead of WebSockets. This is simpler and cheaper to host, and fine for classroom-size rooms.
Polling pauses while the browser tab is hidden and slows down after a "too many requests" reply, to protect the server.
A report sends only the item type, the item id and a reason. The reporter can see only what they are allowed to see, and the admin reviews every report.
Platform reviews are plain text, and every edit goes back to "pending" for the admin, so edits can't bypass moderation.
Supervisor tools show only to the room's owner, and the API still checks ownership on every call, so hiding a button is never the only protection.
Pasted email lists are cleaned on screen (lower-case, no duplicates, invalid ones refused) before one request is sent.
Removing a member also removes their approved email, so the supervisor decides explicitly whether a student may come back.
Approving or rejecting an edit can be done from the review queue or from the post page, and the student is told by email in both cases.
The admin reviews documents and the video side by side, one applicant at a time. The video loads only when the admin presses a button, so every viewing is deliberate and audited.
Documents are fetched with the admin's login and shown from a temporary in-browser address, never from a public link.
Approval needs a ticked confirmation and complete documents, and the API repeats the checks.
The automatic video check is shown as help only, and the admin makes the decision.
After a failed or stale decision, the screen reloads the real state (same rule as the supervisor screens).
A post becomes public only when the supervisor shares it. The screen asks first and says what stays private, and the supervisor can withdraw it.
Whether a post is shared is found by asking the public endpoint, so the screen can never disagree with the API's own rule.
Accepting a contact request asks first, because it shares the supervisor's email with the expert. Students' emails are never shared.
Public comments and likes reuse the room components with a different base path, so both follow the same validation rules.
Papers are emailed to the supervisor and never stored, and the log keeps only the file name, method, date and delivery status.
Paper rules (type, size, Google link only) are checked on screen before sending and again by the API.
Boards are published in one step. Scores are shown only to the room's supervisor, and removed posts are shown as removed, not hidden.
A month that already has a board can't be chosen, so the supervisor deletes the board deliberately before publishing it again.
Posts shown as social cards; extras (contact, repost) only for industry experts and supervisors. Pictures open in a blurred viewer. Icons replace words, each with a text label for screen readers. No new libraries added.
Pages are loaded when opened. An automated scan (axe-core) of 39 screens and a keyboard test are clean.
Chat is moderated by report, not by surveillance. The admin cannot browse, search or read room chats; a chat message reaches the admin only when a room member reports it. Reason: data minimisation and purpose limitation (PDPA Part I principles, ICO content-moderation guidance 2024, UK Children's Code), and the admin's access must be authorised and purpose-limited (Computer Crimes Act 2007).
The admin sees the reported message plus up to 2 messages before and 2 after (same room, read-only). These load only on request, only while the report is open, and every view is written to the audit log (admin id, report id, message id, time; never the text).
A person decides every report (remove, resolve and keep, or dismiss). No automatic removal and no scanning of chats. A reason category is required to remove a message.
A copy of the reported message text is saved in the report at report time, so the evidence survives if the author deletes the message. The copy is erased 30 days after the report is closed; the report itself is deleted 12 months after it is closed (php artisan moderation:purge, scheduled daily).
The author of a removed message gets an email with the reason category, an optional note and how to ask for a review (privacy contact, answer within one month). The author is never told who reported. Basis: fairness and transparency (ICO guidance; EU DSA Articles 16-17 used as good practice only).
Reports with the reason "Child safety concern" are listed first. The report form shows the police number 119 and the NCPA child helpline 1929, and the admin screen shows the escalation steps (docs/admin-moderation-guide.md).
Privacy Policy v1.0 (still a draft, so edited in place, no re-consent): sections 1, 3, 4, 5 (new "How chat moderation works"), 6, 9 and 10 updated for moderation.
Known gaps: the older route DELETE /api/admin/messages/{message} still lets the admin delete a message without a report (no notice is sent); the supervisor deleting a message in their own room sends no email. Decide whether to remove or align them.
A Privacy Policy change is announced on purpose, not by editing a file. After the policy text and config/privacy.php (policy_reviewed) are changed, the admin runs `php artisan policy:announce --summary="..."`. That saves an announcement (policy_updates), starts the popup, and emails every approved, email-verified account. Reason: transparency and an audit trail of what was announced and when (PDPA Part I principles; ICO: tell people about changes in plain language).
Approved accounts see a blurred popup with the date, a "what changed" summary, a link to the policy (new tab, so their work is not lost), and two buttons: "I agree" and "Remind me later". Esc counts as "Remind me later". Pending accounts and guests never see it.
"I agree" is saved in policy_acknowledgements (user, announcement, time, IP address, browser) and written to the audit log (policy.acknowledged). It is a one-time, idempotent action. The row is kept as proof of consent; the IP address and browser are erased after 12 months (moderation:purge). If the account is deleted the proof stays without the user link.
"Remind me later" is remembered for the current login only (browser storage, tied to the login token). The popup comes back at the next login and never repeats inside one session. Nothing is saved on the server for it.
People who are already logged in are reached by a light check (GET /api/policy/status) when the page opens, when the tab gets focus and every 2 minutes while it is visible. No websockets, to keep it simple.
Someone who accepted the policy at registration AFTER an announcement already saw the new text, so they are not asked again.
Known gaps: guardians of under-16 users are not emailed about policy changes (the policy says they hold consent for the child); "I agree" is not forced (people can keep pressing "Remind me later"); there is no admin screen to see who agreed (use the database or ask me to build one).