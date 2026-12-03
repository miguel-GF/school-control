<template>
	<!-- Igual que MainLayout (alumnos/docentes), con el menu del panel administrativo. -->
	<q-layout>
		<Head :title="titulo" />
		<q-header reveal elevated class="bg-primary text-white">
			<q-toolbar>
				<q-btn dense flat round icon="las la-bars" @click="leftDrawerOpen = !leftDrawerOpen" />

				<q-toolbar-title>
					<Link class="cursor-pointer text-white" style="text-decoration: none" :href="`${BASE}/dashboard`">
						Panel administrativo
					</Link>
				</q-toolbar-title>
				<div class="text-left q-pr-sm">
					{{ usuario?.nombre || '--' }}
				</div>

				<q-btn dense flat round icon="las la-cog" @click="rightDrawerOpen = !rightDrawerOpen" />
			</q-toolbar>
		</q-header>

		<q-drawer v-model="leftDrawerOpen" side="left" overlay bordered>
			<q-list bordered>
				<q-item v-for="opc in opciones" :key="opc.url" clickable v-ripple @click="ir(opc.url)">
					<q-item-section>{{ opc.label }}</q-item-section>
					<q-item-section avatar>
						<q-icon color="secondary" :name="opc.icon" />
					</q-item-section>
				</q-item>
			</q-list>
		</q-drawer>

		<q-drawer v-model="rightDrawerOpen" side="right" overlay bordered>
			<q-list bordered>
				<q-item clickable v-ripple @click="salir">
					<q-item-section>Cerrar Sesión</q-item-section>
					<q-item-section avatar>
						<q-icon color="secondary" name="las la-sign-out-alt" />
					</q-item-section>
				</q-item>
			</q-list>
		</q-drawer>

		<q-page-container>
			<q-page class="q-pa-md">
				<div class="contenedor">
					<slot />
				</div>
			</q-page>
		</q-page-container>
	</q-layout>
</template>

<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { notify } from "../Utils/notify";

const BASE = "/administrativo";

defineProps({
	titulo: { type: String, default: "Panel administrativo" },
	usuario: { type: Object, default: null },
});

// Opciones del menu. Para agregar un modulo nuevo basta con sumarlo aqui.
const opciones = [
	{ label: "Anuncios", url: `${BASE}/anuncios`, icon: "las la-bullhorn" },
];

const leftDrawerOpen = ref(false);
const rightDrawerOpen = ref(false);
const page = usePage();

// Muestra el mensaje que deja el servidor despues de guardar.
watch(
	() => page.props.flash?.mensaje,
	(mensaje) => {
		if (mensaje) notify(mensaje, "exito");
	},
	{ immediate: true }
);

const ir = (url) => {
	leftDrawerOpen.value = false;
	router.get(url);
};

const salir = () => router.post(`${BASE}/logout`);
</script>

<style scoped>
.contenedor {
	max-width: 1100px;
	margin: 0 auto;
}
</style>
