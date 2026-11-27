<?php
/**
 * Database structure. Field names follow section 3.12.6 of the project report
 * (Parent, Bus, Driver, Student, Notification) and add the entities the ERD text
 * names (Route, GPS Location) plus the ones tracking needs (School, Stop, Trip).
 * The same definitions create the tables on MySQL and on SQLite.
 */
final class Schema
{
    public static function tables(): array
    {
        return [
            'School' => "SchoolID {PK}, Name VARCHAR(120) NOT NULL, City VARCHAR(60), State VARCHAR(60), Zone VARCHAR(40),
                Address VARCHAR(200), Lat DOUBLE NOT NULL, Lng DOUBLE NOT NULL",
            'Admin' => "AdminID {PK}, FullName VARCHAR(120) NOT NULL, Phone VARCHAR(30), Email VARCHAR(120) NOT NULL UNIQUE,
                Password VARCHAR(255) NOT NULL, SchoolID INT NULL",
            'Parent' => "ParentID {PK}, FullName VARCHAR(120) NOT NULL, Phone VARCHAR(30), Email VARCHAR(120) NOT NULL UNIQUE,
                Password VARCHAR(255) NOT NULL, SchoolID INT NOT NULL",
            'Driver' => "DriverID {PK}, Name VARCHAR(120) NOT NULL, Phone VARCHAR(30), Licence VARCHAR(40),
                Email VARCHAR(120) NOT NULL UNIQUE, Password VARCHAR(255) NOT NULL, SchoolID INT NOT NULL",
            'Route' => "RouteID {PK}, SchoolID INT NOT NULL, Name VARCHAR(120) NOT NULL, MorningStart VARCHAR(5) DEFAULT '06:30',
                AfternoonStart VARCHAR(5) DEFAULT '14:30', Path TEXT",
            'Stop' => "StopID {PK}, RouteID INT NOT NULL, Name VARCHAR(120) NOT NULL, Lat DOUBLE NOT NULL, Lng DOUBLE NOT NULL,
                Seq INT NOT NULL, RadiusM INT DEFAULT 150",
            'Bus' => "BusID {PK}, PlateNo VARCHAR(20) NOT NULL UNIQUE, DriverID INT NULL, RouteID INT NULL, Route VARCHAR(120),
                Capacity INT DEFAULT 18, Status VARCHAR(20) DEFAULT 'Active', SchoolID INT NOT NULL, DeviceKey VARCHAR(40)",
            'Student' => "StudentID {PK}, Name VARCHAR(120) NOT NULL, Class VARCHAR(30), ParentID INT NOT NULL, BusID INT NULL,
                StopID INT NULL, SchoolID INT NOT NULL",
            'Trip' => "TripID {PK}, BusID INT NOT NULL, RouteID INT NOT NULL, DriverID INT NULL, SchoolID INT NOT NULL,
                Direction VARCHAR(12) NOT NULL, Source VARCHAR(10) NOT NULL, Status VARCHAR(12) NOT NULL DEFAULT 'active',
                StartedAt DATETIME NOT NULL, EndedAt DATETIME NULL, StartedTs DOUBLE NOT NULL,
                LastLat DOUBLE NULL, LastLng DOUBLE NULL, LastSpeed DOUBLE DEFAULT 0, LastHeading DOUBLE DEFAULT 0,
                LastFixTs DOUBLE NULL, DistAlong DOUBLE DEFAULT 0, OffRouteM DOUBLE DEFAULT 0, OffCount INT DEFAULT 0,
                OffRoute INT DEFAULT 0, SpeedCount INT DEFAULT 0, DelayMin INT DEFAULT 0, DelayNotified INT DEFAULT 0,
                Sos INT DEFAULT 0, SignalLost INT DEFAULT 0, PathKm DOUBLE DEFAULT 0,
                SimDist DOUBLE DEFAULT 0, SimTs DOUBLE DEFAULT 0, SimDwellUntil DOUBLE DEFAULT 0,
                Scenario VARCHAR(20) NULL, ScenarioUntil DOUBLE DEFAULT 0",
            'GPSLocation' => "LocationID {PK}, BusID INT NOT NULL, TripID INT NOT NULL, Lat DOUBLE NOT NULL, Lng DOUBLE NOT NULL,
                Speed DOUBLE DEFAULT 0, Heading DOUBLE DEFAULT 0, RecordedAt DATETIME NOT NULL",
            'TripEvent' => "EventID {PK}, TripID INT NOT NULL, Type VARCHAR(24) NOT NULL, StopID INT NOT NULL DEFAULT 0,
                Detail VARCHAR(255), CreatedAt DATETIME NOT NULL, UNIQUE (TripID, Type, StopID)",
            'Boarding' => "BoardingID {PK}, TripID INT NOT NULL, StudentID INT NOT NULL, Status VARCHAR(12) NOT NULL,
                BoardedAt DATETIME NOT NULL, UNIQUE (TripID, StudentID)",
            'Notification' => "NotificationID {PK}, Message TEXT NOT NULL, Date DATETIME NOT NULL, Recipient VARCHAR(10) NOT NULL,
                RecipientID INT NOT NULL, Type VARCHAR(24) NOT NULL, Severity VARCHAR(10) DEFAULT 'info',
                TripID INT NULL, BusID INT NULL, SchoolID INT NULL, IsRead INT DEFAULT 0",
        ];
    }

    public static function indexes(): array
    {
        return [
            'CREATE INDEX idx_gps_trip ON GPSLocation (TripID, LocationID)',
            'CREATE INDEX idx_notif_rcpt ON Notification (Recipient, RecipientID, NotificationID)',
            'CREATE INDEX idx_trip_status ON Trip (Status, SchoolID)',
        ];
    }

    public static function ddl(string $driver): array
    {
        $pk = ['mysql' => 'INT AUTO_INCREMENT PRIMARY KEY', 'pgsql' => 'SERIAL PRIMARY KEY'][$driver] ?? 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $out = [];
        foreach (self::tables() as $name => $cols) {
            $cols = preg_replace('/\s+/', ' ', str_replace('{PK}', $pk, $cols));
            if ($driver === 'pgsql') $cols = str_replace([' DATETIME', ' DOUBLE'], [' TIMESTAMP', ' DOUBLE PRECISION'], $cols);
            $out[] = "CREATE TABLE $name ($cols)" . ($driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : '');
        }
        return array_merge($out, self::indexes());
    }

    public static function ensure(PDO $pdo, string $driver): void
    {
        try {
            $pdo->query('SELECT 1 FROM School LIMIT 1');
            return;
        } catch (Throwable $e) { /* first run: build everything */ }
        foreach (self::ddl($driver) as $sql) $pdo->exec($sql);
        require_once __DIR__ . '/seed.php';
        Seed::run();
    }
}
