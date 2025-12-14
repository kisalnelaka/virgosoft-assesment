import { defineStore } from "pinia";
import api from "../lib/api";

export const useAuthStore = defineStore("auth", {
  state: () => ({
    token: localStorage.getItem("token"),
    user: JSON.parse(localStorage.getItem("user") || "null"),
  }),
  actions: {
    async login(email, password) {
      const res = await api.post("/login", { email, password });
      this.token = res.data.token;
      this.user = res.data.user;
      localStorage.setItem("token", this.token);
      localStorage.setItem("user", JSON.stringify(this.user));
    },
    async fetchMe() {
      const res = await api.get("/me");
      this.user = res.data.user;
      localStorage.setItem("user", JSON.stringify(this.user));
    },
    async logout() {
      await api.post("/logout");
      this.token = null;
      this.user = null;
      localStorage.removeItem("token");
      localStorage.removeItem("user");
    },
  },
});
