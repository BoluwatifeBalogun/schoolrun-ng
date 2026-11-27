# SchoolRun NG: algorithm, flow and design

This document describes how the implementation works. It follows Chapter Three of the report
and can be used as source material for Chapter Four.

## 1. Architecture (report section 3.12.1)

Client-server, as proposed.

```
 GPS source                      Server (PHP)                         Clients (browser)
 ------------                    ------------------------------       ------------------------
 Driver's phone  --POST fix-->   api.php  ->  Tracker::ingest()       Parent screen     \
 Hardware tracker --GET fix-->        |            |                  Driver console     > poll /api/live
 Simulator       --internal-->        v            v                  School control room/  every 3 s
                                  MySQL: GPSLocation, Trip,
                                  TripEvent, Notification
```

- **Front controller** (`index.php`) routes each request and checks the user's role.
- **Tracking engine** (`app/tracker.php`) processes each GPS fix.
- **Live screens** ask the server for the current state every 3 seconds and move the bus smoothly
  between fixes, so the map looks continuous.

## 2. Actors and use cases (3.12.2)

| Actor | Can do |
|---|---|
| Parent | Sign in, see the bus on the map, see minutes to their stop, read notifications, call the driver, sign out |
| Driver | Sign in, start and end a run, send location, mark pupils boarded, dropped or absent, raise SOS, sign out |
| School administrator | Sign in, watch all buses, manage buses, drivers, routes, stops, pupils and parents, message parents, resolve emergencies, view reports and replay trips |
| National control room | Everything a school administrator can do, across all schools, plus manage schools |

## 3. System flow (3.12.3 and 3.12.4)

```
Start
  -> User opens the site and signs in
  -> Credentials valid?  No -> show error, back to sign in
                         Yes -> open the dashboard for the role
  -> [Driver] starts a run            -> "departed" notification to parents and school
  -> Loop while the run is active:
        GPS fix arrives -> Tracker::ingest() (section 4)
        Screens poll    -> server returns position, ETA per stop, new notifications
  -> Bus enters the last geofence     -> run closed, "arrived" notification, record saved
  -> User signs out
End
```

## 4. The tracking algorithm

`Tracker::ingest()` runs once for every GPS fix.

**Step 1. Validate.** Reject the fix if its reported accuracy is worse than 120 m, or if the
distance from the previous fix would need a speed above 150 km/h (a GPS glitch).

**Step 2. Store.** Insert the fix into `GPSLocation` with the trip, bus, speed and time. This is the
record used for trip replay and for investigating incidents.

**Step 3. Map-match.** The route is a line of points. For each segment, project the fix onto the
segment and keep the nearest one. This gives two numbers:

- `along`: how far along the route the bus is (metres from the start);
- `cross`: how far the bus is from the route (metres).

Distances use the Haversine formula:

```
a = sin²(Δφ/2) + cos φ1 · cos φ2 · sin²(Δλ/2)
d = 2R · asin(√a)            R = 6 371 000 m
```

**Step 4. Smooth the speed.** GPS speed is noisy, so an exponentially weighted moving average is kept:

```
v = 0.3 · v_new + 0.7 · v_previous
```

**Step 5. Route deviation.** If `cross` is more than 250 m for 3 fixes in a row, raise an
"off route" alert to the school. When the bus returns, send "back on route".

**Step 6. Overspeed.** If speed is above 60 km/h for 3 fixes in a row, alert the school.

**Step 7. Geofences.** Each stop has a circular geofence (150 m by default; the school has 200 m).
For each stop still ahead:

- **Arrived** when the fix is inside the circle, or the bus has passed the stop's position on the route.
- **Approaching** (next stop only) when the ETA is 5 minutes or less, or the remaining distance is 800 m or less.

Each event is recorded once per trip and stop in `TripEvent`, so a notification is never sent twice.

**Step 8. Estimated time of arrival.**

```
ETA(stop) = remaining distance / v_eta  +  (stops in between) × 60 s
v_eta     = 0.5 × timetable speed (26 km/h) + 0.5 × smoothed speed, limited to 8 to 60 km/h
```

Blending with the timetable speed keeps the estimate steady while the bus is standing at a stop.

**Step 9. Delay.** The planned duration is route length at 26 km/h plus 60 s per stop.

```
delay = time elapsed + ETA to the end of the route - planned duration
```

At 10 minutes or more, a delay notice goes to the school and to parents whose stop has not been
served yet. It is repeated only if the delay grows by another 10 minutes.

**Step 10. Completion.** When the last waypoint is reached the trip is marked completed.

**Signal lost.** Checked whenever a screen asks for the trip: if no fix has arrived for 90 seconds,
the school is alerted and the map keeps the last known position.

**SOS.** The driver holds the button for two seconds. The school and every parent on the bus are
notified at once. The school marks it resolved, and parents are told.

## 5. Who is notified

| Event | Parents | School |
|---|---|---|
| Run started | all on the bus | yes |
| Approaching a stop, arrived at a stop | parents of pupils at that stop | |
| Pupil boarded, dropped off or absent | that pupil's parent | |
| Arrived at school | all on the bus | yes |
| Delay | parents not yet served | yes |
| Off route, back on route, speeding, signal lost | | yes |
| SOS raised or resolved | all on the bus | yes |
| Message from the school | parents chosen by the school | |

## 6. Database (3.12.5 and 3.12.6)

The five tables in the report are implemented with the same field names. The entities the ERD text
mentions (Route, GPS Location) and those tracking needs are added.

| Table | Purpose | From the report |
|---|---|---|
| Parent | ParentID, FullName, Phone, Email, Password | Table 1 |
| Bus | BusID, PlateNo, DriverID, Route, Status (plus RouteID, Capacity, DeviceKey) | Table 2 |
| Driver | DriverID, Name, Phone, Licence (plus Email, Password for sign-in) | Table 3 |
| Student | StudentID, Name, ParentID, BusID (plus Class, StopID) | Table 4 |
| Notification | NotificationID, Message, Date, Recipient (plus Type, Severity, IsRead) | Table 5 |
| Route, Stop | approved route line and its pick-up points with geofence radius | ERD text |
| GPSLocation | every fix: Lat, Lng, Speed, Heading, RecordedAt | ERD text |
| School, Admin | schools across Nigeria and their administrators | added |
| Trip | one morning or afternoon run and its live state | added |
| TripEvent | what happened on a run, once per event | added |
| Boarding | pupils marked boarded, dropped or absent | added |

Relationships: a Parent has many Students; a Student rides one Bus and boards at one Stop; a Bus has
one Driver and one Route; a Route has many Stops; a Trip belongs to a Bus and has many GPSLocations,
TripEvents and Notifications.

## 7. Security

- Passwords are stored as hashes (`password_hash`), never as plain text.
- Every form and state-changing request carries a CSRF token.
- All queries use prepared statements.
- Each role can only reach its own pages, and a school administrator can only see their own school.
- The `app`, `storage` and `config.php` paths are blocked from the web.

## 8. Tools used

| Layer | Tool |
|---|---|
| Backend | PHP 8 (no framework), PDO |
| Database | MySQL (XAMPP). The same code also runs on PostgreSQL (Neon) for online hosting and on SQLite with no setup |
| Frontend | HTML5, CSS3, JavaScript (no build step) |
| Map | Google Maps JavaScript API (when a key is set in config.php), drawn through Leaflet 1.9; OpenStreetMap as the fallback |
| Typeface | Overpass, bundled locally |
| Server | Apache (XAMPP) |

## 9. Testing carried out

- A complete trip was fed through the engine fix by fix, with a staged route deviation and traffic
  jam, and the events and notifications were checked against the rules above.
- Simulated morning and afternoon runs were driven end to end through the web interface with the
  parent, driver and school screens open together.
- Record forms were checked for required fields, duplicate emails, missing CSRF token and access to
  another school's records.
- Pages were checked at desktop (1440 px) and phone (390 px) widths.
