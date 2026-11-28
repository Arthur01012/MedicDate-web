# MedicDate Web — Sistema Integral de Gestión de Citas Médicas

Aplicación web institucional y paneles privados por rol (**Administrador**, **Asistente** y **Médico**) para el **Centro Médico Sagrado Corazón**. Forma parte del ecosistema multiplataforma **MedicDate** (Web, Android Móvil y Escritorio), conectado en tiempo real a una base de datos relacional normalizada en 3FN (`innegone_bd_medicdate`) mediante servicios RESTful en PHP.

---

## 1. Arquitectura del Sistema

El proyecto sigue una **arquitectura cliente-servidor desacoplada por capas**, separando la presentación (HTML5/PHP/CSS3 con lineamientos Material Design 3), la lógica de control de vistas y filtrado (JavaScript modular estructurado por función), la capa de consumo de servicios HTTP (`fetch` sin caché) y el backend de APIs RESTful en PHP con MySQL/MariaDB.

```mermaid
flowchart TD
    subgraph Frontend["MedicDate-web (Cliente Web)"]
        ROOT["Entrada Principal<br/>index.php"]
        PUB["Páginas Públicas y Acceso<br/>pages/public/especialidades.php · especialidad.php · faq.php · aviso.php<br/>pages/public/login.php · logout.php · recuperar.html"]
        ADMIN["Panel Privado Administrador<br/>pages/private/admin/* · includes/*"]
        ASIST["Panel Privado Asistente<br/>pages/private/asistente/*"]
        DOC["Panel Privado Médico<br/>pages/private/doctor/*"]
        UI["Componentes Reutilizables y Estilos<br/>ui/* · utils/*.html · styles/*"]
        CTRL["Controladores y Filtros por Función<br/>scripts/auth/* · scripts/common/* · scripts/asistente/* · scripts/doctor/*<br/>utils/filtros/*.php"]
        SVC["Capa de Servicios HTTP<br/>service/api_config.js · auth_service.js · asistente_service.js · doctor_service.js"]

        ROOT --> PUB
        PUB --> CTRL
        ASIST --> UI
        DOC --> UI
        ADMIN --> UI
        ASIST --> CTRL
        DOC --> CTRL
        CTRL --> SVC
    end

    subgraph Backend["medicDateApis/apisWeb (Servidor REST PHP)"]
        HELPER["Middleware y Validación de Rol/Sesión<br/>config/conexion.php · config/api_helper.php"]
        API_AUTH["Autenticación del Personal<br/>auth/login.php"]
        API_ASIST["Endpoints Asistente (Solo Lectura)<br/>apis_asist/agenda_general.php<br/>apis_asist/ficha_pacientes.php"]
        API_DOC["Endpoints Médico<br/>priv_doc/resumen.php<br/>priv_doc/cargar_agenda_doc.php<br/>priv_doc/notas_cita.php<br/>priv_doc/cargar_pacientes.php"]

        SVC <-->|"HTTPS JSON (no-store)"| API_AUTH
        SVC <-->|"HTTPS JSON (no-store)"| API_ASIST
        SVC <-->|"HTTPS JSON (no-store)"| API_DOC
        API_AUTH --> HELPER
        API_ASIST --> HELPER
        API_DOC --> HELPER
    end

    subgraph Datos["Base de Datos MySQL / MariaDB (3FN)"]
        DB[("innegone_bd_medicdate<br/>persona · usuario · rol · empleado · doctor · asistente<br/>paciente · cita · historial_cita · auditoria · hero_slide<br/>especialidad · tipo_atencion · horario_atencion · consultorio<br/>resena · pregunta_frecuente · aviso_legal")]
        HELPER <-->|"Consultas Preparadas mysqli"| DB
    end
```

### Principios Arquitectónicos
- **Separación de responsabilidades:**
  - `index.php`: Único archivo de entrada en la raíz del proyecto (portal público principal).
  - `pages/public/`: Todas las páginas públicas del portal (`especialidades.php`, `especialidad.php`, `faq.php`, `aviso.php`) y pantallas de autenticación (`login.php`, `recuperar.html`, `logout.php`).
  - `pages/private/`: Pantallas privadas organizadas por rol (`admin`, `asistente`, `doctor`).
  - `includes/`: Fragmentos PHP compartidos del portal público y del panel de administración (`head.php`, `header.php`, `pie_esp.php`, `guardia.php`, `menu_admin.php`, `barra_admin.php`).
  - `ui/` y `utils/`: Fragmentos HTML reutilizables (menús laterales por perfil y ventanas modales de detalle de cita e historial clínico) y utilidades de filtrado en PHP.
  - `styles/`: Todas las hojas de estilo del proyecto (`estilos.css`, `especialidades.css`, `faq_aviso.css` y `panel_privado.css`).
  - `scripts/`: Controladores JavaScript organizados por función (`auth`, `common`, `asistente`, `doctor`) usando funciones nombradas tradicionales.
  - `service/`: Configuración centralizada de la API, manejo estricto de sesión sin valores por defecto y clientes HTTP por rol (`AuthService`, `AsistenteService` y `DoctorService`).
- **Tiempo real sin interferencia de caché:** Todas las peticiones HTTP se ejecutan con `cache: 'no-store'` y los endpoints PHP emiten encabezados `Cache-Control: no-store, no-cache, must-revalidate, max-age=0`.
- **Seguridad y aislamiento por rol:**
  - La sesión se almacena y valida únicamente tras autenticarse (`MedicDateApi.guardarSesion` / `MedicDateApi.obtenerSesion`); si no existe una sesión válida para el rol requerido, los servicios rechazan la petición y las vistas privadas redirigen automáticamente a `pages/public/login.php`.
  - El perfil **Asistente** opera estrictamente en modo **solo lectura (`GET`)** y las consultas SQL excluyen las notas clínicas internas del médico (`notas_internas`).
  - El perfil **Médico** solo puede consultar y atender citas donde `cita.id_empleado` coincide con su propio identificador de empleado autenticado.

---

## 2. Estructura del Proyecto

### 2.1 Repositorio Frontend (`MedicDate-web`)

```text
MedicDate-web/
├── index.php                                   # Portal público principal (Inicio, carrusel dinámico desde BD, servicios, médicos, reseñas, ubicación)
├── README.md                                   # Documentación de arquitectura y funcionamiento
│
├── includes/
│   ├── head.php                                # Cabecera HTML y carga de fuentes, Bootstrap y styles/estilos.css
│   ├── header.php                              # Barra de navegación del portal público (soporta $rutaBase)
│   ├── pie_esp.php                             # Pie de página del portal público (soporta $rutaBase)
│   ├── guardia.php                             # Guardia de sesión PHP para vistas de administración
│   ├── menu_admin.php                          # Menú lateral del panel de administración
│   └── barra_admin.php                         # Barra superior con usuario activo y cierre de sesión del administrador
│
├── img/
│   ├── logo.svg                                # Logotipo institucional MedicDate
│   ├── logo-blanco.svg
│   └── hero/                                   # Imágenes subidas para los slides del carrusel hero
│
├── styles/
│   ├── estilos.css                             # Estilos del portal público, login y recuperación de contraseña
│   ├── especialidades.css                      # Estilos de listado y detalle público de especialidades
│   ├── faq_aviso.css                           # Estilos de preguntas frecuentes y aviso de privacidad
│   └── panel_privado.css                       # Sistema de diseño MD3 para paneles privados, tablas, tarjetas, gráficas y modales
│
├── pages/
│   ├── public/
│   │   ├── especialidades.php                  # Catálogo público de especialidades médicas activas
│   │   ├── especialidad.php                    # Detalle público de una especialidad y médicos asignados con sus horarios
│   │   ├── faq.php                             # Página pública de preguntas frecuentes ordenadas
│   │   ├── aviso.php                           # Página pública del aviso de privacidad
│   │   ├── login.php                           # Pantalla de inicio de sesión del personal
│   │   ├── logout.php                          # Cierre de sesión PHP del panel administrativo
│   │   └── recuperar.html                      # Flujo de recuperación de contraseña por pregunta secreta
│   └── private/
│       ├── admin/
│       │   ├── panel.html                      # Panel general del administrador
│       │   ├── cuenta.html                     # Gestión de cuenta del administrador
│       │   ├── hero.php                        # CRUD administrativo de imágenes/slides del carrusel hero
│       │   ├── especialidades.php              # CRUD administrativo de especialidades médicas
│       │   ├── resenas.php                     # CRUD administrativo de reseñas de pacientes
│       │   ├── faq.php                         # CRUD administrativo de preguntas frecuentes
│       │   └── aviso.php                       # Edición administrativa del aviso de privacidad
│       ├── asistente/
│       │   ├── agenda_general.html             # Vista de agenda general de todos los médicos (Asistente)
│       │   └── pacientes.html                  # Directorio y ficha de pacientes con sus citas (Asistente)
│       └── doctor/
│           ├── resumen.html                    # Dashboard del médico: KPIs, próxima cita, gráfica 7 días y agenda de hoy
│           ├── mi_agenda.html                  # Agenda del médico filtrable por lapso (Hoy, Próximos 7 días, Todas) y estado
│           └── mis_pasientes.html              # Pacientes atendidos por el médico e historial clínico
│
├── ui/
│   ├── lateral_panel_asistente.html            # Menú lateral de navegación para el perfil Asistente
│   └── lateral_panel_doctor.html               # Menú lateral de navegación para el perfil Médico
│
├── service/
│   ├── api_config.js                           # Configuración base de la API REST, guardado/validación de sesión y cliente fetch
│   ├── auth_service.js                         # Autenticación del personal contra auth/login.php y persistencia de sesión
│   ├── asistente_service.js                    # Métodos de consumo de APIs para el perfil Asistente
│   └── doctor_service.js                       # Métodos de consumo de APIs para el perfil Médico
│
├── scripts/
│   ├── auth/
│   │   ├── login.js                            # Validación, inicio de sesión y redirección por rol en pages/public/login.php
│   │   └── recuperar.js                        # Navegación por pasos y controles de contraseña en pages/public/recuperar.html
│   ├── common/
│   │   ├── ui_common.js                        # Layout privado, guardia de sesión, modales, badges de estado, fechas y toast
│   │   └── filtros.js                          # Funciones de búsqueda y filtrado en cliente por texto, lapso y estado
│   ├── asistente/
│   │   ├── agenda.js                           # Controlador de pages/private/asistente/agenda_general.html
│   │   └── pacientes.js                        # Controlador de pages/private/asistente/pacientes.html
│   └── doctor/
│       ├── resumen.js                          # Controlador de pages/private/doctor/resumen.html
│       ├── agenda.js                           # Controlador de pages/private/doctor/mi_agenda.html
│       └── pacientes.js                        # Controlador de pages/private/doctor/mis_pasientes.html
│
└── utils/
    ├── ventana_descripcion_cita.html           # Plantilla modal reutilizable para ver/atender una cita
    ├── ventana_historial_paciente.html         # Plantilla modal reutilizable para ficha e historial de citas del paciente
    └── filtros/
        ├── buscar_paciente.php                 # Filtro PHP de búsqueda de pacientes (nombre, correo, teléfono)
        ├── buscar_paciente_medico.php          # Filtro PHP de búsqueda de pacientes del médico (incluye alergias)
        ├── filtrar_citas_lapsos_tiempo.php     # Filtro PHP de citas por lapso (hoy, semana, mes, todas) o fecha exacta
        ├── filtrar_por_estados.php             # Filtro PHP de citas por estado normalizado o etiqueta visual
        └── limpiar_filtros.php                 # Restablecimiento de parámetros de filtrado por módulo
```

### 2.2 Backend de APIs Web (`medicDateApis/apisWeb`)
Desplegado en `https://medicdate.innego.net/web/apis/medicdate`:

```text
medicDateApis/apisWeb/
├── config/
│   ├── conexion.php                            # Conexión MySQLi (UTF-8 mb4) a innegone_bd_medicdate
│   └── api_helper.php                          # Encabezados CORS/no-cache, respuestas JSON, validación de sesión/rol y auditoría
├── auth/
│   └── login.php                               # POST: Autenticación del personal y devolución de datos de sesión/usuario
├── apis_asist/
│   ├── agenda_general.php                      # GET: Agenda general, KPIs, catálogo de médicos y detalle de cita sin notas internas
│   └── ficha_pacientes.php                     # GET: Directorio de pacientes y ficha individual con citas (solo lectura)
└── priv_doc/
    ├── resumen.php                             # GET: Perfil del médico, KPIs, siguiente cita, gráfica de 7 días y agenda de hoy
    ├── cargar_agenda_doc.php                   # GET: Agenda del médico por lapso/estado y detalle de cita con notas e historial
    ├── notas_cita.php                          # POST: Transacción para guardar notas internas y marcar cita como atendida
    └── cargar_pacientes.php                    # GET/POST: Pacientes del médico, historial de consultas, alergias y notas médicas
```

---

## 3. Funcionamiento por Módulo

### 3.1 Portal Público, Acceso y Administración (`index.php`, `pages/public/`, `pages/private/admin/`)
- **Inicio (`index.php`):** Presenta el carrusel institucional cargado dinámicamente desde `hero_slide`, catálogo de servicios médicos, directorio de especialistas, reseñas publicadas de pacientes y mapa de ubicación del centro médico.
- **Páginas públicas informativas (`pages/public/`):**
  - `especialidades.php` y `especialidad.php`: Catálogo de especialidades activas y ficha individual con los médicos y horarios vigentes asignados.
  - `faq.php`: Preguntas frecuentes activas ordenadas dinámicamente.
  - `aviso.php`: Aviso de privacidad institucional cargado desde la base de datos.
- **Acceso y recuperación (`pages/public/login.php`, `pages/public/recuperar.html`, `pages/public/logout.php`):** Valida las credenciales contra `auth/login.php`, persiste la sesión en `sessionStorage` mediante `MedicDateApi.guardarSesion()` y redirige al panel correspondiente (`../private/admin/panel.html`, `../private/asistente/agenda_general.html` o `../private/doctor/resumen.html`).
- **Panel del Administrador (`pages/private/admin/`):** Gestión de imágenes del carrusel (`hero.php`), especialidades (`especialidades.php`), reseñas (`resenas.php`), preguntas frecuentes (`faq.php`) y aviso de privacidad (`aviso.php`), protegidos por `includes/guardia.php`.

---

### 3.2 Módulo del Asistente (`pages/private/asistente/`)

Diseñado bajo una política estricta de **solo lectura**: las citas son reservadas por los pacientes desde la aplicación móvil Android y el asistente las consulta para recepción y orientación.

1. **Agenda general (`agenda_general.html` + `scripts/asistente/agenda.js`):**
   - Muestra **4 indicadores superiores**: *Citas de hoy*, *Programadas*, *Pacientes* y *Médicos*.
   - **Filtros combinables:** por *Día* (`YYYY-MM-DD`), por *Médico* (cargado dinámicamente de la BD) y por *Estado* (`Programada`, `Atendida`, `Cancelada`), más botón *Limpiar*.
   - **Detalle de cita (`ventana_descripcion_cita.html`):** Al pulsar **Ver**, consulta `apis_asist/agenda_general.php?id_cita=X` y despliega fecha, paciente, teléfono, médico, especialidad, motivo y estado, **ocultando cualquier nota clínica interna del médico**.
2. **Pacientes (`pacientes.html` + `scripts/asistente/pacientes.js`):**
   - Lista todos los pacientes activos con buscador instantáneo por nombre, correo o teléfono.
   - **Ficha del paciente (`ventana_historial_paciente.html`):** Al pulsar **Ver ficha**, consulta `apis_asist/ficha_pacientes.php?id_paciente=X` y muestra sus datos de contacto, edad calculada desde `fecha_nacimiento` y la tabla de citas registradas.

---

### 3.3 Módulo del Médico (`pages/private/doctor/`)

Todas las vistas filtran automáticamente en el servidor por el `id_empleado` vinculado al médico autenticado, garantizando que cada doctor consulte y gestione únicamente sus propias citas y pacientes.

1. **Resumen (`resumen.html` + `scripts/doctor/resumen.js`):**
   - **Encabezado personalizado:** Muestra el saludo con el nombre del doctor, sus especialidades concatenadas y sus días/horarios de atención registrados en `horario_atencion`.
   - **5 tarjetas KPI:** *Citas hoy*, *Por atender hoy*, *Atendidas hoy*, *Próximos 7 días* y *Pacientes*.
   - **Siguiente por atender**, **Gráfica de barras (7 días)** y **Agenda de hoy**.
2. **Mi agenda (`mi_agenda.html` + `scripts/doctor/agenda.js`):**
   - **Filtros por lapso:** Conmutador rápido entre *Hoy*, *Próximos 7 días* y *Todas*, combinado con filtro por *Estado* (`Programada`, `Atendida`, `Cancelada`).
   - **Modal de atención clínica (`ventana_descripcion_cita.html`):** Permite capturar y actualizar `notas_internas` y marcar la cita como atendida desde la fecha programada (`DATE(inicio) <= CURDATE()`).
3. **Mis pacientes (`mis_pasientes.html` + `scripts/doctor/pacientes.js`):**
   - Lista los pacientes atendidos por el médico e incluye el modal **Historial contigo** (`ventana_historial_paciente.html`) con alergias y notas por consulta.
