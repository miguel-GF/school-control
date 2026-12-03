<?php

namespace App\Support;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Sanea el HTML del editor de anuncios con una lista blanca.
 *
 * Conserva solo el formato que produce el editor (negritas, tamanos, listas,
 * alineacion, enlaces...). Todo lo demas se descarta: etiquetas activas con su
 * contenido, atributos de eventos, estilos arbitrarios y URLs no http(s).
 */
class HtmlSanitizer
{
  /** Etiquetas permitidas y los atributos que conserva cada una. */
  private const PERMITIDAS = [
    'p' => [], 'div' => [], 'span' => [], 'br' => [], 'hr' => [],
    'b' => [], 'strong' => [], 'i' => [], 'em' => [], 'u' => [],
    's' => [], 'strike' => [], 'del' => [], 'sub' => [], 'sup' => [],
    'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
    'ul' => [], 'ol' => [], 'li' => [], 'blockquote' => [], 'pre' => [], 'code' => [],
    'a' => ['href'],
    'font' => ['size', 'color'],
  ];

  /** Etiquetas que se eliminan junto con todo su contenido. */
  private const ELIMINAR_CON_CONTENIDO = [
    'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet',
    'noscript', 'template', 'svg', 'math', 'head', 'title', 'meta', 'link', 'base',
    'form', 'input', 'button', 'textarea', 'select', 'option',
    'img', 'picture', 'video', 'audio', 'source', 'track', 'canvas',
  ];

  private const ALINEACIONES = ['left', 'center', 'right', 'justify'];

  public static function sanitize(?string $html): string
  {
    $html = (string) $html;
    if (trim($html) === '') {
      return '';
    }

    $doc = HTMLDocument::createFromString(
      '<!DOCTYPE html><html><head></head><body>' . $html . '</body></html>',
      LIBXML_NOERROR
    );
    $body = $doc->body;
    if ($body === null) {
      return '';
    }

    self::limpiarHijos($body);

    return trim($body->innerHTML);
  }

  /** Texto plano para vistas previas y para saber si el anuncio tiene contenido. */
  public static function textoPlano(?string $html): string
  {
    $texto = html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</div>', '</li>'], ' ', (string) $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');

    return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
  }

  private static function limpiarHijos(Node $padre): void
  {
    foreach (iterator_to_array($padre->childNodes) as $hijo) {
      if ($hijo->nodeType === XML_TEXT_NODE) {
        continue;
      }

      if (!$hijo instanceof Element) {
        // Comentarios, instrucciones de procesamiento, etc.
        $hijo->remove();
        continue;
      }

      $nombre = strtolower($hijo->localName);

      if (in_array($nombre, self::ELIMINAR_CON_CONTENIDO, true)) {
        $hijo->remove();
        continue;
      }

      self::limpiarHijos($hijo);

      if (!array_key_exists($nombre, self::PERMITIDAS)) {
        // Etiqueta desconocida: se quita la etiqueta y se conserva su contenido.
        $hijo->replaceWith(...iterator_to_array($hijo->childNodes));
        continue;
      }

      self::limpiarAtributos($hijo, $nombre);
    }
  }

  private static function limpiarAtributos(Element $elemento, string $nombre): void
  {
    // Primero se validan los valores originales; despues se quita todo y solo
    // se vuelve a poner lo que paso la validacion.
    $validos = [];
    $estilo = self::estilo($elemento->getAttribute('style'));
    if ($estilo !== null) {
      $validos['style'] = $estilo;
    }

    foreach (self::PERMITIDAS[$nombre] as $atributo) {
      $valor = self::validarAtributo($atributo, $elemento->getAttribute($atributo));
      if ($valor !== null) {
        $validos[$atributo] = $valor;
      }
    }

    foreach (iterator_to_array($elemento->attributes) as $atributo) {
      $elemento->removeAttribute($atributo->name);
    }

    foreach ($validos as $atributo => $valor) {
      $elemento->setAttribute($atributo, $valor);
    }

    if ($nombre === 'a' && isset($validos['href'])) {
      $elemento->setAttribute('target', '_blank');
      $elemento->setAttribute('rel', 'noopener noreferrer nofollow');
    }
  }

  private static function validarAtributo(string $atributo, ?string $valor): ?string
  {
    $valor = trim((string) $valor);
    if ($valor === '') {
      return null;
    }

    return match ($atributo) {
      'href' => self::urlSegura($valor),
      'size' => preg_match('/^[1-7]$/', $valor) ? $valor : null,
      'color' => self::colorValido($valor) ? $valor : null,
      default => null,
    };
  }

  private static function urlSegura(string $url): ?string
  {
    // Se quitan caracteres de control que algunos navegadores ignoran
    // (p. ej. "java\tscript:").
    $limpia = preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? '';
    $esquema = strtolower((string) parse_url($limpia, PHP_URL_SCHEME));

    return in_array($esquema, ['http', 'https', 'mailto', 'tel'], true) ? $limpia : null;
  }

  /**
   * Del atributo style solo sobreviven text-align y color, con valores
   * validados. Cualquier otra propiedad (url(), expression(), position...) se
   * descarta.
   */
  private static function estilo(?string $style): ?string
  {
    if ($style === null || trim($style) === '') {
      return null;
    }

    $resultado = [];
    foreach (explode(';', $style) as $declaracion) {
      if (!str_contains($declaracion, ':')) {
        continue;
      }
      [$propiedad, $valor] = array_map('trim', explode(':', $declaracion, 2));
      $propiedad = strtolower($propiedad);
      $valor = strtolower($valor);

      if ($propiedad === 'text-align' && in_array($valor, self::ALINEACIONES, true)) {
        $resultado['text-align'] = $valor;
      } elseif ($propiedad === 'color' && self::colorValido($valor)) {
        $resultado['color'] = $valor;
      }
    }

    if ($resultado === []) {
      return null;
    }

    return implode(' ', array_map(fn ($p, $v) => "$p: $v;", array_keys($resultado), $resultado));
  }

  private static function colorValido(string $valor): bool
  {
    return (bool) preg_match(
      '/^(#[0-9a-f]{3}|#[0-9a-f]{6}|[a-z]{3,20}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\))$/i',
      $valor
    );
  }
}
