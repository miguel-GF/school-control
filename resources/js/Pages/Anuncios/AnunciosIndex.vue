<template>
  <AdministrativoLayout titulo="Anuncios" :usuario="usuarioPanel">
    <div class="row items-center q-mb-md">
      <div class="col">
        <div class="text-h5">Anuncios</div>
        <div class="text-caption text-grey-7">
          Los alumnos ven en la app los anuncios <b>vigentes</b>. Vigencia por defecto:
          {{ config.dias_default }} días (máximo {{ config.dias_max }}).
        </div>
      </div>
      <q-btn color="primary" icon="add" label="Nuevo anuncio" @click="router.get(`/administrativo/anuncios/nuevo`)" />
    </div>

    <q-card v-if="!anuncios.data.length" flat bordered>
      <q-card-section class="text-center text-grey-7 q-pa-xl">
        <q-icon name="campaign" size="48px" />
        <div class="q-mt-sm">Todavía no hay anuncios. Crea el primero.</div>
      </q-card-section>
    </q-card>

    <q-list v-else bordered separator class="rounded-borders bg-white">
      <q-item v-for="anuncio in anuncios.data" :key="anuncio.id" class="q-py-md">
        <q-item-section>
          <q-item-label class="text-subtitle1 text-weight-medium">
            {{ anuncio.titulo }}
            <q-badge :color="estados[anuncio.estado].color" class="q-ml-sm">
              {{ estados[anuncio.estado].texto }}
            </q-badge>
          </q-item-label>
          <q-item-label caption lines="2">{{ anuncio.resumen }}</q-item-label>
          <q-item-label caption class="q-mt-xs">
            <q-icon name="event" /> {{ fecha(anuncio.vigente_desde) }} → {{ fecha(anuncio.vigente_hasta) }}
            ({{ anuncio.dias_vigencia }} {{ anuncio.dias_vigencia === 1 ? "día" : "días" }})
            <span v-if="anuncio.archivos_count" class="q-ml-sm">
              <q-icon name="attach_file" /> {{ anuncio.archivos_count }}
            </span>
            <span v-if="anuncio.creado_por_nombre" class="q-ml-sm">
              <q-icon name="person" /> {{ anuncio.creado_por_nombre }}
            </span>
          </q-item-label>
        </q-item-section>
        <q-item-section side>
          <div class="row q-gutter-xs no-wrap">
            <q-btn flat dense icon="edit" color="primary" @click="router.get(`/administrativo/anuncios/${anuncio.id}/editar`)">
              <q-tooltip>Editar</q-tooltip>
            </q-btn>
            <q-btn
              v-if="anuncio.visible"
              flat dense icon="visibility_off" color="negative"
              @click="ocultar(anuncio)"
            >
              <q-tooltip>Dejar de mostrar en la app</q-tooltip>
            </q-btn>
            <q-btn
              v-if="!anuncio.visible || anuncio.estado === 'vencido'"
              flat dense icon="visibility" color="positive"
              @click="pedirMostrar(anuncio)"
            >
              <q-tooltip>Volver a mostrar</q-tooltip>
            </q-btn>
          </div>
        </q-item-section>
      </q-item>
    </q-list>

    <div v-if="anuncios.last_page > 1" class="row justify-center q-mt-md">
      <q-pagination
        :model-value="anuncios.current_page"
        :max="anuncios.last_page"
        direction-links
        @update:model-value="(p) => router.get(`/administrativo/anuncios`, { page: p }, { preserveScroll: true })"
      />
    </div>

    <q-dialog v-model="dialogo.abierto">
      <q-card style="min-width: 320px">
        <q-card-section>
          <div class="text-h6">Volver a mostrar</div>
          <div class="text-body2 q-mt-sm">«{{ dialogo.anuncio?.titulo }}»</div>
          <div v-if="dialogo.requiereVigencia" class="text-caption text-grey-7 q-mt-xs">
            Su vigencia ya terminó: se publicará desde hoy.
          </div>
        </q-card-section>
        <q-card-section v-if="dialogo.requiereVigencia">
          <q-input
            v-model.number="dialogo.dias"
            type="number"
            label="Días de vigencia"
            :min="1"
            :max="config.dias_max"
            outlined
            dense
            :hint="`Entre 1 y ${config.dias_max} días`"
            :rules="[reglaDias]"
          />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat label="Cancelar" v-close-popup />
          <q-btn color="positive" label="Mostrar" :disable="dialogo.requiereVigencia && reglaDias(dialogo.dias) !== true" @click="mostrar" />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </AdministrativoLayout>
</template>

<script setup>
import { router, usePage } from "@inertiajs/vue3";
import { reactive, watch } from "vue";
import AdministrativoLayout from "../../Layouts/AdministrativoLayout.vue";
import { notify } from "../../Utils/notify";

const props = defineProps({
  anuncios: { type: Object, required: true },
  usuarioPanel: { type: Object, required: true },
  config: { type: Object, required: true },
});

const page = usePage();
watch(
  () => page.props.errors,
  (errores) => {
    const mensaje = errores && Object.values(errores)[0];
    if (mensaje) notify(mensaje, "error");
  }
);

const estados = {
  vigente: { texto: "Vigente", color: "positive" },
  programado: { texto: "Programado", color: "info" },
  vencido: { texto: "Vencido", color: "grey-7" },
  oculto: { texto: "Oculto", color: "negative" },
};

const formatoFecha = new Intl.DateTimeFormat("es-MX", { dateStyle: "medium", timeStyle: "short" });
const fecha = (iso) => formatoFecha.format(new Date(iso));

const reglaDias = (v) =>
  (Number.isInteger(v) && v >= 1 && v <= props.config.dias_max) || `Entre 1 y ${props.config.dias_max} días`;

const ocultar = (anuncio) => {
  router.post(`/administrativo/anuncios/${anuncio.id}/ocultar`, {}, { preserveScroll: true });
};

const dialogo = reactive({ abierto: false, anuncio: null, dias: props.config.dias_default, requiereVigencia: false });

const pedirMostrar = (anuncio) => {
  dialogo.anuncio = anuncio;
  dialogo.dias = props.config.dias_default;
  dialogo.requiereVigencia = new Date(anuncio.vigente_hasta) < new Date();
  dialogo.abierto = true;
};

const mostrar = () => {
  const datos = dialogo.requiereVigencia ? { dias_vigencia: dialogo.dias } : {};
  router.post(`/administrativo/anuncios/${dialogo.anuncio.id}/mostrar`, datos, {
    preserveScroll: true,
    onSuccess: () => (dialogo.abierto = false),
  });
};
</script>
