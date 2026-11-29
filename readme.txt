=== Mori Chatbot ===
Contributors: mohammadmnd
Tags: chatbot, ai, woocommerce, sales, customer-support
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 3.7.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

An AI sales assistant for WordPress and WooCommerce that answers shopper questions and recommends products to lift conversions.

== Description ==

Turn visitors into buyers with an AI sales assistant that works on your site 24/7.

Mori Chatbot is more than a simple live chat. It acts like an in-store salesperson on your website: it answers shopper questions, recommends the right products, and helps customers decide faster. If your visitors ask questions before buying, compare options, or are unsure which product fits them, Mori is built for exactly that.

= Why Mori Chatbot =

* Grows sales by guiding shoppers intelligently
* Answers pre-sale questions instantly
* Reduces the load on human support
* Available 24/7 without interruption
* Works on any WordPress site
* Compatible with WooCommerce and product catalogs

= Key features =

* Answers based on the real products on your site, not generic replies
* Sales-focused, not only support: helps with product choice, comparison, and recommendations
* Fully customizable tone, behavior rules, answer scenarios, and limits
* Multi-language support for international audiences
* Fast, code-free setup with just your sharing ID
* Compatible with all standard WordPress themes
* Full control over your data and privacy; you can delete your data from the Mori panel at any time

= How Mori works (setup in 3 minutes) =

1. Create an AI sales assistant at mori.ir
2. Set its welcome message, behavior, and rules
3. Get your own sharing ID
4. Enter it in the plugin settings in WordPress

== External services ==

This plugin relies on the external Mori service to work.

Chat API: https://api.mori.ir
Used to process chat messages, run the sales-assistant logic, and generate replies based on your settings.

Analytics: https://mori.style/api/wp-event
When the Mori settings page is open in the WordPress dashboard, setup-step events (such as opening the page, verifying a phone number, a step error, and finishing setup) are sent to help improve the setup flow.
What is sent: the event name, the store domain, the plugin version, whether WooCommerce is active, a product-count range (for example "100-999"), the Mori user ID after sign-up, a random ID to follow the setup steps, the step name, an error cause from a fixed list, the setup duration, and the dashboard destination page.
What is not sent: phone number, SMS code, access keys, server error text, and any customer or order data. No request is sent on storefront pages.

By using this plugin you agree to the Mori terms and privacy policy at https://mori.ir/privacy?utm_source=wordpress_plugin&utm_medium=referral&utm_campaign=readme_terms.

== Privacy and GDPR ==

* Only the messages a user types in the chat are processed
* No personal data is stored without a direct user action
* Data for European users is processed in line with GDPR
* You can fully delete your data from the Mori panel

Full details on Mori's privacy page: https://mori.ir/privacy?utm_source=wordpress_plugin&utm_medium=referral&utm_campaign=readme_privacy

== Installation ==

1. Install and activate the plugin
2. Go to the Mori Chatbot settings in the WordPress dashboard
3. Enter your sharing ID
4. Done, the assistant is active

== Frequently Asked Questions ==

= Is Mori just a regular chatbot? =
No. Mori is an AI sales assistant focused on pre-sale guidance and growing sales.

= Do I need technical knowledge to use it? =
No. No coding is required.

= Is Mori free to use? =
Creating an AI sales assistant starts free. Plan details are at https://mori.ir/pricing?utm_source=wordpress_plugin&utm_medium=referral&utm_campaign=readme_pricing.

= What data is stored? =
Only chat messages are processed to generate replies. You fully control data deletion.

= Is it compatible with my theme? =
Yes, it works with all standard WordPress themes.

= Does Mori change my site pages? =
Only when you ask and approve it in a conversation with the Mori store assistant: the text of a published page (with or without Elementor), a picture of an Elementor page (the new picture is added to your media library and the old one stays there), or moving it to trash and restoring it. This uses the same WooCommerce key the plugin created when connecting. No page is permanently deleted, and the home page and WooCommerce pages are not sent to trash.

= Does Mori publish posts on my blog? =
Only when you ask and approve it in a conversation with the Mori store assistant, and only as a draft: the post is created in the Posts section and is not visible on the site until you publish it yourself in WordPress.

== Changelog ==
= 3.7.9 =
* Release version 3.7.9

* Links from this plugin to Mori now say they come from the plugin

= 3.7.8 =
* Calls from this plugin to Mori now carry this shop's signature, so only this shop can read its crawl progress and statistics or start its setup

= 3.7.7 =
* The Mori shop assistant can swap a picture on an Elementor page (a picture, a background or a slide), only after the site owner approves that exact change. The new picture goes into the media library, the old one stays there, and the page cache of WP Rocket is cleared for that page

= 3.7.6 =
* The Mori shop assistant can read the daily visitors and views that WP Statistics counts on this site, to answer the owner

= 3.7.5 =
* The Mori shop assistant can update, switch off, switch on or delete one other plugin, only after the site owner approves that exact step. Updates use only the version WordPress itself offers; WooCommerce and Mori Chatbot are never switched off or deleted, nor a plugin that other active plugins need

= 3.7.4 =
* Security fix: hardened REST API authentication. Update recommended for all sites.

= 3.7.3 =
* The settings page says why when the site's Content-Security-Policy blocks the Mori admin files, instead of staying blank

= 3.7.2 =
* The Mori shop assistant can change a few exact words or add a link in a published blog post, with the owner's approval

= 3.7.1 =
* Links to Mori now open mori.ir, Mori's new address

= 3.7.0 =
* The Mori shop assistant can update this plugin to the newest version, with the owner's approval

= 3.6.11 =
* Draft blog posts from the Mori shop assistant, with the owner's approval

= 3.6.9 =
* Release version 3.6.9

= 3.6.7 =
* Release version 3.6.7

= 3.6.7 =
* Release version 3.6.7

= 3.6.6 =
* Release version 3.6.6

= 3.6.6 =
* Release version 3.6.6

= 3.6.5 =
* Release version 3.6.5

= 3.6.5 =
* Release version 3.6.5

= 3.6.4 =
* Release version 3.6.4

= 3.6.4 =
* Release version 3.6.4

= 3.6.3 =
* Release version 3.6.3

= 3.6.3 =
* Release version 3.6.3

= 3.6.2 =
* Release version 3.6.2

= 3.6.2 =
* Release version 3.6.2

= 3.6.1 =
* Release version 3.6.1

= 3.6.0 =
* Release version 3.6.0

= 3.5.1 =
* Release version 3.5.1

= 3.5.1 =
* Release version 3.5.1

= 3.5.1 =
* Release version 3.5.1

= 3.5.0 =
* Release version 3.5.0

= 3.5.0 =
* Release version 3.5.0

= 3.5.0 =
* Release version 3.5.0

= 3.3.52 =
* Release version 3.3.52

= 3.3.51 =
* Release version 3.3.51

= 3.3.50 =
* Release version 3.3.50

= 3.3.49 =
* Release version 3.3.49

= 3.3.48 =
* Added endpoint reachability diagnostics to detect network issues
* Fixed inconsistent JSON encoding in API client

= 3.3.47 =
* Refactored API client with centralized timeout configuration (short: 15s, long: 30s)
* Added simplified API call wrappers for better code consistency

= 3.3.46 =
* Improved error handling consistency across Mori Style and Gollum service clients
* Enhanced diagnostic utilities with network probing capabilities

= 3.3.45 =
* Release version 3.3.45

= 3.3.44 =
* Release version 3.3.44

= 3.3.43 =
* Release version 3.3.43

= 3.3.43 =
* Release version 3.3.43

= 3.3.42 =
* Release version 3.3.42

= 3.3.41 =
* Release version 3.3.41

= 3.3.40 =
* Release version 3.3.40

= 3.3.39 =
* Release version 3.3.39

= 3.3.38 =
* Release version 3.3.38

= 3.3.37 =
* Release version 3.3.37

= 3.3.36 =
* Release version 3.3.36

= 3.3.35 =
* Release version 3.3.35

= 3.3.34 =
* Release version 3.3.34

= 3.3.34 =
* Release version 3.3.34

= 3.3.33 =
* Release version 3.3.33

= 3.3.32 =
* Release version 3.3.32

= 3.3.31 =
* Release version 3.3.31

= 3.3.30 =
* Release version 3.3.30

= 3.3.29 =
* Release version 3.3.29

= 3.3.28 =
* Release version 3.3.28

= 3.3.27 =
* Release version 3.3.27

= 3.3.26 =
* Release version 3.3.26

= 3.3.25 =
* Release version 3.3.25

= 3.3.24 =
* Release version 3.3.24

= 3.3.23 =
* Release version 3.3.23

= 3.3.22 =
* Release version 3.3.22

= 3.3.17 =
* Release version 3.3.17

= 3.3.16 =
* Release version 3.3.16

= 3.3.15 =
* Release version 3.3.15

= 3.3.14 =
* Release version 3.3.14

= 3.3.12 =
* Release version 3.3.12

= 3.3.11 =
* Release version 3.3.11

= 3.3.10 =
* Release version 3.3.10

= 3.3.9 =
* Release version 3.3.9

= 3.3.8 =
* Release version 3.3.8

= 3.3.7 =
* Release version 3.3.7

= 3.3.6 =
* Release version 3.3.6

= 3.3.5 =
* Fix bugs

= 3.3.4 =
* Support post pages

= 3.3.3 =
* Improve performance

= 3.3.2 =
* Faster registration process

= 3.3.1 =
* No additional logging

= 3.3.1 =
* MASSIVE performance upgrade

= 3.3.1 =
* Fix bugs

= 3.2.0 =
* Improve performance

= 3.1.9 =
* Improve performance

= 3.1.8 =
* update UI

= 3.1.7 =
* update stats

= 3.1.6 =
* update stats

= 3.1.5 =
* Add pdp embedded widget (Beta)

= 3.1.3 =
* Fix optimization issue

= 3.1.1 =
* Fix  bugs

= 3.0.9 =
* Fix  bugs

= 3.0.8 =
* Fix  bugs

= 3.0.7 =
* Update connect chat to order

= 3.0.6 =
* Connect chat to order

= 3.0.4 =
* change screen shots

= 3.0.3 =
* fix bug

= 3.0.2 =
* translation added

= 3.0.1 =
* assets folder added

= 3.0.0 =
* new widget ui

= 2.0.3 =
* Fixed bugs

= 2.0.2 =
* Fixed bugs

= 2.0.1 =
* Fixed bugs

= 2.0 =
* Added single secure connection to Mori for enhanced security
* Automatic product crawling after setup

= 1.1.9 =
* Fixed bugs

= 1.1.8 =
* Fixed bugs

= 1.1.7 =
* Add more chatbot support

= 1.1.6 =
* Fixed bugs

= 1.1.5 =
* Reduce error logging

= 1.1.4 =
* Fixed bugs

= 1.1.3 =
* Add multiple chatbot support.

= 1.1.2 =
* Update UI

= 1.1.1 =
* Fixed bugs

= 1.1.0 =
* Fixed bugs

= 1.0.8 =
* Added unisntall.php file to delete plugin data.

= 1.0.7 =
* Removed Google Analytics integration from the plugin code.

= 1.0.6 =
* Added official WooCommerce compatibility.
* Improved chatbot performance on WooCommerce product pages.
* Optimized response handling for cart-related queries.

= 1.0.5 =
* Improved chatbot AI response accuracy.
* Enhanced compatibility with WooCommerce.
* Fixed minor bugs in JavaScript handling.

= 1.0.4 =
* Updated chatbot UI for better user experience.
* Added support for multi-language chatbot responses.
* Optimized API calls for faster response times.

= 1.0.3 =
* Fixed CSS styling issues affecting certain WordPress themes.
* Improved chatbot conversation handling.
* Fixed PHP notices appearing in debug mode.

= 1.0.2 =
* Fixed chatbot display issues on mobile devices.
* Improved error handling for API failures.
* Minor performance enhancements.

= 1.0.1 =
* Fixed bug causing chatbot settings to not save properly.
* Added better logging for debugging.
* Minor UI adjustments.

= 1.0 =
* Initial release of Mori Virtual Seller plugin.

== Upgrade Notice ==

Version 1.0:
This is the first release. Install and enjoy your new AI-powered Virtual Seller!

== License ==

This plugin is licensed under the GPLv2 or later. See [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html) for more information.
