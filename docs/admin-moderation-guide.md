# ONENI admin guide: handling reports (chat, posts, comments)

Version 1.0, 8 December 2026. For the ONENI admin only. Not legal advice.

## The rules you work by
1. You cannot browse room chats. You can read a chat message only because a member reported it.
2. Open "Show surrounding messages" only if you need the context to decide. It shows up to 2 messages before and after, read-only. Each time you open it, ONENI writes it to the audit log.
3. A person decides. Choose one: **Dismiss** (no problem found), **Resolve and keep** (a problem was handled, the message stays), or **Remove the message** (you must choose a reason; the author is emailed).
4. Never tell the author who reported. Never copy a chat message anywhere outside ONENI.
5. If you are unsure, ask the project supervisor before removing.

## Child-safety reports (reason: "Child safety concern")
These appear at the top of the queue. If a message suggests a child is in danger, being groomed or abused:
1. Write down the report number, the room and the time. Do not delete the message yet. (The report keeps a copy of the text and the audit log keeps what you did.)
2. Tell the project supervisor.
3. If a child may be in danger now, call the police on **119** or the National Child Protection Authority (NCPA) 24-hour child helpline on **1929**. NCPA email: ncpa@childprotection.gov.lk. For child sexual abuse images online, use the NCPA reporting portal linked from childprotection.gov.lk.
4. Do not copy, screenshot or forward pictures of a child. Give the authorities the report number and let them ask for evidence.
5. After the authorities are informed, resolve the report and remove the message with the reason "Child safety concern".

## Reviews and complaints
If an author writes to the privacy contact asking for a review of a removal, answer within one month. The saved copy of the text is erased 30 days after the report is closed, so a review request after that can only be judged from the report record. A second person (for example the project supervisor) should look at the review.

## Retention (automatic)
`php artisan moderation:purge` runs daily: saved message text is erased 30 days after a report is closed; reports are deleted 12 months after they are closed. On a real server, the server's scheduler must run `php artisan schedule:run` every minute.
