OREXFI AI RESEARCH – VERSION 0.2.0

NEW IN 0.2.0
- Adds [orexfi_dashboard] shortcode.
- Adds a responsive SaaS-style user dashboard.
- Adds recent research history for the currently logged-in user.
- Adds a report viewer for previously saved research.
- Keeps the original [orexfi_research] shortcode working.
- Adds a refresh history button.
- History REST endpoint returns only the current user's records.

UPDATE INSTRUCTIONS
1. Back up your WordPress site first.
2. Deactivate and delete the old Orexfi AI Research plugin. Existing database records and plugin settings are not deleted by this plugin.
3. Upload and activate this version.
4. Create a WordPress page named Dashboard.
5. Add this shortcode to the Dashboard page:
   [orexfi_dashboard]
6. Keep your existing Research page if you want; [orexfi_research] still works.
7. Visit the Dashboard page while logged in to WordPress.

IMPORTANT
- This is an early development build, not a production-ready SaaS.
- AI research requires an OpenAI API key and separately billed API credits.
- This version does not yet include public registration, live web search, citations, PDF export, saved/favorite controls, or a complete admin moderation system.
- The current request limit is a basic safeguard, not complete anti-abuse protection.
- Test on a staging site and keep backups before updates.
- The dashboard links to the standard WordPress profile and logout pages.
