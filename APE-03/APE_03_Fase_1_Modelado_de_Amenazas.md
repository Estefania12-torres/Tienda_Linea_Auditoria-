# UNIVERSIDAD NACIONAL DE LOJA · CARRERA DE COMPUTACIÓN
## Guía APE 03 — Fase 1: Modelado de Amenazas (DFD, STRIDE y DREAD)

- **Asignatura:** Software Security (Ciclo 8 · Unidad 2)
- **Docente:** Valeria Herrera Salazar
- **Integrantes:**
  - Bradley Alexander Poma Vera
  - Estefanía Carolina Torres Balcazar
  - Andersson Ambuludí
- **Aplicación / Proyecto:** Tienda de Productos
- **Enlace al repositorio GitHub:** https://github.com/Estefania12-torres/Tienda_Linea_Auditoria-
- **Fecha:** 03 – 04 de diciembre de 2026

---

## 1. Diagrama de Flujo de Datos (DFD)

### A. DFD de Contexto

```mermaid
flowchart LR
    C["Entidad Externa:<br/>Cliente / Visitante"]
    A["Entidad Externa:<br/>Administrador"]
    S(["Proceso Central:<br/>Tienda de Productos<br/>(Aplicación Web PHP)"])
    BD[("Almacén:<br/>Base de Datos MySQL<br/>(onlineshop)")]

    C -- "1. Navegación, búsqueda, login, carrito, checkout" --> S
    S -- "2. Catálogo HTML, estado de pedido, confirmaciones" --> C
    A -- "3. Gestión de productos, usuarios, pedidos" --> S
    S -- "4. Panel administrativo y reportes" --> A
    S <-- "5. Consultas y persistencia SQL" --> BD
```

### B. DFD Nivel 0 (Descomposición por Procesos y Límites de Confianza)

```mermaid
flowchart TB
    C["Entidad Externa:<br/>Cliente / Visitante"]
    A["Entidad Externa:<br/>Administrador"]

    subgraph TB1["Límite de Confianza 1: Internet / Navegador <-> Servidor Web"]
        P1(["1.0 Gestión de Autenticación<br/>y Sesiones<br/>(login.php, register.php, session_security.php)"])
        P2(["2.0 Catálogo, Búsqueda<br/>y Reseñas<br/>(store.php, product.php, action.php, review_action.php)"])
        P3(["3.0 Carrito y Proceso de Compra<br/>(cart.php, checkout.php, checkout_process.php, myorders.php)"])
        P4(["4.0 Panel de Administración<br/>(admin/login.php, add_products.php, manageuser.php, orders.php)"])
    end

    subgraph TB2["Límite de Confianza 2: Servidor Web <-> Capa de Datos"]
        D1[("D1: user_info / admin_info<br/>(Credenciales y perfiles)")]
        D2[("D2: products / categories / reviews<br/>(Catálogo y reseñas)")]
        D3[("D3: cart / orders / orders_info<br/>(Carrito y pedidos)")]
        D4[("D4: logs / sesión PHP<br/>(Cookies PHPSESSID y archivos)")]
    end

    C -- "Credenciales, registro" --> P1
    C -- "Consultas, filtros, reseñas" --> P2
    C -- "Ítems, datos de envío/pago" --> P3
    A -- "Credenciales admin, CRUD catálogo/usuarios" --> P4

    P1 <-- "Valida/inserta usuario" --> D1
    P1 <-- "Crea/valida sesión" --> D4
    P2 <-- "Lee/escribe productos y reseñas" --> D2
    P3 <-- "Lee/escribe carrito y órdenes" --> D3
    P4 <-- "Gestiona usuarios, productos y órdenes" --> D1
    P4 <-- "Actualiza inventario" --> D2
    P4 <-- "Consulta/actualiza pedidos" --> D3
```

---

## 2. Matriz de Amenazas STRIDE

| ID | Elemento del DFD | STRIDE | Amenaza concreta | OWASP Top 10:2025 | Control de mitigación |
| :--- | :--- | :---: | :--- | :---: | :--- |
| **AM-01** | **Proceso 1.0:** `login.php` / `register.php` | **S / T** | Un atacante inyecta payloads SQL (`' OR 1=1 --`) en los campos de correo o contraseña para eludir la autenticación y acceder como otro usuario. | **A05** (Injection) | Usar consultas preparadas (`mysqli_prepare` / PDO) con parámetros enlazados y validar tipos de entrada en el servidor. |
| **AM-02** | **Proceso 3.0:** `myorders.php` / `checkout_process.php` | **I / E** | Un usuario autenticado modifica el parámetro `order_id` o `user_id` en la petición para consultar o alterar pedidos de otros clientes (IDOR). | **A01** (Broken Access Control) | Verificar en el servidor que `$_SESSION['uid']` coincida con el `user_id` propietario del pedido antes de mostrar o modificar registros. |
| **AM-03** | **Proceso 2.0:** `store.php` / `review_action.php` | **T / I** | Un atacante introduce scripts maliciosos (`<script>...</script>`) en el buscador o en una reseña de producto (XSS reflejado/almacenado) para robar cookies de sesión. | **A05** (Injection / XSS) | Escapar toda salida dinámica con `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')` y aplicar Content Security Policy (CSP). |
| **AM-04** | **Proceso 4.0:** `admin/admin/add_products.php` / `manageuser.php` | **S / E** | Un usuario sin privilegios accede directamente a rutas administrativas o ejecuta acciones de creación/eliminación de productos sin validación de rol ni token anti-CSRF. | **A01** (Broken Access Control) | Exigir validación estricta de sesión y rol de administrador en cada endpoint de `admin/` e implementar tokens CSRF en formularios. |
| **AM-05** | **Almacén D1:** `user_info` / `admin_info` | **I** | Si ocurre una fuga de la base de datos o un volcado SQL, las contraseñas almacenadas con hash débil (MD5/SHA1 o texto plano) pueden ser descifradas fácilmente. | **A04** (Cryptographic Failures) | Almacenar contraseñas exclusivamente con `password_hash()` (`PASSWORD_ARGON2ID` o `BCRYPT`) y verificar con `password_verify()`. |
| **AM-06** | **Flujo de Datos:** `Cliente <-> Servidor` (`PHPSESSID`) | **S / I** | Interceptación o secuestro de la cookie de sesión en tránsito por falta de cifrado HTTPS o ausencia de banderas de seguridad en la cookie. | **A07** (Authentication Failures) | Forzar HTTPS (HSTS) y configurar cookies con `HttpOnly`, `Secure` y `SameSite=Lax/Strict` en `session_security.php`. |
| **AM-07** | **Proceso 3.0 / 4.0:** `checkout_process.php` / `orders.php` | **R** | Un usuario o administrador niega haber realizado una compra, cancelación o modificación de estado de pedido por falta de trazabilidad. | **A09** (Security Logging & Alerting Failures) | Registrar eventos críticos (login, fallos de acceso, compras, cambios de rol/precio) con timestamp, IP y `user_id` en logs íntegros. |
| **AM-08** | **Proceso 2.0 / 3.0:** `action.php` / `checkout_process.php` | **D** | Envío masivo de peticiones automatizadas (agregado masivo al carrito o consultas pesadas sin paginación) que saturan Apache/PHP y MySQL. | **A06** (Insecure Design) | Implementar rate limiting, límites de cantidad por carrito/petición y paginación estricta en consultas SQL. |

---

## 3. Priorización DREAD (3 amenazas principales)

| Amenaza | D | R | E | A | D | Promedio | Nivel | Justificación |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :--- |
| **Top 1: AM-01** — Inyección SQL (SQLi) en `login.php` y consultas de catálogo | 10 | 9 | 9 | 10 | 9 | **9,4** | **Crítico** | Permite acceso no autenticado y extracción/modificación total de la BD `onlineshop` (**D=10**), afecta a todos los usuarios (**A=10**), es altamente reproducible con payloads simples (**R=9**) y detectable por cualquier escáner (**D=9**). |
| **Top 2: AM-04** — Acceso no autorizado / Escalación de privilegios en `admin/` | 9 | 8 | 8 | 9 | 8 | **8,4** | **Alto** | Compromete la integridad del catálogo, precios y gestión de usuarios (**D=9**); afecta a toda la operación de la tienda (**A=9**) y requiere solo conocer la URL administrativa si falta control de rol (**E=8**). |
| **Top 3: AM-02** — IDOR en consulta/gestión de pedidos (`myorders.php`) | 8 | 9 | 8 | 8 | 7 | **8,0** | **Alto** | Expone datos personales y detalles de compra de otros clientes (**D=8**); es trivial de reproducir cambiando el ID en la petición (**R=9**, **E=8**) y afecta a cualquier cliente con pedidos registrados (**A=8**). |

---

## 4. Preguntas de Control

**1. ¿Por qué el modelado de amenazas debe realizarse sobre un diagrama de flujo de datos (DFD) y no directamente sobre el código fuente? ¿Qué papel cumplen los límites de confianza frente a amenazas de suplantación y repudio?**

* **Respuesta:** El modelado de amenazas se realiza sobre un DFD porque ofrece una **vista arquitectónica de alto nivel** de cómo interactúan los usuarios, procesos, almacenes y flujos de datos, permitiendo identificar riesgos de diseño (como falta de autenticación, ausencia de cifrado en tránsito o controles de acceso inexistentes) antes o independientemente de los detalles de implementación. Analizar solo el código fuente hace perder la visión global del sistema y dificulta detectar amenazas estructurales.
* **Papel de los límites de confianza:** Los límites de confianza (*trust boundaries*) marcan las fronteras donde los datos pasan de una zona de menor confianza (ej. Internet/navegador) a una de mayor confianza (ej. servidor web o base de datos). Frente a la **suplantación (Spoofing)**, obligan a implementar autenticación fuerte en cada cruce de frontera; frente al **repudio (Repudiation)**, indican exactamente dónde se deben validar identidades y generar registros de auditoría (*logs*) para garantizar trazabilidad.

**2. STRIDE clasifica las amenazas y DREAD las prioriza. ¿Qué aporta cada metodología por separado y por qué es necesaria la priorización cuando los recursos son limitados?**

* **Respuesta:**
  * **STRIDE** aporta una **identificación sistemática y exhaustiva** de *qué* puede salir mal en cada elemento del DFD, categorizando las amenazas en seis tipos (*Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege*).
  * **DREAD** aporta un **criterio cuantitativo de evaluación del riesgo** (*Damage, Reproducibility, Exploitability, Affected Users, Discoverability*), asignando puntajes del 1 al 10 para ordenar las amenazas según su impacto y facilidad de explotación.
  * **Necesidad de priorización:** En proyectos reales, el tiempo, el presupuesto y el personal de desarrollo son limitados. Priorizar permite enfocar los esfuerzos primero en las amenazas **críticas y altas** (como SQLi o acceso indebido al panel admin) que representan el mayor riesgo para el negocio, evitando desperdiciar recursos en hallazgos de bajo impacto mientras persisten vulnerabilidades graves.
