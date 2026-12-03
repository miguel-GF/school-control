<?php

return [

  // Anuncios de la app movil (panel en /administrativo).

  // Vigencia en dias: por defecto y maxima permitida.
  'vigencia_dias_default' => 7,
  'vigencia_dias_max' => 30,

  // Adjuntos opcionales por anuncio.
  'archivos_max' => 10,
  'archivo_max_kb' => 10240,
  'archivo_extensiones' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'jpeg', 'png'],

  // Minutos que dura el enlace firmado para descargar un adjunto desde la app.
  'enlace_archivo_minutos' => 30,
];
