<?php

namespace App\Http\Controllers;

use App\Services\AppTrovoLicense;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * ============================================================
 *  AppTrovo Product Installer Controller
 * ============================================================
 *
 *  Drop-in installer for Laravel products sold on AppTrovo.
 *  Guides buyers through: Requirements → License → Database → Install → Done
 *
 *  SETUP (author, one time before zipping your product):
 *  1. Copy this file to app/Http/Controllers/InstallController.php
 *  2. Copy AppTrovoLicense.php to app/Services/AppTrovoLicense.php
 *  3. Copy installer views to resources/views/installer/
 *  4. Add routes (see bottom of this file)
 *  5. Create config/apptrovo.php with your product slug:
 *         <?php return ['product_slug' => 'your-product-slug'];
 *
 *  The buyer only needs their license key — no .env edits required.
 *  License verification runs ONCE during /install. There is no
 *  runtime re-verification and no offline grace period.
 *
 *  @version 3.1.1
 */
class InstallController extends Controller
{
    /**
     * Step 1 — Check server requirements.
     */
    public function requirements()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $checks = [
            'PHP Version >= 8.2'      => version_compare(PHP_VERSION, '8.2.0', '>='),
            'BCMath Extension'         => extension_loaded('bcmath'),
            'Ctype Extension'          => extension_loaded('ctype'),
            'cURL Extension'           => extension_loaded('curl'),
            'DOM Extension'            => extension_loaded('dom'),
            'Fileinfo Extension'       => extension_loaded('fileinfo'),
            'JSON Extension'           => extension_loaded('json'),
            'Mbstring Extension'       => extension_loaded('mbstring'),
            'OpenSSL Extension'        => extension_loaded('openssl'),
            'PDO Extension'            => extension_loaded('pdo'),
            'PDO MySQL Extension'      => extension_loaded('pdo_mysql'),
            'Tokenizer Extension'      => extension_loaded('tokenizer'),
            'XML Extension'            => extension_loaded('xml'),
            'GD Extension'             => extension_loaded('gd'),
            'Zip Extension'            => extension_loaded('zip'),
        ];

        $folders = [
            'storage/framework'       => is_writable(storage_path('framework')),
            'storage/logs'            => is_writable(storage_path('logs')),
            'bootstrap/cache'         => is_writable(base_path('bootstrap/cache')),
            'public'                  => is_writable(public_path()),
        ];

        $allPassed = !in_array(false, $checks) && !in_array(false, $folders);

        return view('installer.requirements', compact('checks', 'folders', 'allPassed'));
    }

    /**
     * Step 2 — License verification form.
     */
    public function license()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        return view('installer.license');
    }

    /**
     * Step 2 — Verify license key.
     */
    public function verifyLicense(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $request->validate([
            'license_key' => 'required|string|max:64',
        ]);

        // SDK pulls the product slug from config/apptrovo.php automatically.
        // The buyer never types or configures it — they just enter their key.
        $license = new AppTrovoLicense();

        $result = $license->verify(
            $request->input('license_key'),
            $request->getHost()
        );

        if (!$result['valid']) {
            return back()
                ->withInput()
                ->withErrors(['license_key' => $result['failure_reason']]);
        }

        // Store license key + product info returned by the server so the
        // next steps can display "Licensed product: X" without the buyer
        // having to confirm anything about the product identity.
        session([
            'install_license_key'  => $request->input('license_key'),
            'install_license_type' => $result['license_type'],
            'install_licensed_to'  => $result['licensed_to'],
            'install_product_name' => $result['product']['name'] ?? null,
        ]);

        return redirect()->route('install.database');
    }

    /**
     * Step 3 — Database configuration form.
     */
    public function database()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        if (!session('install_license_key')) {
            return redirect()->route('install.license');
        }

        return view('installer.database');
    }

    /**
     * Step 3 — Test and save database configuration.
     */
    public function saveDatabase(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $request->validate([
            'db_host'     => 'required|string',
            'db_port'     => 'required|numeric',
            'db_name'     => 'required|string',
            'db_user'     => 'required|string',
            'db_password' => 'nullable|string',
        ]);

        // Test connection
        try {
            $pdo = new \PDO(
                "mysql:host={$request->db_host};port={$request->db_port};dbname={$request->db_name}",
                $request->db_user,
                $request->db_password ?? '',
                [\PDO::ATTR_TIMEOUT => 5]
            );
            $pdo = null;
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->withErrors(['db_host' => 'Connection failed: ' . $e->getMessage()]);
        }

        // Save to session
        session([
            'install_db' => [
                'host'     => $request->db_host,
                'port'     => $request->db_port,
                'name'     => $request->db_name,
                'user'     => $request->db_user,
                'password' => $request->db_password ?? '',
            ],
        ]);

        return redirect()->route('install.setup');
    }

    /**
     * Step 4 — Admin account & app settings form.
     */
    public function setup()
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        if (!session('install_license_key') || !session('install_db')) {
            return redirect()->route('install.license');
        }

        return view('installer.setup');
    }

    /**
     * Step 4 — Run the installation.
     */
    public function install(Request $request)
    {
        if ($this->isInstalled()) {
            return redirect('/');
        }

        $request->validate([
            'app_name'    => 'required|string|max:255',
            'app_url'     => 'required|url',
            'admin_name'  => 'required|string|max:255',
            'admin_email' => 'required|email',
            'admin_pass'  => 'required|string|min:8|confirmed',
        ]);

        $db = session('install_db');
        $licenseKey = session('install_license_key');

        if (!$db || !$licenseKey) {
            return redirect()->route('install.license');
        }

        try {
            // 1. Write .env file. The verified license key is recorded in
            // storage/installed (step 10), not .env — the app does not
            // re-verify at runtime, so no APPTROVO_* env vars are needed.
            $this->writeEnv([
                'APP_NAME'    => $request->app_name,
                'APP_URL'     => $request->app_url,
                'APP_ENV'     => 'production',
                'APP_DEBUG'   => 'false',
                'DB_CONNECTION' => 'mysql',
                'DB_HOST'     => $db['host'],
                'DB_PORT'     => $db['port'],
                'DB_DATABASE' => $db['name'],
                'DB_USERNAME' => $db['user'],
                'DB_PASSWORD' => $db['password'],
            ]);

            // 2. Clear config cache so new .env is loaded
            Artisan::call('config:clear');

            // 3. Set database config at runtime
            config([
                'database.default' => 'mysql',
                'database.connections.mysql.host'     => $db['host'],
                'database.connections.mysql.port'     => $db['port'],
                'database.connections.mysql.database' => $db['name'],
                'database.connections.mysql.username'  => $db['user'],
                'database.connections.mysql.password'  => $db['password'],
            ]);
            DB::purge('mysql');
            DB::reconnect('mysql');

            // 4. Generate app key
            Artisan::call('key:generate', ['--force' => true]);

            // 5. Run migrations
            Artisan::call('migrate', ['--force' => true]);

            // 6. Create storage symlink
            Artisan::call('storage:link');

            // 7. Seed default data
            Artisan::call('db:seed', ['--class' => 'ProductionSeeder', '--force' => true]);

            // 8. Create admin user
            $adminModel = config('auth.providers.users.model', \App\Models\User::class);
            $admin = $adminModel::create([
                'name'              => $request->admin_name,
                'email'             => $request->admin_email,
                'password'          => bcrypt($request->admin_pass),
                'email_verified_at' => now(),
            ]);

            // Assign admin role if spatie/laravel-permission is available
            if (method_exists($admin, 'assignRole')) {
                $admin->assignRole('super_admin');
            }

            // 9. Cache config for performance
            Artisan::call('config:cache');
            Artisan::call('route:cache');
            Artisan::call('view:cache');

            // 10. Mark as installed
            File::put(storage_path('installed'), json_encode([
                'installed_at' => now()->toISOString(),
                'license_key'  => $licenseKey,
                'version'      => config('app.version', '1.0.0'),
            ]));

            // Clear installer session data
            session()->forget(['install_license_key', 'install_license_type', 'install_licensed_to', 'install_product_name', 'install_db']);

            return redirect()->route('install.complete');

        } catch (\Exception $e) {
            return back()->withErrors([
                'install' => 'Installation failed: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Step 5 — Installation complete.
     */
    public function complete()
    {
        return view('installer.complete');
    }

    // ──────────────────────────────────────────────────
    //  Helpers
    // ──────────────────────────────────────────────────

    private function isInstalled(): bool
    {
        return File::exists(storage_path('installed'));
    }

    private function writeEnv(array $values): void
    {
        $envFile = base_path('.env');
        $envContent = File::exists($envFile) ? File::get($envFile) : File::get(base_path('.env.example'));

        foreach ($values as $key => $value) {
            $pattern = "/^{$key}=.*/m";
            // Quoted and escaped, so a password with " $ or # survives.
            $replacement = $key . '="' . addcslashes((string) $value, '\\"$') . '"';

            if (preg_match($pattern, $envContent)) {
                $envContent = preg_replace_callback($pattern, fn () => $replacement, $envContent);
            } else {
                $envContent .= "\n{$replacement}";
            }
        }

        File::put($envFile, $envContent);
    }
}

/*
|--------------------------------------------------------------------------
| Routes — Add these to routes/web.php
|--------------------------------------------------------------------------
|
| Route::middleware('web')->prefix('install')->group(function () {
|     Route::get('/',         [InstallController::class, 'requirements'])->name('install.requirements');
|     Route::get('/license',  [InstallController::class, 'license'])->name('install.license');
|     Route::post('/license', [InstallController::class, 'verifyLicense'])->name('install.verifyLicense');
|     Route::get('/database', [InstallController::class, 'database'])->name('install.database');
|     Route::post('/database',[InstallController::class, 'saveDatabase'])->name('install.saveDatabase');
|     Route::get('/setup',    [InstallController::class, 'setup'])->name('install.setup');
|     Route::post('/setup',   [InstallController::class, 'install'])->name('install.install');
|     Route::get('/complete', [InstallController::class, 'complete'])->name('install.complete');
| });
|
*/
