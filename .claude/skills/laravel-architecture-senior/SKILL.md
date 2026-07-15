---
name: laravel-architecture-senior
description: Expert Laravel architecture and advanced patterns for senior developers. Use this skill when designing scalable applications, implementing design patterns (Service Layer, Repository, Factory), optimizing performance with caching and eager loading, building complex migrations, handling complex relationships, creating custom packages, or making architectural decisions. Trigger on "Laravel architecture", "design pattern", "Service layer", "Repository pattern", "N+1 queries", "Laravel optimization", or advanced architectural questions.
---

# Laravel Architecture - Nivel Senior

Skill para dominar Laravel a nivel enterprise: patrones avanzados, optimización, y decisiones arquitectónicas.

## 🎯 Cuándo Usar Este Skill

- ✅ Arquitectura escalable (Service Layer, Repository, Factory)
- ✅ Optimización de queries (N+1, eager loading, indexes)
- ✅ Patrones de diseño (Observer, Strategy, Decorator)
- ✅ Custom packages y extensiones
- ✅ Migrations complejas y reversibles
- ✅ Relaciones complejas (Many-to-Many, Polymorphic)
- ✅ Event-Driven Architecture
- ✅ Caching strategies (Redis, memcached)
- ✅ Job queues y task scheduling

---

## 📐 ARQUITECTURA RECOMENDADA

### Estructura de Carpetas (Laravel 11+)

```
app/
├── Models/                     # Eloquent Models (sin lógica)
│   ├── User.php
│   ├── Order.php
│   └── Product.php
│
├── Services/                   # Lógica de negocio (CORE)
│   ├── OrderService.php        # Manejo de órdenes
│   ├── PaymentService.php      # Pagos (interfaz con Stripe, etc)
│   ├── NotificationService.php # Email, SMS, etc
│   └── InventoryService.php    # Gestión de inventario
│
├── Repositories/               # Acceso a datos
│   ├── Contracts/
│   │   └── OrderRepository.php (Interface)
│   └── Eloquent/
│       └── EloquentOrderRepository.php
│
├── Http/
│   ├── Controllers/            # <300 líneas, sin lógica compleja
│   │   ├── Api/
│   │   │   └── OrderController.php
│   │   └── Web/
│   │       └── OrderController.php
│   ├── Requests/               # Validación centralizada
│   │   ├── StoreOrderRequest.php
│   │   └── UpdateOrderRequest.php
│   ├── Resources/              # API responses (transformar)
│   │   └── OrderResource.php
│   └── Middleware/
│       ├── CheckPermission.php
│       └── LogApiCalls.php
│
├── Events/                     # Event-Driven
│   └── OrderCreated.php
│
├── Listeners/                  # Reacciones a eventos
│   └── SendOrderConfirmation.php
│
├── Jobs/                       # Queue jobs (async)
│   ├── ProcessPayment.php
│   └── SendEmailNotification.php
│
├── Exceptions/                 # Custom exceptions
│   ├── OrderNotFoundException.php
│   └── InsufficientInventory.php
│
├── Rules/                      # Validación custom
│   └── ValidOrderStatus.php
│
├── Traits/                     # Comportamientos reutilizables
│   ├── HasTimestamps.php
│   └── Loggable.php
│
├── Casts/                      # Transformación de atributos
│   └── MoneyCast.php
│
└── Enums/                      # Enumeraciones (PHP 8.1+)
    └── OrderStatus.php

database/
├── migrations/                 # Reversibles, con índices
│   └── 2024_01_15_create_orders_table.php
├── seeders/                    # Datos de prueba
│   └── OrderSeeder.php
└── factories/                  # Factories para tests
    └── OrderFactory.php

routes/
├── api.php                     # Rutas API (versionadas)
├── web.php                     # Rutas Web
└── admin.php                   # Rutas Admin (protegidas)

tests/
├── Unit/                       # Tests unitarios
│   └── Services/OrderServiceTest.php
├── Feature/                    # Tests integrales
│   └── Http/Controllers/OrderControllerTest.php
└── TestCase.php                # Base con helpers
```

---

## 🏗️ PATRONES DE DISEÑO

### 1. Service Layer Pattern (RECOMENDADO)

```php
// ❌ MAL: Lógica en controlador
class OrderController extends Controller {
    public function store(StoreOrderRequest $request) {
        $order = Order::create($request->validated());
        $order->status = 'pending';
        
        // Lógica de pago (no debe estar aquí)
        $payment = Stripe::charge($request->amount);
        $order->payment_id = $payment->id;
        
        // Notificación (no debe estar aquí)
        Mail::send(new OrderConfirmation($order));
        
        $order->save();
        return response()->json($order);
    }
}

// ✅ BIEN: Service Layer
class OrderService {
    public function __construct(
        private PaymentService $paymentService,
        private NotificationService $notificationService,
        private InventoryService $inventoryService
    ) {}
    
    public function createOrder(array $data): Order {
        DB::beginTransaction();
        
        try {
            // 1. Crear orden
            $order = Order::create($data);
            
            // 2. Procesar pago
            $payment = $this->paymentService->charge(
                $order->customer_id,
                $order->total
            );
            $order->payment_id = $payment->id;
            
            // 3. Actualizar inventario
            $this->inventoryService->decreaseStock(
                $order->items
            );
            
            // 4. Notificar
            $this->notificationService->orderCreated($order);
            
            $order->save();
            DB::commit();
            
            return $order;
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}

// Controlador limpio
class OrderController extends Controller {
    public function store(
        StoreOrderRequest $request,
        OrderService $orderService
    ) {
        $order = $orderService->createOrder($request->validated());
        return new OrderResource($order);
    }
}
```

### 2. Repository Pattern

```php
// Interface (contrato)
interface OrderRepository {
    public function findById(int $id): ?Order;
    public function findByCustomer(int $customerId): Collection;
    public function create(array $data): Order;
    public function update(Order $order, array $data): Order;
    public function delete(Order $order): bool;
}

// Implementación
class EloquentOrderRepository implements OrderRepository {
    public function findById(int $id): ?Order {
        return Order::with([
            'items',
            'customer',
            'payment'
        ])->find($id);
    }
    
    public function findByCustomer(int $customerId): Collection {
        return Order::where('customer_id', $customerId)
            ->with('items')
            ->latest()
            ->paginate();
    }
    
    public function create(array $data): Order {
        return Order::create($data);
    }
    
    public function update(Order $order, array $data): Order {
        $order->update($data);
        return $order->refresh();
    }
    
    public function delete(Order $order): bool {
        return $order->delete();
    }
}

// Binding en AppServiceProvider
public function register(): void {
    $this->app->bind(OrderRepository::class, EloquentOrderRepository::class);
}

// Uso en Service
class OrderService {
    public function __construct(
        private OrderRepository $repository
    ) {}
    
    public function getOrder(int $id): Order {
        return $this->repository->findById($id);
    }
}
```

### 3. Observer Pattern (Eventos automáticos)

```php
// Evento
class OrderCreated {
    public function __construct(
        public Order $order
    ) {}
}

// Listeners
class SendOrderConfirmation {
    public function handle(OrderCreated $event): void {
        Mail::send(new OrderConfirmationMail($event->order));
    }
}

class LogOrderCreation {
    public function handle(OrderCreated $event): void {
        Log::info('Order created', [
            'order_id' => $event->order->id,
            'customer_id' => $event->order->customer_id,
            'amount' => $event->order->total,
        ]);
    }
}

// Registrar en EventServiceProvider
protected $listen = [
    OrderCreated::class => [
        SendOrderConfirmation::class,
        LogOrderCreation::class,
    ],
];

// Disparar evento
event(new OrderCreated($order));
```

---

## 🔧 OPTIMIZACIÓN DE QUERIES

### N+1 Query Problem

```php
// ❌ PROBLEMA: 1 + N queries
$orders = Order::all();
foreach ($orders as $order) {
    echo $order->customer->name; // Query por cada orden
}
// Total: 1 (órdenes) + N (clientes) = N+1

// ✅ SOLUCIÓN: Eager Loading
$orders = Order::with('customer')->get();
foreach ($orders as $order) {
    echo $order->customer->name; // Sin queries adicionales
}
// Total: 2 queries

// ✅ MEJOR: Con relaciones complejas
$orders = Order::with([
    'customer',
    'items.product',
    'payment',
    'shippingAddress'
])->get();

// ✅ AVANZADO: Con constrain (filtrar relación)
$orders = Order::with([
    'items' => fn($query) => $query->where('status', 'active'),
    'customer' => fn($query) => $query->select('id', 'name', 'email')
])->get();
```

### Índices Efectivos

```php
// Migration
Schema::create('orders', function (Blueprint $table) {
    $table->id();
    $table->foreignId('customer_id')->constrained();
    $table->foreignId('payment_id')->nullable()->constrained();
    $table->enum('status', ['pending', 'completed', 'cancelled'])->default('pending');
    $table->decimal('total', 10, 2);
    $table->timestamps();
    
    // Índices para queries frecuentes
    $table->index('customer_id');                      // WHERE customer_id = ?
    $table->index('status');                            // WHERE status = ?
    $table->index(['customer_id', 'status']);          // WHERE customer_id AND status
    $table->index('created_at');                        // ORDER BY created_at
    
    // Índice único
    $table->unique('order_number');
});

// Validar indices con EXPLAIN
$orders = Order::where('customer_id', 1)
    ->where('status', 'pending')
    ->toSql();
// Debería usar índice compuesto

// Índice en Soft Deletes (IMPORTANTE)
$table->softDeletes();
$table->index('deleted_at');  // Para WHERE deleted_at IS NULL
```

### Caching Inteligente

```php
// Caché simple
$customers = Cache::remember('customers.active', 3600, function () {
    return Customer::where('active', true)->get();
});

// Invalidar caché cuando cambian datos
class OrderService {
    public function updateOrder(Order $order, array $data): Order {
        $order->update($data);
        
        // Invalidar caché relacionado
        Cache::forget('orders.customer.' . $order->customer_id);
        Cache::forget('customers.spending');
        
        return $order;
    }
}

// Etiquetas de caché (invalidar grupos)
Cache::tags(['orders', 'customer:' . $customerId])->put(
    'orders.customer.' . $customerId,
    $orders,
    3600
);

// Invalidar todos los órdenes de un cliente
Cache::tags(['customer:' . $customerId])->flush();
```

---

## 🗄️ MIGRACIONES PROFESIONALES

### Estructura Robusta

```php
// Migration reversible con índices
class CreateOrdersTable extends Migration {
    public function up(): void {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            
            // Foreign keys
            $table->foreignId('customer_id')
                ->constrained('customers')
                ->cascadeOnDelete();
            
            $table->foreignId('status_id')
                ->constrained('order_statuses')
                ->restrictOnDelete();  // No borrar status si hay órdenes
            
            // Columnas
            $table->string('order_number')->unique();
            $table->decimal('subtotal', 10, 2);
            $table->decimal('tax', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            
            // JSON (flexible)
            $table->json('metadata')->nullable();
            
            // Timestamps
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Índices (performance)
            $table->index('customer_id');
            $table->index('status_id');
            $table->index('created_at');
            $table->index(['customer_id', 'created_at']);
            
            // Constraint personalizado
            $table->check('total >= subtotal');
        });
    }
    
    public function down(): void {
        Schema::dropIfExists('orders');
    }
}

// Agregar columna con índice
class AddUuidToUsersTable extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->after('id')->unique();
            $table->index('uuid');
        });
    }
    
    public function down(): void {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['uuid']);
            $table->dropColumn('uuid');
        });
    }
}
```

---

## 🔄 RELACIONES COMPLEJAS

### Many-to-Many con Pivot Data

```php
// Modelo
class User extends Model {
    public function roles() {
        return $this->belongsToMany(Role::class, 'role_user')
            ->withPivot('assigned_at', 'assigned_by')
            ->withTimestamps();
    }
}

// Usar
$user->roles()->attach($roleId, ['assigned_by' => auth()->id()]);
$user->roles()->detach($roleId);
$user->roles()->sync([1, 2, 3]);  // Reemplazar todos

// Acceder pivot data
foreach ($user->roles as $role) {
    echo $role->pivot->assigned_at;
}
```

### Polimórficas (1 a muchos genérico)

```php
// Tabla comentarios para múltiples modelos
class Comment extends Model {
    public function commentable() {
        return $this->morphTo();  // Dinámico
    }
}

class Post extends Model {
    public function comments() {
        return $this->morphMany(Comment::class, 'commentable');
    }
}

class Video extends Model {
    public function comments() {
        return $this->morphMany(Comment::class, 'commentable');
    }
}

// Usar
$post->comments()->create(['text' => 'Great!']);
$video->comments()->create(['text' => 'Awesome!']);
```

---

## 📋 VALIDACIÓN CENTRALIZADA

### Form Requests Profesionales

```php
class StoreOrderRequest extends FormRequest {
    public function authorize(): bool {
        return auth()->check();
    }
    
    public function rules(): array {
        return [
            'customer_id' => 'required|exists:customers,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1|max:100',
            'items.*.price' => 'required|numeric|min:0',
            'coupon_code' => 'nullable|exists:coupons,code',
            'email' => 'required|email',
            'phone' => 'required|phone:CO',  // Package: Laravel Phone
        ];
    }
    
    public function messages(): array {
        return [
            'customer_id.required' => 'El cliente es requerido',
            'items.required' => 'Debe tener al menos un producto',
            'items.*.quantity.max' => 'Máximo 100 unidades por producto',
            'phone.phone' => 'Número de teléfono inválido',
        ];
    }
    
    public function withValidator($validator) {
        $validator->after(function ($validator) {
            // Validación custom
            if ($this->hasBlacklist()) {
                $validator->errors()->add('customer_id', 'Cliente en lista negra');
            }
        });
    }
    
    private function hasBlacklist(): bool {
        return Blacklist::where('email', $this->email)->exists();
    }
}

// Controlador
class OrderController extends Controller {
    public function store(StoreOrderRequest $request) {
        // $request->validated() ya está limpio y validado
        $order = $this->orderService->create($request->validated());
        return new OrderResource($order);
    }
}
```

---

## ✅ CHECKLIST ARQUITECTURA

- [ ] ¿Controladores <300 líneas sin lógica?
- [ ] ¿Service Layer para lógica de negocio?
- [ ] ¿Repository Pattern para acceso a datos?
- [ ] ¿Form Requests para toda validación?
- [ ] ¿Resources para transformar respuestas?
- [ ] ¿Migrations reversibles con índices?
- [ ] ¿N+1 queries evitadas con eager loading?
- [ ] ¿Caching en datos estáticos?
- [ ] ¿Tests para servicios críticos?
- [ ] ¿Documentación de API?

---

## 🚀 MEJORES PRÁCTICAS

```
CONTROLADORES:
├─ Máximo 300 líneas
├─ Solo HTTP logic
├─ Delegar a Services
└─ Retornar Resources

SERVICES:
├─ Lógica de negocio
├─ Transacciones
├─ Inyección de dependencias
└─ Reutilizable

MODELS:
├─ Solo relaciones
├─ Scopes útiles
├─ Casts correctos
└─ Sin métodos de lógica

MIGRATIONS:
├─ Reversibles
├─ Índices en FKs
├─ Tipos específicos
└─ Versionadas
```

---

## 📚 REFERENCIAS

- **Laravel Docs**: laravel.com/docs
- **Design Patterns**: refactoring.guru
- **SOLID Principles**: Robert C. Martin
- **Clean Code**: "Clean Code" book

