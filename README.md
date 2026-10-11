# API Monolítica PHP - Clean Architecture

API REST monolítica desarrollada en PHP siguiendo principios de Clean Architecture, diseñada para ser consumida por aplicaciones Flutter.

## 🏗️ Arquitectura

```
src/
├── Core/           # Núcleo de la aplicación
├── Controllers/    # Controladores (Capa de presentación)
├── Services/       # Lógica de negocio
├── Repositories/   # Acceso a datos
├── Models/         # Entidades/Modelos
├── Middleware/     # Middleware de la aplicación
├── Utils/          # Utilidades
└── Exceptions/     # Excepciones personalizadas
```

## 🚀 Instalación

1. **Clonar el repositorio**
```bash
git clone <repository-url>
cd enxu_back
```

2. **Instalar dependencias**
```bash
composer install
```

3. **Configurar entorno**
```bash
cp .env.example .env
# Editar .env con tus configuraciones
```

4. **Configurar base de datos**
```bash
# Ejecutar database.sql en MySQL
mysql -u root -p < database.sql
```

## 🔧 Configuración

### Variables de entorno (.env)
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=api_database
DB_USER=root
DB_PASS=

JWT_SECRET=your-super-secret-jwt-key
JWT_EXPIRE=3600

API_VERSION=v1
CORS_ORIGIN=*

APP_ENV=development
APP_DEBUG=true
```

## 📡 Endpoints

### Autenticación
```http
POST /api/v1/auth/login
POST /api/v1/auth/register
```

### Usuarios (Requiere autenticación)
```http
GET    /api/v1/users      # Listar usuarios
GET    /api/v1/users/{id} # Obtener usuario
POST   /api/v1/users      # Crear usuario
PUT    /api/v1/users/{id} # Actualizar usuario
DELETE /api/v1/users/{id} # Eliminar usuario
```

## 📝 Ejemplos de uso

### Login
```http
POST /api/v1/auth/login
Content-Type: application/json

{
    "email": "admin@example.com",
    "password": "123456"
}
```

**Respuesta:**
```json
{
    "success": true,
    "message": "Login successful",
    "data": {
        "user": {
            "id": 1,
            "name": "Admin User",
            "email": "admin@example.com",
            "created_at": "2024-01-01 00:00:00"
        },
        "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
    }
}
```

### Crear usuario
```http
POST /api/v1/users
Authorization: Bearer {token}
Content-Type: application/json

{
    "name": "Nuevo Usuario",
    "email": "nuevo@example.com",
    "password": "123456"
}
```

## 🔒 Seguridad

- **JWT Authentication**: Tokens seguros para autenticación
- **Password Hashing**: Contraseñas hasheadas con bcrypt
- **Input Validation**: Validación de datos de entrada
- **CORS**: Configuración de CORS para Flutter
- **SQL Injection Protection**: Uso de prepared statements
- **Error Handling**: Manejo seguro de errores

## 🏛️ Principios aplicados

### Clean Architecture
- **Separación de responsabilidades**
- **Inversión de dependencias**
- **Independencia de frameworks**

### SOLID
- **Single Responsibility**: Cada clase tiene una responsabilidad
- **Open/Closed**: Abierto para extensión, cerrado para modificación
- **Liskov Substitution**: Subtipos sustituibles
- **Interface Segregation**: Interfaces específicas
- **Dependency Inversion**: Dependencias hacia abstracciones

### Patrones de diseño
- **Repository Pattern**: Abstracción del acceso a datos
- **Service Layer**: Lógica de negocio centralizada
- **Middleware Pattern**: Procesamiento de requests
- **Factory Pattern**: Creación de objetos

## 📱 Integración con Flutter

### Configuración HTTP Client
```dart
class ApiClient {
  static const String baseUrl = 'http://localhost/api/v1';
  
  static Future<Map<String, dynamic>> login(String email, String password) async {
    final response = await http.post(
      Uri.parse('$baseUrl/auth/login'),
      headers: {'Content-Type': 'application/json'},
      body: json.encode({'email': email, 'password': password}),
    );
    
    return json.decode(response.body);
  }
}
```

## 📈 Escalabilidad

### Agregar nuevos módulos
1. Crear Model en `src/Models/`
2. Crear Repository en `src/Repositories/`
3. Crear Service en `src/Services/`
4. Crear Controller en `src/Controllers/`
5. Agregar rutas en `public/index.php`



## 🚀 Despliegue

### Producción
1. Configurar `APP_ENV=production` y `APP_DEBUG=false`
2. Usar HTTPS
3. Configurar JWT_SECRET seguro
4. Optimizar configuración de base de datos


## 📚 Recursos adicionales

- [PSR-4 Autoloading](https://www.php-fig.org/psr/psr-4/)
- [JWT.io](https://jwt.io/)
- [Clean Architecture](https://blog.cleancoder.com/uncle-bob/2012/08/13/the-clean-architecture.html)
