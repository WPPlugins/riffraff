=== RiffRaff ===
Contributors: altben
Tags: spam, anti-spam, comments, contact form, forms
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.1.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Checks comments and form submissions against the RiffRaff spam API and holds anything flagged for review, with the reason it was caught.

== Description ==

RiffRaff checks WordPress comments and form submissions against the [RiffRaff](https://riff-raff.dev) spam scoring service. Anything it flags is kept out of your comments and form entries and held for review in wp-admin, with its score and the reason for every point scored. Release a false positive, or delete held spam one at a time or all at once.

You choose which sources RiffRaff checks, so you can protect a contact form without changing how comments are handled.

Supported sources:

* WordPress comments
* Contact Form 7
* Gravity Forms
* WPForms
* Fluent Forms
* Ninja Forms

A source whose plugin is not installed is shown as unavailable on the settings screen.

RiffRaff adds a signed timestamp to every supported form, so a submission posted within seconds of the page loading scores higher. Comments and Contact Form 7 also get a hidden honeypot field, so a form filled in by a bot scores higher.

If RiffRaff cannot be reached, submissions go through as normal, so a genuine enquiry is not lost.

= Requires a RiffRaff account =

The plugin is free. The checking is done by the RiffRaff service, which has a free tier and paid plans. [Create an account at riff-raff.dev](https://riff-raff.dev/register) before setting up the plugin. See the External services section below for exactly what is sent.

== Installation ==

1. Install and activate the plugin from **Plugins > Add New**.
2. If you do not have a RiffRaff account, [create one at riff-raff.dev](https://riff-raff.dev/register).
3. In your RiffRaff account, create an API key under [Settings > API tokens](https://riff-raff.dev/settings/api-tokens).
4. In wp-admin, go to **RiffRaff > Settings**, paste the API key, and use **Test connection** to check it.
5. Switch on the sources you want RiffRaff to check. Nothing is checked until at least one is switched on.

Held submissions are under **RiffRaff** in the wp-admin menu.

== Frequently Asked Questions ==

= What happens to a submission RiffRaff flags? =

It is held in the plugin's own table instead of reaching your comments or form entries, and it waits under **RiffRaff** in wp-admin. A held comment can be released as a normal comment, and a held Gravity Forms entry as a normal entry. For the other form plugins, which do not keep submissions in a way that can be restored, held spam can be reviewed and deleted.

= What if RiffRaff is down? =

Submissions go through as normal. The plugin never blocks a submission because the service could not be reached.

= Does it work alongside Akismet? =

Yes. Switch RiffRaff on only for the sources you want it to check.

= Who can see held submissions? =

Users with the `manage_options` capability, which is administrators by default.

= Where do I get help? =

Raise questions about the plugin in the support forum here. Questions about your RiffRaff account, plans or billing go through [riff-raff.dev](https://riff-raff.dev).

== External services ==

This plugin connects to the RiffRaff spam scoring service, run by Alt Design Limited, to decide whether a comment or form submission is spam. It needs a RiffRaff account, and it sends nothing until an API key (or the account's email and password) has been saved on the settings screen and at least one source has been switched on.

When a comment or form submission arrives on a source that is switched on, the plugin sends this to `https://api.riff-raff.dev/api/evaluate`:

* the text of the submission's fields, flattened into one block of text
* the sender's email address and a subject, where the form has them
* how many seconds the form was open before it was submitted
* whether the hidden honeypot field was filled in, for comments and Contact Form 7

The visitor's IP address and browser user agent are not sent. They are stored on your own site with a held submission, so you can review it.

When the settings screen is opened, the plugin asks `https://api.riff-raff.dev/api/usage` how many checks your account has used this month. No submission data is sent with that request.

If you sign in with your RiffRaff email and password rather than an API key, they are sent to `https://api.riff-raff.dev/api/login` to get a short-lived token, which is cached on your site for up to 50 minutes.

RiffRaff [terms of service](https://riff-raff.dev/terms) and [privacy policy](https://riff-raff.dev/privacy).

== Screenshots ==

1. Held submissions, with the score and source of each one.
2. A held submission opened for review, with the reason for every point scored.
3. Settings: the API key, your usage this month, and the sources RiffRaff checks.

== Changelog ==

= 1.1.0 =

* First release on wordpress.org.
* Fluent Forms and Ninja Forms submissions flagged as spam are now refused with an error on the form. Before, they were held but still saved and their notifications sent.
* Adds the signed timing signal to Gravity Forms, WPForms, Fluent Forms and Ninja Forms.
* Checks each comment once. WordPress core runs the comment approval filter twice, which used two checks from your allowance.
* Uses the `riffraff` prefix for every option, transient, hook and class name.
* Shows links in a held submission without escaped slashes.
* Deleting the plugin also removes the settings saved by 1.0.0.

= 1.0.0 =

* First release, on GitHub.
* Checks WordPress comments, Contact Form 7, Gravity Forms, WPForms, Fluent Forms and Ninja Forms submissions.
* Holds flagged submissions for review, with the score and reasons.
* Sends the sender's email address and subject so RiffRaff's sender rules and allow-list apply.
* Adds a honeypot and a signed timing signal to comments and Contact Form 7.

== Upgrade Notice ==

= 1.1.0 =

Settings are stored under a new name. If you are updating from 1.0.0, enter your API key and switch your sources back on after updating. Held submissions are kept.
