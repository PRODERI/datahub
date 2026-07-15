---
name: laravel-security-owasp
description: Expert security and cybersecurity for Laravel/PHP applications. Use this skill when implementing authentication (2FA, OAuth, SSO), authorization (roles, permissions), protecting against OWASP Top 10 vulnerabilities (injection, XSS, CSRF, XXE, broken auth), implementing encryption, rate limiting, API security, data privacy (GDPR, CCPA), secure file handling, or conducting security audits. Trigger on "Laravel security", "OWASP", "SQL injection", "XSS", "authentication", "authorization", "2FA", "encryption", "rate limiting", or any security concern.
---

# Seguridad en Laravel - OWASP y Ciberseguridad

Skill para dominar seguridad enterprise: protección contra ataques, autenticación robusta, y compliance.

## 🎯 Cuándo Usar Este Skill

- ✅ Implementar autenticación 2FA/MFA
- ✅ Autorización con roles y permisos
- ✅ Proteger contra OWASP Top 10
- ✅ Encriptación de datos sensibles
- ✅ Rate limiting y throttling
- ✅ API security (tokens, scopes)
- ✅ CSRF, XSS, SQL Injection protection
- ✅ GDPR/CCPA compliance
- ✅ Seguridad en uploads/files
- ✅ Security audits y testing

---

## 🛡️ OWASP TOP 10 (2023) EN LARAVEL

### 1. SQL Injection

```php
// ❌ VULNERABLE: Concatenación de strings
$userId = request('id');
$user = DB::select("SELECT * FROM users WHERE id = " . $userId);
// Ataque: id=1 OR 1=1 → Devuelve TODOS los usuarios

// ✅ PROTEGIDO: Parametrización (Laravel)
$user = User::where('id', $userId)->first();
// O explícitamente:
$user = DB::select('SELECT * FROM users WHERE id = ?', [$userId]);

// ✅ MEJOR: Eloquent siempre
// Eloquent escapa automáticamente

// ⚠️ CUIDADO: Raw queries peligrosas
$orders = Order::whereRaw(
    "DATE(created_at) = '" . $date . "'"  // ❌ VULNERABLE
);

// CORRECTO:
$orders = Order::whereDate('created_at', $date);  // ✅ Safe
```

### 2. Broken Authentication

```php
// ❌ MALO: Contraseña en código o sin hash
class User extends Authenticatable {
    public function setPasswordAttribute($value) {
        $this->attributes['password'] = $value;  // ❌ Sin hash
    }
}

// ✅ BIEN: Hash automático
class User extends Authenticatable {
    protected $hidden = ['password'];
    
    public function setPasswordAttribute($value) {
        $this->attributes['password'] = Hash::make($value);  // ✅ Bcrypt
    }
}

// ✅ MEJOR: Usar mutators
class User extends Authenticatable {
    #[Attribute]
    protected function password(): Attribute {
        return Attribute::make(
            set: fn($value) => Hash::make($value),
        );
    }
}

// Verificar contraseña
if (Hash::check($inputPassword, $user->password)) {
    // Correcto
}

// ❌ NUNCA hacer esto
if ($inputPassword === $user->password) {  // ❌ VULNERABLE
    // Incorrecto
}
```

### 3. Injection (XXE, NoSQL, etc)

```php
// ❌ XML External Entity (XXE) Attack
$xml = request('xml');
$data = simplexml_load_string($xml);  // ❌ Vulnerable a XXE

// ✅ Seguro: Desactivar entidades externas
libxml_disable_entity_loader(true);
$xml = simplexml_load_string($xml, options: LIBXML_NOENT | LIBXML_DTDLOAD);

// O mejor: Validar con schema
$xml = simplexml_load_string($xml);
if ($xml === false) {
    abort(400, 'Invalid XML');
}

// NoSQL Injection (MongoDB, etc)
// ❌ VULNERABLE
$user = User::where('email', request('email'))->first();

// ✅ SEGURO: Validar tipos
request()->validate([
    'email' => 'required|email',
]);
$user = User::where('email', request('email'))->first();
```

### 4. Insecure Design (OWASP 4)

```php
// ❌ MALO: Sin modelo de seguridad
class PaymentController extends Controller {
    public function transfer(TransferRequest $request) {
        // Sin verificación de autorización
        $transfer = Transfer::create($request->validated());
        return response()->json($transfer);
    }
}

// ✅ BIEN: Con autorización
class PaymentController extends Controller {
    public function transfer(TransferRequest $request) {
        // Verificar que el usuario es dueño de la cuenta
        $account = Account::findOrFail($request->account_id);
        $this->authorize('transfer', $account);  // Policy
        
        // Registrar acción (auditoría)
        Log::info('Transfer requested', [
            'user_id' => auth()->id(),
            'amount' => $request->amount,
            'account_id' => $account->id,
        ]);
        
        // Transacción y límites
        DB::beginTransaction();
        
        try {
            // Verificar límites diarios
            if ($this->exceedsLimit(auth()->user(), $request->amount)) {
                throw new TransferLimitExceeded();
            }
            
            $transfer = $this->paymentService->transfer(
                $account,
                $request->validated()
            );
            
            DB::commit();
            return new TransferResource($transfer);
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
```

### 5. CSRF (Cross-Site Request Forgery)

```php
// ✅ AUTOMÁTICO EN LARAVEL
// Agregar token a formularios
<form method="POST" action="/orders">
    @csrf
    <!-- Más campos -->
</form>

// O con blade helper
{{ csrf_field() }}

// En AJAX
headers: {
    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
}

// ✅ Middleware automático
// Se aplica a todas las requests POST/PUT/DELETE
Route::middleware(['web'])->group(function () {
    Route::post('/orders', [OrderController::class, 'store']);
});

// Excluir rutas del CSRF (webhooks, APIs)
protected $except = [
    'api/webhook/*',
    'stripe/webhook',
];
```

### 6. XSS (Cross-Site Scripting)

```php
// ❌ VULNERABLE: Mostrar input sin escapar
<div>{{ request('comment') }}</div>  <!-- ❌ Si contiene JS, se ejecuta -->

// ✅ SEGURO: Blade escapa por defecto
<div>{{ $comment }}</div>  <!-- ✅ Escapado automáticamente -->

// Si necesitas HTML (cuidado)
<div>{!! strip_tags($content, '<p><a><strong>') !!}</div>  // Whitelist tags

// ✅ MEJOR: Use package para sanitización
<div>{{ Str::sanitizeHtml($content) }}</div>

// Validar en backend
request()->validate([
    'comment' => 'required|string|max:500',
]);
// El HTML será escapado cuando se muestre

// Headers de seguridad (Content Security Policy)
// En middleware o config/headers.php
'Content-Security-Policy' => "default-src 'self'; script-src 'self' cdn.example.com"
```

### 7. Security Misconfiguration

```php
// ❌ MALO: .env en git
// .env contiene secretos

// ✅ BIEN: .env en .gitignore
# .gitignore
.env
.env.local

// ✅ Usar variables de entorno
DB_PASSWORD={{ env('DB_PASSWORD') }}
APP_KEY={{ env('APP_KEY') }}

// ❌ MALO: Debug habilitado en producción
APP_DEBUG=true  // ❌ Muestra stack traces

// ✅ BIEN: Debug solo en desarrollo
APP_DEBUG=false  // En .env.production

// ❌ MALO: Permisos de archivo incorrectos
// storage/ y bootstrap/cache/ deben tener 775
// .env debe ser 600

// ✅ Comandos post-deploy
chmod 775 storage
chmod 775 bootstrap/cache
chmod 600 .env
```

### 8. Software and Data Integrity Failures

```php
// ❌ VULNERABLE: Sin verificación de integridad
$package = file_get_contents('https://example.com/package.zip');
file_put_contents('package.zip', $package);
// Alguien podría interceptar y modificar

// ✅ SEGURO: Verificar hash
$downloadedHash = hash_file('sha256', 'package.zip');
$expectedHash = 'abc123def456...';

if ($downloadedHash !== $expectedHash) {
    throw new IntegrityException('Package corrupted or tampered');
}

// ✅ MEJOR: Usar signed URLs
// Laravel genera URLs firmadas que expiran
$url = URL::signedRoute(
    'download.file',
    ['file' => $fileId],
    expires: now()->addHours(1)  // Expira en 1 hora
);

// Proteger ruta
Route::get('/download/{file}', [FileController::class, 'download'])
    ->middleware('signed')
    ->name('download.file');
```

### 9. Logging and Monitoring Failures

```php
// ❌ MALO: Sin logs
public function deleteUser($userId) {
    User::find($userId)->delete();  // ❌ Sin auditoría
}

// ✅ BIEN: Logging estructurado
class AuditService {
    public function log(string $action, array $data): void {
        Log::info('Audit: ' . $action, [
            'user_id' => auth()->id(),
            'user_email' => auth()->user()?->email,
            'action' => $action,
            'data' => $data,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'timestamp' => now(),
        ]);
    }
}

public function deleteUser($userId) {
    $user = User::findOrFail($userId);
    
    AuditService::log('user.delete', [
        'user_id' => $user->id,
        'user_email' => $user->email,
    ]);
    
    $user->delete();
}

// ✅ MEJOR: Usar Activity Log package
use Spatie\Activitylog\Traits\LogsActivity;

class User extends Model {
    use LogsActivity;
    
    protected static $logAttributes = ['name', 'email'];
    protected static $logOnlyDirty = true;
}

// Registra automáticamente cambios
$user->update(['name' => 'John']); 
// Crea log: "name changed from Jane to John"
```

### 10. SSRF (Server-Side Request Forgery)

```php
// ❌ VULNERABLE: Permitir cualquier URL
class WebhookController extends Controller {
    public function create(Request $request) {
        $webhook = Webhook::create([
            'url' => request('url'),  // ❌ Usuario controla URL
        ]);
    }
}
// Ataque: URL=http://localhost:8080/admin (acceso interno)

// ✅ SEGURO: Validar URL
request()->validate([
    'url' => 'required|url|not_regex:/^http:\/\/(localhost|127\.|10\.|172\.|192\.168\.)/',
]);

// ✅ MEJOR: Whitelist de dominios
$allowedDomains = config('webhooks.allowed_domains');
if (!in_array(parse_url($url, PHP_URL_HOST), $allowedDomains)) {
    abort(422, 'Domain not allowed');
}

// ✅ O: Use tabla de webhooks pre-registrados
$webhook = Webhook::where('id', request('webhook_id'))
    ->where('user_id', auth()->id())
    ->firstOrFail();
```

---

## 🔐 AUTENTICACIÓN AVANZADA

### 2FA (Two-Factor Authentication)

```php
// Usar package: Spatie Two-Factor
composer require spatie/laravel-two-factor-authentication

// Model
class User extends Authenticatable {
    use TwoFactorAuthenticatable;
}

// Controller
class TwoFactorController extends Controller {
    public function enable() {
        auth()->user()->generateTwoFactorAuthSecret();
        
        return response()->json([
            'qr_code' => auth()->user()->twoFactorQrCodeSvg(),
            'secret' => auth()->user()->two_factor_secret,
        ]);
    }
    
    public function confirm(Request $request) {
        request()->validate([
            'code' => 'required|numeric|digits:6',
        ]);
        
        if (!auth()->user()->verifyTwoFactorCode($request->code)) {
            return response()->json(['error' => 'Invalid code'], 422);
        }
        
        auth()->user()->confirmTwoFactorAuthentication();
        
        return response()->json(['message' => '2FA enabled']);
    }
}

// Verificar en login
if (auth()->attempt($credentials)) {
    if (auth()->user()->two_factor_confirmed_at) {
        // Redirigir a verificación 2FA
        return redirect('/2fa/verify');
    }
}
```

### OAuth2 (SSO)

```php
// Usar Laravel Passport o Socialite
composer require laravel/socialite

// Config
'google' => [
    'client_id' => env('GOOGLE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_CLIENT_SECRET'),
    'redirect' => env('APP_URL') . '/auth/callback/google',
],

// Controller
class OAuthController extends Controller {
    public function redirect(string $provider) {
        return Socialite::driver($provider)->redirect();
    }
    
    public function callback(string $provider) {
        $oauthUser = Socialite::driver($provider)->user();
        
        $user = User::firstOrCreate(
            ['email' => $oauthUser->getEmail()],
            [
                'name' => $oauthUser->getName(),
                'email_verified_at' => now(),
                'oauth_provider' => $provider,
                'oauth_id' => $oauthUser->getId(),
            ]
        );
        
        auth()->login($user);
        
        return redirect('/dashboard');
    }
}
```

---

## 👥 AUTORIZACIÓN (Roles & Permissions)

### Spatie Permission Package

```php
composer require spatie/laravel-permission

// Model
class User extends Authenticatable {
    use HasRoles;
}

// Crear roles y permisos
$adminRole = Role::create(['name' => 'admin']);
$editPostsPermission = Permission::create(['name' => 'edit posts']);

// Asignar
$user->assignRole('admin');
$user->givePermissionTo('edit posts');
$role->givePermissionTo('edit posts');

// Verificar
if (auth()->user()->hasRole('admin')) {}
if (auth()->user()->hasPermissionTo('edit posts')) {}

// En rutas
Route::middleware('role:admin')->group(function () {
    Route::delete('/users/{user}', [UserController::class, 'destroy']);
});

Route::middleware('permission:edit posts')->group(function () {
    Route::post('/posts/{post}', [PostController::class, 'update']);
});

// Policies (granular)
class PostPolicy {
    public function edit(User $user, Post $post): bool {
        return $user->id === $post->author_id;
    }
    
    public function delete(User $user, Post $post): bool {
        return $user->hasRole('admin') || $user->id === $post->author_id;
    }
}

// Usar
if ($user->cannot('edit', $post)) {
    abort(403);
}

$this->authorize('edit', $post);  // En controlador
```

---

## 🔒 ENCRIPTACIÓN

### Datos Sensibles

```php
// ❌ MALO: Guardar datos sensibles sin encriptar
$user->ssn = '123-45-6789';  // SSN visible en DB
$user->save();

// ✅ BIEN: Encriptar con Laravel
class User extends Model {
    protected $encrypted = [
        'ssn',
        'passport_number',
    ];
}

// O con casts
class User extends Model {
    protected $casts = [
        'ssn' => 'encrypted',
        'passport_number' => 'encrypted',
    ];
}

// Encripción manual
$encrypted = Crypt::encryptString('secret');
$decrypted = Crypt::decryptString($encrypted);

// Usar APP_KEY para encripción
// En .env: APP_KEY=base64:...
// Generar: php artisan key:generate

// ❌ CUIDADO: Si cambias APP_KEY, no puedes desencriptar datos antiguos
// Necesitas migración para re-encriptar con clave nueva
```

### Hashing (Contraseñas, Tokens)

```php
// Contraseñas: SIEMPRE hash, nunca desencriptar
$hashed = Hash::make('password');
if (Hash::check('password', $hashed)) {}

// API Tokens: Hash para almacenar, plain solo en creación
$plainToken = Str::random(60);
$user->api_tokens()->create([
    'token' => hash('sha256', $plainToken),
    'name' => 'App Token',
]);

// Retornar solo una vez al usuario
return response()->json(['token' => $plainToken]);
```

---

## ⏱️ RATE LIMITING

```php
// En rutas
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/login', [LoginController::class, 'login']);
});

// Custom rate limits
// En RouteServiceProvider
RateLimiter::for('login', function (Request $request) {
    return Limit::perMinute(5)  // 5 intentos por minuto
        ->by($request->email ?: $request->ip());
});

// Aplicar
Route::post('/login', [LoginController::class, 'login'])
    ->middleware('throttle:login');

// Verificar límite superado (API)
header('X-RateLimit-Remaining: 4');
header('X-RateLimit-Reset: 1234567890');
```

---

## 📁 SEGURIDAD EN FILES

```php
// ❌ VULNERABLE: Cargar cualquier archivo
$file = request()->file('document');
$file->move('uploads', $file->getClientOriginalName());

// ✅ SEGURO: Validar y sanitizar
request()->validate([
    'document' => 'required|file|mimes:pdf,doc,docx|max:10240',  // 10MB
]);

$file = request()->file('document');
$filename = Str::uuid() . '.pdf';  // Nombre generado
$path = $file->storeAs('documents', $filename, 'private');

// Acceso controlado
Route::get('/documents/{id}/download', function ($id) {
    $document = Document::findOrFail($id);
    $this->authorize('download', $document);
    
    return Storage::disk('private')->download($document->path);
});

// ✅ MEJOR: Almacenar fuera de web public
// config/filesystems.php
'disks' => [
    'private' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'visibility' => 'private',
    ],
]

// ❌ NUNCA permitir ejecución de scripts en uploads
// .htaccess en uploads/
<FilesMatch "\.(php|php3|php4|php5|phtml|phps)$">
    Deny from all
</FilesMatch>

// O en nginx.conf
location /uploads {
    location ~ \.php$ {
        deny all;
    }
}
```

---

## 📜 COMPLIANCE (GDPR, CCPA)

```php
// GDPR: Derecho al olvido
class User extends Model {
    use SoftDeletes;  // No borrar, solo marcar
}

// Anónimizar en lugar de borrar (mejor para auditoría)
public function anonymize() {
    $this->update([
        'name' => 'Deleted User',
        'email' => 'deleted-' . Str::uuid() . '@deleted.local',
        'phone' => null,
        'address' => null,
    ]);
}

// CCPA: Exportar datos del usuario
public function export() {
    $user = auth()->user();
    
    return response()->json([
        'user' => $user,
        'orders' => $user->orders,
        'payments' => $user->payments,
        'logs' => activity()
            ->where('causer_id', $user->id)
            ->get(),
    ]);
}

// Política de privacidad y cookies
// Usar package: Spatie Privacy
composer require spatie/laravel-cookie-consent
```

---

## 🧪 TESTING DE SEGURIDAD

```php
// Test SQL Injection
public function testSqlInjectionProtection() {
    $response = $this->get('/users?id=1 OR 1=1');
    $this->assertCount(1, $response->json());  // Solo 1, no todos
}

// Test CSRF
public function testCsrfProtection() {
    $response = $this->post('/orders', [
        // Sin token CSRF
    ]);
    
    $this->assertEquals(419, $response->status());  // Token mismatch
}

// Test Authentication
public function testUnauthorizedAccess() {
    $response = $this->get('/admin/dashboard');
    $this->assertRedirect('/login');
}

// Test Authorization
public function testForbiddenAction() {
    $user = User::factory()->create();
    $post = Post::factory()->create(['author_id' => 999]);
    
    $this->actingAs($user)
        ->delete("/posts/{$post->id}")
        ->assertForbidden();
}

// Test Encryption
public function testEncryptionDecryption() {
    $plaintext = 'secret data';
    $encrypted = Crypt::encryptString($plaintext);
    $decrypted = Crypt::decryptString($encrypted);
    
    $this->assertEquals($plaintext, $decrypted);
}
```

---

## ✅ SECURITY CHECKLIST

- [ ] ¿APP_DEBUG=false en producción?
- [ ] ¿APP_KEY generada y segura?
- [ ] ¿.env en .gitignore?
- [ ] ¿Todas las queries parametrizadas?
- [ ] ¿CSRF token en formularios?
- [ ] ¿Contraseñas hasheadas (nunca plaintext)?
- [ ] ¿2FA implementado?
- [ ] ¿Roles y permisos definidos?
- [ ] ¿Rate limiting en login/API?
- [ ] ¿Auditoría (Activity Log)?
- [ ] ¿HTTPS en producción?
- [ ] ¿Headers de seguridad?
- [ ] ¿CORS configurado correctamente?

---

## 🚀 HEADERS DE SEGURIDAD

```php
// Middleware
class SecurityHeaders {
    public function handle($request, $next) {
        return $next($request)
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('X-Frame-Options', 'DENY')
            ->header('X-XSS-Protection', '1; mode=block')
            ->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
            ->header('Content-Security-Policy', "default-src 'self'");
    }
}

// Registrar en kernel
protected $middlewareGroups = [
    'web' => [
        // ...
        SecurityHeaders::class,
    ],
];
```

---

## 📚 REFERENCIAS

- **OWASP Top 10**: owasp.org/Top10
- **Laravel Security**: laravel.com/docs/security
- **Spatie Packages**: spatie.be
- **Hacksplaining**: hacksplaining.com

