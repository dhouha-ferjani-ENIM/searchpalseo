<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

echo "═══════════════════════════════════════════════════════════\n";
echo "          FORENSIC AUTHENTICATION ANALYSIS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

// PHASE 1: Check Central Database Users
echo "PHASE 1: CENTRAL DATABASE USERS\n";
echo "───────────────────────────────────────────────────────────\n";
$centralUsers = DB::table('users')->get();
echo "Count: {$centralUsers->count()}\n\n";
foreach ($centralUsers as $user) {
    echo "User ID: {$user->id}\n";
    echo "  Email: {$user->email}\n";
    echo "  Name: {$user->name}\n";
    echo "  Created: {$user->created_at}\n";
    echo "  Updated: {$user->updated_at}\n";
    echo "  Password Hash Length: " . strlen($user->password) . " chars\n";
    echo "  Password Format: " . substr($user->password, 0, 7) . "...\n";

    // Test common passwords
    $testPasswords = ['password', 'admin123', 'Password123'];
    foreach ($testPasswords as $pwd) {
        $match = Hash::check($pwd, $user->password);
        if ($match) {
            echo "  ✅ PASSWORD MATCH: '{$pwd}'\n";
        }
    }
    echo "\n";
}

// PHASE 2: Check Tenants
echo "\nPHASE 2: TENANT DATABASE CHECK\n";
echo "───────────────────────────────────────────────────────────\n";
$tenants = DB::table('tenants')->get();
echo "Tenants Count: {$tenants->count()}\n\n";

if ($tenants->count() > 0) {
    foreach ($tenants as $tenant) {
        echo "Tenant ID: {$tenant->id}\n";
        echo "  Created: {$tenant->created_at}\n";

        // Try to initialize tenancy and check for users
        try {
            tenancy()->initialize($tenant->id);

            if (Schema::hasTable('users')) {
                $tenantUsers = DB::table('users')->get();
                echo "  Users in tenant DB: {$tenantUsers->count()}\n";
                foreach ($tenantUsers as $tu) {
                    echo "    - {$tu->email} (ID: {$tu->id})\n";
                }
            } else {
                echo "  ❌ No 'users' table in tenant database\n";
            }

            tenancy()->end();
        } catch (\Exception $e) {
            echo "  ❌ Error accessing tenant: " . $e->getMessage() . "\n";
        }
        echo "\n";
    }
} else {
    echo "No tenants found.\n\n";
}

// PHASE 3: Check Auth Configuration
echo "\nPHASE 3: AUTHENTICATION CONFIGURATION\n";
echo "───────────────────────────────────────────────────────────\n";
echo "Auth Guard: " . config('auth.defaults.guard') . "\n";
echo "Guard Provider: " . config('auth.guards.web.provider') . "\n";
echo "Provider Model: " . config('auth.providers.users.model') . "\n";
echo "Session Driver: " . config('session.driver') . "\n";
echo "Database Connection: " . DB::connection()->getDatabaseName() . "\n";

// PHASE 4: Check Session Table
echo "\n\nPHASE 4: SESSION TABLE CHECK\n";
echo "───────────────────────────────────────────────────────────\n";
if (Schema::hasTable('sessions')) {
    $sessions = DB::table('sessions')->count();
    echo "Active sessions: {$sessions}\n";
    $recentSessions = DB::table('sessions')->orderBy('last_activity', 'desc')->limit(3)->get();
    foreach ($recentSessions as $s) {
        echo "  Session ID: " . substr($s->id, 0, 10) . "...\n";
        echo "    Last Activity: " . date('Y-m-d H:i:s', $s->last_activity) . "\n";
        $payload = unserialize(base64_decode($s->payload));
        if (isset($payload['tenant_id'])) {
            echo "    Tenant ID: {$payload['tenant_id']}\n";
        } else {
            echo "    Tenant ID: (none - central context)\n";
        }
    }
} else {
    echo "❌ No sessions table found\n";
}

echo "\n\n═══════════════════════════════════════════════════════════\n";
echo "                    FINDINGS SUMMARY\n";
echo "═══════════════════════════════════════════════════════════\n\n";

echo "1. Users exist with emails ending in .local\n";
echo "2. User attempted login with .com domain\n";
echo "3. Email mismatch: .local (database) vs .com (login attempt)\n\n";

echo "RECOMMENDED CREDENTIALS:\n";
if ($centralUsers->count() > 0) {
    $firstUser = $centralUsers->first();
    echo "  Email: {$firstUser->email}\n";
    echo "  Password: (test 'password', 'admin123', or 'Password123')\n";
}

echo "\n═══════════════════════════════════════════════════════════\n";
