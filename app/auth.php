<?php
/** Sessions and role checks. The three actors of the use case diagram: Parent, Driver, School Administrator. */

function user(): ?array { return $_SESSION['user'] ?? null; }

function attempt_login(string $email, string $password): ?array
{
    $email = strtolower(trim($email));
    $lookups = [
        'admin'  => ['SELECT AdminID AS id, FullName AS name, Email, Password, SchoolID FROM Admin WHERE Email = ?'],
        'driver' => ['SELECT DriverID AS id, Name AS name, Email, Password, SchoolID FROM Driver WHERE Email = ?'],
        'parent' => ['SELECT ParentID AS id, FullName AS name, Email, Password, SchoolID FROM Parent WHERE Email = ?'],
    ];
    foreach ($lookups as $role => [$sql]) {
        $row = DB::one($sql, [$email]);
        if ($row && password_verify($password, $row['Password'])) {
            session_regenerate_id(true);
            return $_SESSION['user'] = [
                'role' => $role, 'id' => (int) $row['id'], 'name' => $row['name'], 'email' => $row['Email'],
                'school' => $row['SchoolID'] !== null ? (int) $row['SchoolID'] : null,
            ];
        }
    }
    return null;
}

function home_for(array $u): string { return ['admin' => 'admin', 'driver' => 'driver', 'parent' => 'parent'][$u['role']]; }

function require_role(string ...$roles): array
{
    $u = user();
    $api = str_starts_with(route_path(), 'api/');
    if (!$u) { $api ? json_out(['error' => 'Sign in again to continue.'], 401) : redirect('login'); }
    if (!in_array($u['role'], $roles, true)) { $api ? json_out(['error' => 'Not allowed for this account.'], 403) : redirect(home_for($u)); }
    return $u;
}

/** School an admin is working in. School admins are fixed to theirs; the national account can switch or see all. */
function scope_school(): ?int
{
    $u = user();
    if ($u['school'] !== null) return $u['school'];
    return isset($_SESSION['scope']) ? (int) $_SESSION['scope'] : null;
}
function is_national(): bool { $u = user(); return $u && $u['role'] === 'admin' && $u['school'] === null; }
