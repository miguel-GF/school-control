<?php

return [

  // Anuncios de la app movil (panel en /administrativo).

  // Vigencia en dias: por defecto y maxima permitida.
  'vigencia_dias_default' => 7,
  'vigencia_dias_max' => 30,

  // Adjuntos opcionales por anuncio. Solo PDF e imagenes: se pueden ver dentro
  // del panel y de la app sin depender de otras aplicaciones.
  'archivos_max' => 10,
  'archivo_max_kb' => 10240,
  'archivo_extensiones' => ['pdf', 'jpg', 'jpeg', 'png'],

  // MIME que se muestran en linea (vista previa). Lo demas solo se descarga.
  'mimes_vista_previa' => ['application/pdf', 'image/jpeg', 'image/png'],

  // Minutos que dura el enlace firmado para descargar un adjunto desde la app.
  'enlace_archivo_minutos' => 30,
];
