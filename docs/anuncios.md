# Anuncios para la app móvil

El personal administrativo publica avisos que los alumnos ven en la pestaña **Anuncios** de la app.

## Panel administrativo

- Ruta fija: `/administrativo` (login "Panel administrativo"). No se enlaza desde el login de
  alumnos/docentes y no necesita variables en el `.env`. Las respuestas llevan
  `X-Robots-Tag: noindex`.
- Acceso: tabla `usuarios` con `tipo = Administrativo`, `nivel = 1` y `status = ACTIVO`
  (constantes en `AdministrativoController`). Se entra con usuario y contraseña (comparación en
  texto plano, igual que el resto del sistema). Sesión propia (`administrativo`), independiente de
  alumnos y docentes; login limitado a 5 intentos por minuto.
- Interfaz: mismo esquema que alumnos/docentes (`AdministrativoLayout`, basado en `MainLayout`):
  menú lateral con los módulos (por ahora solo **Anuncios**) y cerrar sesión en el menú de la
  derecha. Para sumar un módulo, se agrega a `opciones` del layout y a las rutas del grupo
  `administrativo`.
- Usuario: el valor de la columna `usuarios.correo`, que en administrativos suele ser un nombre de
  usuario y no un correo; no distingue mayúsculas ni espacios alrededor.
- Rutas de anuncios: `/administrativo/anuncios` (lista), `/nuevo`, `/{id}/editar`.
- Apagar y reactivar se hacen con axios desde la lista (responden JSON): piden confirmación, avisan
  con una notificación y actualizan solo la fila, sin recargar ni cambiar de página.
- Funciones: crear, editar, ocultar y volver a mostrar anuncios; ver todos con su estado
  (`vigente`, `programado`, `vencido`, `oculto`).
- Editor con formato (Quasar `q-editor`): negritas, cursivas, tamaños, colores, títulos, listas,
  alineación y enlaces.
- Vigencia: 7 días por defecto; se puede elegir de 1 a 30 días (`config/anuncios.php`). Termina al
  final del último día. Al volver a mostrar un anuncio vencido se le da una vigencia nueva desde hoy.
- Adjuntos opcionales: hasta 10 por anuncio, 10 MB cada uno; **solo PDF e imágenes** (`pdf, jpg,
  jpeg, png`), para poder verlos dentro del panel y de la app. Se valida extensión y contenido real.
  Se guardan fuera de `public` (`storage/app/anuncios/<id>/<uuid>.<ext>`). Word/Excel se exportan a
  PDF antes de subirlos.
- Ver adjuntos en el panel: en la lista, el botón "N archivos" despliega las miniaturas; al hacer
  clic se abre el visor (imagen o PDF en la misma página) con botón Descargar. En la edición, cada
  adjunto tiene "Ver". La vista en línea (`/administrativo/anuncios/archivos/{id}/ver`) solo sirve
  PDF/imágenes (`config('anuncios.mimes_vista_previa')`) con `X-Frame-Options: SAMEORIGIN`; lo
  demás se descarga.

Después de cambiar las páginas Vue hay que compilar el frontend (`npm run build`) para que el panel
aparezca en el servidor.

## Seguridad del contenido

- El HTML se sanea en el servidor con lista blanca (`App\Support\HtmlSanitizer`) al guardar **y** al
  entregarlo a la app o al panel. Se eliminan `script`, `style`, `iframe`, `img`, formularios,
  atributos `on*`, CSS distinto de `text-align`/`color`, y enlaces que no sean `http(s)`, `mailto` o
  `tel`.
- La app muestra el HTML con widgets nativos de Flutter (sin WebView ni JavaScript).
- Pruebas: `tests/Unit/HtmlSanitizerTest.php` (cargas típicas de XSS) y `tests/Feature/AnunciosTest.php`.

## API móvil

### `GET /api/v1/mobile/anuncios`

`Authorization: Bearer <token>` + `X-App-Key`. Devuelve solo anuncios visibles dentro de su vigencia.

```json
{
  "data": [
    {
      "id": 1,
      "titulo": "Inscripciones",
      "contenido_html": "<p><b>Del 1 al 15</b> de diciembre</p>",
      "vigente_desde": "2026-12-02T10:00:00-06:00",
      "vigente_hasta": "2026-12-08T23:59:59-06:00",
      "archivos": [
        { "id": 3, "nombre": "Convocatoria.pdf", "mime": "application/pdf", "tamano_bytes": 102400,
          "url": "https://.../api/v1/mobile/anuncios/archivos/3?expires=...&signature=..." }
      ]
    }
  ]
}
```

### `GET /api/v1/mobile/anuncios/archivos/{id}`

Descarga un adjunto. La abre el navegador del teléfono (sin token), por eso se autoriza con un
**enlace firmado** que dura 30 minutos; solo funciona si el anuncio sigue publicado.

## Tablas

- `anuncios`: `titulo`, `contenido_html` (saneado), `vigente_desde`, `vigente_hasta`, `activo`
  (false = oculto a mano), `creado_por_id`/`creado_por_nombre`/`actualizado_por_id` (`usuarios.idusuarios`).
- `anuncio_archivos`: `anuncio_id`, `nombre_original`, `ruta`, `mime`, `tamano_bytes`.

Migración: `database/migrations/2026_12_02_000000_create_anuncios_tables.php`.
