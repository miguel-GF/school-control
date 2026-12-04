<template>
  <!-- Visor de un adjunto dentro del panel: imagen o PDF, sin salir de la pagina. -->
  <q-dialog :model-value="!!archivo" maximized transition-show="fade" transition-hide="fade" @update:model-value="cerrar">
    <q-card v-if="archivo" class="column no-wrap visor">
      <q-toolbar class="bg-grey-10 text-white">
        <q-icon :name="esPdf ? 'picture_as_pdf' : 'image'" size="sm" class="q-mr-sm" />
        <q-toolbar-title class="text-subtitle1 ellipsis">{{ archivo.nombre }}</q-toolbar-title>
        <q-btn flat no-caps icon="download" label="Descargar" :href="archivo.url" class="q-mr-sm" />
        <q-btn flat round icon="close" @click="cerrar">
          <q-tooltip>Cerrar</q-tooltip>
        </q-btn>
      </q-toolbar>

      <div class="col relative-position flex flex-center contenido">
        <iframe v-if="esPdf" :src="archivo.url_ver" :title="archivo.nombre" class="pdf"></iframe>
        <q-img
          v-else-if="archivo.vista_previa"
          :src="archivo.url_ver"
          fit="contain"
          class="imagen"
          spinner-color="white"
        >
          <template #error>
            <div class="absolute-full flex flex-center text-grey-5">No se pudo cargar la imagen.</div>
          </template>
        </q-img>
        <div v-else class="text-center text-grey-4 q-pa-lg">
          <q-icon name="insert_drive_file" size="64px" />
          <div class="q-mt-md">Este tipo de archivo no tiene vista previa.</div>
          <q-btn class="q-mt-md" color="primary" unelevated no-caps icon="download" label="Descargar" :href="archivo.url" />
        </div>
      </div>
    </q-card>
  </q-dialog>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({
  archivo: { type: Object, default: null },
});
const emit = defineEmits(["cerrar"]);

const esPdf = computed(() => props.archivo?.vista_previa && props.archivo?.mime === "application/pdf");
const cerrar = () => emit("cerrar");
</script>

<style scoped>
.visor {
  background: #1d1d1d;
}
.contenido {
  overflow: hidden;
}
.pdf {
  width: 100%;
  height: 100%;
  border: 0;
  background: white;
}
.imagen {
  width: 100%;
  height: 100%;
}
</style>
