<?php
/**
 * GPS simulator. Stands in for the tracker on the bus so the system can be demonstrated
 * without a vehicle on the road. It only produces fixes; everything after that
 * (map-matching, ETA, geofences, alerts) is the same code path a real device uses.
 *
 * There is no background process: each time a screen polls for live data, active
 * simulated trips are moved forward by the time that has passed.
 */
final class Sim
{
    public static function advance(array $trip): void
    {
        if ($trip['Source'] !== 'sim' || $trip['Status'] !== 'active') return;
        $now = microtime(true);
        $old = (float) $trip['SimTs'];
        $dt = $now - $old;
        if ($dt < 1.0) return;
        // claim this tick so two screens polling together do not both move the bus
        $claimed = DB::run('UPDATE Trip SET SimTs = ? WHERE TripID = ? AND ABS(SimTs - ?) < 0.0005', [$now, $trip['TripID'], $old])->rowCount();
        if (!$claimed) return;
        if ($dt > 30) {               // nobody was watching: resume from where it stopped
            $dt = 1.0;
            DB::update('Trip', ['LastFixTs' => $now - 1], 'TripID = ?', [$trip['TripID']]);
        }

        $scenario = $trip['Scenario'];
        if ($scenario && $now > $trip['ScenarioUntil']) {
            $scenario = null;
            DB::update('Trip', ['Scenario' => null], 'TripID = ?', [$trip['TripID']]);
        }

        $g = Tracker::geometry($trip);
        $dist = (float) $trip['SimDist'];
        $speed = cfg('sim_base_kmh') * (0.86 + 0.22 * sin($dist / 380));   // gentle speed variation
        if ($scenario === 'jam') $speed = 4.0;
        if ($scenario === 'breakdown') $speed = 0.0;
        if ($scenario === 'speeding') $speed = 74.0;
        if ($now < $trip['SimDwellUntil']) $speed = 0.0;                    // waiting at a stop

        $dist += ($speed / 3.6) * $dt * cfg('sim_speedup');
        DB::update('Trip', ['SimDist' => $dist], 'TripID = ?', [$trip['TripID']]);
        if ($scenario === 'signal') return;                                 // tracker goes silent

        [$lat, $lng, $heading] = Geo::pointAt($g['path'], $g['cum'], $dist);
        if ($scenario === 'deviate') [$lat, $lng] = Geo::offset($lat, $lng, $heading, 430);

        $fired = Tracker::ingest((int) $trip['TripID'], $lat, $lng, $speed, $heading, 6.0, $now);
        if (in_array('ARRIVED', $fired, true)) {
            DB::update('Trip', ['SimDwellUntil' => $now + 7], 'TripID = ?', [$trip['TripID']]);
        }
    }

    public static function scenario(array $trip, string $type): void
    {
        $len = ['jam' => 45, 'deviate' => 22, 'breakdown' => 40, 'signal' => 28, 'speeding' => 12, 'clear' => 0][$type] ?? null;
        if ($len === null || $trip['Source'] !== 'sim') return;
        DB::update('Trip', ['Scenario' => $type === 'clear' ? null : $type, 'ScenarioUntil' => microtime(true) + $len], 'TripID = ?', [$trip['TripID']]);
    }
}
