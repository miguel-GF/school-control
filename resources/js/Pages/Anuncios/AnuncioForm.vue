<template>
  <AdministrativoLayout :titulo="anuncio ? 'Editar anuncio' : 'Nuevo anuncio'" :usuario="usuarioPanel">
    <div class="row items-center q-mb-md">
      <q-btn flat round icon="arrow_back" @click="router.get(`/administrativo/anuncios`)" />
      <div class="text-h5 q-ml-sm">{{ anuncio ? "Editar anuncio" : "Nuevo anuncio" }}</div>
    </div>

    <q-form @submit.prevent="guardar">
      <q-card flat bordered>
        <q-card-section class="q-gutter-md">
          <q-input
            v-model="form.titulo"
            label="Título *"
            outlined
            counter
            maxlength="150"
            :error="!!form.errors.titulo"
            :error-message="form.errors.titulo"
          />

          <div>
            <div class="text-caption text-grey-8 q-mb-xs">Contenido *</div>
            <q-editor
              ref="editor"
              v-model="form.contenido"
              min-height="14rem"
              placeholder="Escribe el anuncio. Puedes usar negritas, tamaños, listas, colores y enlaces."
              :toolbar="toolbar"
              :definitions="definiciones"
              :class="{ 'editor-error': form.errors.contenido }"
            />
            <div v-if="form.errors.contenido" class="text-negative text-caption q-mt-xs">
              {{ form.errors.contenido }}
            </div>
            <div class="text-caption text-grey-7 q-mt-xs">
              Se conserva el formato básico (negritas, cursivas, tamaños, colores, listas, alineación y enlaces).
              Imágenes y código se eliminan al guardar; para imágenes usa los archivos adjuntos.
            </div>
          </div>

          <div class="row q-col-gutter-md">
            <div class="col-12 col-sm-6">
              <q-input
                v-model="form.vigente_desde"
                type="date"
                label="Se muestra desde *"
                outlined
                stack-label
                :min="anuncio ? undefined : hoy"
                :error="!!form.errors.vigente_desde"
                :error-message="form.errors.vigente_desde"
              />
            </div>
            <div class="col-12 col-sm-6">
              <q-input
                v-model.number="form.dias_vigencia"
                type="number"
                label="Días de vigencia *"
                outlined
                :min="1"
                :max="config.dias_max"
                :hint="`Por defecto ${config.dias_default}; entre 1 y ${config.dias_max}. Termina el ${fechaFin}.`"
                :error="!!form.errors.dias_vigencia"
                :error-message="form.errors.dias_vigencia"
              />
            </div>
          </div>
        </q-card-section>

        <q-separator />

        <q-card-section>
          <div class="text-subtitle2">Archivos adjuntos (opcional)</div>
          <div class="text-caption text-grey-7 q-mb-sm">
            Hasta {{ config.archivos_max }} archivos de {{ maxMb }} MB cada uno:
            {{ config.extensiones.join(", ") }}.
          </div>

          <q-list v-if="anuncio?.archivos?.length" bordered separator class="rounded-borders q-mb-md">
            <q-item v-for="archivo in anuncio.archivos" :key="archivo.id">
              <q-item-section avatar>
                <q-icon
                  :name="archivo.mime === 'application/pdf' ? 'picture_as_pdf' : archivo.vista_previa ? 'image' : 'description'"
                  :color="archivo.mime === 'application/pdf' ? 'red-7' : 'grey-7'"
                />
              </q-item-section>
              <q-item-section>
                <q-item-label :class="{ 'text-strike text-grey-6': eliminar(archivo.id) }">
                  <a href="#" @click.prevent="visor = archivo">{{ archivo.nombre }}</a>
                </q-item-label>
                <q-item-label caption>{{ tamano(archivo.tamano_bytes) }}</q-item-label>
              </q-item-section>
              <q-item-section side class="row no-wrap items-center">
                <q-btn flat dense icon="visibility" color="primary" @click="visor = archivo">
                  <q-tooltip>Ver</q-tooltip>
                </q-btn>
                <q-btn
                  flat dense
                  :icon="eliminar(archivo.id) ? 'undo' : 'delete'"
                  :color="eliminar(archivo.id) ? 'grey-8' : 'negative'"
                  @click="alternarEliminar(archivo.id)"
                >
                  <q-tooltip>{{ eliminar(archivo.id) ? "Conservar" : "Quitar al guardar" }}</q-tooltip>
                </q-btn>
              </q-item-section>
            </q-item>
          </q-list>

          <q-file
            v-model="form.archivos"
            label="Agregar archivos"
            outlined
            multiple
            append
            use-chips
            counter
            :accept="config.extensiones.map((e) => '.' + e).join(',')"
            :max-file-size="config.archivo_max_kb * 1024"
            :max-files="lugaresLibres"
            :error="!!erroresArchivos"
            :error-message="erroresArchivos"
            @rejected="rechazados"
          >
            <template #prepend><q-icon name="attach_file" /></template>
          </q-file>
        </q-card-section>

        <q-card-actions align="right" class="q-pa-md">
          <q-btn flat label="Cancelar" @click="router.get(`/administrativo/anuncios`)" />
          <q-btn
            type="submit"
            color="primary"
            :label="anuncio ? 'Guardar cambios' : 'Publicar'"
            :loading="form.processing"
          />
        </q-card-actions>
        <q-linear-progress v-if="form.progress" :value="form.progress.percentage / 100" />
      </q-card>
    </q-form>
    <VisorArchivo :archivo="visor" @cerrar="visor = null" />
  </AdministrativoLayout>
</template>

<script setup>
import { router, useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import AdministrativoLayout from "../../Layouts/AdministrativoLayout.vue";
import VisorArchivo from "../../Components/Anuncios/VisorArchivo.vue";
import { notify } from "../../Utils/notify";

// Adjunto abierto en el visor.
const visor = ref(null);

const props = defineProps({
  anuncio: { type: Object, default: null },
  usuarioPanel: { type: Object, required: true },
  config: { type: Object, required: true },
});

const editor = ref(null);

const fechaLocal = (d) => {
  const p = (n) => String(n).padStart(2, "0");
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
};
const hoy = fechaLocal(new Date());

const form = useForm({
  titulo: props.anuncio?.titulo ?? "",
  contenido: props.anuncio?.contenido_html ?? "",
  vigente_desde: props.anuncio?.vigente_desde ?? hoy,
  dias_vigencia: props.anuncio?.dias_vigencia ?? props.config.dias_default,
  archivos: [],
  archivos_eliminar: [],
});

const maxMb = computed(() => Math.round(props.config.archivo_max_kb / 1024));

const fechaFin = computed(() => {
  const dias = Number(form.dias_vigencia);
  if (!form.vigente_desde || !Number.isInteger(dias) || dias < 1) return "—";
  const [a, m, d] = form.vigente_desde.split("-").map(Number);
  const fin = new Date(a, m - 1, d + dias - 1);
  return new Intl.DateTimeFormat("es-MX", { dateStyle: "long" }).format(fin);
});

const eliminar = (id) => form.archivos_eliminar.includes(id);
const alternarEliminar = (id) => {
  form.archivos_eliminar = eliminar(id)
    ? form.archivos_eliminar.filter((x) => x !== id)
    : [...form.archivos_eliminar, id];
};

const lugaresLibres = computed(() => {
  const actuales = (props.anuncio?.archivos?.length ?? 0) - form.archivos_eliminar.length;
  return Math.max(props.config.archivos_max - actuales, 0);
});

const erroresArchivos = computed(() => {
  const clave = Object.keys(form.errors).find((k) => k === "archivos" || k.startsWith("archivos."));
  return clave ? form.errors[clave] : "";
});

const rechazados = (entradas) => {
  notify(
    `${entradas.length} archivo(s) no se agregaron: revisa el tipo, el tamaño (máx. ${maxMb.value} MB) o el límite de ${props.config.archivos_max}.`,
    "advertencia"
  );
};

const tamano = (bytes) => {
  if (bytes >= 1048576) return `${(bytes / 1048576).toFixed(1)} MB`;
  if (bytes >= 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${bytes} B`;
};

const colores = {
  negro: { etiqueta: "Negro", valor: "#000000" },
  azul: { etiqueta: "Azul", valor: "#1e3a8a" },
  rojo: { etiqueta: "Rojo", valor: "#c10015" },
  verde: { etiqueta: "Verde", valor: "#21ba45" },
  naranja: { etiqueta: "Naranja", valor: "#f2c037" },
};
const definiciones = Object.fromEntries(
  Object.entries(colores).map(([clave, c]) => [
    `color_${clave}`,
    {
      tip: `Texto ${c.etiqueta.toLowerCase()}`,
      label: c.etiqueta,
      icon: "circle",
      handler: () => editor.value.runCmd("foreColor", c.valor),
    },
  ])
);

const toolbar = [
  ["bold", "italic", "underline", "strike"],
  [
    {
      label: "Tamaño",
      icon: "format_size",
      fixedLabel: true,
      fixedIcon: true,
      list: "no-icons",
      options: ["size-1", "size-2", "size-3", "size-4", "size-5", "size-6", "size-7"],
    },
    {
      label: "Estilo",
      icon: "title",
      fixedLabel: true,
      fixedIcon: true,
      list: "no-icons",
      options: ["p", "h2", "h3", "h4"],
    },
    {
      label: "Color",
      icon: "format_color_text",
      fixedLabel: true,
      fixedIcon: true,
      list: "no-icons",
      options: Object.keys(colores).map((c) => `color_${c}`),
    },
  ],
  ["unordered", "ordered", "quote"],
  [
    {
      label: "Alinear",
      icon: "format_align_left",
      fixedLabel: true,
      list: "only-icons",
      options: ["left", "center", "right", "justify"],
    },
  ],
  ["link", "hr"],
  ["removeFormat"],
  ["undo", "redo"],
];

const guardar = () => {
  const url = props.anuncio
    ? `/administrativo/anuncios/${props.anuncio.id}`
    : `/administrativo/anuncios`;
  form.post(url, {
    forceFormData: true,
    preserveScroll: true,
    onError: () => notify("Revisa los campos marcados.", "error"),
  });
};
</script>

<style scoped>
.editor-error {
  border: 1px solid var(--q-negative);
}
</style>
