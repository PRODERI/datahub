---
name: laravel-testing-quality
description: Expert testing and code quality for Laravel applications. Use this skill when writing unit tests, feature tests, integration tests, implementing continuous integration, using Pest PHP, static analysis with PHPStan, code coverage, test-driven development (TDD), mocking and stubbing, or ensuring code quality standards. Trigger on "testing", "PHPUnit", "Pest", "test coverage", "TDD", "PHPStan", "static analysis", or quality assurance questions.
---

# Testing y Calidad de Código - Laravel

Skill para dominar testing: PHPUnit, Pest, coverage, y static analysis.

## 🎯 Cuándo Usar Este Skill

- ✅ Escribir tests unitarios
- ✅ Tests feature/integración
- ✅ Test-Driven Development (TDD)
- ✅ Mocking y stubbing
- ✅ Cobertura de código
- ✅ Pest PHP framework
- ✅ Static analysis (PHPStan)
- ✅ Code coverage reporting
- ✅ Continuous Integration (CI)
- ✅ Performance testing

---

## 🧪 TESTING FUNDAMENTALS

### Estructura

```
tests/
├── Unit/                          # Tests aislados
│   ├── Services/OrderServiceTest.php
│   ├── Models/UserTest.php
│   └── Helpers/PriceHelperTest.php
│
├── Feature/                       # Tests integrales (DB, HTTP)
│   ├── Http/
│   │   ├── Controllers/OrderControllerTest.php
│   │   └── Middleware/CheckPermissionTest.php
│   ├── Console/
│   │   └── Commands/ProcessPaymentsTest.php
│   └── Services/PaymentServiceTest.php
│
├── Integration/                   # Tests de integración (APIs externas)
│   └── StripePaymentTest.php
│
└── Pest.php                       # Configuración global
```

### Test Básico (PHPUnit)

```php
use Tests\TestCase;
use App\Models\Order;

class OrderTest extends TestCase {
    // Setup se ejecuta antes de cada test
    public function setUp(): void {
        parent::setUp();
        // Setup compartido
    }
    
    // Test simple
    public function test_order_has_items(): void {
        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => 1,
            'quantity' => 2,
            'price' => 100,
        ]);
        
        $this->assertTrue($order->items()->exists());
        $this->assertEquals(1, $order->items()->count());
    }
    
    // Test con aserciones
    public function test_order_total_calculation(): void {
        $order = Order::factory()
            ->has(OrderItem::factory()->count(3))
            ->create();
        
        $expected = $order->items()->sum(DB::raw('quantity * price'));
        
        $this->assertEquals($expected, $order->calculateTotal());
    }
    
    // Test de excepción
    public function test_cannot_delete_paid_order(): void {
        $order = Order::factory()->create(['status' => 'paid']);
        
        $this->expectException(CannotDeletePaidOrder::class);
        $order->delete();
    }
    
    // Cleanup
    public function tearDown(): void {
        parent::tearDown();
    }
}
```

---

## 🧩 PEST PHP (Moderno y Fluido)

### Setup

```bash
composer require pestphp/pest --dev --with-all-dependencies
php artisan pest:install
```

### Tests con Pest

```php
// tests/Feature/OrderTest.php
use App\Models\Order;
use App\Models\User;

describe('Order', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->order = Order::factory()->create(['user_id' => $this->user->id]);
    });
    
    test('user can view their order', function () {
        $this->actingAs($this->user)
            ->get("/orders/{$this->order->id}")
            ->assertOk()
            ->assertSee($this->order->total);
    });
    
    test('user cannot view others order', function () {
        $otherUser = User::factory()->create();
        
        $this->actingAs($otherUser)
            ->get("/orders/{$this->order->id}")
            ->assertForbidden();
    });
    
    test('order total is calculated correctly', function () {
        $this->order->items()->create([
            'product_id' => 1,
            'quantity' => 2,
            'price' => 100,
        ]);
        
        expect($this->order->fresh()->total)->toBe(200);
    });
});

// Expectation helpers
test('can create order', function () {
    $order = Order::factory()->create();
    
    expect($order)->toBeInstanceOf(Order::class)
        ->and($order->total)->toBeGreaterThan(0)
        ->and($order->status)->toBe('pending');
});
```

---

## 🔐 TESTING DE SEGURIDAD

### Authentication

```php
describe('Authentication', function () {
    test('cannot access without login', function () {
        $this->get('/admin/dashboard')
            ->assertRedirect('/login');
    });
    
    test('can login with valid credentials', function () {
        $user = User::factory()->create([
            'password' => Hash::make('password123'),
        ]);
        
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])
        ->assertRedirect('/dashboard');
        
        $this->assertAuthenticatedAs($user);
    });
    
    test('cannot login with invalid credentials', function () {
        User::factory()->create();
        
        $this->post('/login', [
            'email' => 'wrong@example.com',
            'password' => 'wrong',
        ])
        ->assertSessionHasErrors('email');
    });
});

// 2FA Testing
test('2fa is required after password login', function () {
    $user = User::factory()
        ->create(['password' => Hash::make('password')])
        ->confirmTwoFactorAuthentication();
    
    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);
    
    $this->assertGuest();  // No autenticado aún
    $this->post('/verify-2fa', [
        'code' => $user->getTwoFactorAuthenticationCode(),
    ]);
    $this->assertAuthenticatedAs($user);
});
```

### Authorization

```php
describe('Authorization', function () {
    test('user can edit own profile', function () {
        $user = User::factory()->create();
        
        $this->actingAs($user)
            ->put("/users/{$user->id}", ['name' => 'New Name'])
            ->assertOk();
    });
    
    test('user cannot edit others profile', function () {
        $user = User::factory()->create();
        $other = User::factory()->create();
        
        $this->actingAs($user)
            ->put("/users/{$other->id}", ['name' => 'Hacked'])
            ->assertForbidden();
    });
    
    test('only admin can delete user', function () {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();
        
        $this->actingAs($user)
            ->delete("/users/{$user->id}")
            ->assertForbidden();
        
        $this->actingAs($admin)
            ->delete("/users/{$user->id}")
            ->assertOk();
    });
});
```

---

## 🎭 MOCKING Y STUBBING

### Mocking de Servicios

```php
use App\Services\PaymentService;
use Mockery\Mock;

test('order completes with mocked payment', function () {
    // Crear mock del servicio de pago
    $paymentMock = Mockery::mock(PaymentService::class);
    
    $paymentMock
        ->shouldReceive('charge')
        ->once()
        ->with(100)
        ->andReturn([
            'id' => 'charge_123',
            'status' => 'succeeded',
        ]);
    
    $this->app->instance(PaymentService::class, $paymentMock);
    
    $order = Order::factory()->create(['total' => 100]);
    $result = app(OrderService::class)->completeOrder($order);
    
    expect($result->status)->toBe('completed');
});
```

### Stubbing de métodos

```php
test('with stubbed database call', function () {
    // Usar factory en lugar de DB real
    $user = User::factory()->create();
    $orders = Order::factory(5)->for($user)->create();
    
    expect($user->orders()->count())->toBe(5);
})->group('database');

// Mocking de llamadas HTTP
test('external api call is mocked', function () {
    Http::fake([
        'api.stripe.com/*' => Http::response(['id' => 'charge_123'], 200),
    ]);
    
    $response = Http::get('https://api.stripe.com/charges');
    
    expect($response->status())->toBe(200);
    expect($response->json('id'))->toBe('charge_123');
});
```

---

## 📊 COBERTURA Y REPORTE

### Configuración

```bash
# Ejecutar tests con cobertura
php artisan test --coverage

# Con mínimo requerido
php artisan test --coverage --min=80

# Generar reporte HTML
php artisan test --coverage --coverage-html=coverage
```

### phpunit.xml

```xml
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/9.5/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true">
    <testsuites>
        <testsuite name="Unit">
            <directory suffix="Test.php">./tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory suffix="Test.php">./tests/Feature</directory>
        </testsuite>
    </testsuites>
    
    <coverage processUncoveredFiles="true">
        <include>
            <directory suffix=".php">./app</directory>
        </include>
        <exclude>
            <directory>./app/Filament</directory>
            <directory>./app/Exceptions</directory>
        </exclude>
        <report>
            <html outputDirectory="coverage"/>
            <clover outputFile="coverage.xml"/>
        </report>
    </coverage>
    
    <php>
        <ini name="display_errors" value="1"/>
        <ini name="error_reporting" value="-1"/>
        <env name="APP_ENV" value="testing"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="QUEUE_DRIVER" value="sync"/>
    </php>
</phpunit>
```

---

## 🔍 STATIC ANALYSIS (PHPStan)

### Setup

```bash
composer require --dev phpstan/phpstan
composer require --dev phpstan/phpstan-laravel
```

### phpstan.neon

```yaml
parameters:
    level: 8  # 0-9, máximo es 9
    paths:
        - app
        - config
        - routes
    excludePaths:
        - app/Filament
    ignoreErrors:
        - identifier: missingType.iterableValue
        - message: '#Parameter \#1 \$path of method#'

rules:
    - PHPStan\Rules\DisallowedCallsRule
    - PHPStan\Rules\NullsafePropertyAccessRule
```

### Ejecutar

```bash
php vendor/bin/phpstan analyse app
php vendor/bin/phpstan analyse --level 9 app
```

### Errores Comunes Detectados

```php
// ❌ Variable no inicializada
$email = null;
if ($user) {
    $email = $user->email;
}
echo $email->toLowerCase();  // PHPStan: Null access

// ❌ Tipo incorrecto
function getPrice(string $id): int {
    return Product::find($id)->price;  // Debería ser float
}

// ❌ Método inexistente
$user->unknownMethod();  // PHPStan: Call to undefined method

// ✅ CORRECTO
class Product {
    public function getPrice(): float {
        return $this->price;
    }
}
```

---

## 🚀 CONTINUOUS INTEGRATION (CI)

### GitHub Actions

```yaml
# .github/workflows/tests.yml
name: Tests

on: [push, pull_request]

jobs:
    test:
        runs-on: ubuntu-latest
        
        services:
            mysql:
                image: mysql:8.0
                env:
                    MYSQL_DATABASE: testing
                    MYSQL_ROOT_PASSWORD: password
                options: >-
                    --health-cmd="mysqladmin ping"
                    --health-interval=10s
                    --health-timeout=5s
                    --health-retries=5
                ports:
                    - 3306:3306
        
        strategy:
            matrix:
                php-version: ['8.2', '8.3']
        
        steps:
            - uses: actions/checkout@v3
            
            - uses: shivammathur/setup-php@v2
              with:
                  php-version: ${{ matrix.php-version }}
                  extensions: dom, curl, libxml, mbstring, zip
                  tools: composer:v2
            
            - name: Install dependencies
              run: composer install
            
            - name: Create database
              run: |
                  mysql -h 127.0.0.1 -u root -ppassword -e "CREATE DATABASE testing;"
            
            - name: Run tests
              env:
                  DB_HOST: 127.0.0.1
                  DB_DATABASE: testing
                  DB_USERNAME: root
                  DB_PASSWORD: password
              run: php artisan test
            
            - name: PHPStan
              run: php vendor/bin/phpstan analyse
```

---

## 📝 TDD (Test-Driven Development)

### Ciclo Red-Green-Refactor

```php
// 1. RED: Escribir test que falla
test('can calculate order discount', function () {
    $order = Order::factory()->create(['subtotal' => 1000]);
    $discount = $order->calculateDiscount(0.10);  // 10%
    
    expect($discount)->toBe(100);
});

// 2. GREEN: Implementación mínima
class Order extends Model {
    public function calculateDiscount(float $percentage): float {
        return $this->subtotal * $percentage;
    }
}

// 3. REFACTOR: Mejorar código
class Order extends Model {
    public function applyDiscount(float $percentage): void {
        $discount = $this->calculateDiscount($percentage);
        $this->subtotal -= $discount;
        $this->save();
    }
    
    private function calculateDiscount(float $percentage): float {
        return $this->subtotal * $percentage;
    }
}

// Ajustar test si es necesario
test('can apply order discount', function () {
    $order = Order::factory()->create(['subtotal' => 1000]);
    $order->applyDiscount(0.10);
    
    expect($order->fresh()->subtotal)->toBe(900);
});
```

---

## ✅ TESTING CHECKLIST

- [ ] ¿Tests para lógica crítica (Services)?
- [ ] ¿Tests de autorización?
- [ ] ¿Tests de validación?
- [ ] ¿Cobertura >80%?
- [ ] ¿Tests de API endpoints?
- [ ] ¿Mocking de servicios externos?
- [ ] ¿PHPStan level 8+?
- [ ] ¿CI en GitHub Actions?
- [ ] ¿Tests de performance?
- [ ] ¿Documentación de tests?

---

## 📚 REFERENCIAS

- **PHPUnit**: phpunit.de
- **Pest**: pestphp.com
- **PHPStan**: phpstan.org
- **Laravel Testing**: laravel.com/docs/testing

