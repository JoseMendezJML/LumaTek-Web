# Términos y Condiciones — Plan de implementación

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Cada cuenta nueva de LumaTek (los cuatro caminos de alta) exige aceptar los Términos y Condiciones, y el servidor guarda la fecha y la versión aceptadas.

**Architecture:** La versión vigente vive en `config/legal.php`. Laravel valida `terms_accepted` en cada camino de alta y guarda `users.terms_accepted_at` y `users.terms_version` mediante un único helper del modelo. El texto es una página Blade pública (`/terminos`). El móvil muestra una casilla y abre esa misma página con `url_launcher`.

**Tech Stack:** Laravel 13 / PHPUnit, Blade + JS sin framework, Flutter (provider, http MockClient, url_launcher).

**Spec:** `docs/superpowers/specs/2026-11-29-terminos-condiciones-design.md`

## Global Constraints

- Rama `feature/terminos-condiciones` en ambos repos, creada desde `develop`. En el web ya existe; en `LumaTek-Mobile` hay que crearla en la tarea 4.
- **Commits:** solo con autorización expresa del usuario (AGENTS.md, regla 15). Los pasos de commit dicen "pedir autorización".
- Sin `migrate:fresh` ni `db:wipe`. La migración es solo aditiva y sus columnas aceptan nulos.
- Nombre del campo en todas las peticiones: `terms_accepted` (booleano, regla `accepted`).
- Mensaje de error exacto: `Debes aceptar los Términos y Condiciones.`
- Versión inicial: `config('legal.terms_version')` = `'2026-11-29'`.
- Ruta: `GET /terminos`, nombre `legal.terms`.
- Texto de la casilla, igual en web y móvil: `Acepto los Términos y Condiciones`. "Términos y Condiciones" es el enlace.
- El login con Google de cuentas existentes no cambia y no pide `terms_accepted`.

## Review Focus

1. **Cuenta de Google existente que manda `company_name`** (p. ej. una app reinstalada): debe iniciar sesión sin pedir términos. Se cubre en la tarea 3 con `test_mobile_existing_user_with_company_name_does_not_need_terms`.
2. **`terms_accepted` con valores que no son verdaderos** (`false`, `"0"`, `"no"`, ausente): rechazo 422 sin crear empresa. Se cubre en la tarea 2 con un data provider.
3. **Registro rechazado por los términos tras un error previo** (web): el botón vuelve a habilitarse y el mensaje se muestra. Lo revisa el implementador en el manejador de errores existente de `register.blade.php`.
4. **Primer paso de Google móvil sin `company_name`**: sigue devolviendo `company_required`, no un error de términos. Se cubre en la tarea 3 en `test_mobile_new_user_needs_company_and_gets_free_subscription`, sin cambiar la primera aserción.
5. **URL de términos en el móvil cuando `API_URL` termina en `/api/`** (con barra final): debe dar `…/terminos`. Se cubre en la tarea 4 con `AppConfig.termsUrlFrom`.

---

### Task 1: Versión, columnas y página `/terminos`

**Files:**
- Create: `config/legal.php`
- Create: `database/migrations/2026_11_29_010000_add_terms_acceptance_to_users.php`
- Create: `resources/views/legal/terms.blade.php`
- Modify: `app/Models/User.php` (`$fillable`, `casts()` y un nuevo helper estático)
- Modify: `routes/web.php` (ruta pública junto a `/app`)
- Modify: `resources/views/landing.blade.php:2124-2136` (columna "Cuenta" del pie)
- Test: `tests/Feature/TermsPageTest.php`

**Interfaces:**
- Produces: `User::termsAcceptance(): array`, que devuelve `['terms_accepted_at' => now(), 'terms_version' => config('legal.terms_version')]`. Las tareas 2 y 3 lo mezclan en `User::create([...])`.
- Produces: la ruta `legal.terms`.

- [ ] **Step 1: Write the failing tests** en `TermsPageTest`:
  - `test_terms_page_is_public_and_shows_version`: `get('/terminos')` responde 200, contiene `Términos y Condiciones` y contiene `config('legal.terms_version')`.
  - `test_landing_footer_links_to_terms`: `get('/')` contiene `route('legal.terms')`.
  - `test_terms_acceptance_helper_uses_current_version`: `User::termsAcceptance()['terms_version']` es igual a `'2026-11-29'`, y `terms_accepted_at` es una instancia de Carbon.
- [ ] **Step 2: Run** `php artisan test --filter=TermsPageTest`. Expected: FAIL (ruta o método inexistente).
- [ ] **Step 3: Implement:**
  - El config devuelve `['terms_version' => '2026-11-29']`.
  - La migración añade `timestamp('terms_accepted_at')->nullable()` y `string('terms_version', 20)->nullable()` después de `status`, con un `down()` que las elimina.
  - En el modelo: fillable, cast `'terms_accepted_at' => 'datetime'` y el helper.
  - `Route::view('/terminos', 'legal.terms')->name('legal.terms')`.
  - La vista extiende `layouts.auth` (o es una vista simple con el mismo CSS de la portada; lo decide el implementador). Muestra versión y fecha, más un aviso visible: "Borrador sujeto a revisión legal".
  - Secciones del borrador: aceptación; descripción del servicio (monitoreo de invernaderos, sensores IoT ESP32, riego, alertas, reportes); cuentas y empresas (aislamiento entre empresas, responsabilidad del administrador sobre sus empleados); uso aceptable; dispositivos IoT y lecturas (sin garantía de exactitud ni de continuidad, el riego automático no sustituye la supervisión); Luma, asistente con IA (respuestas orientativas que pueden contener errores, se procesan con un proveedor externo, límites de uso); planes y pagos (Gratis y Pro, pago externo verificado manualmente, sin cobros automáticos); datos y privacidad (qué se guarda, uso para operar el servicio); disponibilidad y limitación de responsabilidad; suspensión y baja; cambios a los términos (nueva versión con fecha); contacto.
  - Enlace `Términos y Condiciones` en la columna "Cuenta" del pie de la portada.
- [ ] **Step 4: Run** `php artisan test --filter=TermsPageTest`. Expected: PASS.
- [ ] **Step 5: Commit** (pedir autorización): `feat: agregar página de términos y columnas de aceptación`

### Task 2: Registro con correo y contraseña (web y móvil comparten `/api/register`)

**Files:**
- Modify: `app/Http/Requests/RegisterRequest.php` (regla y mensaje)
- Modify: `app/Http/Controllers/Api/AuthController.php:43-51` (mezclar `User::termsAcceptance()`)
- Modify: `resources/views/auth/register.blade.php`: casilla antes del botón (`id="terms_accepted"`, `required`, enlace con `target="_blank"` a `route('legal.terms')`) y `terms_accepted: document.getElementById('terms_accepted').checked` en el cuerpo del `fetch`.
- Modify (payloads de pruebas existentes, añadir `'terms_accepted' => true`): `tests/Feature/EmailVerificationTest.php:44` (`registration()`), `tests/Feature/SpanishLocalizationTest.php:56` y `:93`, `tests/Feature/PlatformAccessTest.php:155`
- Test: `tests/Feature/TermsAcceptanceTest.php`

**Interfaces:**
- Consumes: `User::termsAcceptance()` (tarea 1).

- [ ] **Step 1: Write the failing tests** en `TermsAcceptanceTest`. Hay que sembrar el rol `company_admin` y el plan `free` igual que `EmailVerificationTest`.
  - `test_register_requires_terms(mixed $value)` con un data provider: ausente, `false`, `'0'`, `'no'`. Para cada uno, `postJson('/api/register', payload)` debe dar 422, `assertJsonValidationErrors(['terms_accepted' => 'Debes aceptar los Términos y Condiciones.'])`, y `companies` y `users` sin ese correo.
  - `test_register_stores_terms_acceptance`: con `terms_accepted => true` responde 201, `terms_version === '2026-11-29'` y `terms_accepted_at` no es nulo.
  - `test_register_page_shows_terms_checkbox`: `get('/register')` contiene `name="terms_accepted"` y `route('legal.terms')`.
- [ ] **Step 2: Run** `php artisan test --filter=TermsAcceptanceTest`. Expected: FAIL.
- [ ] **Step 3: Implement:** la regla `'terms_accepted' => ['accepted']`, el mensaje `terms_accepted.accepted` (y `.required` si se usa) con el texto exacto, el merge en `User::create`, y los cambios de la vista.
- [ ] **Step 4: Update** los payloads de las pruebas existentes listadas arriba.
- [ ] **Step 5: Run** `php artisan test`. Expected: toda la suite en verde.
- [ ] **Step 6: Commit** (pedir autorización): `feat: exigir aceptación de términos en el registro`

### Task 3: Alta con Google (web y móvil)

**Files:**
- Modify: `app/Services/GoogleAccountService.php:139-155`: `registerCompanyOwner` mezcla `User::termsAcceptance()` en `User::create`. La firma no cambia, porque quien llama valida antes.
- Modify: `app/Http/Controllers/GoogleAuthController.php:206-217`: añadir `'terms_accepted' => ['accepted']` y su mensaje al `validate` de `complete()`.
- Modify: `resources/views/auth/google-complete.blade.php`: casilla `name="terms_accepted" value="1" required` con enlace, antes del botón.
- Modify: `app/Http/Controllers/Api/MobileGoogleAuthController.php`: en la rama "usuario nuevo", **después** del `if (! $request->filled('company_name'))` y antes de `registerCompanyOwner`, validar `terms_accepted` como `accepted` con el mensaje exacto (422 estándar con `errors.terms_accepted`). La rama de usuario existente no cambia.
- Modify (payloads existentes): `tests/Feature/GoogleAuthTest.php:174` y `:323-326`, y `tests/Feature/SpanishLocalizationTest.php:105` (añadir `terms_accepted`, para que siga fallando solo por la longitud).
- Test: `tests/Feature/TermsAcceptanceTest.php` (usa los helpers `fakeGoogleUser`/`fakeTokenInfo`; copiarlos de `GoogleAuthTest` o extraerlos a un trait en `tests/Concerns/`, a elección del implementador)

**Interfaces:**
- Consumes: `User::termsAcceptance()` (tarea 1).

- [ ] **Step 1: Write the failing tests:**
  - `test_web_google_signup_requires_terms`: tras `/auth/google/callback`, `post('/auth/google/complete', ['company_name' => 'X'])` redirige con `assertSessionHasErrors(['terms_accepted' => 'Debes aceptar los Términos y Condiciones.'])` y no existe el usuario.
  - `test_web_google_signup_stores_terms`: con `terms_accepted => '1'`, el usuario tiene `terms_version === '2026-11-29'`.
  - `test_mobile_google_signup_requires_terms`: `postJson('/api/auth/google', ['id_token' => 'token', 'company_name' => 'X'])` responde 422 con `errors.terms_accepted` y no se crea el usuario.
  - `test_mobile_google_signup_stores_terms`: con `terms_accepted => true` responde 201 y guarda la versión.
  - `test_mobile_existing_user_with_company_name_does_not_need_terms`: un usuario existente vinculado manda `company_name` sin `terms_accepted` y recibe 200 con `access_token`.
- [ ] **Step 2: Run** `php artisan test --filter=TermsAcceptanceTest`. Expected: los nuevos casos de Google fallan.
- [ ] **Step 3: Implement** los cambios listados.
- [ ] **Step 4: Update** los payloads existentes. La primera aserción de `test_mobile_new_user_needs_company_and_gets_free_subscription` (`company_required` sin `company_name`) debe seguir igual.
- [ ] **Step 5: Run** `php artisan test`. Expected: toda la suite en verde.
- [ ] **Step 6: Commit** (pedir autorización): `feat: exigir aceptación de términos en el alta con Google`

### Task 4: App móvil (`../LumaTek-Mobile`)

**Files:**
- Modify: `lib/config.dart`: `static String termsUrlFrom(String apiUrl)` (quita una barra final y el sufijo `/api`, luego añade `/terminos`) y `static String get termsUrl => termsUrlFrom(apiUrl)`.
- Create: `lib/widgets/terms_checkbox.dart`: `TermsCheckbox({required bool value, required ValueChanged<bool> onChanged, String? errorText})`, con `CheckboxListTile` o una fila; "Términos y Condiciones" es tocable y abre `AppConfig.termsUrl` con `launchUrl(..., mode: LaunchMode.externalApplication)`, como en `subscription_screen.dart:17`.
- Modify: `lib/services/auth_service.dart`: `register(...)` recibe `required bool termsAccepted` y manda `'terms_accepted': termsAccepted`. `completeGoogleSignup(String idToken, String companyName)` manda `terms_accepted: true` a través de `_sendGoogleToken(idToken, companyName:, termsAccepted: true)`. El login con Google sin empresa no manda el campo.
- Modify: `lib/screens/auth/register_screen.dart` y `lib/screens/auth/google_company_screen.dart`: estado `_terms = false`, `TermsCheckbox` antes del botón, y `_submit` muestra el error `Debes aceptar los Términos y Condiciones.` sin llamar al servicio si no está marcada.
- Modify: `lib/screens/more_screen.dart`: `ListTile` "Términos y Condiciones" (icono `Icons.description_outlined`) visible para todos los roles, en una sección `SectionTitle('Legal')` antes de "Cerrar sesión".
- Test: `test/terms_test.dart`

- [ ] **Step 0:** en `LumaTek-Mobile`, revisar `git status` y crear `feature/terminos-condiciones` desde `develop`.
- [ ] **Step 1: Write the failing tests** en `test/terms_test.dart`:
  - `termsUrlFrom`: `'http://10.0.2.2:8000/api'` da `'http://10.0.2.2:8000/terminos'`, y `'https://app.lumatek.site/api/'` da `'https://app.lumatek.site/terminos'`.
  - `register manda terms_accepted`: un `AuthService` con `ApiClient(client: MockClient(...))` captura el cuerpo de `/register` y comprueba `terms_accepted == true`.
  - `completeGoogleSignup manda terms_accepted`: lo mismo con `/auth/google` (devolver un JSON de sesión válido, como en las fixtures existentes).
  - widget `RegisterScreen sin casilla no envía`: llenar los campos válidos, tocar "Crear cuenta" y comprobar que aparece `Debes aceptar los Términos y Condiciones.` y que el MockClient no recibió ninguna petición.
  - widget `Más muestra Términos y Condiciones` para `employee` y para `company_admin` (reutilizar `openAs` de `more_screen_test.dart`).
- [ ] **Step 2: Run** `flutter test test/terms_test.dart`. Expected: FAIL.
- [ ] **Step 3: Implement** los cambios listados.
- [ ] **Step 4: Run** `flutter analyze && flutter test`. Expected: `No issues found!` y todas las pruebas en verde.
- [ ] **Step 5: Commit** (pedir autorización): `feat: aceptar términos y condiciones al crear la cuenta`

### Task 5: Verificación final

- [ ] Web: `php artisan test` en verde. `php artisan migrate` en la base local (aditiva; confirmar con el usuario si su base local tiene datos que le importen).
- [ ] Prueba manual sugerida al usuario: registro web con y sin casilla, el enlace del pie, `/terminos`, y el registro móvil en el emulador.
- [ ] Informar los archivos modificados, las pruebas y los riesgos (apps móviles viejas reciben 422; el texto es un borrador).
