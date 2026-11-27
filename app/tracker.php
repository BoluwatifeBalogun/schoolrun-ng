<?php
/**
 * Tracking engine.
 *
 * Every GPS fix, whether it comes from the driver's phone, a hardware tracker or the
 * simulator, goes through Tracker::ingest(). That one function does the whole pipeline:
 * validate, store, map-match, smooth speed, geofence the stops, check the safety rules,
 * and write the notifications.
 */
final class Tracker
{
    private static array $geomCache = [];

    // ------------------------------------------------------------------ geometry

    /** Route line, stop positions along it, and totals for one trip. */
    public static function geometry(array $trip): array
    {
        $key = $trip['RouteID'] . ':' . $trip['Direction'];
        if (isset(self::$geomCache[$key])) return self::$geomCache[$key];

        $route  = DB::one('SELECT * FROM Route WHERE RouteID = ?', [$trip['RouteID']]);
        $school = DB::one('SELECT * FROM School WHERE SchoolID = ?', [$route['SchoolID']]);
        $stops  = DB::all('SELECT * FROM Stop WHERE RouteID = ? ORDER BY Seq', [$trip['RouteID']]);
        $path   = json_decode($route['Path'] ?: '[]', true) ?: self::straightPath($stops, $school);

        $morning = $trip['Direction'] === 'morning';
        if (!$morning) { $path = array_reverse($path); $stops = array_reverse($stops); }
        $cum = Geo::cumulative($path);
        $total = end($cum);

        $way = [];
        foreach ($stops as $s) {
            $way[] = ['id' => (int) $s['StopID'], 'name' => $s['Name'], 'lat' => (float) $s['Lat'], 'lng' => (float) $s['Lng'],
                      'radius' => (int) $s['RadiusM'], 'school' => false];
        }
        $terminal = ['id' => 0, 'name' => $school['Name'], 'lat' => (float) $school['Lat'], 'lng' => (float) $school['Lng'],
                     'radius' => 200, 'school' => true];
        if ($morning) $way[] = $terminal;

        $min = 0.0;
        foreach ($way as $i => $w) {
            $along = Geo::project($path, $cum, $w['lat'], $w['lng'], $min)[0];
            $way[$i]['along'] = $min = max($min, $along);
        }
        return self::$geomCache[$key] = [
            'path' => $path, 'cum' => $cum, 'total' => $total, 'way' => $way,
            'route' => $route, 'school' => $school, 'origin' => $morning ? null : $terminal,
        ];
    }

    public static function straightPath(array $stops, array $school): array
    {
        $p = [];
        foreach ($stops as $s) $p[] = [(float) $s['Lat'], (float) $s['Lng']];
        $p[] = [(float) $school['Lat'], (float) $school['Lng']];
        return $p;
    }

    public static function scale(array $trip): float
    {
        return $trip['Source'] === 'sim' ? (float) cfg('sim_speedup') : 1.0;
    }

    // ------------------------------------------------------------------ trip lifecycle

    public static function activeTripForBus(int $busId): ?array
    {
        return DB::one("SELECT * FROM Trip WHERE BusID = ? AND Status = 'active' ORDER BY TripID DESC", [$busId]);
    }

    public static function start(int $busId, string $direction, string $source, ?int $driverId = null): array
    {
        if ($t = self::activeTripForBus($busId)) return $t;
        $bus = DB::one('SELECT * FROM Bus WHERE BusID = ?', [$busId]);
        if (!$bus || !$bus['RouteID']) throw new RuntimeException('This bus has no route assigned yet.');
        $direction = $direction === 'afternoon' ? 'afternoon' : 'morning';
        $source = in_array($source, ['sim', 'phone', 'device'], true) ? $source : 'phone';
        $ts = microtime(true);
        $id = DB::insert('Trip', [
            'BusID' => $busId, 'RouteID' => $bus['RouteID'], 'DriverID' => $driverId ?? $bus['DriverID'], 'SchoolID' => $bus['SchoolID'],
            'Direction' => $direction, 'Source' => $source, 'Status' => 'active',
            'StartedAt' => now(), 'StartedTs' => $ts, 'SimTs' => $ts,
        ]);
        $trip = DB::one('SELECT * FROM Trip WHERE TripID = ?', [$id]);
        $g = self::geometry($trip);
        DB::update('Trip', ['PathKm' => round($g['total'] / 1000, 2)], 'TripID = ?', [$id]);

        self::event($trip, 'DEPARTED', 0, 'Run started');
        $where = $direction === 'morning' ? 'has started the morning pick-up run' : 'has left school for the afternoon drop-off run';
        self::notifyParents($trip, "Bus {$bus['PlateNo']} $where on the {$g['route']['Name']} route.", 'DEPARTED', 'info');
        self::notifyAdmin($trip, "Bus {$bus['PlateNo']} started its $direction run ({$g['route']['Name']}).", 'DEPARTED', 'info');

        // first fix at the start of the line so the bus is on the map immediately
        if ($source === 'sim') self::ingest($id, $g['path'][0][0], $g['path'][0][1], 0, null, 5, $ts);
        return DB::one('SELECT * FROM Trip WHERE TripID = ?', [$id]);
    }

    public static function finish(array $trip, string $how = 'arrived'): void
    {
        if ($trip['Status'] !== 'active') return;
        DB::update('Trip', ['Status' => 'completed', 'EndedAt' => now()], 'TripID = ?', [$trip['TripID']]);
        $plate = DB::val('SELECT PlateNo FROM Bus WHERE BusID = ?', [$trip['BusID']]);
        self::event($trip, 'COMPLETED', 0, $how === 'arrived' ? 'Reached the end of the route' : 'Ended by the driver');
        if ($trip['Direction'] === 'morning' && $how === 'arrived') {
            self::notifyParents($trip, "Bus $plate has arrived at school. All pupils on board are safely in.", 'ARRIVED_SCHOOL', 'good');
        } elseif ($how !== 'arrived') {
            self::notifyParents($trip, "The driver has ended the run for bus $plate.", 'COMPLETED', 'info');
        }
        self::notifyAdmin($trip, "Bus $plate completed its {$trip['Direction']} run.", 'COMPLETED', 'good');
    }

    // ------------------------------------------------------------------ the pipeline

    /**
     * Process one GPS fix. Returns the list of event types it produced.
     * $speedKmh and $heading may be null; they are then derived from the previous fix.
     */
    public static function ingest(int $tripId, float $lat, float $lng, ?float $speedKmh, ?float $heading, ?float $accuracy, ?float $ts = null): array
    {
        $trip = DB::one("SELECT * FROM Trip WHERE TripID = ? AND Status = 'active'", [$tripId]);
        if (!$trip) return [];
        $c = cfg(); $ts ??= microtime(true); $scale = self::scale($trip); $fired = [];

        // 1. validate
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) return [];
        if ($accuracy !== null && $accuracy > $c['max_accuracy_m']) return [];
        $implied = null;
        if ($trip['LastFixTs']) {
            $dt = $ts - $trip['LastFixTs'];
            if ($dt < 0.5) return [];
            $d = Geo::haversine((float) $trip['LastLat'], (float) $trip['LastLng'], $lat, $lng);
            $implied = ($d / ($dt * $scale)) * 3.6;
            if ($implied > $c['max_jump_kmh']) return [];           // GPS glitch
            if ($heading === null && $d > 4) $heading = Geo::bearing((float) $trip['LastLat'], (float) $trip['LastLng'], $lat, $lng);
        }
        $inst = $speedKmh ?? $implied ?? 0.0;
        $heading ??= (float) $trip['LastHeading'];

        // 2. store
        DB::insert('GPSLocation', ['BusID' => $trip['BusID'], 'TripID' => $tripId, 'Lat' => $lat, 'Lng' => $lng,
            'Speed' => round($inst, 1), 'Heading' => round($heading), 'RecordedAt' => now()]);

        // 3. map-match
        $g = self::geometry($trip);
        [$along, $cross] = Geo::project($g['path'], $g['cum'], $lat, $lng, (float) $trip['DistAlong']);
        $along = max($along, (float) $trip['DistAlong']);

        // 4. smooth speed (exponentially weighted moving average)
        $a = $c['speed_smoothing'];
        $speed = $trip['LastFixTs'] ? $a * $inst + (1 - $a) * (float) $trip['LastSpeed'] : $inst;

        $upd = ['LastLat' => $lat, 'LastLng' => $lng, 'LastSpeed' => round($speed, 2), 'LastHeading' => round($heading),
                'LastFixTs' => $ts, 'DistAlong' => round($along, 1), 'OffRouteM' => round($cross)];
        $plate = DB::val('SELECT PlateNo FROM Bus WHERE BusID = ?', [$trip['BusID']]);

        if ($trip['SignalLost']) {
            $upd['SignalLost'] = 0;
            self::notifyAdmin($trip, "Signal restored for bus $plate.", 'SIGNAL_BACK', 'good');
        }

        // 5. route deviation
        $offCount = $cross > $c['off_route_metres'] ? $trip['OffCount'] + 1 : 0;
        $upd['OffCount'] = $offCount;
        if ($offCount >= $c['off_route_fixes'] && !$trip['OffRoute']) {
            $upd['OffRoute'] = 1; $fired[] = 'OFF_ROUTE';
            self::event($trip, 'OFF_ROUTE', (int) $ts, round($cross) . ' m from the approved route');
            self::notifyAdmin($trip, "Bus $plate has left its approved route and is " . round($cross) . ' m away from it. Call the driver now.', 'OFF_ROUTE', 'critical');
        } elseif ($offCount === 0 && $trip['OffRoute']) {
            $upd['OffRoute'] = 0;
            self::event($trip, 'BACK_ON_ROUTE', (int) $ts, 'Returned to the approved route');
            self::notifyAdmin($trip, "Bus $plate is back on its approved route.", 'BACK_ON_ROUTE', 'good');
        }

        // 6. overspeed
        $spCount = $inst > $c['overspeed_kmh'] ? $trip['SpeedCount'] + 1 : 0;
        $upd['SpeedCount'] = $spCount;
        if ($spCount === $c['overspeed_fixes'] && self::event($trip, 'OVERSPEED', 0, round($inst) . ' km/h')) {
            $fired[] = 'OVERSPEED';
            self::notifyAdmin($trip, "Bus $plate is travelling at " . round($inst) . " km/h, above the {$c['overspeed_kmh']} km/h limit.", 'OVERSPEED', 'warn');
        }

        // 7. geofences: approaching and arrived, for each stop still ahead
        $trip = array_merge($trip, $upd);
        $done = self::arrivedIds($tripId);
        $last = count($g['way']) - 1; $reachedEnd = false; $firstAhead = true;
        foreach ($g['way'] as $i => $w) {
            if (isset($done[$w['id']])) continue;
            $dist = Geo::haversine($lat, $lng, $w['lat'], $w['lng']);
            $inside = $dist <= $w['radius'];
            $passed = $along >= $w['along'] - 15 && $cross <= $c['off_route_metres'];
            if ($inside || $passed) {
                if (self::event($trip, 'ARRIVED', $w['id'], $w['name'])) {
                    $fired[] = $i === $last ? 'ARRIVED_END' : 'ARRIVED';
                    if (!$w['school']) self::announceStop($trip, $w, $plate, 'ARRIVED');
                }
                if ($i === $last) $reachedEnd = true;
                continue;
            }
            if ($firstAhead && !$w['school']) {
                $eta = self::etaSeconds($trip, $g, $w, $done) * $scale;   // in timetable seconds
                if ($eta <= $c['approach_seconds'] || ($w['along'] - $along) <= $c['approach_metres']) {
                    if (self::event($trip, 'APPROACHING', $w['id'], $w['name'])) {
                        $fired[] = 'APPROACHING';
                        self::announceStop($trip, $w, $plate, 'APPROACHING', (int) max(1, round($eta / 60)));
                    }
                }
            }
            $firstAhead = false;
        }

        // 8. delay against the timetable
        if (!$reachedEnd && $last >= 0) {
            $c2 = $c['plan_dwell_seconds'];
            $planned = $g['total'] / ($c['plan_speed_kmh'] / 3.6) + max(0, $last) * $c2;
            $elapsed = ($ts - $trip['StartedTs']) * $scale;
            $etaEnd  = self::etaSeconds($trip, $g, $g['way'][$last], self::arrivedIds($tripId)) * $scale;
            $delay = (int) max(0, round(($elapsed + $etaEnd - $planned) / 60));
            $upd['DelayMin'] = $delay;
            if ($elapsed < 120) $delay = 0;                         // too early in the run to judge
            $upd['DelayMin'] = $delay;
            if ($delay >= $c['delay_minutes'] && $delay >= $trip['DelayNotified'] + 10) {
                $upd['DelayNotified'] = $delay; $fired[] = 'DELAY';
                self::event($trip, 'DELAY', $delay, "$delay minutes behind plan");
                self::notifyParents($trip, "Bus $plate is running about $delay minutes late. The live map shows where it is now.", 'DELAY', 'warn', null, true);
                self::notifyAdmin($trip, "Bus $plate is $delay minutes behind its timetable.", 'DELAY', 'warn');
            }
        }

        DB::update('Trip', $upd, 'TripID = ?', [$tripId]);
        if ($reachedEnd) self::finish(array_merge($trip, ['Status' => 'active']), 'arrived');
        return $fired;
    }

    /** Seconds (real time) until the bus reaches a waypoint. */
    public static function etaSeconds(array $trip, array $g, array $w, array $done): float
    {
        $c = cfg();
        $remaining = max(0.0, $w['along'] - (float) $trip['DistAlong']);
        // half timetable speed, half what the bus is doing now; the clamp stops a bus that is
        // standing at a stop (or a noisy reading) from swinging the estimate
        $v = (0.5 * $c['plan_speed_kmh'] + 0.5 * max(8.0, min(60.0, (float) $trip['LastSpeed']))) / 3.6;
        $between = 0;
        foreach ($g['way'] as $x) {
            if ($x['along'] < $w['along'] && $x['along'] > $trip['DistAlong'] && !isset($done[$x['id']])) $between++;
        }
        return ($remaining / $v + $between * $c['plan_dwell_seconds']) / self::scale($trip);
    }

    // ------------------------------------------------------------------ events and notifications

    /** Record an event once per (trip, type, stop). Returns false if it had already happened. */
    public static function event(array $trip, string $type, int $stopId, string $detail = ''): bool
    {
        if (DB::val('SELECT 1 FROM TripEvent WHERE TripID = ? AND Type = ? AND StopID = ?', [$trip['TripID'], $type, $stopId])) return false;
        try {
            DB::insert('TripEvent', ['TripID' => $trip['TripID'], 'Type' => $type, 'StopID' => $stopId, 'Detail' => $detail, 'CreatedAt' => now()]);
        } catch (PDOException $e) { return false; }
        return true;
    }

    public static function arrivedIds(int $tripId): array
    {
        $out = [];
        foreach (DB::all("SELECT StopID, CreatedAt FROM TripEvent WHERE TripID = ? AND Type = 'ARRIVED'", [$tripId]) as $r) $out[(int) $r['StopID']] = $r['CreatedAt'];
        return $out;
    }

    private static function announceStop(array $trip, array $w, string $plate, string $type, int $mins = 0): void
    {
        $morning = $trip['Direction'] === 'morning';
        $rows = DB::all('SELECT s.Name, s.ParentID FROM Student s WHERE s.BusID = ? AND s.StopID = ?', [$trip['BusID'], $w['id']]);
        $byParent = [];
        foreach ($rows as $r) $byParent[$r['ParentID']][] = first_name($r['Name']);
        foreach ($byParent as $pid => $names) {
            $kids = self::joinNames($names);
            if ($type === 'APPROACHING') {
                $msg = $morning
                    ? "Bus $plate is about $mins min from {$w['name']}. Please have $kids ready at the stop."
                    : "Bus $plate is about $mins min from {$w['name']}. Please be at the stop to receive $kids.";
            } else {
                $msg = $morning ? "Bus $plate has arrived at {$w['name']} to pick up $kids." : "Bus $plate has arrived at {$w['name']} with $kids.";
            }
            self::notify('Parent', (int) $pid, $msg, $type, $type === 'ARRIVED' ? 'good' : 'info', $trip);
        }
    }

    public static function joinNames(array $n): string
    {
        $n = array_values(array_unique($n));
        if (count($n) < 2) return $n[0] ?? 'your child';
        $last = array_pop($n);
        return implode(', ', $n) . ' and ' . $last;
    }

    /** Notify every parent with a child on this bus. $unservedOnly skips parents whose stop is already done. */
    public static function notifyParents(array $trip, string $msg, string $type, string $sev, ?int $stopId = null, bool $unservedOnly = false): void
    {
        $done = $unservedOnly ? self::arrivedIds((int) $trip['TripID']) : [];
        $seen = [];
        foreach (DB::all('SELECT ParentID, StopID FROM Student WHERE BusID = ?', [$trip['BusID']]) as $r) {
            if ($stopId !== null && (int) $r['StopID'] !== $stopId) continue;
            if ($unservedOnly && isset($done[(int) $r['StopID']])) continue;
            if (isset($seen[$r['ParentID']])) continue;
            $seen[$r['ParentID']] = 1;
            self::notify('Parent', (int) $r['ParentID'], $msg, $type, $sev, $trip);
        }
    }

    public static function notifyAdmin(array $trip, string $msg, string $type, string $sev): void
    {
        self::notify('Admin', (int) $trip['SchoolID'], $msg, $type, $sev, $trip);
    }

    public static function notify(string $recipient, int $recipientId, string $msg, string $type, string $sev, ?array $trip = null, ?int $schoolId = null): void
    {
        DB::insert('Notification', [
            'Message' => $msg, 'Date' => now(), 'Recipient' => $recipient, 'RecipientID' => $recipientId, 'Type' => $type, 'Severity' => $sev,
            'TripID' => $trip['TripID'] ?? null, 'BusID' => $trip['BusID'] ?? null, 'SchoolID' => $trip['SchoolID'] ?? $schoolId,
        ]);
    }

    // ------------------------------------------------------------------ driver actions

    public static function sos(array $trip, bool $raise = true): void
    {
        $plate = DB::val('SELECT PlateNo FROM Bus WHERE BusID = ?', [$trip['BusID']]);
        if ($raise) {
            DB::update('Trip', ['Sos' => 1], 'TripID = ?', [$trip['TripID']]);
            self::event($trip, 'SOS', (int) microtime(true), 'Driver raised an emergency');
            self::notifyAdmin($trip, "EMERGENCY: the driver of bus $plate pressed the SOS button. Location is on the live map.", 'SOS', 'critical');
            self::notifyParents($trip, "The driver of bus $plate has reported an emergency. The school has been alerted and is responding.", 'SOS', 'critical');
        } else {
            DB::update('Trip', ['Sos' => 0], 'TripID = ?', [$trip['TripID']]);
            self::event($trip, 'SOS_CLEARED', (int) microtime(true), 'Emergency resolved by the school');
            self::notifyParents($trip, "The emergency on bus $plate has been resolved. The school confirms all pupils are safe.", 'SOS_CLEARED', 'good');
        }
    }

    public static function board(array $trip, int $studentId, string $status): void
    {
        $st = DB::one('SELECT * FROM Student WHERE StudentID = ? AND BusID = ?', [$studentId, $trip['BusID']]);
        if (!$st || !in_array($status, ['boarded', 'dropped', 'absent'], true)) return;
        DB::run('DELETE FROM Boarding WHERE TripID = ? AND StudentID = ?', [$trip['TripID'], $studentId]);
        DB::insert('Boarding', ['TripID' => $trip['TripID'], 'StudentID' => $studentId, 'Status' => $status, 'BoardedAt' => now()]);
        $plate = DB::val('SELECT PlateNo FROM Bus WHERE BusID = ?', [$trip['BusID']]);
        $n = first_name($st['Name']); $t = date('H:i');
        $msg = ['boarded' => "$n boarded bus $plate at $t.", 'dropped' => "$n was dropped off from bus $plate at $t.",
                'absent' => "$n was not at the stop when bus $plate arrived at $t."][$status];
        self::notify('Parent', (int) $st['ParentID'], $msg, strtoupper($status), $status === 'absent' ? 'warn' : 'good', $trip);
    }

    // ------------------------------------------------------------------ reading state

    /** Check for a silent tracker. Called whenever someone looks at the trip. */
    public static function checkSignal(array &$trip): void
    {
        if ($trip['Status'] !== 'active' || !$trip['LastFixTs'] || $trip['SignalLost']) return;
        $limit = cfg('signal_lost_seconds') / self::scale($trip);
        if (microtime(true) - $trip['LastFixTs'] > $limit) {
            if (DB::update('Trip', ['SignalLost' => 1], 'TripID = ? AND SignalLost = 0', [$trip['TripID']])) {
                $plate = DB::val('SELECT PlateNo FROM Bus WHERE BusID = ?', [$trip['BusID']]);
                self::event($trip, 'SIGNAL_LOST', (int) microtime(true), 'No GPS fix received');
                self::notifyAdmin($trip, "No GPS signal from bus $plate. The map shows its last known position.", 'SIGNAL_LOST', 'warn');
            }
            $trip['SignalLost'] = 1;
        }
    }

    /** Everything a screen needs to draw one trip. */
    public static function state(array $trip, bool $withPath = true): array
    {
        $g = self::geometry($trip);
        $bus = DB::one('SELECT b.PlateNo, b.Capacity, d.Name AS DriverName, d.Phone AS DriverPhone FROM Bus b LEFT JOIN Driver d ON d.DriverID = b.DriverID WHERE b.BusID = ?', [$trip['BusID']]);
        $done = self::arrivedIds((int) $trip['TripID']);
        $active = $trip['Status'] === 'active';
        $stops = []; $nextSet = false;
        foreach ($g['way'] as $w) {
            $isDone = isset($done[$w['id']]);
            $s = ['id' => $w['id'], 'name' => $w['name'], 'lat' => $w['lat'], 'lng' => $w['lng'], 'school' => $w['school'],
                  'frac' => $g['total'] > 0 ? round($w['along'] / $g['total'], 4) : 0,
                  'status' => $isDone ? 'done' : 'ahead', 'at' => $isDone ? date('H:i', strtotime($done[$w['id']])) : null, 'eta' => null];
            if (!$isDone && $active) {
                $s['eta'] = (int) round(self::etaSeconds($trip, $g, $w, $done));
                if (!$nextSet) { $s['status'] = 'next'; $nextSet = true; }
            }
            $stops[] = $s;
        }
        $onBoard = (int) DB::val("SELECT COUNT(*) FROM Boarding WHERE TripID = ? AND Status = 'boarded'", [$trip['TripID']]);
        $out = [
            'id' => (int) $trip['TripID'], 'busId' => (int) $trip['BusID'], 'plate' => $bus['PlateNo'], 'capacity' => (int) $bus['Capacity'],
            'driver' => $bus['DriverName'], 'driverPhone' => $bus['DriverPhone'],
            'route' => $g['route']['Name'], 'school' => $g['school']['Name'], 'schoolId' => (int) $trip['SchoolID'],
            'direction' => $trip['Direction'], 'source' => $trip['Source'], 'status' => $trip['Status'],
            'lat' => $trip['LastLat'] !== null ? (float) $trip['LastLat'] : $g['path'][0][0],
            'lng' => $trip['LastLng'] !== null ? (float) $trip['LastLng'] : $g['path'][0][1],
            'heading' => (float) $trip['LastHeading'], 'speed' => (int) round($trip['LastSpeed']),
            'progress' => $g['total'] > 0 ? round(min(1, $trip['DistAlong'] / $g['total']), 4) : 0,
            'km' => round($g['total'] / 1000, 1), 'delay' => (int) $trip['DelayMin'],
            'offRoute' => (bool) $trip['OffRoute'], 'sos' => (bool) $trip['Sos'], 'signalLost' => (bool) $trip['SignalLost'],
            'scenario' => $trip['Scenario'], 'onBoard' => $onBoard,
            'started' => date('H:i', strtotime($trip['StartedAt'])), 'ended' => $trip['EndedAt'] ? date('H:i', strtotime($trip['EndedAt'])) : null,
            'stops' => $stops, 'speedup' => self::scale($trip),
            'origin' => $g['origin'] ? ['name' => $g['origin']['name'], 'lat' => $g['origin']['lat'], 'lng' => $g['origin']['lng']] : null,
        ];
        if ($withPath) $out['path'] = array_map(fn($p) => [round($p[0], 5), round($p[1], 5)], $g['path']);
        return $out;
    }
}
