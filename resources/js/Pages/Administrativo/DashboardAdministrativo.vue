<template>
  <AdministrativoLayout :usuario="usuarioPanel">
    <div class="text-center">
      <h2>Bienvenido</h2>
      <h2>{{ usuarioPanel?.nombre || '--' }}</h2>
      <p class="text-body1 text-primary">{{ usuarioPanel?.usuario || '--' }}</p>
    </div>
    <div class="row justify-center q-mt-lg">
      <q-card class="col-12 cursor-pointer" style="max-width: 360px" @click="router.get('/administrativo/anuncios')">
        <q-card-section class="row items-center no-wrap">
          <q-icon name="las la-bullhorn" color="primary" size="lg" class="q-mr-md" />
          <div>
            <div class="text-h6">Anuncios</div>
            <div class="text-caption text-grey-7">Avisos que ven los alumnos en la app</div>
          </div>
        </q-card-section>
      </q-card>
    </div>
  </AdministrativoLayout>
</template>

<script setup>
import { router } from "@inertiajs/vue3";
import AdministrativoLayout from "../../Layouts/AdministrativoLayout.vue";
import { loading } from "../../Utils/loading.js";

defineProps({ usuarioPanel: { type: Object, default: null } });

loading(false);
</script>
