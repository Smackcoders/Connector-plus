=== CRM Connector Plus ===
Contributors: smackcoders, fenzik  
Donate link: https://www.paypal.me/smackcoders  
Tags: CRM, Helpdesk, Defaultform, Thirdpartyform, LeadandContact sync
Requires at least: 6.2
Tested up to: 7.0
Version: 1.1
Stable tag: 1.1
Requires PHP: 7.4  
Author: Smackcoders  
Plugin URI: https://www.smackcoders.com/crm-connector-plus.html  
Author URI: https://www.smackcoders.com/wordpress.html  
License: GPLv2 or later  

Connect WordPress forms with CRM and Helpdesk platforms to sync leads, contacts, and support tickets.
 
== Description ==

**CRM Connector Plus** is a comprehensive bridge between WordPress forms and your CRM/Helpdesk systems such as Zoho CRM, Joforce, and Freshdesk. Whether you're using Elementor forms, Contact Form 7, WPForms, or others, this plugin ensures your form submissions are validated, mapped, and synced in real-time with the appropriate CRM or helpdesk module.

= Key Features: =

* Integrate multiple CRM and Helpdesk providers for lead/contact/tickets module sync.
* Supports Zoho, ZohoPlus, Salesforce, Suite, Vtiger, Freshsales CRM's and Freshdesk, VtigerDesk, Zendesk, Zohodesk Helpdesk's.
* Supports Elementor Forms, Contact Form 7, Gravity Form, Ninja Form, QuForm, WPForms, WPForms Pro. 
* Capture and map form fields to CRM/helpdesk modules.
* Credential management and authentication for each connected provider.
* Validate and submit collected form data to the selected system.
* Create custom views for form submissions using filters and selected fields.
* Dynamic view filters using JSON format (e.g., `[{"key":"email","condition":"contains","value":"@gmail.com"}]`).
* Toggle views as active/inactive or move to trash.
* Resync failed submissions manually from the log table.
* Automatically update logs with resync status and error messages.
* Woocommerce integration
* WP users sync to choosen crm/helpdesk.

= Pro Features: =

* Advanced conditional logic for data mapping.
* Priority-based multi-CRM routing.
* Bulk resync failed submissions.
* Role-based access control for views and mappings.
* Email notifications for failed syncs.

== Support ==

For support, contact **support@smackcoders.com** or visit the [WordPress Plugin Forum](https://wordpress.org/support/plugin/advanced-code-snippets-by-smackcoders).

== Installation ==

= From the WordPress Dashboard: =
1. Navigate to `Plugins` > `Add New`
2. Search for `CRM Connector Plus by Smackcoders`
3. Click `Install Now` and then `Activate`

= Manual Installation: =
1. Download the plugin zip file.
2. Extract and upload the folder to `/wp-content/plugins/`.
3. Activate the plugin from the WordPress dashboard.

== Screenshots ==

== Frequently Asked Questions ==

= What forms are supported? =  
Currently, Elementor Forms, Gravity Forms, Contact Form 7, WPForms, and default WordPress forms are supported.

= What CRMs/Helpdesks are supported? =  
The plugin supports Joforce, Zoho CRM, and Freshdesk. More integrations are planned in future releases.

= Can I resync failed submissions? =  
Yes. The plugin allows one-time resync attempts per failed submission. If the resync fails again, the log is updated accordingly.

= Is this plugin compatible with custom fields? =  
Yes. You can map both standard and custom fields in your CRM/helpdesk.

== Changelog ==

= 1.0 =
* Initial Release

== Upgrade Notice ==

= 1.0 =
Initial release of CRM Connector Plus with multi-CRM integration, field mapping, view creation, and resync functionality.