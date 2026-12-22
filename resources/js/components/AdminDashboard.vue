<template>
  <v-app>
    <v-app-bar color="error" dark prominent>
      <v-app-bar-nav-icon @click="drawer = !drawer"></v-app-bar-nav-icon>
      
      <v-toolbar-title class="text-h5 font-weight-bold">
        <v-icon class="mr-2">mdi-shield-crown</v-icon>
        Admin Panel
      </v-toolbar-title>

      <v-spacer></v-spacer>

      <v-btn href="/dashboard" variant="text" prepend-icon="mdi-home" class="mr-2">
        Pārskats
      </v-btn>

      <v-btn icon @click="toggleTheme">
        <v-icon>{{ isDark ? 'mdi-weather-sunny' : 'mdi-weather-night' }}</v-icon>
      </v-btn>

      <v-menu>
        <template v-slot:activator="{ props }">
          <v-btn icon v-bind="props">
            <v-avatar size="40" color="secondary">
              <span class="text-h6">{{ userInitial }}</span>
            </v-avatar>
          </v-btn>
        </template>
        <v-list>
          <v-list-item>
            <v-list-item-title>{{ userName }}</v-list-item-title>
            <v-list-item-subtitle>Administrator</v-list-item-subtitle>
          </v-list-item>
          <v-divider></v-divider>
          <v-list-item href="/dashboard">
            <template v-slot:prepend><v-icon>mdi-home</v-icon></template>
            <v-list-item-title>Pārskats</v-list-item-title>
          </v-list-item>
          <v-list-item href="/admin">
            <template v-slot:prepend><v-icon>mdi-shield-crown</v-icon></template>
            <v-list-item-title>Admin Panel</v-list-item-title>
          </v-list-item>
          <v-list-item @click="logout">
            <template v-slot:prepend><v-icon>mdi-logout</v-icon></template>
            <v-list-item-title>Iziet</v-list-item-title>
          </v-list-item>
        </v-list>
      </v-menu>
    </v-app-bar>

    <v-navigation-drawer v-model="drawer" temporary>
      <v-list>
        <v-list-item prepend-icon="mdi-view-dashboard" title="Administrācijas panelis" href="/admin"></v-list-item>
        <v-list-item prepend-icon="mdi-account-group" title="Lietotāju pārvaldība" href="/admin/users"></v-list-item>
        <v-list-item prepend-icon="mdi-account-clock" title="Analyzer pieteikumi" href="/admin/analyzer-applications"></v-list-item>
        <v-divider></v-divider>
        <v-list-item prepend-icon="mdi-home" title="Atpakaļ uz pārskatu" href="/dashboard"></v-list-item>
      </v-list>
    </v-navigation-drawer>

    <v-main>
      <v-container fluid class="hero-section pa-8">
        <v-row justify="center">
          <v-col cols="12" md="10" class="text-center">
            <h1 class="text-h3 text-md-h2 font-weight-bold mb-4 gradient-text">
              Administrācijas panelis
            </h1>
            <p class="text-h6 text-medium-emphasis">
              Sistema pārvaldības panelis
            </p>
          </v-col>
        </v-row>
      </v-container>

      <v-container class="my-6">
        <!-- Account summary -->
        <v-row>
          <v-col cols="12" md="4">
            <v-card elevation="4" class="stat-card" color="primary">
              <v-card-text class="text-center pa-6 text-white">
                <v-icon icon="mdi-account-group" size="48" class="mb-3"></v-icon>
                <h2 class="text-h3">{{ totalUsers }}</h2>
                <p class="text-h6">Lietotāji</p>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="4">
            <v-card elevation="4" class="stat-card" color="error">
              <v-card-text class="text-center pa-6 text-white">
                <v-icon icon="mdi-shield-crown" size="48" class="mb-3"></v-icon>
                <h2 class="text-h3">{{ totalAdmins }}</h2>
                <p class="text-h6">Administratori</p>
              </v-card-text>
            </v-card>
          </v-col>

          <v-col cols="12" md="4">
            <v-card elevation="4" class="stat-card" color="warning">
              <v-card-text class="text-center pa-6">
                <v-icon icon="mdi-account-clock" size="48" class="mb-3"></v-icon>
                <h2 class="text-h3">{{ pendingAnalyzerApplications }}</h2>
                <p class="text-h6">Analyzer pieteikumi</p>
                <v-btn href="/admin/analyzer-applications" color="white" class="mt-3">
                  Izvērtēt pieteikumus
                </v-btn>
              </v-card-text>
            </v-card>
          </v-col>
        </v-row>

        <!-- Recent Users -->
        <v-row class="mt-6">
          <v-col cols="12">
            <v-card elevation="4">
              <v-card-title class="bg-primary text-white">
                <v-icon class="mr-2">mdi-account-clock</v-icon>
                Jaunākie Lietotāji
              </v-card-title>
              <v-list>
                <v-list-item
                  v-for="user in recentUsers"
                  :key="user.id"
                >
                  <template v-slot:prepend>
                    <v-avatar color="primary">
                      <span class="text-white">{{ user.name.charAt(0) }}</span>
                    </v-avatar>
                  </template>
                  <v-list-item-title>{{ user.name }}</v-list-item-title>
                  <v-list-item-subtitle>{{ user.email }}</v-list-item-subtitle>
                  <template v-slot:append>
                    <v-chip v-if="user.role === 'admin'" color="error" size="small">Administrators</v-chip>
                    <v-chip v-else-if="user.role === 'coach'" color="primary" size="small">Treneris</v-chip>
                    <v-chip v-else-if="user.role === 'manager'" color="warning" size="small">Menedžeris</v-chip>
                    <v-chip v-else-if="user.role === 'analyzer'" color="teal" size="small">Analītiķis</v-chip>
                    <v-chip v-else color="info" size="small">Sportists</v-chip>
                  </template>
                </v-list-item>
              </v-list>
              <v-card-actions>
                <v-btn href="/admin/users" color="primary" block>
                  Skatīt Visus Lietotājus
                </v-btn>
              </v-card-actions>
            </v-card>
          </v-col>

        </v-row>
      </v-container>
    </v-main>

    <v-footer color="error" class="pa-6">
      <v-container>
        <v-row align="center">
          <v-col cols="12" class="text-center text-white">
            <p class="mb-1">&copy; 2026 Stats Tracker - Admin Panel</p>
          </v-col>
        </v-row>
      </v-container>
    </v-footer>
  </v-app>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useTheme } from 'vuetify';

const theme = useTheme();

const props = defineProps({
  totalUsers: Number,
  totalAdmins: Number,
  pendingAnalyzerApplications: Number,
  recentUsers: Array,
  userName: String,
  csrfToken: String
});

const drawer = ref(false);

const userInitial = computed(() => {
  return props.userName ? props.userName.charAt(0).toUpperCase() : 'A';
});

const isDark = computed(() => theme.global.current.value.dark);

const toggleTheme = () => {
  theme.global.name.value = isDark.value ? 'light' : 'dark';
  localStorage.setItem('theme', theme.global.name.value);
};

const logout = () => {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '/logout';
  const csrfInput = document.createElement('input');
  csrfInput.type = 'hidden';
  csrfInput.name = '_token';
  csrfInput.value = props.csrfToken;
  form.appendChild(csrfInput);
  document.body.appendChild(form);
  form.submit();
};

onMounted(() => {
  const savedTheme = localStorage.getItem('theme');
  if (savedTheme) {
    theme.global.name.value = savedTheme;
  }
});
</script>

<style scoped>
.hero-section {
  background: linear-gradient(135deg, #fee 0%, #fdd 100%);
  min-height: 250px;
  display: flex;
  align-items: center;
  animation: fadeIn 0.8s ease-in-out;
}

.v-theme--dark .hero-section {
  background: linear-gradient(135deg, #5f1e1e 0%, #2a0f0f 100%);
}

.gradient-text {
  background: linear-gradient(135deg, #dc2626, #991b1b);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
  animation: slideInDown 0.8s ease-in-out;
}

.stat-card {
  animation: fadeInUp 0.6s ease-in-out;
  animation-fill-mode: both;
  transition: transform 0.3s;
}

.stat-card:hover {
  transform: translateY(-8px);
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

@keyframes fadeInUp {
  from { opacity: 0; transform: translateY(30px); }
  to { opacity: 1; transform: translateY(0); }
}

@keyframes slideInDown {
  from { opacity: 0; transform: translateY(-50px); }
  to { opacity: 1; transform: translateY(0); }
}
</style>
