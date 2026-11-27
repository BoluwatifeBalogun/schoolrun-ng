# SchoolRun NG

A school bus tracking system for parents and school management, built from the seminar report
"Design and Implementation of a School Bus Tracking System for Parents and School Management".
The case study is Nigeria as a whole: six demonstration schools, one in each geopolitical zone.

Built with PHP, MySQL, HTML5, CSS3 and JavaScript, as listed in section 3.15 of the report.

## Run it on XAMPP

1. Copy the `schoolrun-ng` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open `http://localhost/schoolrun-ng/`.

That is all. On first open the application creates the `schoolrun_ng` database, its tables and the
demonstration data. Nothing has to be imported in phpMyAdmin.

If MySQL is not running, the application falls back to a bundled SQLite file so it still works.
The bottom of every school management page says which database is in use. To force one or the
other, change `db_driver` in `config.php`.

Without XAMPP, from the project folder: `php -S localhost:8000 index.php`, then open `http://localhost:8000/`.

To start again with fresh data, drop the `schoolrun_ng` database in phpMyAdmin
(or delete `storage/schoolrun.sqlite`) and reload the page.

## Put it online (shared PHP and MySQL hosting)

1. In the hosting panel, create a MySQL database. Note the host name, database name, user name and password.
2. In `config.php` set `db_driver` to `'mysql'` and fill those four values into the `mysql` block.
3. Upload everything inside the `schoolrun-ng` folder into the site's `htdocs` (or `public_html`) folder.
4. Turn on the free SSL certificate in the panel so the address starts with `https://`.
5. Open the address. The tables and demonstration data are created on the first visit.

## Host it on Render

1. Put this folder in a GitHub repository (the `Dockerfile` must be at the top level of the repository).
2. On Render choose **New**, then **Web Service**, and pick the repository. Render detects the `Dockerfile`.
3. Choose the Free plan and add one environment variable (see the two choices below).
4. Create the service. When the build finishes, open the `onrender.com` address it gives you.

Choose where the data lives:

- **Neon (PostgreSQL), data is kept.** Create a project on Neon, copy its connection string, and add it on
  Render as `DATABASE_URL`. It looks like `postgresql://user:password@host/dbname?sslmode=require`.
  The tables and demonstration data are created on first open.
- **Built-in SQLite, no setup.** Add `DB_DRIVER` = `sqlite`. The data goes back to the fresh demonstration
  data whenever the service restarts or is redeployed.

An online MySQL database also works: `DB_DRIVER=mysql`, `MYSQL_HOST`, `MYSQL_PORT`, `MYSQL_DATABASE`,
`MYSQL_USER` and `MYSQL_PASSWORD`.

To use Google Maps on Render, add the variable `GOOGLE_MAPS_KEY` with your key. No file needs editing.

To start again with fresh data on Neon, delete the tables in the Neon SQL editor and reload the site.

## Demo accounts

Every account uses the password `schoolrun123`. The sign-in page has buttons that fill these in.

| Role | Email | What you see |
|---|---|---|
| Parent | parent@schoolrun.ng | Mr Adeyemi, two children at Ojuelegba, Lagos |
| Driver | driver@schoolrun.ng | Bus LSR-204XA, Surulere to Yaba |
| School | admin.lagos@schoolrun.ng | Harmony Crest Schools, Yaba |
| National | control@schoolrun.ng | All six schools |

Other schools: `admin.abuja@`, `admin.kano@`, `admin.ph@`, `admin.enugu@`, `admin.bauchi@schoolrun.ng`.

## A five minute demonstration

1. Open three browser windows (use a private window for the second and third so the sign-ins stay separate).
   Sign in as the school, the parent and the driver.
2. In the driver window choose **Simulated GPS** and press **Start morning run**.
3. Watch the bus move in all three windows. The parent gets "about 5 min from Ojuelegba", then "arrived".
4. In the driver window press **Board** beside Tobi. The parent window shows "On the bus since".
5. Under **Demonstration tools** press **Leave the route**. The school window raises an off-route alert.
6. Press **Traffic jam** and wait: a delay notice goes to the school and the parents still waiting.
7. Hold the red **SOS** button for two seconds. The school and the parents are alerted. The school
   presses **Mark emergency resolved**.
8. When the bus reaches the school the run closes. Open **Reports**, then **Replay** to play back the GPS trail.

A simulated run plays six times faster than real time, so a whole route takes a few minutes.
Change `sim_speedup` in `config.php` to slow it down or speed it up.

## Where the GPS position comes from

The tracking engine accepts positions from three sources and treats them the same way.

- **The driver's phone.** The driver console uses the phone's GPS and sends a position every 4 seconds.
  Browsers only share location on a secure address: `https://` or `localhost`. On a plain
  `http://192.168...` address the phone will refuse, so for a real road test host the system with HTTPS.
- **A hardware GPS tracker.** Each bus has its own address, shown on the bus edit page:
  `/api/device?key=BUS_KEY&lat=6.5187&lng=3.3676&speed=32`. Most GSM/GPRS vehicle trackers can call an address like this.
- **The simulator.** For demonstrations when no bus is on the road.

## Switching to Google Maps

The report names the Google Maps API. To use it:

1. Go to `console.cloud.google.com`, create a project and attach a billing account (a bank card is needed).
2. Under **APIs and Services**, enable **Maps JavaScript API**.
3. Under **Credentials**, create an **API key**. Restrict it to **Websites** and add the addresses the system
   runs on, for example `http://localhost/*` and `https://your-domain.com/*`. Restrict it to the Maps JavaScript API.
4. Open `config.php` and paste the key into `google_maps_key`.

Reload any page with a map. It now shows Google's street map with a Map and Satellite switch.
If Google rejects the key, a message says so and the free OpenStreetMap background is used instead,
so the system never stops working because of the key.

How it is built: the Google Maps JavaScript API is loaded with your key and drawn as the base layer
inside Leaflet (through the GoogleMutant layer), so the route lines, stops and moving buses are the same
on both backgrounds. Each page that shows a map counts as one map load on your Google bill.
Set a budget alert and a daily quota in the Google Cloud console.

## Notes

- **Map.** Every map can run on Google Maps or on OpenStreetMap. See "Switching to Google Maps" below.
  With no internet neither background loads, but routes, stops and buses are still drawn.
- **Routes.** Stop coordinates in the demonstration data are approximate positions of real
  neighbourhoods, joined by straight lines. On a route page press **Follow the roads** (needs internet)
  to replace the straight lines with the real road path, or move stops by clicking the map.
- **Sample data.** The schools, people and plate numbers are invented. The five days of history on the
  Reports page are sample records, marked "Sample data".
- The algorithm, flow and database design are written up in `docs/ALGORITHM.md`.
- Thresholds (geofence size, delay limit, speed limit and so on) are all in `config.php`.

## Folder layout

```
index.php            front controller: every request starts here
config.php           database and tracking settings
app/tracker.php      the tracking engine (validate, map-match, ETA, geofence, alerts)
app/geo.php          Haversine distance, bearing, projection onto the route
app/sim.php          GPS simulator
app/api.php          JSON endpoints for the live screens, drivers and trackers
app/admin.php        school management pages
app/schema.php       database tables      app/seed.php   demonstration data
app/views/           page templates
assets/              CSS, JavaScript, fonts, Leaflet
database/            MySQL structure for reference
```
