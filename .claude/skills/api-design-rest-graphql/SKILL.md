---
name: api-design-rest-graphql
description: Expert API design for REST and GraphQL. Use this skill when designing RESTful APIs, implementing GraphQL, versioning APIs, implementing pagination and filtering, designing for scalability, API documentation (OpenAPI, Swagger), error handling standards, rate limiting design, caching strategies, HATEOAS, API testing, and comparing REST vs GraphQL trade-offs. Trigger on "API design", "REST API", "GraphQL", "API versioning", "pagination", "filtering", "API documentation", "API testing", or API architecture questions.
---

# API Design - REST y GraphQL

Skill para dominar diseño profesional de APIs: patrones, mejores prácticas, y escalabilidad.

## 🎯 Cuándo Usar Este Skill

- ✅ Diseñar RESTful APIs profesionales
- ✅ Implementar GraphQL
- ✅ API versioning y evolution
- ✅ Pagination, filtering, sorting
- ✅ Error handling standardizado
- ✅ Rate limiting en APIs
- ✅ Caching strategies (ETag, Cache-Control)
- ✅ API documentation (OpenAPI/Swagger)
- ✅ HATEOAS y API discoverability
- ✅ API testing y monitoring

---

## 🏗️ PRINCIPIOS FUNDAMENTALES

### REST vs GraphQL

```
┌─────────────────────────────────────┐
│ REST (Stateless, Resource-based)    │
├─────────────────────────────────────┤
│ ✅ Simple, cacheado fácil           │
│ ✅ Standards HTTP bien definidos    │
│ ✅ Browser-testeable                │
│ ❌ Over-fetching (muchos datos)     │
│ ❌ Under-fetching (N+1 requests)    │
│ ✅ Para: Public APIs, simples       │
└─────────────────────────────────────┘

┌─────────────────────────────────────┐
│ GraphQL (Query language)            │
├─────────────────────────────────────┤
│ ✅ Exactamente datos que necesitas  │
│ ✅ Single request, sin N+1          │
│ ✅ Fuerte tipado                    │
│ ✅ Self-documenting                 │
│ ❌ Cacheo más complejo              │
│ ❌ Requiere aprendizaje             │
│ ✅ Para: Aplicaciones internas, SPA │
└─────────────────────────────────────┘

DECISIÓN:
├─ REST: APIs públicas, simples, mobile-friendly
├─ GraphQL: Dashboards, aplicaciones complejas
└─ HYBRID: Algunos endpoints REST + GraphQL para queries
```

---

## 📝 REST API PROFESIONAL

### Estructura de URLs

```
✅ BIEN: RESTful resource-oriented
┌────────────────────────────────────┐
│ GET    /api/v1/users               │ Lista
│ POST   /api/v1/users               │ Crear
│ GET    /api/v1/users/{id}          │ Detalles
│ PUT    /api/v1/users/{id}          │ Actualizar
│ PATCH  /api/v1/users/{id}          │ Actualizar parcial
│ DELETE /api/v1/users/{id}          │ Borrar
│
│ Relaciones:
│ GET    /api/v1/users/{id}/orders   │ Órdenes del usuario
│ POST   /api/v1/users/{id}/orders   │ Crear orden para usuario
│ DELETE /api/v1/orders/{id}/items   │ Borrar item de orden
└────────────────────────────────────┘

❌ MALO: Orientado a acciones
├─ GET /api/getUser
├─ POST /api/createOrder
├─ PUT /api/updateProduct
└─ Confuso, no escalable
```

### Respuestas Estandarizadas

```php
// ✅ ÉXITO: 200 OK
{
    "data": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "created_at": "2024-06-10T10:30:00Z"
    },
    "meta": {
        "timestamp": "2024-06-10T10:35:00Z",
        "version": "1.0"
    }
}

// ✅ CREADO: 201 Created
{
    "data": {
        "id": 2,
        "name": "Jane",
        "email": "jane@example.com"
    },
    "meta": {
        "location": "/api/v1/users/2"
    }
}

// ✅ ERROR: 400 Bad Request
{
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Validation failed",
        "details": [
            {
                "field": "email",
                "message": "Must be a valid email"
            },
            {
                "field": "age",
                "message": "Must be >= 18"
            }
        ]
    }
}

// ✅ NO AUTORIZADO: 401 Unauthorized
{
    "error": {
        "code": "UNAUTHORIZED",
        "message": "Missing or invalid authentication token"
    }
}

// ✅ PROHIBIDO: 403 Forbidden
{
    "error": {
        "code": "FORBIDDEN",
        "message": "You don't have permission to access this resource"
    }
}

// ✅ NO ENCONTRADO: 404 Not Found
{
    "error": {
        "code": "NOT_FOUND",
        "message": "User with id 999 not found"
    }
}

// ✅ ERROR INTERNO: 500 Internal Server Error
{
    "error": {
        "code": "INTERNAL_ERROR",
        "message": "An unexpected error occurred",
        "request_id": "req_abc123"  // Para debugging
    }
}
```

### HTTP Status Codes (Correctos)

```
2xx - Success
├─ 200 OK              → GET, PUT, POST (retorna contenido)
├─ 201 Created         → POST (recurso creado)
├─ 204 No Content      → DELETE, PUT (sin body)
└─ 206 Partial Content → Paginated responses

3xx - Redirect
├─ 301 Moved Permanently → Cambio permanente de URL
└─ 304 Not Modified      → Usar caché (ETag)

4xx - Client Error
├─ 400 Bad Request       → Validación fallida
├─ 401 Unauthorized      → Auth requerida
├─ 403 Forbidden         → No autorizado
├─ 404 Not Found         → Recurso no existe
├─ 409 Conflict          → Conflicto (ej: duplicate)
└─ 422 Unprocessable     → Entidad no procesable

5xx - Server Error
├─ 500 Internal Error    → Error del servidor
├─ 502 Bad Gateway       → Problemas upstream
└─ 503 Service Unavailable → Mantenimiento
```

---

## 🔄 PAGINATION, FILTERING, SORTING

### Implementación Profesional

```php
// REQUEST
GET /api/v1/users?
    page=2&
    per_page=20&
    sort=-created_at&
    filter[status]=active&
    filter[role]=admin&
    include=orders,profile

// RESPONSE
{
    "data": [
        {
            "id": 1,
            "name": "John",
            "status": "active",
            "role": "admin",
            "orders": [          // Included via ?include=orders
                { "id": 1, "total": 100 }
            ],
            "profile": {
                "avatar": "..."
            }
        }
    ],
    "meta": {
        "pagination": {
            "total": 1000,        // Total registros
            "per_page": 20,
            "current_page": 2,
            "last_page": 50,
            "from": 21,
            "to": 40
        },
        "timestamp": "2024-06-10T10:35:00Z"
    },
    "links": {
        "first": "/api/v1/users?page=1&per_page=20",
        "last": "/api/v1/users?page=50&per_page=20",
        "prev": "/api/v1/users?page=1&per_page=20",
        "next": "/api/v1/users?page=3&per_page=20"
    }
}
```

### Laravel Implementación

```php
class UserController extends Controller {
    public function index(Request $request) {
        $query = User::query();
        
        // Filtering
        if ($request->has('filter')) {
            foreach ($request->input('filter') as $field => $value) {
                $query->where($field, $value);
            }
        }
        
        // Sorting
        $sort = $request->input('sort', '-created_at');
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $field = ltrim($sort, '-');
        $query->orderBy($field, $direction);
        
        // Eager loading (includes)
        if ($request->has('include')) {
            $relations = explode(',', $request->input('include'));
            $query->with($relations);
        }
        
        // Pagination
        $perPage = $request->input('per_page', 20);
        $paginated = $query->paginate($perPage);
        
        return UserResource::collection($paginated);
    }
}
```

---

## 🔐 VERSIONAMIENTO DE APIs

### Estrategias

```
OPCIÓN 1: URL Path Versioning (Común)
├─ /api/v1/users
├─ /api/v2/users
└─ Ventaja: Claro, separación neta
    Desventaja: URLs más largas

OPCIÓN 2: Header Versioning (Flexible)
├─ GET /api/users + Header: Accept: application/vnd.api+json;version=1
└─ Ventaja: URLs limpias
    Desventaja: Menos visible

OPCIÓN 3: Parameter Versioning (Simple)
├─ /api/users?version=1
└─ Desventaja: Fácil de olvidar

RECOMENDACIÓN: Usar OPCIÓN 1 (URL path)
```

### Ejemplo: Evolución de API

```php
// V1 (Original)
GET /api/v1/users/1
{
    "id": 1,
    "name": "John",
    "email": "john@example.com"
}

// V2 (Agregar campos)
GET /api/v2/users/1
{
    "id": 1,
    "name": "John",
    "email": "john@example.com",
    "phone": "+57 300 123 4567"  // ← NUEVO
}

// V3 (Cambiar estructura)
GET /api/v3/users/1
{
    "id": 1,
    "name": "John",
    "contact": {
        "email": "john@example.com",
        "phone": "+57 300 123 4567"  // ← REORGANIZADO
    }
}

// MANTENER: Soporte a v1 y v2 por mínimo 6-12 meses
// DEPRECAR: /api/v1 después de período de transición
```

---

## 📊 CACHING EN APIs

### Headers HTTP

```http
// Caché pública, 1 hora
Cache-Control: public, max-age=3600

// Caché privada (por usuario), 1 día
Cache-Control: private, max-age=86400

// Sin caché
Cache-Control: no-cache, no-store, must-revalidate

// Revalidar antes de usar
Cache-Control: public, max-age=0, must-revalidate

// ETag (validación)
ETag: "abc123def456"

// Si no cambió, 304 Not Modified
If-None-Match: "abc123def456"
→ Retorna 304 (cliente usa caché)

// Last-Modified
Last-Modified: Mon, 10 Jun 2024 10:00:00 GMT
If-Modified-Since: Mon, 10 Jun 2024 10:00:00 GMT
```

### Laravel Implementación

```php
class UserController extends Controller {
    public function show(User $user) {
        return response()
            ->json(new UserResource($user))
            ->withHeaders([
                'Cache-Control' => 'public, max-age=3600',
                'ETag' => md5($user->updated_at),
            ]);
    }
}

// Middleware para cache simple
class CacheResponse {
    public function handle($request, $next) {
        if ($request->isMethod('get')) {
            return $next($request)
                ->withHeaders([
                    'Cache-Control' => 'public, max-age=300'
                ]);
        }
        return $next($request);
    }
}
```

---

## 🚦 RATE LIMITING

### Estrategias

```
TIPO 1: Per User
├─ 100 requests / minute
├─ Identificado por: API key o auth token
└─ Uso: APIs comerciales

TIPO 2: Per IP
├─ 50 requests / minute
├─ Identificado por: IP address
└─ Uso: APIs públicas

TIPO 3: Per Endpoint
├─ Login: 5 attempts / minute
├─ Create: 10 / minute
├─ Get: 100 / minute
└─ Uso: Protección diferenciada

TIPO 4: Distribuida (Redis)
├─ Token bucket algorithm
├─ Sliding window counter
└─ Uso: Load balancing
```

### Laravel Implementación

```php
// En routes
Route::middleware('throttle:60,1')->group(function () {  // 60/min
    Route::post('/login', [LoginController::class, 'login']);
});

// Custom rate limiter
RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)
        ->by($request->user()?->id ?: $request->ip());
});

// Headers de respuesta
X-RateLimit-Limit: 60
X-RateLimit-Remaining: 59
X-RateLimit-Reset: 1623316800

// Cuando se supera límite: 429 Too Many Requests
{
    "error": {
        "code": "RATE_LIMIT_EXCEEDED",
        "message": "Too many requests",
        "retry_after": 60
    }
}
```

---

## 📖 DOCUMENTACIÓN (OpenAPI/Swagger)

### Especificación OpenAPI

```yaml
openapi: 3.0.0
info:
  title: User API
  version: 1.0.0
  description: API for managing users

servers:
  - url: https://api.example.com
    description: Production

paths:
  /users:
    get:
      summary: List users
      parameters:
        - name: page
          in: query
          schema:
            type: integer
          description: Page number
        - name: per_page
          in: query
          schema:
            type: integer
            default: 20
      responses:
        '200':
          description: Users list
          content:
            application/json:
              schema:
                type: object
                properties:
                  data:
                    type: array
                    items:
                      $ref: '#/components/schemas/User'
                  meta:
                    $ref: '#/components/schemas/Pagination'
        '401':
          $ref: '#/components/responses/Unauthorized'
        '429':
          $ref: '#/components/responses/RateLimitExceeded'
    
    post:
      summary: Create user
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/UserCreate'
      responses:
        '201':
          description: User created
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/User'
        '400':
          $ref: '#/components/responses/ValidationError'

components:
  schemas:
    User:
      type: object
      properties:
        id:
          type: integer
        name:
          type: string
        email:
          type: string
          format: email
        created_at:
          type: string
          format: date-time
    
    UserCreate:
      type: object
      required:
        - name
        - email
      properties:
        name:
          type: string
          minLength: 1
        email:
          type: string
          format: email
```

---

## 🧪 API TESTING

### PHPUnit/Pest

```php
describe('User API', function () {
    test('can list users with pagination', function () {
        User::factory(25)->create();
        
        $response = $this->getJson('/api/v1/users?page=1&per_page=10');
        
        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.pagination.total', 25)
            ->assertJsonPath('meta.pagination.current_page', 1);
    });
    
    test('can filter users', function () {
        User::factory()->admin()->create(['name' => 'Admin']);
        User::factory()->create(['name' => 'User']);
        
        $response = $this->getJson('/api/v1/users?filter[role]=admin');
        
        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Admin');
    });
    
    test('can sort users descending', function () {
        User::factory()->sequence(
            ['name' => 'Alice'],
            ['name' => 'Bob'],
            ['name' => 'Charlie'],
        )->create();
        
        $response = $this->getJson('/api/v1/users?sort=-name');
        
        $response->assertOk()
            ->assertJsonPath('data.0.name', 'Charlie')
            ->assertJsonPath('data.2.name', 'Alice');
    });
    
    test('returns 401 without authentication', function () {
        $this->getJson('/api/v1/users/protected')
            ->assertUnauthorized();
    });
    
    test('respects rate limiting', function () {
        for ($i = 0; $i < 61; $i++) {
            $this->getJson('/api/v1/users');
        }
        
        $this->getJson('/api/v1/users')
            ->assertStatus(429)
            ->assertJsonPath('error.code', 'RATE_LIMIT_EXCEEDED');
    });
});
```

---

## 🔗 HATEOAS (Hypertext As The Engine Of Application State)

```php
// ✅ HATEOAS: Incluye links de navegación
GET /api/v1/users/1
{
    "id": 1,
    "name": "John",
    "email": "john@example.com",
    "_links": {
        "self": {
            "href": "/api/v1/users/1"
        },
        "edit": {
            "href": "/api/v1/users/1",
            "method": "PUT"
        },
        "delete": {
            "href": "/api/v1/users/1",
            "method": "DELETE"
        },
        "orders": {
            "href": "/api/v1/users/1/orders"
        },
        "collection": {
            "href": "/api/v1/users"
        }
    }
}
```

---

## ✅ API DESIGN CHECKLIST

- [ ] ¿URLs resource-oriented?
- [ ] ¿HTTP methods correctos (GET, POST, PUT, PATCH, DELETE)?
- [ ] ¿Status codes apropiados?
- [ ] ¿Errores con mensajes descriptivos?
- [ ] ¿Versionamiento implementado?
- [ ] ¿Pagination, filtering, sorting?
- [ ] ¿Authentication y authorization?
- [ ] ¿Rate limiting?
- [ ] ¿Caching headers (ETag, Cache-Control)?
- [ ] ¿Documentación (OpenAPI/Swagger)?
- [ ] ¿Tests de API?
- [ ] ¿CORS configurado?
- [ ] ¿HATEOAS links?

---

## 📚 REFERENCIAS

- **REST API Best Practices**: restfulapi.net
- **OpenAPI Spec**: openapis.org
- **HTTP Status Codes**: httpstatuses.com
- **JSON:API Spec**: jsonapi.org

