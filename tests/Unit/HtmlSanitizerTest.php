<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
  public function test_conserva_el_formato_del_editor(): void
  {
    $html = '<div style="text-align: center;"><b>Aviso</b> <i>importante</i> <u>hoy</u></div>'
      . '<font size="5" color="#c10015">Grande</font><ul><li>uno</li></ul><h2>Título</h2>'
      . '<a href="https://ipes.mx/aviso">liga</a><span style="color: rgb(193, 0, 21);">rojo</span>';

    $limpio = HtmlSanitizer::sanitize($html);

    $this->assertStringContainsString('<div style="text-align: center;"><b>Aviso</b>', $limpio);
    $this->assertStringContainsString('<font size="5" color="#c10015">Grande</font>', $limpio);
    $this->assertStringContainsString('<ul><li>uno</li></ul><h2>Título</h2>', $limpio);
    $this->assertStringContainsString('href="https://ipes.mx/aviso"', $limpio);
    $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $limpio);
    $this->assertStringContainsString('<span style="color: rgb(193, 0, 21);">rojo</span>', $limpio);
  }

  public static function ataques(): array
  {
    return [
      'script' => ['<p>hola</p><script>alert(1)</script>'],
      'script en mayúsculas' => ['<SCRIPT SRC=//x.y/z.js></SCRIPT><p>hola</p>'],
      'img onerror' => ['<p>hola<img src=x onerror=alert(1)></p>'],
      'svg onload' => ['<svg onload=alert(1)><p>hola</p></svg>'],
      'evento en etiqueta permitida' => ['<p onclick="alert(1)" onmouseover="alert(1)">hola</p>'],
      'href javascript' => ['<a href="javascript:alert(1)">hola</a>'],
      'href javascript ofuscado' => ['<a href="  JaVa&#x09;ScRiPt:alert(1)">hola</a>'],
      'href data' => ['<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">hola</a>'],
      'iframe' => ['<iframe src="https://evil.example"></iframe><p>hola</p>'],
      'style tag' => ['<style>body{display:none}</style><p>hola</p>'],
      'css peligroso' => ['<p style="background:url(javascript:alert(1));position:fixed;top:0">hola</p>'],
      'css expression' => ['<p style="color: expression(alert(1))">hola</p>'],
      'formulario' => ['<form action="https://evil.example"><input name=p><button>Enviar</button></form><p>hola</p>'],
      'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.example"><p>hola</p>'],
      'comentario condicional' => ['<!--[if IE]><script>alert(1)</script><![endif]--><p>hola</p>'],
      'cierre de etiqueta roto' => ['<p>hola</p><scr<script>ipt>alert(1)</script>'],
      'font face y estilo' => ['<font face="x" size="9" color="red;background:url(x)">hola</font>'],
      'object/embed' => ['<object data="x.swf"></object><embed src="x.swf"><p>hola</p>'],
    ];
  }

  #[DataProvider('ataques')]
  public function test_elimina_codigo_malicioso(string $html): void
  {
    $limpio = HtmlSanitizer::sanitize($html);
    $minusculas = strtolower($limpio);

    foreach (['<script', '<img', '<svg', '<iframe', '<style', '<form', '<input', '<button', '<meta', '<object', '<embed', 'javascript:', 'data:', 'expression(', 'url(', 'onerror', 'onload', 'onclick', 'onmouseover', 'face=', 'position'] as $prohibido) {
      $this->assertStringNotContainsString($prohibido, $minusculas, "Quedó «{$prohibido}» en: {$limpio}");
    }
    $this->assertStringContainsString('hola', $limpio);
  }

  public function test_texto_plano_para_validar_contenido_vacio(): void
  {
    $this->assertSame('', HtmlSanitizer::textoPlano(HtmlSanitizer::sanitize('<p><br></p><script>x</script>')));
    $this->assertSame('Hola mundo', HtmlSanitizer::textoPlano('<p>Hola</p><p>mundo</p>'));
  }
}
