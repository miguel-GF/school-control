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

    <q-card v-if="!lista.length" flat bordered>
      <q-card-section class="text-center text-grey-7 q-pa-xl">
        <q-icon name="campaign" size="48px" />
        <div class="q-mt-sm">Todavía no hay anuncios. Crea el primero.</div>
      </q-card-section>
    </q-card>

    <q-list v-else bordered class="rounded-borders bg-white">
      <div v-for="(anuncio, i) in lista" :key="anuncio.id">
      <q-separator v-if="i > 0" />
      <q-item class="q-py-md">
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
            <q-btn
              v-if="anuncio.archivos_count"
              flat dense no-caps size="sm" color="primary" class="q-ml-xs"
              icon="attach_file"
              :icon-right="expandido(anuncio.id) ? 'expand_less' : 'expand_more'"
              :label="anuncio.archivos_count === 1 ? '1 archivo' : `${anuncio.archivos_count} archivos`"
              @click="alternar(anuncio.id)"
            >
              <q-tooltip>{{ expandido(anuncio.id) ? "Ocultar archivos" : "Ver archivos" }}</q-tooltip>
            </q-btn>
            <span v-if="anuncio.creado_por_nombre" class="q-ml-sm">
              <q-icon name="person" /> {{ anuncio.creado_por_nombre }}
            </span>
          </q-item-label>
        </q-item-section>
        <q-item-section side>
          <div class="row q-gutter-xs no-wrap">
            <q-btn flat round dense icon="edit" color="primary" @click="router.get(`/administrativo/anuncios/${anuncio.id}/editar`)">
              <q-tooltip>Editar</q-tooltip>
            </q-btn>
            <q-btn
              v-if="anuncio.visible"
              flat round dense icon="visibility_off" color="negative"
              @click="abrirConfirmacion(anuncio, 'ocultar')"
            >
              <q-tooltip>Dejar de mostrar en la app</q-tooltip>
            </q-btn>
            <q-btn
              v-if="!anuncio.visible || anuncio.estado === 'vencido'"
              flat round dense icon="visibility" color="positive"
              @click="abrirConfirmacion(anuncio, 'mostrar')"
            >
              <q-tooltip>Volver a mostrar en la app</q-tooltip>
            </q-btn>
          </div>
        </q-item-section>
      </q-item>
      <q-slide-transition>
        <div v-if="expandido(anuncio.id)" class="q-px-md q-pb-md">
          <ArchivosAnuncio :archivos="anuncio.archivos" />
        </div>
      </q-slide-transition>
      </div>
    </q-list>

    <div v-if="anuncios.last_page > 1" class="row justify-center q-mt-md">
      <q-pagination
        :model-value="anuncios.current_page"
        :max="anuncios.last_page"
        direction-links
        @update:model-value="(p) => router.get(`/administrativo/anuncios`, { page: p }, { preserveScroll: true })"
      />
    </div>

    <!-- Confirmacion para apagar o reactivar un anuncio -->
    <q-dialog v-model="confirmacion.abierta" :persistent="confirmacion.enviando">
      <q-card v-if="textoConfirmacion" class="dialogo-confirmacion">
        <q-card-section class="text-center q-pt-lg q-pb-sm">
          <q-avatar size="64px" :color="textoConfirmacion.colorFondo" :text-color="textoConfirmacion.color">
            <q-icon :name="textoConfirmacion.icono" size="34px" />
          </q-avatar>
          <div class="text-h6 q-mt-md">{{ textoConfirmacion.titulo }}</div>
        </q-card-section>

        <q-card-section class="q-pt-sm">
          <div class="anuncio-citado q-pa-sm q-mb-md text-weight-medium">
            {{ confirmacion.anuncio?.titulo }}
          </div>
          <div class="text-body2 text-grey-8 text-center">{{ textoConfirmacion.mensaje }}</div>

          <div v-if="confirmacion.requiereVigencia" class="q-mt-md">
            <q-input
              v-model.number="confirmacion.dias"
              type="number"
              label="Días de vigencia"
              :min="1"
              :max="config.dias_max"
              outlined
              dense
              :hint="vencimiento"
              :rules="[reglaDias]"
            >
              <template #prepend><q-icon name="event" /></template>
            </q-input>
          </div>
        </q-card-section>

        <q-card-actions class="q-px-md q-pb-md q-pt-none">
          <q-btn
            flat
            no-caps
            class="col"
            label="Cancelar"
            color="grey-8"
            :disable="confirmacion.enviando"
            v-close-popup
          />
          <q-btn
            unelevated
            no-caps
            class="col"
            :color="textoConfirmacion.color"
            :icon="textoConfirmacion.icono"
            :label="textoConfirmacion.boton"
            :loading="confirmacion.enviando"
            :disable="confirmacion.requiereVigencia && reglaDias(confirmacion.dias) !== true"
            @click="confirmar"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </AdministrativoLayout>
</template>

<script setup>
import { router } from "@inertiajs/vue3";
import { computed, reactive, ref, watch } from "vue";
import AdministrativoLayout from "../../Layouts/AdministrativoLayout.vue";
import ArchivosAnuncio from "../../Components/Anuncios/ArchivosAnuncio.vue";
import { notify } from "../../Utils/notify";

const props = defineProps({
  anuncios: { type: Object, required: true },
  usuarioPanel: { type: Object, required: true },
  config: { type: Object, required: true },
});

// Copia local: al apagar/reactivar solo se actualiza la fila, sin recargar.
const lista = ref([...props.anuncios.data]);
watch(() => props.anuncios.data, (datos) => (lista.value = [...datos]));

// Anuncios con la seccion de archivos desplegada.
const abiertos = ref(new Set());
const expandido = (id) => abiertos.value.has(id);
const alternar = (id) => {
  const nuevos = new Set(abiertos.value);
  nuevos.has(id) ? nuevos.delete(id) : nuevos.add(id);
  abiertos.value = nuevos;
};

const estados = {
  vigente: { texto: "Vigente", color: "positive" },
  programado: { texto: "Programado", color: "info" },
  vencido: { texto: "Vencido", color: "grey-7" },
  oculto: { texto: "Oculto", color: "negative" },
};

const formatoFecha = new Intl.DateTimeFormat("es-MX", { dateStyle: "medium", timeStyle: "short" });
const fecha = (iso) => formatoFecha.format(new Date(iso));
const formatoDia = new Intl.DateTimeFormat("es-MX", { dateStyle: "long" });

const reglaDias = (v) =>
  (Number.isInteger(v) && v >= 1 && v <= props.config.dias_max) || `Entre 1 y ${props.config.dias_max} días`;

const confirmacion = reactive({
  abierta: false,
  accion: null, // 'ocultar' | 'mostrar'
  anuncio: null,
  dias: props.config.dias_default,
  requiereVigencia: false,
  enviando: false,
});

const vencimiento = computed(() => {
  if (reglaDias(confirmacion.dias) !== true) return `Entre 1 y ${props.config.dias_max} días`;
  const fin = new Date();
  fin.setDate(fin.getDate() + confirmacion.dias - 1);
  return `Se verá desde hoy hasta el ${formatoDia.format(fin)}`;
});

const textoConfirmacion = computed(() => {
  const anuncio = confirmacion.anuncio;
  if (!anuncio) return null;
  if (confirmacion.accion === "ocultar") {
    return {
      titulo: "¿Dejar de mostrar este anuncio?",
      mensaje: "Los alumnos ya no lo verán en la app. Podrás volver a mostrarlo cuando quieras.",
      boton: "Sí, dejar de mostrar",
      icono: "visibility_off",
      color: "negative",
      colorFondo: "red-1",
    };
  }
  const mensaje = confirmacion.requiereVigencia
    ? "Su vigencia ya terminó. Elige cuántos días más lo verán los alumnos en la app."
    : `Los alumnos podrán verlo en la app hasta el ${formatoDia.format(new Date(anuncio.vigente_hasta))}.`;
  return {
    titulo: "¿Volver a mostrar este anuncio?",
    mensaje,
    boton: "Sí, mostrar",
    icono: "visibility",
    color: "positive",
    colorFondo: "green-1",
  };
});

const abrirConfirmacion = (anuncio, accion) => {
  confirmacion.anuncio = anuncio;
  confirmacion.accion = accion;
  confirmacion.dias = props.config.dias_default;
  confirmacion.requiereVigencia = accion === "mostrar" && new Date(anuncio.vigente_hasta) < new Date();
  confirmacion.enviando = false;
  confirmacion.abierta = true;
};

const mensajeDeError = (error) => {
  const data = error?.response?.data;
  if (data?.errors) return Object.values(data.errors)[0][0];
  if (error?.response?.status === 419) return "La sesión expiró. Recarga la página e inténtalo de nuevo.";
  return data?.mensaje || data?.message || "No se pudo completar la acción. Inténtalo de nuevo.";
};

const confirmar = async () => {
  const { anuncio, accion } = confirmacion;
  const datos = accion === "mostrar" && confirmacion.requiereVigencia ? { dias_vigencia: confirmacion.dias } : {};
  confirmacion.enviando = true;
  try {
    const { data } = await axios.post(`/administrativo/anuncios/${anuncio.id}/${accion}`, datos);
    if (data.status !== 200) throw { response: { data } };
    const i = lista.value.findIndex((a) => a.id === data.anuncio.id);
    if (i !== -1) lista.value[i] = data.anuncio;
    confirmacion.abierta = false;
    notify(data.mensaje, accion === "ocultar" ? "advertencia" : "exito");
  } catch (error) {
    notify(mensajeDeError(error), "error");
  } finally {
    confirmacion.enviando = false;
  }
};
</script>

<style scoped>
.dialogo-confirmacion {
  width: 420px;
  max-width: 92vw;
  border-radius: 12px;
}
.anuncio-citado {
  background: #f5f5f5;
  border-left: 4px solid var(--q-primary);
  border-radius: 4px;
  word-break: break-word;
}
</style>
