BEEDSBERRY — REFERENCE-MATCHING UI UPDATE

This package updates the existing BeedsBerry PHP/MySQL project to more closely
match the two supplied pastel pink UI reference images.

WHAT WAS UPDATED
- Shared logo header and role-aware navigation (guest vs logged-in customer).
- Homepage hero, two collection tiles, featured product cards, and love banner.
- Four-column shop catalogue with series chips and live product search.
- Order builder with selected-series panel, customization form, delivery form,
  and right-hand order summary.
- Customer login and registration cards.
- Customer profile, password update, order list, order filters, and order detail
  page with status progress and price breakdown.
- Admin shared header, pink sidebar, dashboard metric cards/charts, and order
  management search/status filter.
- Customer and admin interfaces now share one visual design system: matching berry/pink palette, typography, buttons, form controls, cards, borders, alerts, and responsive behavior.
- Admin navigation keeps icon and text labels visible at desktop and mobile widths.
- Customer profile overview uses the cover/avatar layout and labeled profile tabs only; orders and account forms open within the profile view.
- Profile cover photo uses a semantic image element rather than inline styling.
- Reference product photos were cropped from the UI reference image supplied
  in this conversation and saved under image/ref_*.jpg.
- Customer login now lands on the redesigned Products page; logout returns
  customers to the homepage.

LOCAL SETUP
1. Extract the beedsberry folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open phpMyAdmin and import beedsberry_db.sql.
4. Select beedsberry_db and import beedsberry_missing_pages_migration.sql.
   Only run this migration once on a database that has not already received it.
5. Check database credentials in config.php.
6. Visit http://localhost/beedsberry/beedsberryHome.php

IMPORTANT
- Keep the image/ and includes/ folders in place.
- Existing database records are not deleted by this UI update.
- The migration creates the products table and adds order delivery/payment
  fields. If you already ran it, do not import it again.
- PHP syntax was checked with php -l. A live MySQL/browser test still needs to
  be completed in your local XAMPP environment.
