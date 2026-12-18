=== Geodesign UDT Dashboards ===
Contributors: Paul Cureton, Elliot Hartley
Requires at least: 5.8
Tested up to: 6.7
Stable tag: 1.2.0
License: GPLv2 or later

Interactive continuum dashboards for the Geodesign Digital Twins Tools page.

== Description ==

Two dashboards, each served as a full page of its own:

* A Building Block for Gamified Urban Digital Twins  -> /geodesign-dashboard/udt-continuum/
* A Taxonomy of Games for Urban Digital Twins       -> /geodesign-dashboard/games-taxonomy/

Each dashboard has a "Back to Future Environments Lab" button
(https://futureenvironmentslab.co.uk/tools/). When the dashboard was opened in a new
window from the Tools page, the button brings the Tools page forward and closes the
dashboard window; otherwise it opens the Tools page.

== Installation ==

1. Plugins > Add New > Upload Plugin, choose geodesign-udt-dashboards.zip, Install, Activate.
2. Edit the Tools page and add a Shortcode block (or paste into any text):

   [geodesign_dashboard name="udt-continuum"]
   [geodesign_dashboard name="games-taxonomy"]

   Each shows a button that opens the dashboard in a new window.
   Optional: label="Your button text".

If the dashboard address shows "page not found", go to Settings > Permalinks and press
Save once (this refreshes WordPress's addresses).

== Management panel ==

Open "Geodesign Dashboards" in the WordPress admin menu (or "Settings" under the plugin
on the Plugins screen). For each dashboard you can:

* set or change the spreadsheet location (a share link to the .xlsx file),
* "Save and update now" to rebuild straight away,
* upload the .xlsx by hand instead of using a link,
* go back to the version bundled with the plugin.

Each dashboard is rebuilt once a week from its saved location; the panel shows the result
of the last update and when the next one runs.

To get a SharePoint / OneDrive location: select the .xlsx file (not the folder) > Share >
"Anyone with the link can view" > Copy link.

The spreadsheet keeps the register layout: scores in columns A-D (e.g. "Fidelity 8",
"Imaginary 3"), "Project / Platform Name", "Launched / Key Date", "Source Link", and
optional "Short Name", "Score Source" and "Colour" columns. Rows without scores are
counted but not plotted.

WordPress runs scheduled jobs when the site gets visits; on a very quiet site the weekly
update may run a little late. "Save and update now" always runs it at once.

== Rebuilding by hand (optional) ==

source/ holds the build script, template and both registers (blocked from web access).
With Python 3 and openpyxl:

  python3 source/build_dashboard.py source/registers/urban_digital_twins_register.xlsx dashboards/udt-continuum.html
  python3 source/build_dashboard.py source/registers/taxonomy_of_games_register.xlsx dashboards/games-taxonomy.html --title "A Taxonomy of Games for Urban Digital Twins" --key "Games>" --noun games

== Notes ==

* Export PDF loads jsPDF from cdnjs.cloudflare.com the first time it is used.
* The Kadwa font (SIL Open Font License) is embedded in each dashboard.
