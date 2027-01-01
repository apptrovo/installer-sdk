# AppTrovo Installer SDK for Laravel

A drop-in installer with license verification for Laravel products sold on [AppTrovo](https://apptrovo.com).

**v3.1.1** ([changelog](CHANGELOG.md)) — license verification happens **once**, during `/install`. There is no runtime re-verification and no offline grace period. After the installer completes, the application runs normally; it contacts the AppTrovo API again only when a user sends a bug report or feature request (optional, see [Customer feedback](#customer-feedback-from-inside-your-app)).

Buyers never configure a product slug. They enter only their license key. The slug is author-baked into `config/apptrovo.php` before you ship.

## What's Included

```
installer-sdk/
├── AppTrovoLicense.php          # License verification SDK (standalone PHP)
├── InstallController.php        # 5-step installer controller
├── CheckLicenseMiddleware.php   # Installed-marker gate (no API calls)
├── views/
│   ├── layout.blade.php         # Installer layout with progress bar
│   ├── requirements.blade.php   # Step 1: Server requirements check
│   ├── license.blade.php        # Step 2: License key input & verify
│   ├── database.blade.php       # Step 3: Database configuration
│   ├── setup.blade.php          # Step 4: App name + admin account
│   └── complete.blade.php       # Step 5: Success page
├── CHANGELOG.md
├── LICENSE                      # MIT
└── README.md                    # This file
```

## Requirements

- Laravel 11 or newer, PHP 8.2 or newer, MySQL or MariaDB
- A `.env.example` in your product, because the installer starts from it
- A `Database\Seeders\ProductionSeeder` class. The installer runs it, so it must exist
- If your user model uses `spatie/laravel-permission`: the seeder must create a `super_admin` role
- `name`, `email`, `password` and `email_verified_at` fillable on your user model

## Quick Setup (author, one time — before zipping your product)

### 1. Copy files into your Laravel project

```bash
cp AppTrovoLicense.php            your-app/app/Services/AppTrovoLicense.php
cp InstallController.php          your-app/app/Http/Controllers/InstallController.php
cp CheckLicenseMiddleware.php     your-app/app/Http/Middleware/CheckLicenseMiddleware.php
cp -r views/                      your-app/resources/views/installer/
```

### 2. Create `config/apptrovo.php`

```php
<?php

return [
    // Find this on your AppTrovo product page URL:
    //   https://apptrovo.com/products/<this-part>
    'product_slug' => 'your-product-slug',
];
```

This is the **only** configuration step. The buyer never sees or edits it, and they never touch `.env` for licensing at all.

**No environment variables.** The SDK does not use `APPTROVO_API_URL`, `APPTROVO_TIMEOUT`, or `APPTROVO_PRODUCT_SLUG`. The API URL and HTTP timeout are hardcoded inside the SDK (`const API_URL`, `const HTTP_TIMEOUT`) because self-hosting the marketplace isn't a real use case and runtime knobs on these would only invite drift. The product slug lives in `config/apptrovo.php` because it is an author-time fact, not a buyer-time one.

### 3. Add installer routes to `routes/web.php`

```php
use App\Http\Controllers\InstallController;

Route::middleware('web')->prefix('install')->group(function () {
    Route::get('/',         [InstallController::class, 'requirements'])->name('install.requirements');
    Route::get('/license',  [InstallController::class, 'license'])->name('install.license');
    Route::post('/license', [InstallController::class, 'verifyLicense'])->name('install.verifyLicense');
    Route::get('/database', [InstallController::class, 'database'])->name('install.database');
    Route::post('/database',[InstallController::class, 'saveDatabase'])->name('install.saveDatabase');
    Route::get('/setup',    [InstallController::class, 'setup'])->name('install.setup');
    Route::post('/setup',   [InstallController::class, 'install'])->name('install.install');
    Route::get('/complete', [InstallController::class, 'complete'])->name('install.complete');
});
```

### 4. Register the middleware (Laravel 11+)

In `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->alias([
        'license' => \App\Http\Middleware\CheckLicenseMiddleware::class,
    ]);
})
```

### 5. Apply middleware to your routes

```php
Route::middleware('license')->group(function () {
    Route::get('/', [HomeController::class, 'index']);
    // ... all your app routes
});
```

That's it. Zip your product, ship it. Buyers run `/install`, enter their license key, and they're done.

## What the Buyer Sees

```
Buyer visits /install
    → Step 1: automatic requirements check
    → Step 2: enter license key — verified live against the AppTrovo API
    → Step 3: enter MySQL credentials
    → Step 4: set app name, URL, create admin account
    → Step 5: installation complete
```

No `.env` edits. No copy-paste of anything beyond the license key from their AppTrovo purchase email.

## Runtime Behaviour

```
Every request (via middleware)
    → If storage/installed marker is missing → redirect to /install
    → Otherwise → allow
```

The middleware never contacts the AppTrovo API. The license key is verified exactly once, during step 2 of the installer, and the key + install timestamp are persisted into `storage/installed` as the install record.

## Key Properties

- **One-time verification** — the license is checked only during `/install`. No daily/weekly recheck, no background calls.
- **Author-side product binding** — product slug in `config/apptrovo.php` prevents a license for product A from activating a deployed product B (the SDK cross-checks the server's returned product against your config).
- **Domain locking** — the installation host is passed to the API so the license can be bound to the install domain.
- **No moving parts post-install** — once `storage/installed` exists, the application runs without any further licensing logic, so a buyer's app cannot be broken by a network outage or by AppTrovo being unreachable.

## Customer feedback from inside your app

Let your customers report bugs and request features without leaving your app. Reports land in your AppTrovo **Product Feedback** inbox, and your AI assistant can read them through the author MCP server (`list-feedback`).

Show the form to the app's administrators, not to every end user, and always send it from your server: the license key must never reach the browser.

```php
// app/Http/Controllers/FeedbackController.php
use App\Services\AppTrovoLicense;
use Illuminate\Http\Request;

class FeedbackController extends Controller
{
    public function store(Request $request, AppTrovoLicense $apptrovo)
    {
        $data = $request->validate([
            'type'     => 'required|in:bug,suggestion',
            'subject'  => 'required|string|min:3|max:150',
            'message'  => 'required|string|min:10|max:5000',
            'page_url' => 'nullable|string|max:2000',
        ]);

        // Written by the installer; read the key from wherever your app stores it.
        $install = json_decode(file_get_contents(storage_path('installed')), true);

        $result = $apptrovo->sendFeedback(
            $install['license_key'],
            $request->getHost(),          // the domain the license is activated on
            $data['type'],
            $data['subject'],
            $data['message'],
            [
                'app_version' => config('app.version', '1.0.0'),
                'page_url'    => $data['page_url'] ?? null,
                'environment' => 'PHP ' . PHP_VERSION,
            ],
        );

        return back()->with($result['sent'] ? 'success' : 'error', $result['message']);
    }
}
```

```php
// routes/web.php — inside your admin-only group
Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');
```

```blade
<form method="POST" action="{{ route('feedback.store') }}">
    @csrf
    <input type="hidden" name="page_url" value="{{ url()->current() }}">
    <label for="fb-type">Type</label>
    <select id="fb-type" name="type">
        <option value="bug">Report a bug</option>
        <option value="suggestion">Request a feature</option>
    </select>
    <label for="fb-subject">Subject</label>
    <input id="fb-subject" name="subject" minlength="3" maxlength="150" required>
    <label for="fb-message">Details</label>
    <textarea id="fb-message" name="message" rows="5" minlength="10" maxlength="5000" required></textarea>
    <button type="submit">Send</button>
</form>
```

## API Reference

### Send Feedback

```
POST https://apptrovo.com/api/v1/licenses/feedback      (JSON body, never the URL)
```

| Field | Required | Notes |
|---|---|---|
| `license_key`, `product_slug`, `domain` | yes | The domain must already be activated; this call never activates one |
| `type` | yes | `bug`, `suggestion` (feature request) or `feedback` |
| `subject` | yes | 3-150 characters |
| `message` | yes | 10-5000 characters |
| `app_version`, `page_url`, `environment` | no | Max 50 / 2000 / 255 characters |

Responses: `201` recorded, `202` same report already received within the hour, `403` license not valid (`failure_reason`), `422` invalid field, `429` too many reports (10 a minute per server, 20 a day per license).

### Verify License

```
GET https://apptrovo.com/api/v1/licenses/verify
    ?license_key=UUID
    &domain=optional-domain.com
    [&product_slug=your-slug]   # optional; omit to let the server resolve
```

**Response:**
```json
{
    "valid": true,
    "license_id": 123,
    "product_id": 45,
    "product": {
        "id": 45,
        "slug": "your-product-slug",
        "name": "Your Product",
        "retired": false
    },
    "license_type": "standard",
    "licensed_to": "Acme Corp",
    "domain": "acme.com",
    "expires_at": null,
    "support_expires_at": "2027-04-08T00:00:00Z",
    "support_active": true,
    "activations_used": 1,
    "activations_limit": 3,
    "failure_reason": null
}
```

When you don't pass `product_slug`, the API resolves the product from the key and returns it in `product`. The SDK uses this to cross-check against `config/apptrovo.php`.

### `product.retired` — product lifecycle after purchase

Every license verify response carries a `product.retired` flag:

- `false` (normal) — the product is still for sale on AppTrovo. Business as usual.
- `true` — the product has been removed from the marketplace by the admin/author, but **your buyer's license is still valid**. The API resolved the product identity from a permanent snapshot captured at the license's issuance time. Verification continues to succeed indefinitely.

Because the SDK only calls the API at install time, `product.retired` is whatever it was at the moment the installer ran. If you want to surface a retired-product banner later, capture it from the verify response and stash it in your own settings table during the install flow.

A product with issued licenses can be retired, but not deleted, so existing buyers keep verifying.

## Support

- **Integration guide:** https://apptrovo.com/pages/license-integration-guide
- **Help center:** https://apptrovo.com/help
- **Email:** support@apptrovo.com

Found a security problem? Email support@apptrovo.com instead of opening a public issue.

## License

[MIT](LICENSE). It covers this SDK only, not the products sold on AppTrovo or the marketplace itself.
