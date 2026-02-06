=== Raffle for WooCommerce ===
Contributors: themology
Donate link: https://themology.com/donate/
Tags: raffle, lottery, woocommerce, giveaway, tickets
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Run raffles with WooCommerce. Sell tickets. Let customers buy tickets for friends and family.

== Description ==

Raffle for WooCommerce helps you run raffles and sell tickets through your WooCommerce store. Create unlimited raffles, generate printable tickets with QR codes, and let customers buy tickets for someone else. Perfect for charities, clubs, schools, and promotional giveaways.

This plugin is completely free. No premium version. No feature locks. Everything works out of the box.

= Buy Tickets for Someone Else =

This is the feature that makes us different. Your customers can purchase raffle tickets as a gift for friends, family, or colleagues. The recipient gets an email notification with their ticket details. Their name goes into the draw, not the buyer's name.

This works great for:

* Charity supporters buying tickets for elderly relatives who cannot purchase online.
* Club members purchasing tickets for their family.
* Businesses buying raffle entries for employees or clients.
* Anyone who wants to gift a chance to win.

= All Features Included =

Every feature listed below is free. No upgrades needed.

* Gift ticket purchasing with automatic recipient notification.
* Unlimited raffles with no restrictions.
* Unlimited ticket sales per raffle.
* Printable ticket generation with unique ticket numbers.
* QR code validation for checking tickets at events.
* Winner selection through manual picks, automatic draws, or Random.org verified selection.
* Live countdown timer showing time remaining.
* Progress bar displaying tickets sold.
* Full WooCommerce integration with all payment gateways.
* Email notifications for ticket purchases, gift receipts, and winner announcements.
* Analytics dashboard showing sales and performance.
* CSV export for all ticket data.
* Audit trail for charity compliance and reporting.
* GDPR compliant with personal data export and erasure.
* Works with WooCommerce High Performance Order Storage.
* Works with WooCommerce block checkout.

= Who Should Use This Plugin =

* Charities and nonprofits running online fundraisers.
* Golf clubs, sports clubs, and social clubs doing member prize draws.
* Schools and parent associations raising funds.
* Churches and community groups organizing raffles.
* Local businesses running customer promotions.
* Online stores creating giveaways and contests.

= How to Create Your First Raffle =

1. Add a new product in WooCommerce.
2. Select Raffle as the product type.
3. Set your ticket price and how many tickets you want to sell.
4. Choose start and end dates for your raffle.
5. Turn on gift purchasing if you want customers to buy for others.
6. Publish your raffle and start selling.
7. When the raffle ends, pick a winner manually or let the system choose automatically.
8. The winner gets an email with prize details.

= Built for Developers =

* Compatible with WooCommerce 8.0 and newer.
* Works with High Performance Order Storage out of the box.
* Block checkout support included.
* REST API available for custom integrations.
* Translation ready for any language.
* Hooks and filters throughout for customization.

= Get Help =

* Read the documentation at themology.com.
* Ask questions in the WordPress.org support forum.

== Installation ==

= Install from WordPress =

1. Go to Plugins then Add New in your WordPress admin.
2. Search for Raffle for WooCommerce.
3. Click Install Now and then Activate.
4. Go to WooCommerce then Settings then Raffle to set up your options.

= Install Manually =

1. Download the plugin zip file.
2. Go to Plugins then Add New then Upload Plugin.
3. Upload the zip file and click Activate.
4. Go to WooCommerce then Settings then Raffle to set up your options.

= What You Need =

* WordPress 6.0 or newer.
* WooCommerce 8.0 or newer.
* PHP 7.4 or newer.

== Frequently Asked Questions ==

= Is this plugin actually free? =

Yes. Every feature works without paying anything. We built this plugin because charities and small organizations deserve good raffle tools without expensive subscriptions.

= How does gift ticket purchasing work? =

When a customer adds raffle tickets to their cart, they can choose to buy them as a gift. They enter the recipient's name and email at checkout. The recipient gets an email saying they received raffle tickets. The recipient's name appears on the ticket and enters the draw.

= What winner selection options do I have? =

You can pick winners three ways. Manual selection lets you browse all tickets and choose yourself. Automatic selection picks a random winner when the raffle ends. Random.org selection uses their certified random number service for verified fair draws.

= Can I run multiple raffles at the same time? =

Yes. Create as many raffles as you need. Each raffle is a separate WooCommerce product with its own settings.

= How do customers see their tickets? =

Customers can view all their raffle tickets in the My Account section. They can also print tickets with QR codes for each entry.

= Can I check tickets at a live event? =

Yes. Use the QR code scanner in your WordPress admin. Scan the QR code on any ticket to verify it and mark it as checked in.

= Does this work with WooCommerce subscriptions? =

This plugin handles one time raffle ticket purchases. You can create new raffles whenever you want.

= Can I export ticket data? =

Yes. Export all tickets to a CSV file from the admin dashboard. Filter by raffle, date, or status before exporting.

= Is this plugin GDPR compliant? =

Yes. The plugin integrates with WordPress privacy tools. Customers can request their data or ask for deletion. Gift recipient data is only used for ticket delivery and draw purposes.

= Will this work with my theme? =

Yes. The plugin uses minimal styling and inherits your theme's appearance. It works with any theme that supports WooCommerce.

= Can I customize the printable tickets? =

Yes. You can customize the primary color, badge text, and footer message in WooCommerce Settings under the Raffle > Print Ticket section. Email templates use the standard WooCommerce email system.

= What happens if a winner does not claim their prize? =

You can redraw a new winner from the admin panel. The original winner can be marked as unclaimed.

== Screenshots ==

1. Plugins Settings
2. Plugins Settings
3. Plugins Settings
4. Plugins Settings
5. Plugins Settings
6. Countdown timer and progress bar on the product page.
7. Gift ticket purchase option at checkout.
8. Admin order details.
9. Customer ticket list in My Account.
10. Printable ticket with QR code.
11. Admin winner selection screen.
12. Raffle product settings showing dates and ticket limits.
13. Ticket management list
14. QR code scanner for event check in.
15. Analytics dashboard with sales data.

== Changelog ==

= 1.0.2 =
Released February 2026.

* Fix: Draw Winners success and error messages were not visible (message box stayed hidden). Messages now display correctly.
* Improvement: Draw Winners "Number of winners" reflects the value from product settings; helper text now says "X ticket(s) in the draw" for clarity.

= 1.0.1 =
Released February 2026.

* Fix: "Draw Winners" button and related winner UI not working due to class name mismatch (rfw- vs rfwc-).
* Fix: Align all admin and frontend class prefixes to rfwc- for gift checkout, ticket list, order metabox, analytics, ticket generator, and QR validator.
* Fix: QR ticket scanner "Start Camera" and manual validation form not responding (JS selectors now match HTML IDs).

= 1.0.0 =
Released January 2026.

* First public release.
* Raffle product type for WooCommerce.
* Gift ticket purchasing with recipient email notifications.
* Printable ticket generation with unique numbers and QR codes.
* QR code validation and event check in system.
* Winner selection with manual, automatic, and Random.org options.
* Multiple winner support for raffles with several prizes.
* Countdown timer widget.
* Progress bar showing tickets sold.
* Customer ticket management in My Account.
* Admin ticket management with filters and export.
* Email notifications through WooCommerce email system.
* Analytics dashboard with charts and statistics.
* Prize fulfillment for product prizes and store credit.
* Full audit trail for compliance.
* GDPR compliant with data export and erasure.
* Works with WooCommerce HPOS.
* Works with WooCommerce block checkout.

== External Services ==

This plugin connects to the following external services to provide certain functionality.

= QR Server API =

The plugin generates QR code images for raffle tickets using the QR Server API.

What gets sent: Only the ticket validation URL that gets encoded into the QR image. No personal information is transmitted.

When this happens: When a customer views or prints their ticket.

Provider: Foundata GmbH (Germany)
Privacy policy: goqr.me/de/rechtliches/datenschutz-qrserver.html

The API is free and does not require registration.

= Random.org (Optional) =

When you select a winner using the Random.org method, the plugin requests random numbers from their API. This gives you certified random selection for fair draws.

What gets sent: A request for random numbers. No customer data or personal information leaves your site.

When this happens: Only when you click the button to select a winner using Random.org. Never automatic.

You can read their terms at random.org/terms and their privacy policy at random.org/privacy.

You do not need to use Random.org. Manual and automatic selection work without any external connections.
