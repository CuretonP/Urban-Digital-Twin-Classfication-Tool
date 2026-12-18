# A Building Block for Gamified Urban Digital Twins

An interactive gameboard that classifies 3D GIS, City Information Models and Urban Digital Twins.
Each project is scored on four continua and placed as counters on the board:

| Classification | Left | Right |
|---|---|---|
| Geography | Imaginaries | Fidelity |
| System | Cyber | Physical |
| Model | Simulation | Procedure |
| Interaction | Openworld | Engagement |

Hover a counter or a project to highlight it, open its source, read the scoring system,
and export the board as a landscape PDF.

By Paul Cureton and Elliot Hartley, Future Environments Lab.
Live: <https://futureenvironmentslab.co.uk/tools/>

Read more: *Geodesign, Urban Digital Twins, and Futures* (Routledge).

## Contents

- `dashboards/udt-continuum.html` — the dashboard as a single self-contained HTML file.
  (A companion games taxonomy dashboard will be added when it is published.)
- `wordpress-plugin/` — the **Geodesign UDT Dashboards** WordPress plugin:
  - serves each dashboard full-page at `/geodesign-dashboard/<name>/`;
  - shortcode `[geodesign_dashboard name="udt-continuum"]` for a button that opens it in a new window;
  - **Geodesign Dashboards** admin panel: publish or hide each dashboard, set the spreadsheet location
    (a SharePoint / OneDrive share link), update now, or upload the spreadsheet by hand;
  - rebuilds each dashboard weekly from its spreadsheet.
- `wordpress-plugin/source/` — `build_dashboard.py`, `template.html` and the project register.

## Install the plugin

Download [`release/geodesign-udt-dashboards.zip`](release/geodesign-udt-dashboards.zip)
(or zip the `wordpress-plugin` folder yourself, naming the folder inside the zip `geodesign-udt-dashboards`),
then in WordPress: **Plugins > Add New Plugin > Upload Plugin**, install and activate.
Manage it under **Geodesign Dashboards** in the admin menu.
See `wordpress-plugin/readme.txt` for details.

## Rebuild a dashboard from a register

```
pip install openpyxl
python3 wordpress-plugin/source/build_dashboard.py wordpress-plugin/source/registers/urban_digital_twins_register.xlsx dashboards/udt-continuum.html
```

The register keeps scores in columns A–D (e.g. `Fidelity 8`, `Imaginary 3`), plus
`Project / Platform Name`, `Launched / Key Date`, `Source Link`, and optional `Short Name`,
`Score Source` and `Colour` columns. Rows without scores are counted but not plotted.

## Licence

Code: GPL-2.0-or-later. The Kadwa font embedded in the dashboards is licensed under the
SIL Open Font License 1.1.
