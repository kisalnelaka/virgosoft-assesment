<script setup>
import { ref } from "vue";
import { useAuthStore } from "../stores/auth";
import { useRouter } from "vue-router";

const auth = useAuthStore();
const router = useRouter();

const email = ref("alice@test.com");
const password = ref("password");
const error = ref("");

async function submit() {
  error.value = "";
  try {
    await auth.login(email.value, password.value);
    router.push("/");
  } catch (e) {
    error.value = e?.response?.data?.message || "Login failed";
  }
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 p-6">
    <div class="w-full max-w-md bg-white rounded-2xl shadow p-6 space-y-4">
      <h1 class="text-2xl font-bold">Login</h1>

      <div v-if="error" class="p-3 rounded bg-red-50 text-red-700 text-sm">
        {{ error }}
      </div>

      <input v-model="email" class="w-full border rounded p-2" placeholder="Email" />
      <input v-model="password" type="password" class="w-full border rounded p-2" placeholder="Password" />

      <button @click="submit" class="w-full rounded bg-black text-white py-2">
        Sign in
      </button>

      <p class="text-xs text-gray-500">
        Demo users: alice@test.com / password, bob@test.com / password
      </p>
    </div>
  </div>
</template>
