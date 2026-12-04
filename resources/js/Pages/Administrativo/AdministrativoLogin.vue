<template>
  <Head title="Panel administrativo" />
  <!-- Mismo estilo que el login de alumnos/docentes (Login.vue). -->
  <div class="window-height window-width background-image">
    <div class="centered-div full-width">
      <div class="row full-width">
        <div class="col-4"></div>
        <div class="col-12 col-sm-12 col-md-4 col-4">
          <q-card class="full-width">
            <q-card-section class="q-pb-none">
              <div class="text-h5 text-center">Panel administrativo</div>
              <div class="text-caption text-grey-7 text-center">Acceso para personal administrativo</div>
            </q-card-section>
            <q-form @submit.prevent="entrar" class="bg-white rounded q-pa-md">
              <div class="mb-4">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="usuarioAdministrativo">Usuario</label>
                <q-input
                  v-model.trim="form.usuario"
                  type="text"
                  id="usuarioAdministrativo"
                  autocomplete="username"
                  autocapitalize="off"
                  spellcheck="false"
                  dense
                  outlined
                  autofocus
                  :error="!!form.errors.usuario"
                  :error-message="form.errors.usuario"
                />
              </div>
              <div class="mb-6">
                <label class="block text-gray-700 text-sm font-bold mb-2" for="passwordAdministrativo">Password</label>
                <q-input
                  v-model="form.password"
                  :type="verPassword ? 'text' : 'password'"
                  id="passwordAdministrativo"
                  autocomplete="current-password"
                  dense
                  outlined
                  :error="!!form.errors.password"
                  :error-message="form.errors.password"
                >
                  <template #append>
                    <q-icon
                      :name="verPassword ? 'visibility_off' : 'visibility'"
                      class="cursor-pointer"
                      @click="verPassword = !verPassword"
                    />
                  </template>
                </q-input>
              </div>
              <div class="text-center q-mt-md">
                <q-btn v-if="!form.processing" color="primary" type="submit">Iniciar Sesión</q-btn>
                <q-spinner-oval v-else color="primary" size="2em" />
              </div>
            </q-form>
          </q-card>
          <div class="text-center text-white q-mt-md">
            <span class="text-caption">App Version {{ APP_VERSION }}</span>
          </div>
        </div>
        <div class="col-4"></div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import { APP_VERSION } from "../../constants.js";
import { loading } from "../../Utils/loading.js";

loading(false);

const verPassword = ref(false);
const form = useForm({ usuario: "", password: "" });

const entrar = () => {
  form.post("/administrativo/login", {
    onFinish: () => form.reset("password"),
  });
};
</script>

<style scoped>
.centered-div {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
}
.background-image {
  background-image: url('/resources/images/bg-login.jpg');
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  width: 100%;
  height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
}
</style>
