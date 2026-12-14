=== Impex Infotech India Job Board ===
Contributors: impexinfotechindia
Tags: jobs, job board, careers, recruitment, hiring
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A simple job board: publish job openings, list them with a shortcode and receive applications through a built-in form.

== Description ==

**Impex Infotech India Job Board** adds a lightweight careers section to any WordPress site.

* **Jobs** – add openings with the normal WordPress editor. Each job has a location, job type, experience level, an optional salary range and an Open / Closed switch. Group them with job categories.
* **Job listing** – put the `[impexjb_jobs]` shortcode on any page to show your jobs, with a search box and a category filter.
* **Job pages** – every job gets its own page with its details and an application form.
* **Applications** – candidates send their name, email, phone, a resume or portfolio link and a cover letter. You review them under **Job Board > Applications**, filter them by job or status and mark them as Reviewed, Shortlisted, Rejected or Hired.
* **Email notification** – optionally get an email for every new application.
* **Privacy friendly** – a consent checkbox on the form, suggested privacy policy text, and support for the WordPress personal data export and erase tools.

The plugin uses standard WordPress post types, so it works with any theme. It does not create user accounts, does not accept file uploads, creates no custom database tables and makes no external requests.

= Shortcode =

`[impexjb_jobs]`

Attributes:

* `per_page` – number of jobs per page (default: the value under Job Board > Settings).
* `category` – a job category slug, to show only that category.
* `show_filters` – `yes` (default) or `no`, to show or hide the search and category filter.

Example: `[impexjb_jobs per_page="5" category="design" show_filters="no"]`

== Installation ==

1. Install the plugin through **Plugins > Add New**, or upload the `impex-infotech-india-job-board` folder to `wp-content/plugins/`.
2. Activate it.
3. Add your first opening under **Job Board > Add New Job**.
4. Create a page (for example "Careers") and add the `[impexjb_jobs]` shortcode to it.
5. Optionally adjust the notification email and salary currency under **Job Board > Settings**.

== Frequently Asked Questions ==

= Who can see the applications? =

Only users who can manage the site's options (administrators). Applications are stored as a private post type that is never shown on the front end or through the REST API.

= Can candidates upload a CV? =

Not in this version. Candidates can paste a link to their resume or portfolio (for example LinkedIn or a shared document).

= How do I stop accepting applications for a job? =

Edit the job and set **Applications** to **Closed**. The job stays visible with a "Closed" label and the form is hidden. To hide it completely, switch it to Draft.

= What happens to my data when I delete the plugin? =

The plugin's settings are removed. Jobs, job categories and applications are kept, unless you tick **Delete all jobs, job categories and applications when the plugin is deleted** under Job Board > Settings first.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
