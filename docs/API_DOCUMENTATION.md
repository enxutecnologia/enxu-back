### GET `/perfil-profesional`

Lista el catálogo de perfiles profesionales disponibles. Permite filtrar por estado (`1` activos, `0` inactivos) y realizar búsquedas por nombre usando `?buscar=`.

**Autenticación:** ✅ Bearer Token  
**Parámetros opcionales:**

| Param | Tipo | Descripción |
|-------|------|-------------|
| `estado` | integer | `1` activos, `0` inactivos |
| `buscar` | string | Texto para filtrar por nombre |

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Perfiles profesionales obtenidos correctamente",
  "data": [
    {
      "ppf_id": 1,
      "ppf_nombre": "Desarrollador Frontend",
      "ppf_descripcion": "Especialista en interfaces",
      "ppf_estado": 1
    },
    {
      "ppf_id": 2,
      "ppf_nombre": "Desarrollador Backend",
      "ppf_descripcion": "Especialista en APIs",
      "ppf_estado": 1
    }
  ]
}
```

#### Response sin resultados (200)

```json
{
  "success": true,
  "message": "Perfiles profesionales obtenidos correctamente",
  "data": []
}
```

---

# Nexus API — Documentación Completa

> **Base URL:** `http://localhost/enxu_back/public`  
> **Versión:** v1  
> **Autenticación:** JWT Bearer Token  
> **Formato de respuesta:** JSON

---

## Tabla Maestra de Endpoints

| Método | Endpoint | Descripción | Auth | Body / Params |
|--------|----------|-------------|------|---------------|
| GET | `/` | Health check de la API | ❌ | — |
| **AUTH** | | | | |
| POST | `/auth/login` | Login con email y contraseña | ❌ | `email`, `password`, `device_uuid` |
| POST | `/auth/registrar` | Registro de nuevo usuario | ❌ | `email`, `password`, `device_uuid` |
| POST | `/auth/login-google` | Login con Google OAuth | ❌ | `id_token`, `email`, `device_uuid` |
| POST | `/auth/login-facebook` | Login con Facebook OAuth | ❌ | `access_token`, `email`, `device_uuid` |
| GET | `/auth/verificar-sesion` | Verifica que la sesión sea válida | ✅ | — |
| POST | `/auth/logout` | Cierra la sesión actual | ✅ | — |
| **PASSWORD** | | | | |
| POST | `/password/solicitar` | Solicita enlace de recuperación | ❌ | `email` |
| GET | `/password/validar` | Valida token de recuperación | ❌ | `?token=` |
| POST | `/password/restablecer` | Restablece la contraseña | ❌ | `token`, `password`, `confirmacion` |
| **PERFIL** | | | | |
| POST | `/perfil` | Crea o actualiza perfil personal | ✅ | campos opcionales del perfil |
| GET | `/perfil/resumen` | Resumen completo del perfil | ✅ | — |
| GET | `/perfil/habilidades` | Lista habilidades del perfil | ✅ | — |
| PUT | `/perfil/habilidades` | Actualiza habilidades del perfil | ✅ | `habilidades[]` |
| GET | `/perfil/inversionista` | Mi perfil de inversionista | ✅ | — |
| PUT | `/perfil/inversionista` | Crea o actualiza mi perfil de inversionista | ✅ | `activo`, `rango`, `tipo`, `etapas[]`, `nota` |
| GET | `/perfil/cv` | Mi CV profesional | ✅ | — |
| POST | `/perfil/cv/{seccion}` | Agrega un registro al CV | ✅ | ver "CV Profesional" |
| PUT | `/perfil/cv/{seccion}/{id}` | Edita un registro del CV | ✅ | ver "CV Profesional" |
| DELETE | `/perfil/cv/{seccion}/{id}` | Elimina un registro del CV | ✅ | — |
| GET | `/usuarios/{id}/cv` | CV de una conexión (solo lectura) | ✅ | — |
| **PERFIL PROFESIONAL** | | | | |
| GET | `/perfil-profesional` | Lista perfiles profesionales | ✅ | `?estado=`, `?buscar=` |
| POST | `/perfil-profesional` | Crea perfil profesional | ✅ | `ppf_nombre`, `ppf_descripcion` |
| PUT | `/perfil-profesional/{ppf_id}` | Actualiza perfil profesional | ✅ | `ppf_nombre`, `ppf_descripcion` |
| **UBICACIONES** | | | | |
| GET | `/ubicaciones/paises` | Lista todos los países | ❌ | — |
| GET | `/ubicaciones/paises/{paisId}/departamentos` | Lista departamentos de un país | ❌ | path: `paisId` |
| GET | `/ubicaciones/departamentos/{depId}/ciudades` | Lista ciudades de un departamento | ❌ | path: `depId` |
| **PROYECTOS** | | | | |
| POST | `/proyectos` | Crea un proyecto | ✅ | `titulo`, `descripcion`, `perfiles[]` |
| GET | `/proyectos` | Lista proyectos del usuario | ✅ | — |
| GET | `/proyectos/obtener` | Obtiene proyecto por ID | ✅ | `?id=` |
| PUT | `/proyectos/actualizar` | Actualiza un proyecto | ✅ | `?id=`, campos opcionales |
| DELETE | `/proyectos/eliminar` | Anula un proyecto | ✅ | `?id=` |
| POST | `/proyectos/postular` | Postularse a un proyecto | ✅ | `proyecto_id`, `hab_id` |
| GET | `/proyectos/{id}/puestos-colaborador` | Puestos, habilidades del usuario y elegibilidad para colaborar | ✅ | — |
| POST | `/proyectos/postular-colaborador` | Postularse como colaborador a un puesto | ✅ | `proyecto_id`, `ppu_id`, `hab_id`, `mensaje?` |
| POST | `/proyectos/ofrecer-inversion` | Ofrecer inversión a un proyecto | ✅ | `proyecto_id`, `monto`, `mensaje?` |
| GET | `/postulaciones/aceptadas` | Constelación: creadores que aceptaron mis postulaciones | ✅ | — |
| GET | `/proyectos/postulaciones` | Lista postulaciones recibidas | ✅ | `?proyecto_id=`, `?estado=` |
| POST | `/proyectos/postulaciones/gestionar` | Acepta o rechaza postulación | ✅ | `postulacion_id`, `accion` |
| GET | `/proyectos/compatibles` | Proyectos compatibles (matching) | ✅ | `?limite=`, `?offset=`, `?pagina=` |
| **CHAT** | | | | |
| GET | `/chat/conversaciones` | Lista conversaciones del usuario (con total, no leídos y mensaje contextual) | ✅ | — |
| PUT | `/chat/conversaciones/{id}/leida` | Marca la conversación como leída | ✅ | — |
| GET | `/chat/mensajes` | Obtiene mensajes de conversación | ✅ | `?conversacion_id=`, `?limite=`, `?offset=` |
| POST | `/chat/mensajes/texto` | Envía mensaje de texto | ✅ | `conversacion_id`, `contenido` |
| POST | `/chat/mensajes/imagen` | Envía mensaje con imagen | ✅ | `conversacion_id`, `archivo` (multipart) |

---

## Formato de respuesta universal

Todos los endpoints retornan el mismo envelope JSON:

```json
{
  "success": true,
  "message": "Descripción del resultado",
  "data": {}
}
```

En caso de error:

```json
{
  "success": false,
  "message": "Descripción del error"
}
```

---

## Módulo: Auth

### POST `/auth/login`

Autentica un usuario existente con email y contraseña.

**Autenticación:** No requerida  
**Content-Type:** `application/json`

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `email` | string | ✅ | Email del usuario |
| `password` | string | ✅ | Contraseña del usuario |
| `device_uuid` | string (UUID) | ✅ | Identificador único del dispositivo |
| `device_sistema` | string | ❌ | Sistema operativo (ej: "Android", "iOS") |
| `device_modelo` | string | ❌ | Modelo del dispositivo (ej: "iPhone 13") |

#### Request de ejemplo

```json
{
  "email": "usuario@ejemplo.com",
  "password": "MiPassword123!",
  "device_uuid": "550e8400-e29b-41d4-a716-446655440000",
  "device_sistema": "Android",
  "device_modelo": "Samsung Galaxy S21"
}
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Login exitoso",
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "usuario": {
      "usu_id": 1,
      "usu_email": "usuario@ejemplo.com",
      "usu_estado": 1,
      "usu_verificado": 1
    }
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Login exitoso |
| 400 | Campos requeridos faltantes |
| 401 | Credenciales inválidas |

---

### POST `/auth/registrar`

Registra un nuevo usuario en el sistema.

**Autenticación:** No requerida  
**Content-Type:** `application/json`

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `email` | string | ✅ | Email del usuario (debe ser único) |
| `password` | string | ✅ | Contraseña |
| `device_uuid` | string (UUID) | ✅ | Identificador único del dispositivo |
| `device_sistema` | string | ❌ | Sistema operativo |
| `device_modelo` | string | ❌ | Modelo del dispositivo |

#### Request de ejemplo

```json
{
  "email": "nuevo@ejemplo.com",
  "password": "MiPassword123!",
  "device_uuid": "550e8400-e29b-41d4-a716-446655440001",
  "device_sistema": "iOS",
  "device_modelo": "iPhone 13"
}
```

#### Response exitoso (201)

```json
{
  "success": true,
  "message": "Usuario registrado exitosamente",
  "data": {
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9...",
    "usuario": {
      "usu_id": 42,
      "usu_email": "nuevo@ejemplo.com",
      "usu_estado": 1,
      "usu_verificado": 0
    }
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 201 | Usuario registrado |
| 400 | Email ya registrado o campos faltantes |

---

### POST `/auth/login-google`

Autentica o registra al usuario con Google Sign-In.

**Autenticación:** No requerida  
**Content-Type:** `application/json`

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `id_token` | string | ✅ | Token JWT proporcionado por Google |
| `email` | string | ✅ | Email del usuario (verificado por Google) |
| `device_uuid` | string (UUID) | ✅ | Identificador único del dispositivo |
| `device_sistema` | string | ❌ | Sistema operativo |
| `device_modelo` | string | ❌ | Modelo del dispositivo |

#### Request de ejemplo

```json
{
  "id_token": "eyJhbGciOiJSUzI1NiIsImtpZCI6...",
  "email": "usuario@gmail.com",
  "device_uuid": "550e8400-e29b-41d4-a716-446655440002",
  "device_sistema": "Android",
  "device_modelo": "Pixel 6"
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Login con Google exitoso |
| 400 | Token, email o device_uuid faltantes |

---

### POST `/auth/login-facebook`

Autentica o registra al usuario con Facebook.

**Autenticación:** No requerida  
**Content-Type:** `application/json`

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `access_token` | string | ✅ | Access token de Facebook |
| `email` | string | ✅ | Email del usuario |
| `device_uuid` | string (UUID) | ✅ | Identificador único del dispositivo |
| `device_sistema` | string | ❌ | Sistema operativo |
| `device_modelo` | string | ❌ | Modelo del dispositivo |

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Login con Facebook exitoso |
| 400 | Campos requeridos faltantes |

---

### GET `/auth/verificar-sesion`

Verifica que el token JWT sea vigente y la sesión esté activa.

**Autenticación:** ✅ Bearer Token  

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Sesión válida",
  "data": {
    "usu_id": 1,
    "usu_email": "usuario@ejemplo.com",
    "sesion_activa": true
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Sesión válida |
| 401 | Token inválido, expirado o sesión cerrada |

---

### POST `/auth/logout`

Cierra la sesión invalidando el token actual en base de datos.

**Autenticación:** ✅ Bearer Token  

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Logout exitoso",
  "data": null
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Logout exitoso |
| 400 | Token no proporcionado |
| 401 | Token inválido |

---

## Módulo: Password

### POST `/password/solicitar`

Envía un correo con enlace de recuperación de contraseña. Por seguridad, siempre responde `202` aunque el email no exista.

**Autenticación:** No requerida  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `email` | string | ✅ | Email del usuario |

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 202 | Solicitud procesada (respuesta siempre igual) |
| 400 | Email no proporcionado |
| 500 | Error interno |

---

### GET `/password/validar`

Valida un token de recuperación antes de mostrar el formulario de nueva contraseña.

**Autenticación:** No requerida  

#### Parámetros de query

| Param | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `token` | string | ✅ | Token de recuperación recibido por email |

#### Request de ejemplo

```
GET /password/validar?token=abc123tokenreset
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Token válido",
  "data": {
    "token": "abc123tokenreset",
    "email": "usuario@ejemplo.com",
    "expira": "2025-03-13T23:59:59"
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Token válido |
| 400 | Token no proporcionado, inválido o expirado |

---

### POST `/password/restablecer`

Establece la nueva contraseña usando el token de recuperación.

**Autenticación:** No requerida  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `token` | string | ✅ | Token de recuperación |
| `password` | string | ✅ | Nueva contraseña |
| `confirmacion` | string | ✅ | Confirmación de la nueva contraseña (debe coincidir) |

#### Request de ejemplo

```json
{
  "token": "abc123tokenreset",
  "password": "NuevaPassword123!",
  "confirmacion": "NuevaPassword123!"
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Contraseña restablecida correctamente |
| 400 | Campos faltantes, token inválido o contraseñas no coinciden |

---

## Módulo: Perfil

### POST `/perfil`

Crea el perfil personal si no existe, o lo actualiza si ya existe. Opera como upsert.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body (todos opcionales)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `per_nombres` | string | Nombres del usuario |
| `per_ape_paterno` | string | Apellido paterno |
| `per_ape_materno` | string | Apellido materno |
| `per_genero` | string | Género (ej: "M", "F") |
| `per_empresa` | string | Empresa actual |
| `ppf_id` | integer | ID del perfil profesional asignado |
| `per_idioma` | string | Idioma preferido (default: "es") |
| `per_tema` | string | Tema de la UI: "claro" o "oscuro" (default: "claro") |
| `per_titulo` | string | Título profesional descriptivo |
| `per_descripcion` | string | Bio o descripción del usuario |
| `per_remoto` | integer | Disponibilidad remota: 1=sí, 0=no |
| `per_disponibilidad` | integer | Disponibilidad general |
| `ciu_id` | integer | ID de la ciudad de residencia |

#### Request de ejemplo

```json
{
  "per_nombres": "Juan Carlos",
  "per_ape_paterno": "Rodríguez",
  "per_ape_materno": "López",
  "per_genero": "M",
  "ppf_id": 2,
  "per_titulo": "Desarrollador Full Stack",
  "per_descripcion": "Desarrollador con 5 años de experiencia en tecnologías web.",
  "per_remoto": 1,
  "ciu_id": 5
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Perfil actualizado |
| 201 | Perfil creado por primera vez |
| 400 | Error de validación (ej: ppf_id inválido) |
| 401 | No autenticado |

---

### GET `/perfil/resumen`

Retorna un resumen completo: datos del usuario, perfil, perfil profesional, métricas y habilidades.

**Autenticación:** ✅ Bearer Token  

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Resumen de perfil obtenido correctamente",
  "data": {
    "usuario": {
      "usu_id": 1,
      "email": "usuario@ejemplo.com",
      "verificado": true
    },
    "perfil": {
      "nombres_completos": "Juan Carlos Rodríguez López",
      "titulo_profesional": "Desarrollador Backend",
      "descripcion": "Especialista en PHP y APIs REST",
      "ciudad_id": 5
    },
    "perfil_profesional": {
      "ppf_id": 2,
      "ppf_nombre": "Desarrollador Backend",
      "ppf_estado": 1
    },
    "metricas": {
      "proyectos_creados": 3,
      "proyectos_participa": 5,
      "total_conexiones": 12
    },
    "conexiones": [],
    "habilidades": [
      { "hab_id": 1, "hab_nombre": "PHP", "hab_categoria": "Backend" }
    ]
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Resumen obtenido |
| 401 | No autenticado |
| 404 | Usuario no encontrado |
| 500 | Error interno |

---

### GET `/perfil/habilidades`

Lista las habilidades vinculadas al perfil profesional del usuario.

**Autenticación:** ✅ Bearer Token  

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Habilidades obtenidas correctamente",
  "data": [
    { "hab_id": 1, "hab_nombre": "PHP", "hab_categoria": "Backend" },
    { "hab_id": 5, "hab_nombre": "JavaScript", "hab_categoria": "Frontend" }
  ]
}
```

---

### PUT `/perfil/habilidades`

Reemplaza completamente el conjunto de habilidades del perfil.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `habilidades` | integer[] | ✅ | Array de IDs de habilidades |

#### Request de ejemplo

```json
{
  "habilidades": [1, 3, 5, 8]
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Habilidades actualizadas |
| 401 | No autenticado |

---

## Módulo: Perfil Profesional

Catálogo de roles/tipos de usuario disponibles en la plataforma (ej: "Desarrollador Backend", "Diseñador UX").

### GET `/perfil-profesional`

Lista los perfiles profesionales con filtros opcionales.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query (opcionales)

| Param | Tipo | Descripción |
|-------|------|-------------|
| `estado` | integer | Filtrar: 1=activo, 0=inactivo |
| `buscar` | string | Búsqueda por nombre |

#### Request de ejemplo

```
GET /perfil-profesional?estado=1&buscar=desarrollador
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Perfiles profesionales obtenidos correctamente",
  "data": [
    { "ppf_id": 1, "ppf_nombre": "Desarrollador Frontend", "ppf_estado": 1 },
    { "ppf_id": 2, "ppf_nombre": "Desarrollador Backend", "ppf_estado": 1 }
  ]
}
```

---

### POST `/perfil-profesional`

Crea un nuevo perfil profesional en el catálogo.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `ppf_nombre` | string | ✅ | Nombre del perfil profesional |
| `ppf_descripcion` | string | ❌ | Descripción del perfil |

#### Request de ejemplo

```json
{
  "ppf_nombre": "Desarrollador Mobile",
  "ppf_descripcion": "Especialista en aplicaciones móviles iOS y Android"
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 201 | Perfil profesional creado |
| 400 | Nombre requerido u otro error |
| 401 | No autenticado |

---

### PUT `/perfil-profesional/{ppf_id}`

Actualiza un perfil profesional existente.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de path

| Param | Tipo | Descripción |
|-------|------|-------------|
| `ppf_id` | integer | ID del perfil profesional |

#### Parámetros del body (todos opcionales)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `ppf_nombre` | string | Nuevo nombre |
| `ppf_descripcion` | string | Nueva descripción |

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Actualizado correctamente |
| 400 | ID inválido o error de validación |
| 401 | No autenticado |

---

## Módulo: Ubicaciones

Catálogos geográficos. **No requieren autenticación.**

### GET `/ubicaciones/paises`

Lista todos los países disponibles.

#### Response de ejemplo

```json
{
  "success": true,
  "message": "Listado de países",
  "data": [
    { "pai_id": 1, "pai_nombre": "Colombia", "pai_codigo": "CO" },
    { "pai_id": 2, "pai_nombre": "México", "pai_codigo": "MX" }
  ]
}
```

---

### GET `/ubicaciones/paises/{paisId}/departamentos`

Lista los departamentos/estados de un país.

#### Parámetros de path

| Param | Tipo | Descripción |
|-------|------|-------------|
| `paisId` | integer | ID del país |

#### Response de ejemplo

```json
{
  "success": true,
  "message": "Listado de departamentos",
  "data": [
    { "dep_id": 1, "dep_nombre": "Antioquia", "pai_id": 1 },
    { "dep_id": 2, "dep_nombre": "Cundinamarca", "pai_id": 1 }
  ]
}
```

---

### GET `/ubicaciones/departamentos/{depId}/ciudades`

Lista las ciudades de un departamento.

#### Parámetros de path

| Param | Tipo | Descripción |
|-------|------|-------------|
| `depId` | integer | ID del departamento |

#### Response de ejemplo

```json
{
  "success": true,
  "message": "Listado de ciudades",
  "data": [
    { "ciu_id": 1, "ciu_nombre": "Medellín", "dep_id": 1 },
    { "ciu_id": 2, "ciu_nombre": "Bello", "dep_id": 1 }
  ]
}
```

---

## Módulo: Proyectos

### POST `/proyectos`

Crea un proyecto. El usuario autenticado queda como propietario. Se deben definir perfiles profesionales requeridos con habilidades y cupos.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `titulo` | string (max 150) | ✅ | Título del proyecto |
| `descripcion` | string | ✅ | Descripción detallada |
| `ciudad_id` | integer | ❌ | ID de la ciudad del proyecto |
| `remoto` | boolean | ❌ | Si acepta trabajo remoto (default: false) |
| `perfiles` | array | ✅ | Lista de perfiles requeridos (mín. 1) |
| `perfiles[].ppf_id` | integer | ✅ | ID del perfil profesional requerido |
| `perfiles[].cupos` | integer (≥1) | ✅ | Cantidad de cupos para ese perfil |
| `perfiles[].habilidades_requeridas` | integer[] | ✅ | IDs de habilidades requeridas (mín. 1) |
| `socios` | array | ❌ | Socios iniciales a agregar |
| `socios[].usu_id` | integer | ✅ | ID del usuario socio |
| `socios[].hab_id` | integer | ✅ | Habilidad con la que participa |

#### Request de ejemplo

```json
{
  "titulo": "App de Delivery con React Native",
  "descripcion": "Desarrollo de una aplicación móvil de delivery con seguimiento en tiempo real.",
  "ciudad_id": 1,
  "remoto": true,
  "perfiles": [
    {
      "ppf_id": 1,
      "cupos": 2,
      "habilidades_requeridas": [5, 9]
    },
    {
      "ppf_id": 2,
      "cupos": 1,
      "habilidades_requeridas": [1, 3]
    }
  ],
  "socios": [
    { "usu_id": 7, "hab_id": 5 }
  ]
}
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Proyecto creado exitosamente",
  "data": {
    "proyecto_id": 10,
    "proyecto": {
      "pro_id": 10,
      "pro_titulo": "App de Delivery con React Native",
      "pro_remoto": true,
      "pro_estado": 1
    },
    "perfiles": [
      { "ppf_id": 1, "prp_cupos": 2, "prp_cupos_ocupados": 1 }
    ],
    "socios": [
      { "pm_id": 1, "usu_id": 7, "hab_id": 5, "ppf_id": 1 }
    ]
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Proyecto creado |
| 400 | Datos inválidos, título duplicado, ciudad inexistente, etc. |
| 401 | No autenticado |

---

### GET `/proyectos`

Lista todos los proyectos creados por el usuario autenticado.

**Autenticación:** ✅ Bearer Token  

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Lista de proyectos |
| 401 | No autenticado |

---

### GET `/proyectos/obtener`

Obtiene el detalle de un proyecto por ID.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query

| Param | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `id` | integer | ✅ | ID del proyecto |

#### Request de ejemplo

```
GET /proyectos/obtener?id=10
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Proyecto obtenido |
| 400 | ID inválido |
| 401 | No autenticado |
| 403 | No es propietario del proyecto |
| 404 | Proyecto no encontrado |

---

### PUT `/proyectos/actualizar`

Actualiza un proyecto existente. Solo el propietario puede actualizar y solo si está activo.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query

| Param | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `id` | integer | ✅ | ID del proyecto |

#### Parámetros del body (todos opcionales)

| Campo | Tipo | Descripción |
|-------|------|-------------|
| `titulo` | string | Nuevo título |
| `descripcion` | string | Nueva descripción |
| `ciudad_id` | integer | Nueva ciudad |
| `remoto` | boolean | Cambiar modalidad remota |
| `fecha_inicio` | string (date) | Nueva fecha de inicio |

#### Request de ejemplo

```
PUT /proyectos/actualizar?id=10
```

```json
{
  "titulo": "App de Delivery v2 - React Native",
  "remoto": false
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Proyecto actualizado |
| 400 | Datos inválidos o proyecto inactivo |
| 401 | No autenticado |
| 403 | No es propietario |
| 404 | Proyecto no encontrado |

---

### DELETE `/proyectos/eliminar`

Anula (soft-delete) un proyecto cambiando su estado a 0. El propietario puede reactivarlo manualmente en BD.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query

| Param | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `id` | integer | ✅ | ID del proyecto |

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Proyecto anulado |
| 400 | ID inválido o proyecto ya anulado |
| 401 | No autenticado |
| 403 | No es propietario |

---

### POST `/proyectos/postular`

Registra la postulación del usuario autenticado a un proyecto. Requiere que el usuario tenga perfil profesional y habilidades compatibles con el proyecto.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `proyecto_id` | integer | ✅ | ID del proyecto al que se postula |
| `hab_id` | integer | ✅ | ID de la habilidad principal que ofrece |

#### Request de ejemplo

```json
{
  "proyecto_id": 10,
  "hab_id": 5
}
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Postulación registrada correctamente",
  "data": {
    "postulacion_id": 15,
    "proyecto_id": 10,
    "usuario_id": 3,
    "hab_id": 5,
    "cupos_disponibles": 1
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Postulación registrada |
| 400 | Ya postulado, ya miembro, perfil incompleto, perfil incompatible, sin cupos |
| 401 | No autenticado |

---

### GET `/proyectos/postulaciones`

Lista las postulaciones recibidas en los proyectos del usuario autenticado (como dueño). Incluye datos del postulante.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query (opcionales)

| Param | Tipo | Descripción |
|-------|------|-------------|
| `proyecto_id` | integer | Filtrar por proyecto específico |
| `estado` | integer | 1=pendiente, 2=aceptada, 3=rechazada |

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Postulaciones obtenidas correctamente",
  "data": [
    {
      "postulacion": {
        "ppo_id": 15,
        "proyecto_id": 10,
        "hab_id": 5,
        "estado": 1,
        "fecha": "2025-03-12 20:00:00",
        "proyecto": { "pro_id": 10, "titulo": "App de Delivery", "estado": 1 }
      },
      "postulante": {
        "usuario": { "usu_id": 3, "usu_email": "postulante@ejemplo.com" },
        "perfil": { "per_nombres": "María", "per_ape_paterno": "García" },
        "perfil_profesional": { "ppf_nombre": "Desarrollador Frontend" },
        "habilidades": [{ "hab_id": 5, "hab_nombre": "JavaScript" }]
      }
    }
  ]
}
```

---

### POST `/proyectos/postulaciones/gestionar`

El propietario acepta o rechaza una postulación pendiente.

- **Al aceptar:** se crea el miembro en el proyecto, se reserva el cupo y se genera automáticamente la conversación de chat.
- **Al rechazar:** solo cambia el estado de la postulación.

**Autenticación:** ✅ Bearer Token  

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `postulacion_id` | integer | ✅ | ID de la postulación |
| `accion` | string | ✅ | `"aceptar"` o `"rechazar"` |

#### Request de ejemplo

```json
{
  "postulacion_id": 15,
  "accion": "aceptar"
}
```

#### Response exitoso - aceptar (200)

```json
{
  "success": true,
  "message": "Postulación gestionada correctamente",
  "data": {
    "postulacion_id": 15,
    "estado": 2,
    "miembro": { "pro_id": 10, "usu_id": 3, "hab_id": 5 },
    "conversacion_id": 8,
    "cupos_disponibles": 0
  }
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Postulación gestionada |
| 400 | Acción inválida, postulación ya gestionada, sin cupos |
| 401 | No autenticado |
| 403 | No es propietario del proyecto |

---

### GET `/proyectos/compatibles`

Sistema de matching: retorna proyectos donde el perfil y habilidades del usuario son compatibles.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query (todos opcionales)

| Param | Tipo | Descripción |
|-------|------|-------------|
| `limite` | integer | Resultados por página |
| `offset` | integer | Desplazamiento |
| `pagina` | integer | Número de página |

#### Request de ejemplo

```
GET /proyectos/compatibles?limite=10&pagina=1
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Proyectos compatibles obtenidos |
| 401 | No autenticado |

---

## Módulo: Colaboradores

Un proyecto que marca `colaborador` en `busca` publica **puestos** con cupos propios
(tabla `proyecto_puesto`), independientes de los cupos de socio (`proyecto_perfil`).
Migración: `bd/migraciones/2026_10_14_postulacion_colaborador.sql`.

### Puestos al crear / editar un proyecto

`POST /proyectos` y `PUT /proyectos/actualizar` aceptan el campo opcional `puestos`
(máx. 10). En la edición, enviar `puestos` reemplaza la lista: los que traen `ppu_id`
se actualizan, los nuevos se crean y los que no vengan se retiran (`ppu_estado = 0`).
No se pueden bajar los cupos por debajo de los ya ocupados.

```json
"puestos": [
  { "ppu_id": 3, "nombre": "Diseñador UX", "descripcion": "Prototipos en Figma", "compromiso": "pago", "cupos": 2 },
  { "nombre": "Vendedor", "compromiso": "mixto", "cupos": 1 }
]
```

`compromiso`: `equity | pago | voluntario | mixto` (opcional). `cupos`: 1–20.

El detalle público (`GET /proyectos/{id}/detalle-publico`), `GET /proyectos` y
`GET /proyectos/obtener` devuelven `puestos_colaborador`:

```json
"puestos_colaborador": [
  { "ppu_id": 3, "nombre": "Diseñador UX", "descripcion": "...", "compromiso": "pago", "cupos": 2, "cupos_disponibles": 1 }
],
"elegibilidad_colaborador": { "puede_postular": true, "razon": "elegible" }
```

`razon`: `elegible | no_busca_colaboradores | ya_miembro | ya_postulado | sin_perfil | sin_cupos`
(`elegibilidad_colaborador` solo en el detalle público).

### GET `/proyectos/{id}/puestos-colaborador`

Datos para el formulario de postulación.

```json
{
  "proyecto_id": 12,
  "puestos": [ { "ppu_id": 3, "nombre": "Diseñador UX", "cupos": 2, "cupos_disponibles": 1, "...": "..." } ],
  "habilidades": [ { "hab_id": 5, "hab_nombre": "Figma" } ],
  "elegibilidad": { "puede_postular": true, "razon": "elegible" }
}
```

### POST `/proyectos/postular-colaborador`

| Campo | Tipo | Requerido | Descripción |
|---|---|---|---|
| `proyecto_id` | int | ✅ | Proyecto |
| `ppu_id` | int | ✅ | Puesto al que postula |
| `hab_id` | int | ✅ | Una habilidad del perfil del usuario |
| `mensaje` | string | — | Hasta 500 caracteres, visible para el creador |

Crea una postulación con `ppo_tipo = colaborador` y notifica al creador por FCM.
Rate limit compartido con `/proyectos/postular` (30/h). Errores `400 POSTULACION_INVALIDA`
si el proyecto no busca colaboradores, el puesto está lleno, ya postuló o ya es miembro.

### Aceptar / rechazar

Se usan los mismos endpoints de postulaciones. Al aceptar a un colaborador se crea un
`proyecto_miembro` con `pm_tipo = colaborador`, se ocupa un cupo del puesto (no de socio)
y se abre el chat con el creador. Llenar un puesto **no** cierra el proyecto.

Los listados de postulaciones (`/postulaciones/proyecto/{id}`, `/postulaciones/mis-postulaciones`,
`/proyectos/postulaciones`) incluyen `tipo` (`socio | colaborador`) y `puesto`; los del creador
incluyen también `mensaje`.

---

## Módulo: Constelación

### GET `/postulaciones/aceptadas`

Conexiones que nacen de **mis postulaciones aceptadas** (`ppo_estado = 2`), agrupadas por el creador del proyecto.
No incluye postulaciones pendientes, rechazadas o desconectadas, ni personas que postularon a mis proyectos,
ni conexiones de `conexion_solicitud`. Se ocultan los creadores con bloqueo en cualquier sentido.

```json
[
  {
    "creador": { "usu_id": 15, "nombre": "Ana Pérez", "imagen": "uploads/perfil/a.jpg", "titulo_profesional": "Ingeniera de software" },
    "tipos": ["socio", "inversionista"],
    "uniones": [
      { "postulacion_id": 31, "pro_id": 8, "titulo": "Agro App", "tipo": "socio", "puesto": null, "monto": null },
      { "postulacion_id": 40, "pro_id": 12, "titulo": "Eco Tienda", "tipo": "inversionista", "puesto": null, "monto": 15000 }
    ]
  }
]
```

`tipo`: `socio | colaborador | inversionista` (el tipo con el que postulé). `puesto` solo para colaboradores y
`monto` solo para inversionistas.

---

## Módulo: Inversionistas

### POST `/proyectos/ofrecer-inversion`

```json
{ "proyecto_id": 12, "monto": 15000, "mensaje": "Me interesa tu proyecto" }
```

`monto`: soles, mayor que 0, hasta 2 decimales, máximo 99,999,999.99. `mensaje`: opcional, hasta 500.
Error 400 si el proyecto no busca `inversion`, es propio, ya es miembro, ya postuló o hay un bloqueo.
El creador recibe la notificación "X quiere invertir S/… en tu proyecto".

`GET /proyectos/{id}/detalle-publico` incluye:

```json
"elegibilidad_inversion": { "puede_ofrecer": true, "razon": "elegible", "mi_rango": "S/5,000 – 20,000" }
```

`razon`: `elegible | no_busca_inversion | propio | ya_miembro | ya_postulado`.
`mi_rango` es `null` si el usuario no tiene perfil de inversionista activo.

Aceptar / rechazar usa los endpoints de postulaciones. Al aceptar se crea un `proyecto_miembro` con
`pm_tipo = inversionista` y `hab_id = null`, se abre el chat y **no** se consumen cupos ni se cierra el proyecto.
Las postulaciones de inversionista tienen `tipo = inversionista`, `hab_id = null` y `monto` en los listados.

---

## Módulo: Chat

### Leído / no leído

Por cada participante de una conversación se guarda el último mensaje leído (`proyecto_conversacion_lectura`).
Los **no leídos** son los mensajes visibles del otro participante posteriores a esa marca. Los mensajes propios
nunca cuentan, porque al enviar un mensaje la marca del remitente avanza.

- `GET /chat/conversaciones` agrega `no_leidos` en cada conversación y `total_no_leidos` en `data`.
  Las conversaciones cerradas o con bloqueo no suman.
- `PUT /chat/conversaciones/{id}/leida` (sin body) marca la conversación como leída hasta su último mensaje
  para el usuario del token. Responde 404 si no existe y 403 si no participa.

```json
{ "pc_id": 8, "no_leidos": 0, "total_no_leidos": 3 }
```

### GET `/chat/conversaciones`

Lista todas las conversaciones del usuario autenticado (como creador de proyecto o como socio).
Cada conversación incluye `no_leidos` y la respuesta incluye `total_no_leidos` (ver "Leído / no leído").

**Autenticación:** ✅ Bearer Token  

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Conversaciones obtenidas correctamente",
  "data": {
    "total": 1,
    "conversaciones": [
      {
        "pc_id": 8,
        "pro_id": 10,
        "creador_id": 1,
        "socio_id": 3,
        "pc_estado": 1,
        "proyecto": { "pro_titulo": "App de Delivery" }
      }
    ]
  }
}
```

#### Response sin conversaciones (200)

```json
{
  "success": true,
  "message": "Aún no tienes conversaciones disponibles",
  "data": {
    "total": 0,
    "conversaciones": []
  }
}
```

---

### GET `/chat/mensajes`

Obtiene los mensajes de una conversación con paginación. El usuario debe ser participante.

**Autenticación:** ✅ Bearer Token  

#### Parámetros de query

| Param | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `conversacion_id` | integer | ✅ | ID de la conversación |
| `limite` | integer | ❌ | Cantidad de mensajes (default: 50) |
| `offset` | integer | ❌ | Desplazamiento (default: 0) |

#### Request de ejemplo

```
GET /chat/mensajes?conversacion_id=8&limite=50&offset=0
```

#### Response exitoso (200)

```json
{
  "success": true,
  "message": "Mensajes obtenidos correctamente",
  "data": {
    "conversacion_id": 8,
    "mensajes": [
      {
        "pm_id": 1,
        "pc_id": 8,
        "usu_id": 1,
        "pm_tipo": "texto",
        "pm_contenido": "Hola, bienvenido al proyecto!",
        "pm_fecha": "2025-03-12 22:30:00"
      }
    ]
  }
}
```

---

### POST `/chat/mensajes/texto`

Envía un mensaje de texto en una conversación.

**Autenticación:** ✅ Bearer Token  
**Content-Type:** `application/json`

#### Parámetros del body

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `conversacion_id` | integer | ✅ | ID de la conversación |
| `contenido` | string | ✅ | Texto del mensaje (no puede estar vacío) |

#### Request de ejemplo

```json
{
  "conversacion_id": 8,
  "contenido": "¡Hola! ¿Cómo avanza el proyecto?"
}
```

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Mensaje enviado |
| 400 | conversacion_id o contenido faltantes |
| 401 | No autenticado |

---

### POST `/chat/mensajes/imagen`

Envía una imagen en una conversación. Usar `multipart/form-data`.

**Autenticación:** ✅ Bearer Token  
**Content-Type:** `multipart/form-data`

#### Parámetros del form-data

| Campo | Tipo | Obligatorio | Descripción |
|-------|------|-------------|-------------|
| `conversacion_id` | text | ✅ | ID de la conversación |
| `archivo` | file | ✅ | Archivo de imagen (JPG, PNG, GIF, etc.) |

#### Códigos HTTP posibles

| Código | Descripción |
|--------|-------------|
| 200 | Imagen enviada |
| 400 | conversacion_id o archivo faltantes |
| 401 | No autenticado |

---

## Modelos de datos

### Usuario

```json
{
  "usu_id": 1,
  "usu_email": "usuario@ejemplo.com",
  "usu_estado": 1,
  "usu_verificado": 1,
  "usu_metodo_verificacion": "email",
  "usu_ultimo_login": "2025-03-12T22:00:00",
  "creado_fecha": "2025-01-01T10:00:00",
  "actualizado_fecha": "2025-03-12T22:00:00"
}
```

### Perfil

```json
{
  "per_id": 1,
  "usu_id": 1,
  "per_nombres": "Juan Carlos",
  "per_ape_paterno": "Rodríguez",
  "per_ape_materno": "López",
  "per_genero": "M",
  "per_empresa": "Tech Solutions S.A.",
  "ppf_id": 2,
  "per_idioma": "es",
  "per_tema": "claro",
  "per_titulo": "Desarrollador Full Stack",
  "per_descripcion": "Descripción del perfil...",
  "per_remoto": 1,
  "per_disponibilidad": 1,
  "ciu_id": 5
}
```

### PerfilProfesional

```json
{
  "ppf_id": 2,
  "ppf_nombre": "Desarrollador Backend",
  "ppf_descripcion": "Especialista en servidor y APIs",
  "ppf_estado": 1
}
```

### Proyecto

```json
{
  "pro_id": 10,
  "usu_id": 1,
  "pro_titulo": "App de Delivery",
  "pro_descripcion": "Descripción del proyecto...",
  "pro_ciudad_id": 1,
  "pro_remoto": true,
  "pro_estado": 1,
  "pro_fecha_inicio": "2025-03-12T22:00:00",
  "pro_fecha_cierre": null
}
```

### ProyectoPostulacion (estados)

| Valor | Estado |
|-------|--------|
| `1` | Pendiente |
| `2` | Aceptada |
| `3` | Rechazada |

---

## Guía para el equipo frontend

### Cómo usar la colección Postman

1. **Importar:** Abre Postman → Import → selecciona `docs/postman_collection.json`
2. **Crear environment:** Ve a Environments → New → crea uno con:
   - `base_url` = `http://localhost/enxu_back/public`
   - `token` = (dejar vacío, se llena luego del login)
3. **Seleccionar el environment** en el dropdown de Postman antes de hacer requests.

### Cómo configurar el token

1. Ejecuta `POST /auth/login` con tus credenciales de prueba.
2. Copia el valor de `data.token` del response.
3. En tu environment, pega el token en la variable `token`.
4. Todos los endpoints con `Authorization: Bearer {{token}}` lo usarán automáticamente.

> **Tip:** Puedes agregar un script "Tests" en el request de login para que el token se guarde automáticamente:
> ```javascript
> const data = pm.response.json();
> if (data.success && data.data?.token) {
>     pm.environment.set("token", data.data.token);
> }
> ```

### Flujo de autenticación

```
1. Registro (si usuario nuevo):
   POST /auth/registrar → obtienes token

2. Login (usuario existente):
   POST /auth/login → obtienes token

3. Guardar token en variable {{token}}

4. Usar token en header de todas las peticiones protegidas:
   Authorization: Bearer {{token}}

5. Verificar sesión activa (opcional, al abrir la app):
   GET /auth/verificar-sesion

6. Al cerrar sesión:
   POST /auth/logout
```

### Flujo de recuperación de contraseña

```
1. POST /password/solicitar → envía email con token
2. GET /password/validar?token={token} → confirmar que el token es válido
3. POST /password/restablecer → {token, password, confirmacion}
```

### Flujo de creación y postulación a proyectos

```
1. Completar perfil (obligatorio antes de postularse):
   POST /perfil → datos personales
   PUT /perfil/habilidades → agregar habilidades

2. Crear proyecto (si el usuario es creador):
   POST /proyectos → con perfiles y habilidades requeridas

3. Descubrir proyectos compatibles:
   GET /proyectos/compatibles

4. Postularse a un proyecto:
   POST /proyectos/postular → {proyecto_id, hab_id}

5. El propietario gestiona postulaciones:
   GET /proyectos/postulaciones
   POST /proyectos/postulaciones/gestionar → {postulacion_id, accion: "aceptar"|"rechazar"}

6. Al aceptar → se crea conversación de chat automáticamente
```

### Flujo del chat

```
1. Listar conversaciones activas:
   GET /chat/conversaciones

2. Ver mensajes de una conversación:
   GET /chat/mensajes?conversacion_id={id}&limite=50

3. Enviar texto:
   POST /chat/mensajes/texto → {conversacion_id, contenido}

4. Enviar imagen:
   POST /chat/mensajes/imagen → multipart: conversacion_id + archivo
```

### Ejemplos de llamadas comunes con fetch (JavaScript)

#### Login

```javascript
const response = await fetch('http://localhost/enxu_back/public/auth/login', {
  method: 'POST',
  headers: { 'Content-Type': 'application/json' },
  body: JSON.stringify({
    email: 'usuario@ejemplo.com',
    password: 'MiPassword123!',
    device_uuid: '550e8400-e29b-41d4-a716-446655440000'
  })
});
const data = await response.json();
const token = data.data.token;
```

#### Petición autenticada

```javascript
const response = await fetch('http://localhost/enxu_back/public/perfil/resumen', {
  method: 'GET',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json'
  }
});
const data = await response.json();
```

#### Enviar imagen al chat

```javascript
const formData = new FormData();
formData.append('conversacion_id', '8');
formData.append('archivo', fileInput.files[0]);

const response = await fetch('http://localhost/enxu_back/public/chat/mensajes/imagen', {
  method: 'POST',
  headers: { 'Authorization': `Bearer ${token}` },
  body: formData
  // ⚠️ No incluir Content-Type al usar FormData, el browser lo pone automáticamente
});
```

### Notas importantes para el equipo frontend

> **Soft-delete en proyectos:** `DELETE /proyectos/eliminar` no borra el registro, cambia `pro_estado` a `0`. Los proyectos con estado `0` no aparecen en listados ni en compatibles.

> **Conversaciones automáticas:** Cuando se acepta una postulación, la conversación de chat se crea automáticamente. El frontend puede obtener el `conversacion_id` desde el response de `gestionar`.

> **Imagen en chat:** El campo del archivo en multipart **debe llamarse exactamente** `archivo`. No incluyas el header `Content-Type` manualmente al usar `FormData`.

> **device_uuid obligatorio:** En todos los endpoints de autenticación se requiere un `device_uuid`. Genera un UUID v4 único por instalación de la app y guárdalo en el almacenamiento local del dispositivo.

> **Token expiración:** Los tokens JWT tienen expiración configurada en `JWT_EXPIRE` del servidor (default: 3600 segundos). Al recibir 401, redirige al usuario al login.

---

*Documentación generada automáticamente desde el código fuente de `enxu_back`.*  
*Última actualización: Marzo 2025*

---

## Novedades 2026-10-10 (preparación para Google Play)

> Requiere ejecutar `bd/migraciones/2026_10_10_moderacion_cuenta_match.sql`.

### Cuenta

| Método | Ruta | Cuerpo | Notas |
|--------|------|--------|-------|
| DELETE | `/cuenta` | `{"confirmacion":"ELIMINAR","password":"..."}` | `password` solo es obligatorio en cuentas creadas con correo. Borra en cascada perfil, proyectos, postulaciones, conversaciones, mensajes, imágenes y dispositivos. Límite: 5/hora. |

### Moderación (bloquear y reportar)

| Método | Ruta | Cuerpo | Notas |
|--------|------|--------|-------|
| POST | `/usuarios/{id}/bloquear` | — | Cierra las conversaciones entre ambos y rechaza solicitudes pendientes. |
| DELETE | `/usuarios/{id}/bloquear` | — | Desbloquear. |
| GET | `/usuarios/bloqueados` | — | `datos.bloqueados[]`: `usu_id`, `nombre`, `imagen`. |
| POST | `/reportes` | `{"reportado_id":5,"motivo":"acoso","detalle":"...","conversacion_id":12,"proyecto_id":null,"bloquear":true}` | `motivo`: `spam`, `fraude`, `acoso`, `contenido_inapropiado`, `suplantacion`, `perfil_falso`, `otro`. Máx. 10/hora. |

Con un bloqueo activo (en cualquier dirección): no se ve el perfil (`404`), no aparecen sus proyectos ni conversaciones, no se pueden enviar mensajes ni solicitudes (`403`).

### Chat en tiempo real (Pusher) — canales privados

Los eventos `nuevo-mensaje` se publican en **`private-chat.{pc_id}`** (antes `chat.{pc_id}`, público).
La app debe autorizarse con `POST /pusher/auth` (`socket_id`, `channel_name`, header `Authorization: Bearer`).
La respuesta es exactamente `{"auth":"key:firma"}` (sin envoltorio `exito/datos`).

### CV Profesional

`{seccion}`: `experiencia | educacion | idiomas`. Todas las secciones son opcionales, con un máximo de 20 registros
por sección. El perfil sale del token; editar o eliminar un registro ajeno responde 404.

`GET /perfil/cv` y `GET /usuarios/{id}/cv` devuelven:

```json
{
  "experiencia": [{ "id": 1, "cargo": "Analista", "empresa": "ACME", "fecha_inicio": "2022-03",
                    "fecha_fin": null, "actual": true, "funciones": "...", "logros": "..." }],
  "educacion":   [{ "id": 4, "nombre": "Diplomado en Finanzas", "institucion": "PUCP",
                    "anio_inicio": 2022, "anio_fin": 2023, "descripcion": null }],
  "idiomas":     [{ "id": 7, "idioma": "ingles", "idioma_etiqueta": "Inglés",
                    "nivel": "avanzado", "nivel_etiqueta": "Avanzado" }]
}
```

`GET /usuarios/{id}/cv` responde **403** si no hay una solicitud de conexión aceptada entre ambos
(`conexion_solicitud.sol_estado = 2`, en cualquier dirección) o si alguno bloqueó al otro.

**Body de POST / PUT:**

| Sección | Campos |
|---|---|
| experiencia | `cargo`* (100), `empresa`* (150), `fecha_inicio`* (`YYYY-MM`), `fecha_fin` (`YYYY-MM`, obligatoria si `actual` es false), `actual` (bool), `funciones` (1000), `logros` (1000) |
| educacion | `nombre`* (150), `institucion`* (150), `anio_fin`* (1950 – año actual + 6), `anio_inicio`, `descripcion` (500) |
| idiomas | `idioma`* (`espanol, ingles, portugues, frances, aleman, italiano, chino, japones, coreano, quechua, aimara, ruso, arabe, lsp`), `nivel`* (`basico, intermedio, avanzado, nativo`) |

Reglas: las fechas no pueden ser futuras e inicio ≤ fin. Un idioma no puede repetirse ("Ya agregaste ese idioma").
Los errores de validación responden 400 con un mensaje en español.

### Perfil de inversionista

`PUT /perfil/inversionista` (JSON):

```json
{ "activo": true, "rango": "5k_20k", "tipo": "participacion", "etapas": ["mvp", "traccion"], "nota": "Me interesa agro" }
```

`rango`: `hasta_5k | 5k_20k | 20k_50k | 50k_100k | mas_100k`. `tipo`: `participacion | prestamo | mixto`.
`etapas`: lista de `idea | mvp | traccion | escala`. `nota`: hasta 300 caracteres.
Si `activo` es `true`, `rango` y `tipo` son obligatorios. Los sectores se toman de `per_sectores`.

Respuesta (también en `GET /perfil/inversionista` y en `inversionista` de `GET /perfil/resumen`):

```json
{ "activo": true, "rango": "5k_20k", "rango_etiqueta": "S/5,000 – 20,000", "tipo": "participacion",
  "tipo_etiqueta": "Participación en el proyecto", "etapas": ["mvp", "traccion"], "nota": "Me interesa agro" }
```

`GET /perfil/inversionista` agrega `quiere_invertir` (`true` si `per_objetivo` es `invertir`), para que la app
sugiera completar el segmento.

En `GET /usuarios/{id}/perfil`, `inversionista` es `null` si no está activo (lo ve cualquiera, salvo bloqueos).

### Señales de match

`GET /catalogos/match` devuelve los valores permitidos (`objetivos`, `sectores`, `etapas`, `busca`, `compromisos`, `tipos_inversion`, `rangos_inversion`).

**Perfil** (`POST /perfil`, todos opcionales):
`per_objetivo` (`socio|inversion|invertir|colaborar`), `per_sectores` (lista, máx. 3),
`per_horas_semana` (1-80), `per_linkedin` (URL https de linkedin.com), `per_computrabajo` (URL https de computrabajo.com). Si se envía alguno de los dos enlaces, debe quedar al menos uno.

El valor `mentor` se retiró (oct 2026). Si llega al guardar se descarta sin error, y si está
guardado en la base se ignora al leer (`objetivo` sale `null`, `busca` sale sin `mentor`).

**Proyecto** (`POST /proyectos`, `PUT /proyectos/actualizar`, todos opcionales):
`etapa` (`idea|mvp|traccion|escala`), `sector`, `busca` (lista: `socio|inversion|colaborador`),
`compromiso` (`equity|pago|voluntario|mixto`), `pitch_url` (https).
Si busca `inversion` (inversionista): `inversion` (monto, texto hasta 255),
`inversion_retorno` (`participacion|prestamo|mixto`), `inversion_uso` (texto hasta 300).
Se devuelven como `pro_inversion_retorno` / `pro_inversion_uso` en el proyecto propio y como
`inversion_retorno` / `inversion_uso` en `/proyectos/{id}/detalle-publico`.

**Afinidad** (en `/proyectos/todos`, `/proyectos/{id}/detalle-publico` y `/proyectos/compatibles`):

```json
"afinidad": {
  "porcentaje": 80,
  "detalle": { "perfil": 35, "habilidades": 10, "objetivo": 20, "sector": 15, "modalidad": 0 },
  "motivos": ["Buscan tu perfil profesional", "Buscan inversión y tú quieres invertir", "Es de un sector que te interesa: Fintech"]
}
```

Pesos: perfil 35, habilidades 20, objetivo↔busca 20, sector 15, ubicación/remoto 10.
`/proyectos/todos` ahora se ordena por afinidad (desc). `/proyectos/compatibles` incluye proyectos remotos aunque el usuario no tenga ciudad.

`GET /perfil/resumen` añade `perfil.objetivo|sectores|horas_semana|linkedin|computrabajo|remoto` y `completitud: {porcentaje, pendientes[]}`.
`GET /usuarios/{id}/perfil` **ya no devuelve el email** del usuario.

### Recomendaciones semanales (cron)

```
0 9 * * 1  php /ruta/enxu_back/bin/recomendaciones_semanales.php
```
Notifica por FCM a cada usuario cuántos proyectos nuevos (últimos 7 días) tienen ≥ 50 % de afinidad.

### Retirado
- `POST /auth/login-facebook` (la app no lo usaba).
