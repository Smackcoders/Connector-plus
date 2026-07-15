# CRM Connector Plus

Connect WordPress forms and WooCommerce to your CRM or helpdesk and sync leads, contacts, and tickets in real time.

![License](https://img.shields.io/badge/license-GPLv2%2B-blue.svg)
![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759b.svg)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb3.svg)

## Table of Contents

- [Overview](#overview)
- [Key Features](#key-features)
- [Use Cases](#use-cases)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [Supported Integrations](#supported-integrations)
- [Screenshots](#screenshots)
- [Documentation](#documentation)
- [FAQ](#faq)
- [Roadmap](#roadmap)
- [Changelog](#changelog)
- [Security](#security)
- [Contributing](#contributing)
- [Support](#support)
- [License](#license)
- [Disclaimer](#disclaimer)
- [Author](#author)

## Overview

CRM Connector Plus is a WordPress CRM integration plugin that turns form submissions into CRM records without any custom API code. When a visitor submits a form, the plugin validates the entry, maps each field to the property you chose in the target module, and pushes the record to your connected CRM or helpdesk. Every attempt is written to a log table with its status and the provider's response, so nothing disappears silently and any failure can be retried in one click.

The plugin was built for teams that are tired of copying leads out of an inbox by hand. It suits marketing and sales teams that want automatic lead capture, WooCommerce store owners who need order and customer data in their CRM, and agencies running several form builders that all feed one pipeline. Field mapping, credential handling, and OAuth authentication are managed from a single admin screen, so you connect a provider once and route submissions from any supported form to it.

## Key Features

- **Multi-CRM and helpdesk sync** — connect several CRM and helpdesk providers at once and route leads, contacts, and tickets from a single WordPress plugin.
- **Broad provider coverage** — works with Zoho CRM, Zoho CRM Plus, Salesforce, SuiteCRM, Vtiger, Joforce, and Freshsales, plus the Freshdesk, VtigerDesk, Zendesk, and Zoho Desk helpdesks.
- **Form builder connectors** — captures submissions from Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, and the default WordPress form.
- **Custom field mapping** — map standard and custom form fields to the properties of any CRM or helpdesk module through a visual mapping screen.
- **Credential management** — store provider credentials and authenticate each connection, including OAuth-based sign-in for Zoho, Zoho CRM Plus, Salesforce, and Zoho Desk.
- **Validation before sync** — form data is validated locally before it is submitted, so malformed entries do not reach the CRM.
- **Custom views with dynamic filters** — build filtered views of submissions using a JSON filter format, for example `[{"key":"email","condition":"contains","value":"@gmail.com"}]`.
- **View management** — mark views active or inactive, or move unused ones to trash.
- **One-click resync** — retry a failed submission directly from the log table.
- **Sync audit log** — every sync attempt is recorded with its status, the success response, and any error message for troubleshooting.
- **WooCommerce integration** — send order, customer, and checkout data to your connected CRM.
- **WordPress user sync** — push new user registrations to the CRM or helpdesk of your choice as leads or contacts.

## Use Cases

- **Salesforce lead capture** — create Salesforce leads automatically from Gravity Forms or Contact Form 7 submissions.
- **WooCommerce CRM sync** — move new orders, customers, and billing details from WooCommerce into Zoho CRM, SuiteCRM, or Vtiger.
- **Multi-CRM routing** — an agency managing several client sites can point each site's forms at a different CRM, all from one plugin.
- **Helpdesk ticket automation** — open Freshdesk, Zendesk, or Zoho Desk tickets from support-related form submissions.
- **User-to-CRM sync** — add new WordPress registrations to your CRM as contacts or leads the moment they sign up.
- **Recovering failed syncs** — read the error response in the audit log and resync the record, without digging through server logs.

## Requirements

| Requirement | Version |
| --- | --- |
| WordPress | 6.2 or higher (tested up to 7.0) |
| PHP | 7.4 or higher |
| CRM or helpdesk account | An account and API credentials for each provider you connect |
| WooCommerce | Required only for WooCommerce order and customer sync |

## Installation

### Install from WordPress

1. Go to `Plugins` → `Add New` in your WordPress admin dashboard.
2. Search for `CRM Connector Plus by Smackcoders`.
3. Click `Install Now`, then `Activate`.

### Manual Installation

1. Download the plugin ZIP file.
2. Extract it and upload the `crm-connector-plus` folder to `/wp-content/plugins/`.
3. Open `Plugins` in the WordPress admin dashboard and activate CRM Connector Plus.

## Configuration

1. After activation, open the **CRM Connector Plus** menu in the WordPress admin dashboard.
2. In the authentication section, connect your CRM or helpdesk provider using its API credentials or OAuth login.
3. Select the form builder you use — Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, or the default WordPress form.
4. Map each form field to the matching CRM or helpdesk module field, including any custom fields.
5. Optionally create custom views with JSON filters to group and monitor specific submissions.
6. Save the configuration. New submissions now sync automatically to the connected system.

## Usage

Once a form is configured, each new submission — and each WooCommerce order or user registration, if you enabled those — is validated, mapped to the configured fields, and sent to the connected provider. From the admin screens you can:

- Track incoming submissions and their sync status in the log table.
- Filter records through saved custom views.
- Resync any submission that failed, then check its updated status and error message.
- Switch views on or off, or move ones you no longer need to trash.

## Supported Integrations

**CRM platforms:** Zoho CRM, Zoho CRM Plus, Salesforce, SuiteCRM, Vtiger, Joforce, Freshsales

**Helpdesk platforms:** Freshdesk, VtigerDesk, Zendesk, Zoho Desk

**Form builders:** Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, default WordPress form

**E-commerce:** WooCommerce (orders, customers, checkout data)

## Screenshots

Screenshots of the dashboard, field mapping, and sync log are available on the [plugin page](https://www.smackcoders.com/crm-connector-plus.html).

## Documentation

Full product details and setup documentation are available at [smackcoders.com/crm-connector-plus.html](https://www.smackcoders.com/crm-connector-plus.html).

## FAQ

### Which CRMs are supported?

Zoho CRM, Zoho CRM Plus, Salesforce, SuiteCRM, Vtiger, Joforce, and Freshsales. More integrations are planned for future releases.

### Which form builders are supported?

Elementor Forms, Contact Form 7, Gravity Forms, Ninja Forms, QuForm, WPForms, WPForms Pro, and the default WordPress form.

### Does it support helpdesk platforms?

Yes. The plugin can create and sync tickets with Freshdesk, VtigerDesk, Zendesk, and Zoho Desk.

### Does it sync WooCommerce orders?

Yes. WooCommerce checkout, order, and customer data can be synced to your connected CRM.

### Can I map custom fields to CRM properties?

Yes. Both standard and custom fields can be mapped from your WordPress forms to the target CRM or helpdesk module.

### Is there a log of sync errors?

Yes. Every sync attempt is recorded in the audit log with its success response and any error message, so failed submissions can be reviewed and resynced.

### Can I resync failed submissions?

Yes. You can run a manual resync per failed submission from the log table. If it fails again, the log is updated with the new result.

## Roadmap

The following capabilities are planned and not yet available in the free plugin:

- Additional CRM and helpdesk integrations.
- Advanced conditional logic for data mapping.
- Priority-based multi-CRM routing.
- Bulk resync of failed submissions.
- Role-based access control for views and mappings.
- Email notifications for failed syncs.

## Changelog

### 1.1

Current stable release. Adds multi-CRM and helpdesk sync, wider form builder support, custom field mapping, WooCommerce integration, and WordPress user sync.

### 1.0

Initial release with multi-CRM integration, field mapping, custom views, and manual resync.

## Security

If you discover a security vulnerability in CRM Connector Plus, please do not report it publicly through GitHub Issues. Email **support@smackcoders.com** with enough detail to reproduce the issue, and allow reasonable time for a fix before any public disclosure.

## Contributing

Contributions are welcome:

1. Fork this repository and create a feature or fix branch.
2. Make your changes with clear, descriptive commits.
3. Open a pull request that explains the change and its motivation.

Bug reports and feature suggestions can be submitted through GitHub Issues on this repository.

## Support

For help, email **support@smackcoders.com** or visit the [CRM Connector Plus product page](https://www.smackcoders.com/crm-connector-plus.html).

## License

Licensed under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html). Source code outside the GPL-licensed WordPress plugin distribution is covered by the Smackcoders Proprietary License; unauthorized copying is prohibited. Copyright © Smackcoders.

## Disclaimer

CRM Connector Plus is developed and maintained independently by Smackcoders. It is not affiliated with, endorsed by, or sponsored by Zoho, Salesforce, SuiteCRM, Vtiger, Freshworks (Freshsales and Freshdesk), Zendesk, Joforce, WooCommerce, Automattic, Elementor, Gravity Forms, WPForms, or Ninja Forms. All product names, logos, and trademarks referenced belong to their respective owners.

## Author

Developed and maintained by [Smackcoders](https://smackcoders.com/).
