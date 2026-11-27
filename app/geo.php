<?php
/** Geometry used by the tracking engine. Distances in metres, coordinates in decimal degrees. */
final class Geo
{
    const R = 6371000.0;

    /** Great-circle distance between two points (Haversine formula). */
    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $p1 = deg2rad($lat1); $p2 = deg2rad($lat2);
        $dp = $p2 - $p1; $dl = deg2rad($lng2 - $lng1);
        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
        return 2 * self::R * asin(min(1.0, sqrt($a)));
    }

    /** Compass bearing from point 1 to point 2, 0 to 360 degrees. */
    public static function bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $p1 = deg2rad($lat1); $p2 = deg2rad($lat2); $dl = deg2rad($lng2 - $lng1);
        $y = sin($dl) * cos($p2);
        $x = cos($p1) * sin($p2) - sin($p1) * cos($p2) * cos($dl);
        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    /** Cumulative distance at each vertex of a path [[lat,lng],...]. */
    public static function cumulative(array $path): array
    {
        $c = [0.0];
        for ($i = 1, $n = count($path); $i < $n; $i++) {
            $c[$i] = $c[$i - 1] + self::haversine($path[$i - 1][0], $path[$i - 1][1], $path[$i][0], $path[$i][1]);
        }
        return $c;
    }

    /**
     * Map-matching: snap a GPS fix to the nearest point on the route line.
     * Works on a local flat projection, which is accurate at city scale.
     * Returns [distance along the route, distance off the route, snapped lat, snapped lng].
     * $minAlong keeps the match from jumping backwards on routes that double back.
     */
    public static function project(array $path, array $cum, float $lat, float $lng, float $minAlong = 0.0): array
    {
        $kx = 111320.0 * cos(deg2rad($lat)); $ky = 110540.0;
        $best = [0.0, INF, $path[0][0], $path[0][1]];
        for ($i = 0, $n = count($path) - 1; $i < $n; $i++) {
            if ($cum[$i + 1] < $minAlong - 400) continue;
            $ax = ($path[$i][1] - $lng) * $kx;      $ay = ($path[$i][0] - $lat) * $ky;
            $bx = ($path[$i + 1][1] - $lng) * $kx;  $by = ($path[$i + 1][0] - $lat) * $ky;
            $dx = $bx - $ax; $dy = $by - $ay; $len2 = $dx * $dx + $dy * $dy;
            $t = $len2 > 0 ? max(0.0, min(1.0, -($ax * $dx + $ay * $dy) / $len2)) : 0.0;
            $px = $ax + $t * $dx; $py = $ay + $t * $dy;
            $d = sqrt($px * $px + $py * $py);
            if ($d < $best[1]) {
                $best = [
                    $cum[$i] + $t * ($cum[$i + 1] - $cum[$i]), $d,
                    $path[$i][0] + $t * ($path[$i + 1][0] - $path[$i][0]),
                    $path[$i][1] + $t * ($path[$i + 1][1] - $path[$i][1]),
                ];
            }
        }
        return $best;
    }

    /** Point and heading at a given distance along a path. */
    public static function pointAt(array $path, array $cum, float $dist): array
    {
        $n = count($path);
        $dist = max(0.0, min($dist, $cum[$n - 1]));
        for ($i = 0; $i < $n - 1; $i++) {
            if ($dist <= $cum[$i + 1]) {
                $seg = $cum[$i + 1] - $cum[$i];
                $t = $seg > 0 ? ($dist - $cum[$i]) / $seg : 0;
                return [
                    $path[$i][0] + $t * ($path[$i + 1][0] - $path[$i][0]),
                    $path[$i][1] + $t * ($path[$i + 1][1] - $path[$i][1]),
                    self::bearing($path[$i][0], $path[$i][1], $path[$i + 1][0], $path[$i + 1][1]),
                ];
            }
        }
        return [$path[$n - 1][0], $path[$n - 1][1], 0.0];
    }

    /** Move a point sideways (used by the simulator to stage a route deviation). */
    public static function offset(float $lat, float $lng, float $heading, float $metres): array
    {
        $b = deg2rad($heading + 90);
        return [$lat + ($metres * cos($b)) / 110540.0, $lng + ($metres * sin($b)) / (111320.0 * cos(deg2rad($lat)))];
    }
}
