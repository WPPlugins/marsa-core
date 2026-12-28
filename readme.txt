=== Marsa Core – Forms, Entries & Elementor Widgets ===
Contributors: hossamhamed
Tags: forms, entries, elementor, rtl, contact form
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build forms, manage entries and design bilingual pages with optional widgets for Elementor and tools for WooCommerce.

== Description ==

Marsa Core is a form builder with a private submissions inbox. It works with any theme and does not need an account.

Elementor and WooCommerce are optional. When Elementor is active, Marsa Core adds design widgets. When WooCommerce is active, it adds shopping tools.

= Forms =

* A visual builder with 56 field and layout types, and ready-made templates for contact, quote, booking, survey and job application forms.
* Steps, conditional logic, calculated numbers, price estimates, file uploads and signatures.
* Add a form to a page with the Marsa Form block, the `[marsa_form]` shortcode or the Elementor widget.
* Up to five delivery rules can change the notification recipient or the thank-you page, based on the answers.

= Submissions =

* Every entry is saved in your WordPress database before any email is sent.
* Search, filter, star and annotate entries, and change the status of several entries at once.
* Export to Excel, CSV or JSON.
* Set a retention period. The WordPress personal data export and erase tools are supported.

= Reusable sections =

Create FAQs, testimonials, service cards, timelines, team profiles, pricing plans, logos, key figures, projects, calls to action and before/after comparisons once, then place them anywhere with the Marsa Section block, the `[marsa_section]` shortcode or Elementor.

= Elementor widgets =

Headings, countdowns, video popups, filterable portfolios, pricing switchers, comparison tables, opening hours and more. Use Elements & modules to choose which widgets appear in the Elementor panel. Hidden widgets keep working on existing pages.

= WooCommerce tools =

Quick view, wishlist, comparison, recently viewed products, sale countdown, free shipping progress, product bundles, stock alerts and extra checkout fields. Turn on only what your store needs.

= Arabic and right-to-left =

Forms, widgets and admin screens support right-to-left layouts. Most admin labels include built-in Arabic wording. Other strings are translated through translate.wordpress.org.

== Installation ==

1. In your dashboard, open Plugins > Add New, search for "Marsa Core", then install and activate it.
2. Open Marsa Core > Forms > Quick start, pick a contact, quote or booking form, and choose whether it needs a page. The form works right away.

To build a form yourself instead:

1. Open Marsa Core > Forms and choose Add New.
2. Enter a title and pick a template, or add fields from the field library.
3. In the Delivery and appearance box, enter an email address to receive notifications. This is optional. Entries are saved either way.
4. Publish the form.
5. Edit the page where the form should appear. Add the Marsa Form block and select your form, or paste the shortcode shown in the form sidebar, for example `[marsa_form id="12"]`.
6. Send a test entry, then open Marsa Core > Submissions to read it.

= Optional setup =

* **Colors and typography:** Marsa Core > Marsa Desk > Brand kit.
* **Widgets and modules:** Marsa Core > Elements & modules.
* **Privacy, spam protection and client access:** Marsa Core > Settings.
* **Store tools:** WooCommerce > Settings > Products.
* **Checkout fields:** WooCommerce > Marsa · Checkout fields.

== Frequently Asked Questions ==

= Do I need Elementor or WooCommerce? =

No. Forms, submissions and sections work with WordPress alone. Elementor adds widgets and WooCommerce enables the store tools.

= Why did I not receive the notification email? =

The entry is saved even if the email is not delivered. The inbox shows whether WordPress accepted the message. Delivery depends on the mail configuration of your site, so consider an SMTP plugin if messages do not arrive.

= Which files can visitors upload? =

PDF, plain text, JPEG, PNG and WebP. Each field accepts up to three files, and one submission can hold up to 2 MB in total. Files are stored with the entry and can only be downloaded by administrators.

= Can I collect payments with a form? =

No. The quote total is informational. Use WooCommerce or another payment plugin to take payments.

= Can I use my Fluent Forms forms? =

Yes. When Fluent Forms is active, its published forms appear in the Marsa Form block and Elementor widget. Fluent Forms continues to handle validation, entries and notifications for those forms.

= Can I move a form to another site? =

Yes. Use Form tools > Export form JSON on the first site, then Marsa Core > Forms > Import form on the second one. Notification addresses, entries and files are not included.

= What happens when I deactivate the plugin? =

Forms, sections and entries stay in the database and return when you activate the plugin again. They also stay when you delete the plugin, unless you ticked the removal option under Marsa Core > Settings > Data and privacy first.

= How do I switch from Riwaqo Elements? =

Activate Marsa Core, then deactivate Riwaqo Elements. Existing forms, entries, sections, shortcodes and widgets keep working. While both plugins are active, Riwaqo Elements continues to handle submissions. Back up your database first.

= Can clients edit a site without breaking the design? =

Yes. Under Marsa Core > Settings > Agency and clients, give selected staff accounts a simple workspace and protect chosen documents or Elementor sections from changes. This is an editing safeguard and does not hide content.

= How do I place the wishlist buttons or the shipping progress on a page? =

Use `[marsa_shop_tools]` for the wishlist, comparison and recently viewed lists, and `[marsa_shipping_progress]` for the free shipping progress of the current cart.

= Does the plugin store data in the visitor's browser? =

Only for features that need it. Wishlist, comparison and recently viewed lists keep product IDs in the visitor's browser, and optional form drafts are kept in the current tab. The branch finder calculates distances in the browser after the visitor allows location access. Mention these features in your privacy notice if you use them.

= Do forms work with page caching? =

Yes. When a cached page carries an expired security token, the form asks your site for a new one and sends the same answers again. The visitor does not notice.

= How are forms protected from spam? =

Every form has a hidden trap field, a security token and a limit on attempts. You can add Cloudflare Turnstile under Marsa Core > Settings > Spam protection.

= Does it work with High-Performance Order Storage? =

Yes. Marsa Core reads and writes orders through WooCommerce, so it works with both order storage modes, and with the block and classic checkouts.

= What are Marsa sections on pages? =

With the Marsa theme, you can add product carousels, category tiles, shoppable pictures, before and after comparisons and contact panels to a page and reorder them. If you change themes later, pages that already use sections still show them below their content.

== External services ==

Marsa Core does not contact any external service by default.

= Cloudflare Turnstile =

Tells people from automated programs. It is used only after an administrator saves both keys and switches the check on. Pages with a Marsa form then load a script from challenges.cloudflare.com, and Cloudflare receives the visitor's IP address and technical details about the browser. When a form is sent, your site sends the resulting token and your secret key to Cloudflare to confirm it. No answers are sent.
[Terms](https://www.cloudflare.com/website-terms/) and [privacy policy](https://www.cloudflare.com/privacypolicy/).

= Services you connect to a form =

An administrator can connect the services below for an individual form. Nothing is sent until the Outgoing webhooks module is on and the connection is configured, enabled and saved. Obtain any consent you need before sending personal data.

= Google Apps Script and Google Sheets =

Adds new entries to your spreadsheet. The selected answers, form ID, entry reference and submission time are sent for each new entry. A connection test sends no answers.
[Terms](https://policies.google.com/terms) and [privacy policy](https://policies.google.com/privacy).

= Telegram Bot API =

Notifies your team in a chat. The selected answers and the chat ID are sent for each new entry.
[Terms](https://telegram.org/tos) and [privacy policy](https://telegram.org/privacy).

= WhatsApp Cloud API =

Notifies your team with an approved template. The team phone number, template name and language are sent for each new entry. No answers are included.
[Terms](https://www.whatsapp.com/legal/business-terms) and [privacy policy](https://www.whatsapp.com/legal/privacy-policy).

= Mailchimp =

Adds a subscriber to your audience. The email address is sent when the visitor ticks the consent field.
[Terms](https://mailchimp.com/legal/terms/) and [privacy policy](https://mailchimp.com/legal/privacy/).

= HubSpot =

Creates a contact. The email address is sent when the visitor ticks the consent field.
[Terms](https://legal.hubspot.com/terms-of-service) and [privacy policy](https://legal.hubspot.com/privacy-policy).

= Your own webhook =

Sends the selected answers, entry reference and submission time to an HTTPS address that you enter, signed with a key shown in the form settings.

== Screenshots ==

1. Marsa Desk with guided setup for service sites and online stores.
2. Brand controls for colors, typography and spacing.
3. The visual form editor and field library.

== Changelog ==

= 1.0.0 =

* First public release with visual forms, submissions, page sections, site design, optional store tools and a quick start.
