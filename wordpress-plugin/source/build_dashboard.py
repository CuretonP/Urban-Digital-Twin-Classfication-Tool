#!/usr/bin/env python3
"""Build the Urban Digital Twins dashboard (single self-contained HTML file)
from the register spreadsheet.

Usage:
    python3 build_dashboard.py register.xlsx out.html [--labels]
        [--title "..."] [--key "Games>"] [--noun games]

--labels  shows the 1-8 scale numbers on each face (for checking only).

Spreadsheet logic (sheet "Register"):
  Columns A-D hold a theme label + score, e.g. "Fidelity 8", "Imaginary 3".
    A  Imaginary  <-> Fidelity
    B  Cyber      <-> Physical
    C  Simulation <-> Procedure
    D  Openworld  <-> Engagement
  Left-hand words (Imaginary, Cyber, Simulation, Openworld) sit on the left
  half of the wall (8 at the far left, 1 in the middle); right-hand words
  (Fidelity, Physical, Procedure, Engagement) sit on the right half
  (1 in the middle, 8 at the far right).
  Only rows with at least one score are plotted.
  Optional column "Short Name" overrides the legend name; otherwise the
  City / Place column is used.
"""
import json, re, sys, html, datetime
import openpyxl

ROWS = [  # (left word stem, right word stem, left label, right label)
    ("imagin", "fidel", "Imaginaries", "Fidelity"),
    ("cyber", "physic", "Cyber", "Physical"),
    ("simul", "proced", "Simulation", "Procedure"),
    ("open", "engag", "Openworld", "Engagement"),
]


def parse_score(text, row):
    if text is None:
        return None
    s = str(text).strip().lower()
    m = re.search(r"(\d+)", s)
    if not m:
        return None
    v = int(m.group(1))
    if not 1 <= v <= 8:
        return None
    left, right = ROWS[row][0], ROWS[row][1]
    if left in s:
        side = "L"
    elif right in s:
        side = "R"
    else:
        return None
    return {"side": side, "value": v, "label": str(text).strip()}


def first_year(text):
    # earliest past year mentioned (ignores future targets such as "Master Plan 2047")
    now = datetime.date.today().year
    ys = [int(y) for y in re.findall(r"(?:19|20)\d{2}", str(text or "")) if int(y) <= now]
    return min(ys) if ys else None


def load(path):
    wb = openpyxl.load_workbook(path, data_only=True)
    ws = wb["Register"] if "Register" in wb.sheetnames else wb.worksheets[0]
    head = [str(c.value or "").strip().lower() for c in ws[1]]

    def col(*names):
        for n in names:
            for i, h in enumerate(head):
                if h.startswith(n):
                    return i
        return None

    c_name = col("project")
    c_place = col("city")
    c_short = col("short name", "shortname")
    c_date = col("launched")
    c_link = col("source link", "link", "url")
    c_status = col("status")
    c_source = col("score source")
    c_colour = col("colour", "color")
    projects = []
    total = 0
    for r in ws.iter_rows(min_row=2, values_only=True):
        if not r or not r[c_name]:
            continue
        total += 1
        scores = [parse_score(r[i], i) for i in range(4)]
        if not any(scores):
            continue
        short = (r[c_short] if c_short is not None else None) or r[c_place] or r[c_name]
        projects.append({
            "name": str(r[c_name]).strip(),
            "short": str(short).strip(),
            "year": first_year(r[c_date]) if c_date is not None else None,
            "link": str(r[c_link]).strip() if c_link is not None and r[c_link] else "",
            "status": str(r[c_status] or "") if c_status is not None else "",
            "scores": scores,
            "source": str(r[c_source] or "") if c_source is not None else "",
            "colour": str(r[c_colour]).strip() if c_colour is not None and r[c_colour] else "",
        })
    projects.sort(key=lambda p: (p["year"] or 9999, p["short"].lower()))
    # disambiguate duplicate short names
    seen = {}
    for p in projects:
        seen[p["short"]] = seen.get(p["short"], 0) + 1
    for p in projects:
        if seen[p["short"]] > 1:
            p["short"] = f'{p["short"]} – {p["name"]}'
    return projects, total


def main():
    src, out = sys.argv[1], sys.argv[2]
    labels = "--labels" in sys.argv
    def opt(name, default):
        return sys.argv[sys.argv.index(name) + 1] if name in sys.argv else default
    title = opt("--title", "A Building Block for Gamified Urban Digital Twins")
    key = opt("--key", "3D GIS, CIMs, UDTs>")
    noun = opt("--noun", "projects")
    projects, total = load(src)
    tpl = open(__file__.replace("build_dashboard.py", "template.html")).read()
    data = {
        "projects": projects,
        "total": total,
        "updated": datetime.date.today().strftime("%-d %B %Y"),
        "showLabels": labels,
        "title": title, "key": key, "noun": noun,
    }
    page = tpl.replace("/*__DATA__*/null", json.dumps(data, ensure_ascii=False).replace("</", "<\\/"))
    open(out, "w").write(page)
    print(f"{len(projects)} plotted of {total} projects -> {out}")


if __name__ == "__main__":
    main()
