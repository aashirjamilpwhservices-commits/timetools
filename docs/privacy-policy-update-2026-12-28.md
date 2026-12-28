# Privacy policy update (2026-12-28) — approved by the owner

The owner approved this text on 2026-12-28 ("all things are approved"). It is in
`wp-content/plugins/timetools-core/launch-content/privacy-policy.html` and reaches the live
site through the automatic content sync after the plugin update (old text kept as a revision).
Any later change to the policy needs the owner's approval again before it ships.

## Why it changed
- The live site loads **Google Analytics** and **Microsoft Clarity** on every page, set up
  outside this theme and plugin (Site Kit or a WPCode snippet). The live policy says no
  analytics or tracking runs, which is no longer true. The new text names both services, what
  they record, and links to their own privacy and opt-out pages.
- The tool list comes from the tool entries (`[timetools_tool_list]`), so it is always
  complete. The local storage list is accurate: time card, each state's paycheck entries
  (kept separately), no tax on overtime, and the light/dark choice. The other tools save
  nothing.
- "Copy link" puts entries after the `#` sign, which browsers never send to the server.
- Advertising: no ads now. When AdSense is switched on, the section describes Google's
  cookies, personalised ads, the opt-out pages and the consent message for the EEA, UK and
  Switzerland.
- There is one "Last updated" date at the top.

## Before you paste
1. Check the analytics section matches what you actually run. A third script, from an
   `azurefd.net` address (named "brand-agent"), also loads on every page. If you added it on
   purpose, tell us what it is so it can be disclosed. If you didn't, remove it.
2. **Consent (EEA/UK):** Google Analytics and Clarity currently load before any consent.
   If you get visitors from the EEA, UK or Switzerland, set up a consent message first. Use
   Google's own (AdSense or Site Kit → Privacy & messaging, Google-certified CMP), and turn on
   Consent Mode for Analytics. Clarity supports a consent API. The site has no consent banner
   of its own.

## How to apply (after you approve)
1. Pages → Privacy Policy → Edit.
2. Replace the content with the file above. The shortcode line `[timetools_tool_list]` must
   stay in its own Shortcode block.
3. In Rank Math for this page, set the title to "Privacy Policy: Entries Stay in Your Browser"
   and the description to the one in `launch-content/manifest.json` (privacy-policy entry).
4. Update. Then check the page shows the tool list and the date "December 28, 2026".
