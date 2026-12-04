<template>
  <!-- Miniaturas de los adjuntos de un anuncio; al hacer clic se abren en el visor. -->
  <div class="row q-col-gutter-sm">
    <div v-for="archivo in archivos" :key="archivo.id" class="col-6 col-sm-4 col-md-3">
      <q-card flat bordered class="cursor-pointer miniatura" @click="abierto = archivo">
        <q-img
          v-if="archivo.vista_previa && archivo.mime !== 'application/pdf'"
          :src="archivo.url_ver"
          :ratio="4 / 3"
          fit="cover"
        />
        <div v-else class="flex flex-center bg-grey-2 icono">
          <q-icon
            :name="archivo.mime === 'application/pdf' ? 'picture_as_pdf' : 'insert_drive_file'"
            :color="archivo.mime === 'application/pdf' ? 'red-7' : 'grey-7'"
            size="48px"
          />
        </div>
        <q-card-section class="q-pa-sm">
          <div class="text-caption text-weight-medium ellipsis">{{ archivo.nombre }}</div>
          <div class="text-caption text-grey-7">{{ tamano(archivo.tamano_bytes) }}</div>
        </q-card-section>
      </q-card>
    </div>
  </div>
  <VisorArchivo :archivo="abierto" @cerrar="abierto = null" />
</template>

<script setup>
import { ref } from "vue";
import VisorArchivo from "./VisorArchivo.vue";

defineProps({
  archivos: { type: Array, default: () => [] },
});

const abierto = ref(null);

const tamano = (bytes) => {
  if (!bytes) return "";
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
};
</script>

<style scoped>
.miniatura {
  overflow: hidden;
  transition: box-shadow 0.15s;
}
.miniatura:hover {
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.18);
}
.icono {
  aspect-ratio: 4 / 3;
}
</style>
