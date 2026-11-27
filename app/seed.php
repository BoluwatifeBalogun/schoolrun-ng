<?php
/**
 * Demonstration data: six schools, one in each geopolitical zone of Nigeria.
 * The schools, people and plate numbers are invented. Stop coordinates are
 * approximate positions of real neighbourhoods and can be corrected in the admin area.
 */
final class Seed
{
    const PASSWORD = 'schoolrun123';

    public static function data(): array
    {
        return [
            ['Harmony Crest Schools', 'Lagos', 'Lagos', 'South West', '14 Jibowu Street, Yaba', 6.5187, 3.3676, 'lagos',
                ['Adebayo','Okonkwo','Balogun','Adeyemi','Ogunleye','Fashola','Akinwale','Bakare','Odukoya','Salako'],
                ['Tomiwa','Dara','Kemi','Tobi','Ife','Simi','Femi','Bisi','Seun','Nifemi','Tola','Ayo'],
                ['Adunni','Olumide','Folake','Babatunde','Yetunde','Kayode','Ronke','Segun'],
                [
                    ['Surulere to Yaba', 'LSR-204XA', 'Sunday Ajayi', [
                        ['Bode Thomas Junction', 6.4926, 3.3545], ['Adeniran Ogunsanya', 6.4973, 3.3559],
                        ['Masha Roundabout', 6.5024, 3.3583], ['Ojuelegba Under Bridge', 6.5103, 3.3640], ['Empire, Jibowu', 6.5150, 3.3665]]],
                    ['Gbagada to Yaba', 'SMK-518KJ', 'Rasheed Lawal', [
                        ['Gbagada Phase 2', 6.5560, 3.3920], ['Pedro Junction', 6.5450, 3.3800],
                        ['Onipanu', 6.5380, 3.3670], ['Fadeyi', 6.5275, 3.3672]]],
                ]],
            ['Zuma Heights Academy', 'Abuja', 'FCT', 'North Central', '22 Aminu Kano Crescent, Wuse 2', 9.0790, 7.4720, 'abuja',
                ['Danjuma','Okafor','Yakubu','Audu','Eze','Musa','Ogbu','Adamu','Onoja','Gana'],
                ['Zainab','David','Hauwa','Emeka','Joy','Ibrahim','Grace','Suleiman','Ene','Peter','Aisha','Ojo'],
                ['Halima','Emmanuel','Patience','Yusuf','Blessing','Sani','Ruth','Monday'],
                [
                    ['Gwarinpa to Wuse', 'ABJ-731RB', 'Friday Ochigbo', [
                        ['Gwarinpa 3rd Avenue', 9.1080, 7.4050], ['Jabi Lake', 9.0760, 7.4250],
                        ['Utako Market', 9.0680, 7.4420], ['Wuse Zone 5', 9.0640, 7.4650]]],
                    ['Garki to Wuse', 'BWR-112AA', 'Haruna Bello', [
                        ['Garki Area 11', 9.0290, 7.4930], ['Garki Area 3 Junction', 9.0370, 7.4850],
                        ['Federal Secretariat', 9.0580, 7.4930], ['Wuse Zone 4', 9.0650, 7.4760]]],
                ]],
            ['Dala Model College', 'Kano', 'Kano', 'North West', '5 Race Course Road, Nassarawa GRA', 12.0010, 8.5450, 'kano',
                ['Abubakar','Bello','Sani','Garba','Usman','Danladi','Kabir','Shehu','Tijjani','Mahmud'],
                ['Fatima','Umar','Khadija','Aliyu','Maryam','Hassan','Amina','Bashir','Safiya','Mustapha','Rukayya','Nura'],
                ['Hadiza','Ibrahim','Zulaiha','Abdullahi','Asmau','Kabiru','Binta','Lawal'],
                [
                    ['Hotoro to Nassarawa', 'KAN-640KN', 'Auwal Isa', [
                        ['Hotoro GRA', 11.9930, 8.5870], ['Tarauni', 11.9760, 8.5560],
                        ['Zoo Road', 11.9730, 8.5340], ['Gyadi Gyadi', 11.9840, 8.5330]]],
                    ['Sabon Gari to Nassarawa', 'NSR-285KN', 'Sadiq Yahaya', [
                        ['Bompai Road', 12.0210, 8.5520], ['Sabon Gari Market', 12.0130, 8.5290],
                        ['Fagge', 12.0050, 8.5210], ['Murtala Mohammed Way', 12.0000, 8.5330]]],
                ]],
            ['Garden City Preparatory School', 'Port Harcourt', 'Rivers', 'South South', '9 Forces Avenue, Old GRA', 4.7850, 7.0080, 'ph',
                ['Amadi','Briggs','Wokoma','Nwosu','Jaja','Opara','Dokubo','Akpan','Etim','Georgewill'],
                ['Tamuno','Ibinabo','Chidi','Boma','Soye','Ada','Preye','Dumo','Ebi','Nimi','Inyang','Kelechi'],
                ['Sotonye','Chinedu','Ngozi','Tonye','Ibiso','Victor','Alaba','Uche'],
                [
                    ['Rumuokoro to Old GRA', 'PHC-907RV', 'Goodluck Amaechi', [
                        ['Rumuokoro Roundabout', 4.8680, 6.9980], ['Rumuola Junction', 4.8340, 7.0060],
                        ['Waterlines', 4.8160, 7.0090], ['Garrison Junction', 4.8050, 7.0110]]],
                    ['Trans Amadi to Old GRA', 'RUM-356RV', 'Kingsley Obi', [
                        ['Peter Odili Road', 4.8050, 7.0460], ['Trans Amadi', 4.8120, 7.0370],
                        ['Elekahia', 4.8150, 7.0240], ['D-Line', 4.8000, 7.0050]]],
                ]],
            ['Coal City Montessori School', 'Enugu', 'Enugu', 'South East', '31 Nza Street, Independence Layout', 6.4420, 7.5230, 'enugu',
                ['Nwankwo','Okeke','Ugwu','Eze','Onyia','Chukwu','Ani','Nnamani','Obi','Ezeh'],
                ['Chiamaka','Obinna','Adaeze','Ikenna','Nneka','Chukwuma','Ifeoma','Kosi','Somto','Ebuka','Amara','Zikora'],
                ['Ngozi','Emeka','Chioma','Uchenna','Obiageli','Chinedu','Nkechi','Ifeanyi'],
                [
                    ['Abakpa to Independence Layout', 'ENU-473EN', 'Okechukwu Mba', [
                        ['Abakpa Nike Junction', 6.4830, 7.5180], ['Trans Ekulu', 6.4700, 7.5150],
                        ['New Haven Junction', 6.4570, 7.5170], ['Bisalla Road', 6.4480, 7.5210]]],
                    ['Achara Layout to Independence Layout', 'UWN-229EN', 'Sylvester Agu', [
                        ['Achara Layout', 6.4130, 7.4970], ['Uwani, Zik Avenue', 6.4250, 7.4990],
                        ['Ogui Road', 6.4420, 7.5030], ['Okpara Avenue', 6.4440, 7.5100]]],
                ]],
            ['Yankari Scholars Academy', 'Bauchi', 'Bauchi', 'North East', '3 Ahmadu Bello Way, GRA', 10.3020, 9.8330, 'bauchi',
                ['Mohammed','Aliyu','Dahiru','Jibrin','Waziri','Baba','Gital','Saleh','Dogo','Tafawa'],
                ['Hafsat','Ahmad','Jamila','Idris','Nafisa','Yahaya','Sadiya','Kamal','Hindatu','Faruk','Zara','Bilal'],
                ['Hajara','Adamu','Rabi','Shuaibu','Ladi','Isah','Talatu','Buba'],
                [
                    ['Yelwa to GRA', 'BAU-815BA', 'Danjuma Saidu', [
                        ['Yelwa Tudu', 10.2740, 9.7960], ['ATBU Gate', 10.2810, 9.8060],
                        ['Railway Roundabout', 10.2950, 9.8250]]],
                    ['Fadaman Mada to GRA', 'KTG-064BA', 'Nasiru Garba', [
                        ['Fadaman Mada', 10.3350, 9.8200], ['Federal Low Cost', 10.3250, 9.8180],
                        ['Wunti Market', 10.3130, 9.8420], ['Emir Palace Road', 10.3080, 9.8380]]],
                ]],
        ];
    }

    public static function run(): void
    {
        mt_srand(11);
        $hash = password_hash(self::PASSWORD, PASSWORD_DEFAULT);
        $classes = ['Primary 1','Primary 2','Primary 3','Primary 4','Primary 5','Primary 6','JSS 1','JSS 2','JSS 3'];
        $pdo = DB::pdo();
        $pdo->beginTransaction();

        DB::insert('Admin', ['FullName' => 'National Control Room', 'Phone' => '0800 724 6657', 'Email' => 'control@schoolrun.ng', 'Password' => $hash, 'SchoolID' => null]);
        $phone = fn() => '080' . mt_rand(2, 9) . ' ' . mt_rand(100, 999) . ' ' . mt_rand(1000, 9999);
        $demoParentDone = false; $demoDriverDone = false;

        foreach (self::data() as [$name, $city, $state, $zone, $addr, $lat, $lng, $slug, $surnames, $kids, $adults, $routes]) {
            $sid = DB::insert('School', ['Name' => $name, 'City' => $city, 'State' => $state, 'Zone' => $zone, 'Address' => $addr, 'Lat' => $lat, 'Lng' => $lng]);
            DB::insert('Admin', ['FullName' => $adults[0] . ' ' . $surnames[9], 'Phone' => $phone(), 'Email' => "admin.$slug@schoolrun.ng", 'Password' => $hash, 'SchoolID' => $sid]);

            foreach ($routes as $ri => [$rname, $plate, $driverName, $stops]) {
                // a short lead-in before the first stop, so the first family also gets an "approaching" notice
                [$a, $b] = [$stops[0], $stops[1]];
                $path = [[round($a[1] + ($a[1] - $b[1]) * 0.45, 5), round($a[2] + ($a[2] - $b[2]) * 0.45, 5)]];
                foreach ($stops as $s) $path[] = [$s[1], $s[2]];
                $path[] = [$lat, $lng];
                $rid = DB::insert('Route', ['SchoolID' => $sid, 'Name' => $rname, 'MorningStart' => $ri ? '06:40' : '06:30',
                    'AfternoonStart' => $ri ? '14:40' : '14:30', 'Path' => json_encode($path)]);
                $stopIds = [];
                foreach ($stops as $i => $s) $stopIds[] = DB::insert('Stop', ['RouteID' => $rid, 'Name' => $s[0], 'Lat' => $s[1], 'Lng' => $s[2], 'Seq' => $i + 1, 'RadiusM' => 150]);

                $demoDriver = !$demoDriverDone && $slug === 'lagos';
                $did = DB::insert('Driver', ['Name' => $driverName, 'Phone' => $phone(), 'Licence' => strtoupper(substr($state, 0, 3)) . mt_rand(10000, 99999) . 'AA' . mt_rand(10, 99),
                    'Email' => $demoDriver ? 'driver@schoolrun.ng' : "driver" . ($ri + 1) . ".$slug@schoolrun.ng", 'Password' => $hash, 'SchoolID' => $sid]);
                $demoDriverDone = true;
                $bid = DB::insert('Bus', ['PlateNo' => $plate, 'DriverID' => $did, 'RouteID' => $rid, 'Route' => $rname, 'Capacity' => 18,
                    'Status' => 'Active', 'SchoolID' => $sid, 'DeviceKey' => bin2hex(random_bytes(8))]);

                // families: 5 per route, one or two children each
                for ($f = 0; $f < 5; $f++) {
                    $sur = $surnames[($ri * 5 + $f) % count($surnames)];
                    $pn = $adults[($ri * 3 + $f) % count($adults)] . ' ' . $sur;
                    $demo = !$demoParentDone && $slug === 'lagos' && $f === 3;
                    $pid = DB::insert('Parent', ['FullName' => $pn, 'Phone' => $phone(),
                        'Email' => $demo ? 'parent@schoolrun.ng' : strtolower(str_replace(' ', '.', $pn)) . ".$slug$ri@schoolrun.ng", 'Password' => $hash, 'SchoolID' => $sid]);
                    if ($demo) $demoParentDone = true;
                    $stop = $stopIds[$f % count($stopIds)];
                    $n = ($f % 2 === 1) ? 2 : 1;
                    for ($k = 0; $k < $n; $k++) {
                        DB::insert('Student', ['Name' => $kids[($ri * 6 + $f + $k * 5) % count($kids)] . ' ' . $sur, 'Class' => $classes[mt_rand(0, 8)],
                            'ParentID' => $pid, 'BusID' => $bid, 'StopID' => $stop, 'SchoolID' => $sid]);
                    }
                }

                // sample history for the reports page: the last five school days
                $cum = Geo::cumulative($path); $km = round(end($cum) / 1000, 2);
                $day = strtotime('yesterday'); $made = 0;
                while ($made < 5) {
                    if (date('N', $day) < 6) {
                        foreach ([['morning', $ri ? '06:40' : '06:30'], ['afternoon', $ri ? '14:40' : '14:30']] as [$dir, $at]) {
                            $start = strtotime(date('Y-m-d', $day) . " $at");
                            $delay = mt_rand(0, 9) < 7 ? mt_rand(0, 6) : mt_rand(11, 27);
                            $dur = mt_rand(34, 48) * 60 + $delay * 60;
                            DB::insert('Trip', ['BusID' => $bid, 'RouteID' => $rid, 'DriverID' => $did, 'SchoolID' => $sid, 'Direction' => $dir,
                                'Source' => 'sample', 'Status' => 'completed', 'StartedAt' => date('Y-m-d H:i:s', $start),
                                'EndedAt' => date('Y-m-d H:i:s', $start + $dur), 'StartedTs' => $start, 'DelayMin' => $delay,
                                'PathKm' => $km]);
                        }
                        $made++;
                    }
                    $day -= 86400;
                }
            }
        }
        $pdo->commit();
    }
}
