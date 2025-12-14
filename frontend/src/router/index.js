import { createRouter, createWebHistory } from "vue-router";
import LoginView from "../views/LoginView.vue";
import TradingView from "../views/TradingView.vue";

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: "/login", component: LoginView },
    { path: "/", component: TradingView },
  ],
});

router.beforeEach((to) => {
  const token = localStorage.getItem("token");
  if (!token && to.path !== "/login") return "/login";
  if (token && to.path === "/login") return "/";
});

export default router;
