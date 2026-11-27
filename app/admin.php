<?php
/** School management area: fleet, people, routes, alerts and reports. */

function resources(): array
{
    return [
        'buses' => ['table' => 'Bus', 'pk' => 'BusID', 'title' => 'Buses', 'one' => 'bus', 'icon' => 'bus',
            'intro' => 'Every vehicle, who drives it and the route it runs.',
            'fields' => [
                'PlateNo'  => ['Plate number', 'text', 'required' => true, 'hint' => 'As written on the plate, for example LSR-204XA'],
                'DriverID' => ['Driver', 'ref', 'ref' => ['Driver', 'DriverID', 'Name'], 'empty' => 'No driver yet'],
                'RouteID'  => ['Route', 'ref', 'ref' => ['Route', 'RouteID', 'Name'], 'empty' => 'No route yet'],
                'Capacity' => ['Seats', 'number', 'required' => true],
                'Status'   => ['Status', 'choice', 'choices' => ['Active', 'Inactive', 'Maintenance']],
            ],
            'sql' => 'SELECT b.BusID AS id, b.PlateNo, d.Name AS Driver, b.Route, b.Capacity, b.Status, b.SchoolID,
                        (SELECT COUNT(*) FROM Student s WHERE s.BusID = b.BusID) AS Pupils
                      FROM Bus b LEFT JOIN Driver d ON d.DriverID = b.DriverID',
            'alias' => 'b', 'cols' => ['PlateNo' => 'Plate', 'Driver' => 'Driver', 'Route' => 'Route', 'Pupils' => 'Pupils', 'Capacity' => 'Seats', 'Status' => 'Status']],
        'drivers' => ['table' => 'Driver', 'pk' => 'DriverID', 'title' => 'Drivers', 'one' => 'driver', 'icon' => 'wheel',
            'intro' => 'Drivers sign in on their phone to start runs and send their location.',
            'fields' => [
                'Name'     => ['Full name', 'text', 'required' => true],
                'Phone'    => ['Phone number', 'tel', 'required' => true],
                'Licence'  => ['Licence number', 'text'],
                'Email'    => ['Email (used to sign in)', 'email', 'required' => true],
                'Password' => ['Password', 'password'],
            ],
            'sql' => 'SELECT d.DriverID AS id, d.Name, d.Phone, d.Licence, d.Email, d.SchoolID,
                        (SELECT PlateNo FROM Bus b WHERE b.DriverID = d.DriverID LIMIT 1) AS Bus FROM Driver d',
            'alias' => 'd', 'cols' => ['Name' => 'Name', 'Phone' => 'Phone', 'Licence' => 'Licence', 'Bus' => 'Bus', 'Email' => 'Email']],
        'routes' => ['table' => 'Route', 'pk' => 'RouteID', 'title' => 'Routes', 'one' => 'route', 'icon' => 'route',
            'intro' => 'Approved routes and their stops. Open a route to edit its stops on the map.',
            'fields' => [
                'Name'           => ['Route name', 'text', 'required' => true, 'hint' => 'For example Surulere to Yaba'],
                'MorningStart'   => ['Morning run starts', 'time', 'required' => true],
                'AfternoonStart' => ['Afternoon run starts', 'time', 'required' => true],
            ],
            'sql' => 'SELECT r.RouteID AS id, r.Name, r.MorningStart, r.AfternoonStart, r.SchoolID,
                        (SELECT COUNT(*) FROM Stop s WHERE s.RouteID = r.RouteID) AS Stops,
                        (SELECT PlateNo FROM Bus b WHERE b.RouteID = r.RouteID LIMIT 1) AS Bus FROM Route r',
            'alias' => 'r', 'cols' => ['Name' => 'Route', 'Stops' => 'Stops', 'Bus' => 'Bus', 'MorningStart' => 'Morning', 'AfternoonStart' => 'Afternoon'],
            'open' => 'admin/routes/%d'],
        'students' => ['table' => 'Student', 'pk' => 'StudentID', 'title' => 'Pupils', 'one' => 'pupil', 'icon' => 'child',
            'intro' => 'Each pupil is linked to a parent, a bus and the stop where they board.',
            'fields' => [
                'Name'     => ['Full name', 'text', 'required' => true],
                'Class'    => ['Class', 'text', 'hint' => 'For example Primary 4'],
                'ParentID' => ['Parent or guardian', 'ref', 'ref' => ['Parent', 'ParentID', 'FullName'], 'required' => true],
                'BusID'    => ['Bus', 'ref', 'ref' => ['Bus', 'BusID', 'PlateNo'], 'empty' => 'Not on a bus'],
                'StopID'   => ['Stop', 'stop', 'empty' => 'No stop yet'],
            ],
            'sql' => 'SELECT s.StudentID AS id, s.Name, s.Class, p.FullName AS Parent, b.PlateNo AS Bus, st.Name AS Stop, s.SchoolID
                      FROM Student s LEFT JOIN Parent p ON p.ParentID = s.ParentID LEFT JOIN Bus b ON b.BusID = s.BusID LEFT JOIN Stop st ON st.StopID = s.StopID',
            'alias' => 's', 'cols' => ['Name' => 'Pupil', 'Class' => 'Class', 'Parent' => 'Parent', 'Bus' => 'Bus', 'Stop' => 'Stop']],
        'parents' => ['table' => 'Parent', 'pk' => 'ParentID', 'title' => 'Parents', 'one' => 'parent', 'icon' => 'users',
            'intro' => 'Parents sign in to follow the bus and receive notifications.',
            'fields' => [
                'FullName' => ['Full name', 'text', 'required' => true],
                'Phone'    => ['Phone number', 'tel', 'required' => true],
                'Email'    => ['Email (used to sign in)', 'email', 'required' => true],
                'Password' => ['Password', 'password'],
            ],
            'sql' => 'SELECT p.ParentID AS id, p.FullName, p.Phone, p.Email, p.SchoolID,
                        (SELECT COUNT(*) FROM Student s WHERE s.ParentID = p.ParentID) AS Children FROM Parent p',
            'alias' => 'p', 'cols' => ['FullName' => 'Name', 'Phone' => 'Phone', 'Email' => 'Email', 'Children' => 'Children']],
        'schools' => ['table' => 'School', 'pk' => 'SchoolID', 'title' => 'Schools', 'one' => 'school', 'icon' => 'school', 'national' => true,
            'intro' => 'Schools on the platform across the six geopolitical zones.',
            'fields' => [
                'Name'    => ['School name', 'text', 'required' => true],
                'City'    => ['City', 'text', 'required' => true],
                'State'   => ['State', 'text', 'required' => true],
                'Zone'    => ['Geopolitical zone', 'choice', 'choices' => ['North Central', 'North East', 'North West', 'South East', 'South South', 'South West']],
                'Address' => ['Address', 'text'],
                'Lat'     => ['Latitude', 'decimal', 'required' => true],
                'Lng'     => ['Longitude', 'decimal', 'required' => true],
            ],
            'sql' => 'SELECT sc.SchoolID AS id, sc.Name, sc.City, sc.State, sc.Zone,
                        (SELECT COUNT(*) FROM Bus b WHERE b.SchoolID = sc.SchoolID) AS Buses,
                        (SELECT COUNT(*) FROM Student s WHERE s.SchoolID = sc.SchoolID) AS Pupils FROM School sc',
            'alias' => 'sc', 'cols' => ['Name' => 'School', 'City' => 'City', 'State' => 'State', 'Zone' => 'Zone', 'Buses' => 'Buses', 'Pupils' => 'Pupils']],
    ];
}

function scope_sql(string $alias, array &$p): string
{
    $s = scope_school();
    if ($s === null) return '';
    $p[] = $s;
    return " WHERE $alias.SchoolID = ?";
}

function own_row(array $res, int $id): ?array
{
    $row = DB::one("SELECT * FROM {$res['table']} WHERE {$res['pk']} = ?", [$id]);
    $u = user();
    if (!$row) return null;
    if ($u['school'] !== null && isset($row['SchoolID']) && (int) $row['SchoolID'] !== $u['school']) return null;
    if ($u['school'] !== null && !empty($res['national'])) return null;
    return $row;
}

function ref_options(string $table, string $pk, string $label, ?int $school): array
{
    return $school === null
        ? DB::all("SELECT $pk AS id, $label AS label FROM $table ORDER BY $label")
        : DB::all("SELECT $pk AS id, $label AS label FROM $table WHERE SchoolID = ? ORDER BY $label", [$school]);
}

function admin_dispatch(string $path): void
{
    $u = require_role('admin');
    $seg = explode('/', $path);            // admin / x / y / z
    $a = $seg[1] ?? ''; $b = $seg[2] ?? ''; $c = $seg[3] ?? '';
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($post) csrf_check();
    $res = resources();

    if ($a === '') { admin_overview(); return; }

    if ($a === 'scope' && $post && is_national()) {
        if (($_POST['school'] ?? '') === '') unset($_SESSION['scope']); else $_SESSION['scope'] = (int) $_POST['school'];
        redirect($_POST['back'] ?? 'admin');
    }

    if ($a === 'alerts') {
        [$w, $p] = notif_where($u);
        $rows = DB::all("SELECT n.*, b.PlateNo FROM Notification n LEFT JOIN Bus b ON b.BusID = n.BusID WHERE $w ORDER BY n.NotificationID DESC LIMIT 150", $p);
        DB::run("UPDATE Notification SET IsRead = 1 WHERE $w", $p);
        $s = scope_school();
        view('admin/alerts', ['rows' => $rows, 'buses' => ref_options('Bus', 'BusID', 'PlateNo', $s), 'active' => 'alerts']);
        return;
    }

    if ($a === 'broadcast' && $post) {
        $msg = trim($_POST['message'] ?? ''); $bus = (int) ($_POST['bus'] ?? 0); $s = scope_school();
        if ($msg === '') { flash('Write a message before sending.', 'bad'); redirect('admin/alerts'); }
        $p = []; $sql = 'SELECT DISTINCT s.ParentID, s.SchoolID FROM Student s WHERE 1 = 1';
        if ($bus) { $sql .= ' AND s.BusID = ?'; $p[] = $bus; }
        if ($s !== null) { $sql .= ' AND s.SchoolID = ?'; $p[] = $s; }
        $n = 0;
        foreach (DB::all($sql, $p) as $r) { Tracker::notify('Parent', (int) $r['ParentID'], $msg, 'NOTICE', 'info', null, (int) $r['SchoolID']); $n++; }
        flash("Sent to $n " . ($n === 1 ? 'parent' : 'parents') . '.');
        redirect('admin/alerts');
    }

    if ($a === 'reports') {
        $p = []; $where = scope_sql('t', $p);
        $where .= ($where ? ' AND' : ' WHERE') . " t.Status = 'completed'";
        $rows = DB::all("SELECT t.*, b.PlateNo, r.Name AS RouteName, d.Name AS DriverName, sc.City FROM Trip t
            JOIN Bus b ON b.BusID = t.BusID JOIN Route r ON r.RouteID = t.RouteID LEFT JOIN Driver d ON d.DriverID = t.DriverID
            JOIN School sc ON sc.SchoolID = t.SchoolID $where ORDER BY t.StartedAt DESC LIMIT 400", $p);
        if ($b === 'export') {
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="schoolrun-trips-' . date('Ymd') . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Run', 'Bus', 'Route', 'Driver', 'City', 'Started', 'Ended', 'Minutes', 'Distance km', 'Delay minutes', 'On time', 'Source']);
            foreach ($rows as $r) {
                fputcsv($out, [date('Y-m-d', strtotime($r['StartedAt'])), $r['Direction'], $r['PlateNo'], $r['RouteName'], $r['DriverName'], $r['City'],
                    date('H:i', strtotime($r['StartedAt'])), date('H:i', strtotime($r['EndedAt'])),
                    round((strtotime($r['EndedAt']) - strtotime($r['StartedAt'])) / 60), $r['PathKm'], $r['DelayMin'],
                    $r['DelayMin'] < cfg('delay_minutes') ? 'Yes' : 'No', $r['Source']]);
            }
            exit;
        }
        view('admin/reports', ['rows' => $rows, 'active' => 'reports']);
        return;
    }

    if ($a === 'trips' && ctype_digit($b)) {
        $t = DB::one('SELECT * FROM Trip WHERE TripID = ?', [(int) $b]);
        if (!$t || ($u['school'] !== null && (int) $t['SchoolID'] !== $u['school'])) redirect('admin/reports');
        $events = DB::all('SELECT * FROM TripEvent WHERE TripID = ? ORDER BY EventID', [$t['TripID']]);
        $board = DB::all('SELECT bo.*, s.Name FROM Boarding bo JOIN Student s ON s.StudentID = bo.StudentID WHERE bo.TripID = ? ORDER BY bo.BoardedAt', [$t['TripID']]);
        view('admin/trip', ['trip' => $t, 'state' => Tracker::state($t, false), 'events' => $events, 'board' => $board, 'active' => 'reports']);
        return;
    }

    // route detail: stops on a map
    if ($a === 'routes' && ctype_digit($b)) {
        $route = own_row($res['routes'], (int) $b);
        if (!$route) redirect('admin/routes');
        if ($post && $c === 'stops') {
            $d = ['Name' => trim($_POST['Name'] ?? ''), 'Lat' => (float) ($_POST['Lat'] ?? 0), 'Lng' => (float) ($_POST['Lng'] ?? 0),
                  'Seq' => max(1, (int) ($_POST['Seq'] ?? 1)), 'RadiusM' => max(50, min(500, (int) ($_POST['RadiusM'] ?? 150)))];
            if ($d['Name'] === '' || !$d['Lat'] || !$d['Lng']) { flash('Give the stop a name and pick its position on the map.', 'bad'); redirect("admin/routes/$b"); }
            $sid = (int) ($_POST['StopID'] ?? 0);
            if ($sid) DB::update('Stop', $d, 'StopID = ? AND RouteID = ?', [$sid, $route['RouteID']]);
            else DB::insert('Stop', $d + ['RouteID' => $route['RouteID']]);
            rebuild_path((int) $route['RouteID']);
            flash('Stop saved. The route line was redrawn through the stops.');
            redirect("admin/routes/$b");
        }
        if ($post && $c === 'delete-stop') {
            $sid = (int) ($_POST['StopID'] ?? 0);
            DB::run('DELETE FROM Stop WHERE StopID = ? AND RouteID = ?', [$sid, $route['RouteID']]);
            DB::run('UPDATE Student SET StopID = NULL WHERE StopID = ?', [$sid]);
            rebuild_path((int) $route['RouteID']);
            flash('Stop removed.');
            redirect("admin/routes/$b");
        }
        $stops = DB::all('SELECT st.*, (SELECT COUNT(*) FROM Student s WHERE s.StopID = st.StopID) AS Pupils FROM Stop st WHERE st.RouteID = ? ORDER BY st.Seq', [$route['RouteID']]);
        $school = DB::one('SELECT * FROM School WHERE SchoolID = ?', [$route['SchoolID']]);
        view('admin/route', ['route' => $route, 'stops' => $stops, 'school' => $school, 'active' => 'routes']);
        return;
    }

    // generic records
    if (!isset($res[$a]) || (!empty($res[$a]['national']) && !is_national())) redirect('admin');
    $r = $res[$a];

    if ($b === '') {
        $p = []; $rows = DB::all($r['sql'] . (empty($r['national']) ? scope_sql($r['alias'], $p) : '') . ' ORDER BY 2', $p);
        view('admin/list', ['key' => $a, 'res' => $r, 'rows' => $rows, 'active' => $a]);
        return;
    }

    if ($b === 'save' && $post) {
        $id = (int) ($_POST['id'] ?? 0);
        $existing = $id ? own_row($r, $id) : null;
        if ($id && !$existing) redirect("admin/$a");
        $data = [];
        foreach ($r['fields'] as $f => $def) {
            $v = trim((string) ($_POST[$f] ?? ''));
            if ($def[1] === 'password') {
                if ($v === '' && $existing) continue;
                if (strlen($v) < 6) { flash('Use a password of at least 6 characters.', 'bad'); redirect($id ? "admin/$a/$id/edit" : "admin/$a/new"); }
                $data[$f] = password_hash($v, PASSWORD_DEFAULT); continue;
            }
            if (!empty($def['required']) && $v === '') { flash($def[0] . ' is required.', 'bad'); redirect($id ? "admin/$a/$id/edit" : "admin/$a/new"); }
            if (in_array($def[1], ['ref', 'stop', 'number'], true)) $v = $v === '' ? null : (int) $v;
            if ($def[1] === 'decimal') $v = (float) $v;
            if ($def[1] === 'email') $v = strtolower($v);
            $data[$f] = $v;
        }
        if ($a !== 'schools') {
            $school = $existing['SchoolID'] ?? ($u['school'] ?? (int) ($_POST['SchoolID'] ?? 0));
            if (!$school) { flash('Choose the school this record belongs to.', 'bad'); redirect("admin/$a/new"); }
            $data['SchoolID'] = $school;
        }
        if ($a === 'buses') {
            $data['PlateNo'] = strtoupper($data['PlateNo']);
            $data['Route'] = $data['RouteID'] ? DB::val('SELECT Name FROM Route WHERE RouteID = ?', [$data['RouteID']]) : null;
            if (!$existing) $data['DeviceKey'] = bin2hex(random_bytes(8));
            if ($data['DriverID']) DB::run('UPDATE Bus SET DriverID = NULL WHERE DriverID = ? AND BusID <> ?', [$data['DriverID'], $id]);  // one bus per driver
        }
        try {
            if ($existing) DB::update($r['table'], $data, "{$r['pk']} = ?", [$id]); else $id = DB::insert($r['table'], $data);
        } catch (PDOException $e) {
            flash('That ' . ($a === 'buses' ? 'plate number' : 'email address') . ' is already in use. Enter a different one.', 'bad');
            redirect($existing ? "admin/$a/$id/edit" : "admin/$a/new");
        }
        if ($a === 'routes') {
            DB::run('UPDATE Bus SET Route = ? WHERE RouteID = ?', [$data['Name'], $id]);
            if (!$existing) { flash('Route created. Add its stops on the map.'); redirect("admin/routes/$id"); }
        }
        flash(ucfirst($r['one']) . ' saved.');
        redirect("admin/$a");
    }

    if (ctype_digit($b) && $c === 'delete' && $post) {
        $row = own_row($r, (int) $b);
        if ($row) {
            $id = (int) $b; $block = null;
            if ($a === 'parents' && DB::val('SELECT COUNT(*) FROM Student WHERE ParentID = ?', [$id])) $block = 'Move or remove this parent\'s children first.';
            if ($a === 'schools' && DB::val('SELECT COUNT(*) FROM Bus WHERE SchoolID = ?', [$id])) $block = 'Remove the school\'s buses first.';
            if ($a === 'buses' && Tracker::activeTripForBus($id)) $block = 'This bus is on a run. End the run first.';
            if ($block) { flash($block, 'bad'); redirect("admin/$a"); }
            if ($a === 'drivers') DB::run('UPDATE Bus SET DriverID = NULL WHERE DriverID = ?', [$id]);
            if ($a === 'buses') DB::run('UPDATE Student SET BusID = NULL WHERE BusID = ?', [$id]);
            if ($a === 'routes') { DB::run('DELETE FROM Stop WHERE RouteID = ?', [$id]); DB::run('UPDATE Bus SET RouteID = NULL, Route = NULL WHERE RouteID = ?', [$id]); }
            DB::run("DELETE FROM {$r['table']} WHERE {$r['pk']} = ?", [$id]);
            flash(ucfirst($r['one']) . ' deleted.');
        }
        redirect("admin/$a");
    }

    if ($b === 'new' || (ctype_digit($b) && $c === 'edit')) {
        $row = $b === 'new' ? null : own_row($r, (int) $b);
        if ($b !== 'new' && !$row) redirect("admin/$a");
        $school = $row['SchoolID'] ?? scope_school();
        $opts = [];
        foreach ($r['fields'] as $f => $def) {
            if ($def[1] === 'ref') $opts[$f] = ref_options($def['ref'][0], $def['ref'][1], $def['ref'][2], $school);
            if ($def[1] === 'stop') {
                $p = []; $w = $school === null ? '' : ' WHERE r.SchoolID = ?'; if ($school !== null) $p[] = $school;
                $opts[$f] = DB::all("SELECT st.StopID AS id, r.Name AS grp, st.Name AS label FROM Stop st JOIN Route r ON r.RouteID = st.RouteID $w ORDER BY r.Name, st.Seq", $p);
            }
        }
        view('admin/form', ['key' => $a, 'res' => $r, 'row' => $row, 'opts' => $opts, 'active' => $a,
            'schools' => ($a !== 'schools' && is_national() && !$row && $school === null) ? DB::all('SELECT SchoolID AS id, Name AS label FROM School ORDER BY Name') : []]);
        return;
    }
    redirect("admin/$a");
}

/** Redraw a route line through its stops in order and on to the school. */
function rebuild_path(int $routeId): void
{
    $route = DB::one('SELECT * FROM Route WHERE RouteID = ?', [$routeId]);
    $stops = DB::all('SELECT * FROM Stop WHERE RouteID = ? ORDER BY Seq, StopID', [$routeId]);
    foreach ($stops as $i => $s) DB::update('Stop', ['Seq' => $i + 1], 'StopID = ?', [$s['StopID']]);   // keep the order gap-free
    $school = DB::one('SELECT * FROM School WHERE SchoolID = ?', [$route['SchoolID']]);
    DB::update('Route', ['Path' => $stops ? json_encode(Tracker::straightPath($stops, $school)) : null], 'RouteID = ?', [$routeId]);
}

function admin_overview(): void
{
    $s = scope_school(); $p = []; $w = $s === null ? '' : ' WHERE SchoolID = ?'; if ($s !== null) $p[] = $s;
    $today = date('Y-m-d') . ' 00:00:00'; $week = date('Y-m-d H:i:s', time() - 7 * 86400);
    $and = $w ? "$w AND" : ' WHERE';
    $done = (int) DB::val("SELECT COUNT(*) FROM Trip$and Status = 'completed' AND StartedAt >= ?", array_merge($p, [$week]));
    $onTime = (int) DB::val("SELECT COUNT(*) FROM Trip$and Status = 'completed' AND StartedAt >= ? AND DelayMin < ?", array_merge($p, [$week, cfg('delay_minutes')]));
    view('admin/overview', [
        'active' => 'overview',
        'stats' => [
            'buses'  => (int) DB::val("SELECT COUNT(*) FROM Bus$w", $p),
            'pupils' => (int) DB::val("SELECT COUNT(*) FROM Student$w", $p),
            'routes' => (int) DB::val("SELECT COUNT(*) FROM Route$w", $p),
            'schools'=> (int) DB::val('SELECT COUNT(*) FROM School'),
            'onTime' => $done ? (int) round(100 * $onTime / $done) : null,
            'runsToday' => (int) DB::val("SELECT COUNT(*) FROM Trip$and StartedAt >= ? AND Source <> 'sample'", array_merge($p, [$today])),
        ],
        'school' => $s !== null ? DB::one('SELECT * FROM School WHERE SchoolID = ?', [$s]) : null,
    ]);
}
