# Commented-out sections

Parts of `index.html` that are hidden with HTML comments (`<!-- ... -->`). To restore one, remove the comment markers around it.

## Mentors section

- Nav link: `<li><a href="#mentors">Mentors</a></li>`
- Section: `<section id="mentors">` (last section before the footer), listing the mentors.

## Apply

- Nav link: `<li><a href="#apply">Apply</a></li>`
- Hero button: `<a class="btn btn--primary" href="#apply">Apply / Submit idea</a>`
- Section: `<section id="apply">` ("How to apply"), including selection criteria, indicative fees, documents checklist, and the **Fill application** and **Download PDF** buttons.

The Download PDF button inside the apply section was already commented out on its own. HTML comments can't be nested, so its inner `<!-- -->` markers were removed. When restoring the section, re-comment the Download PDF button if it should stay hidden.

The application form pages under `apply/` still work if opened directly (for example `/apply/`). Only the links to them from the homepage are hidden.
