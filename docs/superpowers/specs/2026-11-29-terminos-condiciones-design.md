# Términos y Condiciones con aceptación al crear la cuenta

Fecha: 2026-11-29 · Repos: `LumaTek-Web` y `LumaTek-Mobile` · Rama: `feature/terminos-condiciones` en ambos

## Intención

Que toda persona que crea una cuenta de LumaTek (dueño de empresa) acepte
los Términos y Condiciones, y que quede constancia en el servidor de quién
aceptó, cuándo y qué versión.

## Metas

- Página pública `/terminos` con el texto, enlazada desde la portada, el
  registro y el alta con Google.
- Casilla obligatoria "Acepto los Términos y Condiciones" en los cuatro
  caminos de alta: registro web, registro móvil, Google web y Google móvil.
- El servidor rechaza el alta si no llega `terms_accepted: true`, sin
  importar qué haga el cliente.
- Guardar `terms_accepted_at` y `terms_version` en el usuario.

## Fuera del alcance

- Re-aceptación para usuarios existentes, empleados o tras un cambio de
  versión (esa es la opción B, que se puede añadir después porque la versión
  ya queda guardada).
- Aviso de privacidad como documento aparte.
- Pantalla de términos nativa en Flutter: el móvil abre `/terminos`.

## Qué no debe pasar

- Que se pueda crear una cuenta sin aceptar llamando directamente a la API.
- Que el login de cuentas existentes, incluido el de Google, se rompa o
  empiece a pedir aceptación.
- Dos textos distintos de los términos (web y móvil).

## Restricciones

- Laravel 13 y Flutter. Respetar el JWT y los roles actuales. No usar `migrate:fresh`.
- Una migración solo aditiva: dos columnas que aceptan nulos en `users`.
- Las cuentas que ya existen quedan con `NULL`, que significa "creada antes
  de los términos".

## Enfoques considerados

- **Solo casilla en los clientes:** descartado porque no queda constancia y
  la API se puede saltar.
- **A. Aceptación guardada en el usuario (elegido):** validación en el
  servidor más dos columnas. Cubre lo pedido con el menor riesgo.
- **B. Tabla de aceptaciones y re-aceptación al iniciar sesión:** más
  completo, pero duplica el trabajo y toca el login y el JWT. Se deja para
  después.

## Diseño

**Web (Laravel)**
- `config/legal.php` con `terms_version` (por ejemplo `2026-11-29`) como
  única fuente de la versión vigente.
- Migración: `users.terms_accepted_at` (timestamp, nullable) y
  `users.terms_version` (string, nullable). Se añaden a `$fillable` y a los casts.
- `GET /terminos` (ruta `legal.terms`) con su vista Blade. Muestra la
  versión y la fecha.
- `RegisterRequest`: `terms_accepted` => `required|accepted`, con mensaje en
  español. `AuthController@register` guarda la fecha y la versión.
- `GoogleAccountService::registerCompanyOwner`, que comparten Google web y
  Google móvil, recibe la aceptación y guarda la fecha y la versión.
  - Google web (`/auth/google/complete`): casilla en el formulario y
    validación `accepted`.
  - Google móvil (`POST /api/auth/google`): solo para una cuenta nueva, es
    decir, cuando llega `company_name`, se exige `terms_accepted`. El login
    de cuentas existentes no cambia.
- Vistas: casilla con enlace (que se abre en una pestaña nueva) en
  `register.blade.php` y en `google-complete.blade.php`. Enlace en el pie de
  la portada.
- Texto: borrador redactado para LumaTek (multiempresa, sensores IoT, Luma
  con IA, pago manual de Pro, datos y responsabilidades), marcado como
  borrador para revisión.

**Móvil (Flutter)**
- `register_screen.dart` y `google_company_screen.dart`: casilla obligatoria
  y texto con enlace que abre `{apiUrl sin /api}/terminos` con `url_launcher`,
  que ya es dependencia. El botón no envía nada sin la casilla marcada.
- `AuthService` y `LumatekApi` envían `terms_accepted: true`.
- Menú "Más": entrada "Términos y Condiciones".

## Pruebas

- Feature tests (Laravel) para cada uno de los cuatro caminos:
  - Sin aceptación, responde 422 y no crea la empresa ni el usuario.
  - Con aceptación, guarda la fecha y la versión.
  - El login con Google de una cuenta existente sigue funcionando sin el campo.
  - `/terminos` responde 200.
- Móvil: `flutter analyze` y `flutter test`, más un widget test de la casilla.

## Riesgos

- **Versiones anteriores de la app móvil** ya instaladas no mandan
  `terms_accepted`, así que su registro fallará con un 422 cuyo mensaje
  pide aceptar los términos. Hay que publicar el móvil junto con la web.
- El texto legal es un borrador y debe revisarlo una persona responsable
  antes de producción.

## A criterio de quien implemente

Estilos de la casilla siguiendo los existentes, el orden exacto de las
secciones del texto y los nombres de los métodos auxiliares.
