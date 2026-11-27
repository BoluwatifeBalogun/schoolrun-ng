<?php
/**
 * SchoolRun NG configuration.
 *
 * DB_DRIVER:
 *   'auto'   use PostgreSQL if a DATABASE_URL is given; otherwise try MySQL (XAMPP defaults below);
 *            if MySQL is not running, use the bundled SQLite file.
 *   'mysql'  always MySQL (the engine named in the project report).
 *   'pgsql'  always PostgreSQL, for example a Neon database (needs DATABASE_URL).
 *   'sqlite' always SQLite (no setup at all).
 */
// On a hosting service such as Render, settings can be given as environment variables
// instead of editing this file. Anything not set there falls back to the values below.
$env = fn(string $k, $default) => (getenv($k) !== false && getenv($k) !== '') ? getenv($k) : $default;

return [
    'app_name'   => 'SchoolRun NG',
    'timezone'   => 'Africa/Lagos',

    // Google Maps. Paste your Maps JavaScript API key between the quotes to switch every map
    // to Google Maps. Leave it empty to use the free OpenStreetMap background instead.
    'google_maps_key' => $env('GOOGLE_MAPS_KEY', ''),

    // On web hosting: set db_driver to 'mysql' and fill in the host, name, user and pass
    // exactly as your hosting panel shows them.
    'db_driver'  => $env('DB_DRIVER', 'auto'),
    'mysql'      => [
        'host' => $env('MYSQL_HOST', '127.0.0.1'),
        'port' => (int) $env('MYSQL_PORT', 3306),
        'name' => $env('MYSQL_DATABASE', 'schoolrun_ng'),
        'user' => $env('MYSQL_USER', 'root'),
        'pass' => $env('MYSQL_PASSWORD', ''),
    ],
    // PostgreSQL connection string, as copied from Neon:
    // postgresql://user:password@host/dbname?sslmode=require
    'database_url' => $env('DATABASE_URL', ''),
    'sqlite_path' => __DIR__ . '/storage/schoolrun.sqlite',

    // Tracking engine thresholds
    'approach_seconds'   => 300,   // "approaching" when ETA is 5 minutes or less
    'approach_metres'    => 800,   // ... or the bus is within 800 m of the stop
    'off_route_metres'   => 250,   // distance from the approved route that counts as a deviation
    'off_route_fixes'    => 3,     // consecutive fixes off route before an alert is raised
    'overspeed_kmh'      => 60,
    'overspeed_fixes'    => 3,
    'delay_minutes'      => 10,    // minutes behind plan before a delay notice is sent
    'signal_lost_seconds'=> 90,
    'max_jump_kmh'       => 150,   // fixes implying a faster jump are rejected as GPS noise
    'max_accuracy_m'     => 120,   // fixes less accurate than this are rejected
    'plan_speed_kmh'     => 26,    // planning speed used to build the timetable
    'plan_dwell_seconds' => 60,    // planned waiting time per stop
    'speed_smoothing'    => 0.3,   // weight of the newest speed reading (EWMA alpha)

    // Simulator (used for demonstrations when no bus is on the road)
    'sim_speedup'        => 6,     // a simulated run plays 6 times faster than real time
    'sim_base_kmh'       => 31,
];
