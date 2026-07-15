# CRM Connector Plus

A WordPress CRM integration plugin that connects your website's forms and WooCommerce store to leading CRM and helpdesk platforms, syncing leads, contacts, and support tickets in real time.

## Overview

CRM Connector Plus is a WordPress CRM sync plugin built to close the gap between form submissions on your site and the sales or support tools your team actually works in. Instead of manually copying leads from an inbox into a CRM, the plugin acts as a crm connector plugin that captures form entries, validates and maps the fields, and pushes the data straight into the correct CRM or helpdesk module.

It is designed for agencies, WooCommerce store owners, marketing teams, and developers who need a reliable wordpress form to crm plugin without wiring up custom API code or paying for a third-party automation service. Whether the goal is real time crm sync wordpress sites can rely on, automated lead capture, or connecting multiple form builders to one crm, CRM Connector Plus is built to handle it out of the box.

**Who should use this plugin:**
- Marketing and sales teams who want a wordpress lead capture plugin that eliminates manual data entry.
- WooCommerce store owners who need to sync orders, customers, and payment details into a CRM.
- Agencies managing multiple form builders (Gravity Forms, WPForms, Contact Form 7, Elementor, Ninja Forms, QuForm) that all need to feed the same sales pipeline.
- Support teams that want form submissions automatically routed into a helpdesk as tickets.

## Key Features

- **Multi CRM sync** — connect and sync leads, contacts, and tickets across multiple CRM and helpdesk providers from a single WordPress plugin.
- **Broad CRM/helpdesk coverage** — supports Zoho CRM, Zoho Plus, Salesforce, SuiteCRM, Vtiger, Joforce, and Freshsales CRMs, plus Freshdesk, VtigerDesk, Zendesk, and Zoho Desk helpdesks.
- **Form builder connectors** — works with Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, and WPForms Pro.
- **Custom field mapping** — a custom field mapping interface to map form fields to CRM or helpdesk module properties, including custom crm property mapping.
- **Credential management** — secure credential storage and authentication (including OAuth-based crm connections) for every connected provider.
- **Data validation before sync** — form submissions are validated before being submitted to the target CRM/helpdesk system.
- **Custom views with dynamic filters** — build filtered views of form submissions using a JSON-based filter format, e.g. `[{"key":"email","condition":"contains","value":"@gmail.com"}]`.
- **View management** — toggle views active/inactive or move them to trash.
- **Manual resync** — resync failed submissions directly from the log table.
- **Sync audit log** — an api log handler that automatically records logs with sync status, success responses, and error messages for troubleshooting.
- **WooCommerce integration** — woocommerce checkout sync for orders and customer data into your connected CRM.
- **WordPress user sync** — sync WP user registrations to the CRM or helpdesk of your choice as leads or contacts.

## Use Cases

- **Salesforce wordpress integration for lead capture** — automatically create Salesforce leads from Gravity Forms or Contact Form 7 submissions.
- **WooCommerce CRM sync** — push new orders, customers, and billing details from WooCommerce into Zoho CRM, SuiteCRM, or Vtiger.
- **Multi-CRM routing** — an agency managing several client sites can connect each site's forms to a different CRM, or route leads to different CRM modules, from one plugin.
- **Helpdesk ticket automation** — automatically create Freshdesk, Zendesk, or Zoho Desk tickets from support-related form submissions.
- **User-to-CRM sync** — automatically sync new WordPress user registrations into your CRM as contacts or leads.
- **Troubleshooting sync failures** — use the sync audit log to review error responses and manually resync failed submissions without digging through server logs.

## Requirements

- **WordPress:** 6.2 or higher (tested up to 7.0)
- **PHP:** 7.4 or higher
- **Other requirements:** An account and API credentials for the CRM and/or helpdesk platform(s) you want to connect (e.g. Zoho, Salesforce, SuiteCRM, Vtiger, Freshsales, Freshdesk, Zendesk, Zoho Desk, VtigerDesk, Joforce). For WooCommerce sync, an active WooCommerce installation is required.

## Installation

### Install from WordPress

1. Navigate to `Plugins` → `Add New` in your WordPress admin dashboard.
2. Search for `CRM Connector Plus by Smackcoders`.
3. Click `Install Now`, then `Activate`.

### Manual Installation

1. Download the plugin ZIP file.
2. Extract and upload the `crm-connector-plus` folder to `/wp-content/plugins/`.
3. Activate the plugin from `Plugins` in the WordPress admin dashboard.

## Configuration / Setup

1. After activation, open the **CRM Connector Plus** menu in the WordPress admin dashboard.
2. Go to the credentials/authentication section and connect your CRM and/or helpdesk provider(s) using the required API credentials or OAuth login.
3. Select the form builder(s) you use (Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms/WPForms Pro, or default WordPress forms).
4. Map form fields to the corresponding CRM/helpdesk module fields, including any custom fields.
5. Optionally create custom views with JSON-based filters to organize and monitor specific submissions.
6. Save your configuration — new submissions will now sync automatically to the connected system.

## Usage

Once configured, every new form submission (or WooCommerce order/user registration, depending on your setup) is automatically validated, mapped to the configured CRM/helpdesk fields, and pushed to the connected provider. You can:

- Review incoming submissions and their sync status in the log table.
- Filter and view submissions using saved custom views.
- Manually trigger a one-time resync for any submission that failed to sync, and review the updated status/error message afterward.
- Toggle views on or off, or move unused views to trash, as your workflow changes.

## Supported Integrations

**CRM platforms:** Zoho CRM, Zoho Plus, Salesforce, SuiteCRM, Vtiger, Joforce, Freshsales

**Helpdesk platforms:** Freshdesk, VtigerDesk, Zendesk, Zoho Desk

**Form builders:** Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, default WordPress forms

**Other:** WooCommerce (orders, customers, checkout data)

## Screenshots / Demo

See the `assets` directory in this repository for plugin banner and icon assets. Add interface screenshots here, for example:

`![CRM Connector Plus Dashboard](assets/plugin-dashboard.png)`

## Documentation

Official plugin details and documentation are available at [smackcoders.com/crm-connector-plus.html](https://www.smackcoders.com/crm-connector-plus.html).

## Frequently Asked Questions

### Which CRMs are supported?
The plugin supports Zoho CRM, Zoho Plus, Salesforce, SuiteCRM, Vtiger, Joforce, and Freshsales, with more integrations planned in future releases.

### Which form builders are supported?
Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, and default WordPress forms are all supported.

### Does it support helpdesk platforms?
Yes. CRM Connector Plus can create and sync helpdesk tickets with Freshdesk, VtigerDesk, Zendesk, and Zoho Desk.

### Does it sync WooCommerce orders?
Yes. WooCommerce checkout, order, and customer data can be synced to your connected CRM.

### Can I map custom fields to CRM properties?
Yes. Both standard and custom fields can be mapped between your WordPress forms and the target CRM/helpdesk module.

### Is there a log of sync errors?
Yes. Every sync attempt is recorded in a sync audit log, including success responses and error messages, so failed submissions can be reviewed and manually resynced.

### Can I resync failed submissions?
Yes. The plugin allows a one-time manual resync per failed submission from the log table. If the resync fails again, the log is updated accordingly.

## Roadmap

Additional CRM and helpdesk integrations are planned for future releases. Pro-tier capabilities under active development include advanced conditional logic for data mapping, priority-based multi-CRM routing, bulk resync of failed submissions, role-based access control for views and mappings, and email notifications for failed syncs.

## Changelog

### 1.1
Current stable release — multi-CRM/helpdesk sync, expanded form builder support, custom field mapping, WooCommerce integration, and WP user sync.

### 1.0
- Initial release of CRM Connector Plus with multi-CRM integration, field mapping, view creation, and resync functionality.

## Security

If you discover a security vulnerability in CRM Connector Plus, please do not disclose it publicly via GitHub Issues. Instead, report it privately to **support@smackcoders.com** with sufficient detail to reproduce the issue, and allow reasonable time for a fix before any public disclosure.

## Contributing

Contributions are welcome. To contribute:

1. Fork this repository and create a feature or fix branch.
2. Make your changes with clear, descriptive commits.
3. Open a pull request describing the change and its motivation.

Bug reports and feature suggestions can be submitted via GitHub Issues on this repository.

## Support

For support, contact **support@smackcoders.com** or visit the [WordPress Plugin Support Forum](https://wordpress.org/support/plugin/advanced-code-snippets-by-smackcoders).

## License

Licensed under the **GPLv2 or later**.
Copyright © Smackcoders. All rights reserved under the Smackcoders Proprietary License for source code outside the GPL-licensed WordPress plugin distribution; unauthorized copying is strictly prohibited.

## Disclaimer

CRM Connector Plus is developed and maintained independently by Smackcoders. It is not officially affiliated with, endorsed by, or sponsored by Zoho, Salesforce, SuiteCRM, Vtiger, Freshworks (Freshsales/Freshdesk), Zendesk, Joforce, WooCommerce, Automattic, Elementor, Gravity Forms, WPForms, Ninja Forms, or QuForm. All product names, logos, and trademarks referenced are the property of their respective owners.

## Author / Maintainer

Developed and maintained by [Smackcoders](https://smackcoders.com/).
