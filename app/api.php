<?php
/** JSON endpoints used by the live screens, the driver console and hardware trackers. */

function visible_trips(array $u): array
{
    $recent = date('Y-m-d H:i:s', time() - 600);   // keep a finished run on screen for 10 minutes
    if ($u['role'] === 'admin') {
        $s = scope_school();
        return $s === null
            ? DB::all("SELECT * FROM Trip WHERE Status = 'active' ORDER BY TripID")
            : DB::all("SELECT * FROM Trip WHERE Status = 'active' AND SchoolID = ? ORDER BY TripID", [$s]);
    }
    if ($u['role'] === 'driver') {
        return DB::all("SELECT t.* FROM Trip t JOIN Bus b ON b.BusID = t.BusID WHERE b.DriverID = ? AND t.Status = 'active'", [$u['id']]);
    }
    return DB::all("SELECT DISTINCT t.* FROM Trip t JOIN Student s ON s.BusID = t.BusID
        WHERE s.ParentID = ? AND t.Source <> 'sample' AND (t.Status = 'active' OR t.EndedAt >= ?) ORDER BY t.TripID DESC", [$u['id'], $recent]);
}

function notif_where(array $u): array
{
    if ($u['role'] === 'parent') return ["Recipient = 'Parent' AND RecipientID = ?", [$u['id']]];
    if ($u['role'] === 'admin') {
        $s = scope_school();
        return $s === null ? ["Recipient = 'Admin'", []] : ["Recipient = 'Admin' AND RecipientID = ?", [$s]];
    }
    return ['1 = 0', []];
}

function api_live(): never
{
    $u = require_role('admin', 'driver', 'parent');
    session_write_close();                         // do not block other requests from the same browser
    $known = array_filter(explode(',', $_GET['known'] ?? ''));
    $out = ['trips' => [], 'now' => date('H:i:s')];
    $seen = [];
    foreach (visible_trips($u) as $t) {
        if ($u['role'] === 'parent' && isset($seen[$t['BusID']])) continue;   // newest trip per bus only
        $seen[$t['BusID']] = 1;
        Sim::advance($t);
        $t = DB::one('SELECT * FROM Trip WHERE TripID = ?', [$t['TripID']]);
        Tracker::checkSignal($t);
        $out['trips'][] = Tracker::state($t, !in_array((string) $t['TripID'], $known, true));
    }

    [$w, $p] = notif_where($u);
    $since = (int) ($_GET['since'] ?? 0);
    $out['notifications'] = DB::all("SELECT NotificationID AS id, Message AS message, Date AS date, Type AS type, Severity AS severity, TripID AS tripId, IsRead AS isRead
        FROM Notification WHERE $w AND NotificationID > ? ORDER BY NotificationID DESC LIMIT 25", array_merge($p, [$since]));
    foreach ($out['notifications'] as &$n) { $n['time'] = date('H:i', strtotime($n['date'])); $n['ago'] = ago($n['date']); }
    $out['unread'] = (int) DB::val("SELECT COUNT(*) FROM Notification WHERE $w AND IsRead = 0", $p);

    if ($u['role'] === 'parent') $out['children'] = parent_children($u['id'], $out['trips']);
    if ($u['role'] === 'driver' && $out['trips']) $out['manifest'] = manifest($out['trips'][0]);
    if ($u['role'] === 'admin') {
        $s = scope_school();
        $out['idle'] = DB::all("SELECT b.BusID AS id, b.PlateNo AS plate, b.Status AS status, b.Route AS route, sc.Lat AS lat, sc.Lng AS lng, sc.City AS city, sc.Name AS school
            FROM Bus b JOIN School sc ON sc.SchoolID = b.SchoolID
            WHERE b.BusID NOT IN (SELECT BusID FROM Trip WHERE Status = 'active')" . ($s === null ? '' : ' AND b.SchoolID = ' . (int) $s) . ' ORDER BY b.BusID');
    }
    json_out($out);
}

function parent_children(int $parentId, array $trips): array
{
    $byBus = [];
    foreach ($trips as $t) $byBus[$t['busId']] = $t;
    $rows = DB::all('SELECT s.StudentID, s.Name, s.Class, s.BusID, s.StopID, st.Name AS StopName, b.PlateNo, d.Name AS DriverName, d.Phone AS DriverPhone, r.Name AS RouteName,
            r.MorningStart, r.AfternoonStart
        FROM Student s LEFT JOIN Stop st ON st.StopID = s.StopID LEFT JOIN Bus b ON b.BusID = s.BusID
        LEFT JOIN Driver d ON d.DriverID = b.DriverID LEFT JOIN Route r ON r.RouteID = b.RouteID WHERE s.ParentID = ? ORDER BY s.Name', [$parentId]);
    $out = [];
    foreach ($rows as $r) {
        $t = $byBus[$r['BusID']] ?? null;
        $board = $t ? DB::one('SELECT Status, BoardedAt FROM Boarding WHERE TripID = ? AND StudentID = ?', [$t['id'], $r['StudentID']]) : null;
        $out[] = ['id' => (int) $r['StudentID'], 'name' => $r['Name'], 'class' => $r['Class'], 'busId' => (int) $r['BusID'], 'plate' => $r['PlateNo'],
            'stopId' => (int) $r['StopID'], 'stop' => $r['StopName'], 'driver' => $r['DriverName'], 'driverPhone' => $r['DriverPhone'], 'route' => $r['RouteName'],
            'morning' => $r['MorningStart'], 'afternoon' => $r['AfternoonStart'],
            'boarding' => $board ? $board['Status'] : null, 'boardingAt' => $board ? date('H:i', strtotime($board['BoardedAt'])) : null];
    }
    return $out;
}

function manifest(array $state): array
{
    return DB::all('SELECT s.StudentID AS id, s.Name AS name, s.Class AS class, s.StopID AS stopId, p.FullName AS parent, p.Phone AS parentPhone, bo.Status AS status
        FROM Student s JOIN Parent p ON p.ParentID = s.ParentID LEFT JOIN Boarding bo ON bo.StudentID = s.StudentID AND bo.TripID = ?
        WHERE s.BusID = ? ORDER BY s.Name', [$state['id'], $state['busId']]);
}

function driver_bus(array $u): ?array
{
    return DB::one('SELECT b.*, r.Name AS RouteName, r.MorningStart, r.AfternoonStart, s.Name AS SchoolName FROM Bus b
        LEFT JOIN Route r ON r.RouteID = b.RouteID JOIN School s ON s.SchoolID = b.SchoolID WHERE b.DriverID = ?', [$u['id']]);
}

/** Resolve the trip a driver or admin is allowed to act on. */
function actor_trip(array $u, ?int $tripId = null): array
{
    if ($u['role'] === 'driver') {
        $bus = driver_bus($u);
        $t = $bus ? Tracker::activeTripForBus((int) $bus['BusID']) : null;
    } else {
        $t = DB::one("SELECT * FROM Trip WHERE TripID = ? AND Status = 'active'", [$tripId]);
        if ($t && $u['school'] !== null && (int) $t['SchoolID'] !== $u['school']) $t = null;
    }
    if (!$t) json_out(['error' => 'No run is in progress for this bus.'], 404);
    return $t;
}

function api_dispatch(string $path): never
{
    $b = body();
    switch ($path) {
        case 'api/live': api_live();

        case 'api/public':                                   // figures for the landing page
            json_out([
                'schools' => (int) DB::val('SELECT COUNT(*) FROM School'), 'buses' => (int) DB::val('SELECT COUNT(*) FROM Bus'),
                'pupils' => (int) DB::val('SELECT COUNT(*) FROM Student'),
                'onRoad' => (int) DB::val("SELECT COUNT(*) FROM Trip WHERE Status = 'active'"),
            ]);

        case 'api/trip/start':
            $u = require_role('driver', 'admin'); csrf_check();
            try {
                if ($u['role'] === 'driver') {
                    $bus = driver_bus($u);
                    if (!$bus) json_out(['error' => 'No bus is assigned to you yet. Ask the transport officer.'], 422);
                    $t = Tracker::start((int) $bus['BusID'], $b['direction'] ?? 'morning', $b['source'] ?? 'phone', $u['id']);
                    json_out(['ok' => true, 'tripId' => (int) $t['TripID']]);
                }
                // admin: start simulated runs for one bus or for every idle bus in scope
                $s = scope_school();
                $buses = !empty($b['busId'])
                    ? DB::all('SELECT * FROM Bus WHERE BusID = ?', [(int) $b['busId']])
                    : DB::all("SELECT * FROM Bus WHERE Status = 'Active' AND RouteID IS NOT NULL" . ($s === null ? '' : ' AND SchoolID = ' . (int) $s));
                $n = 0;
                foreach ($buses as $bus) {
                    if ($u['school'] !== null && (int) $bus['SchoolID'] !== $u['school']) continue;
                    if (Tracker::activeTripForBus((int) $bus['BusID'])) continue;
                    Tracker::start((int) $bus['BusID'], $b['direction'] ?? 'morning', 'sim');
                    $n++;
                }
                json_out(['ok' => true, 'started' => $n]);
            } catch (RuntimeException $e) { json_out(['error' => $e->getMessage()], 422); }

        case 'api/trip/end':
            $u = require_role('driver', 'admin'); csrf_check();
            if ($u['role'] === 'admin' && empty($b['tripId'])) {       // end every run in scope
                $s = scope_school();
                foreach (DB::all("SELECT * FROM Trip WHERE Status = 'active'" . ($s === null ? '' : ' AND SchoolID = ' . (int) $s)) as $t) Tracker::finish($t, 'ended');
                json_out(['ok' => true]);
            }
            Tracker::finish(actor_trip($u, (int) ($b['tripId'] ?? 0)), 'ended');
            json_out(['ok' => true]);

        case 'api/trip/sos':
            $u = require_role('driver', 'admin'); csrf_check();
            $t = actor_trip($u, (int) ($b['tripId'] ?? 0));
            Tracker::sos($t, $u['role'] === 'driver' ? true : false);  // drivers raise, the school resolves
            json_out(['ok' => true]);

        case 'api/trip/scenario':
            $u = require_role('driver', 'admin'); csrf_check();
            Sim::scenario(actor_trip($u, (int) ($b['tripId'] ?? 0)), (string) ($b['type'] ?? ''));
            json_out(['ok' => true]);

        case 'api/board':
            $u = require_role('driver'); csrf_check();
            Tracker::board(actor_trip($u), (int) ($b['studentId'] ?? 0), (string) ($b['status'] ?? ''));
            json_out(['ok' => true]);

        case 'api/location':                                 // fixes from the driver's phone
            $u = require_role('driver'); csrf_check();
            $t = actor_trip($u);
            if ($t['Source'] === 'sim') json_out(['ok' => true, 'ignored' => 'simulated run']);
            $fired = Tracker::ingest((int) $t['TripID'], (float) ($b['lat'] ?? 999), (float) ($b['lng'] ?? 999),
                isset($b['speed']) && $b['speed'] !== null ? (float) $b['speed'] * 3.6 : null,
                isset($b['heading']) && $b['heading'] !== null ? (float) $b['heading'] : null,
                isset($b['accuracy']) ? (float) $b['accuracy'] : null);
            json_out(['ok' => true, 'events' => $fired]);

        case 'api/device':                                   // fixes from a hardware GPS tracker: ?key=...&lat=...&lng=...&speed=km/h
            $q = array_merge($_GET, $b);
            $bus = DB::one('SELECT * FROM Bus WHERE DeviceKey = ?', [(string) ($q['key'] ?? '')]);
            if (!$bus || empty($q['key'])) json_out(['error' => 'Unknown device key.'], 403);
            $t = Tracker::activeTripForBus((int) $bus['BusID']);
            if (!$t) {                                         // a tracker that starts moving opens its own run
                $t = Tracker::start((int) $bus['BusID'], date('H') < 12 ? 'morning' : 'afternoon', 'device');
            }
            $fired = Tracker::ingest((int) $t['TripID'], (float) ($q['lat'] ?? 999), (float) ($q['lng'] ?? 999),
                isset($q['speed']) ? (float) $q['speed'] : null, isset($q['heading']) ? (float) $q['heading'] : null,
                isset($q['accuracy']) ? (float) $q['accuracy'] : null);
            json_out(['ok' => true, 'events' => $fired]);

        case 'api/notifications/read':
            $u = require_role('admin', 'parent'); csrf_check();
            [$w, $p] = notif_where($u);
            DB::run("UPDATE Notification SET IsRead = 1 WHERE $w", $p);
            json_out(['ok' => true]);

        case 'api/route/path':                               // save road-snapped geometry for a route
            $u = require_role('admin'); csrf_check();
            $r = DB::one('SELECT * FROM Route WHERE RouteID = ?', [(int) ($b['routeId'] ?? 0)]);
            if (!$r || ($u['school'] !== null && (int) $r['SchoolID'] !== $u['school'])) json_out(['error' => 'Route not found.'], 404);
            $path = [];
            foreach ((array) ($b['path'] ?? []) as $pt) {
                if (is_array($pt) && count($pt) === 2 && is_numeric($pt[0]) && is_numeric($pt[1])) $path[] = [round((float) $pt[0], 5), round((float) $pt[1], 5)];
            }
            if (count($path) < 2) json_out(['error' => 'The path needs at least two points.'], 422);
            DB::update('Route', ['Path' => json_encode($path)], 'RouteID = ?', [$r['RouteID']]);
            json_out(['ok' => true, 'points' => count($path)]);

        case 'api/trip/trail':                               // breadcrumb trail for the replay page
            $u = require_role('admin');
            $t = DB::one('SELECT * FROM Trip WHERE TripID = ?', [(int) ($_GET['id'] ?? 0)]);
            if (!$t || ($u['school'] !== null && (int) $t['SchoolID'] !== $u['school'])) json_out(['error' => 'Run not found.'], 404);
            json_out([
                'state' => Tracker::state($t),
                'trail' => DB::all('SELECT Lat AS lat, Lng AS lng, Speed AS speed, RecordedAt AS at FROM GPSLocation WHERE TripID = ? ORDER BY LocationID', [$t['TripID']]),
            ]);
    }
    json_out(['error' => 'Unknown endpoint.'], 404);
}
