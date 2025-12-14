<script setup>
import { onMounted, onBeforeUnmount, ref } from "vue";
import api from "../lib/api";
import { makeEcho } from "../lib/echo";
import { useAuthStore } from "../stores/auth";
import { useRouter } from "vue-router";

const auth = useAuthStore();
const router = useRouter();

const symbol = ref("BTC");
const side = ref("buy");
const price = ref(95000);
const amount = ref(0.01);

const profile = ref({ usd_balance: "0.00", assets: [] });
const myOrders = ref([]);
const orderbook = ref([]);
const toast = ref("");

let echo = null;

function statusText(s) {
  if (s === 1) return "open";
  if (s === 2) return "filled";
  return "cancelled";
}

async function loadAll() {
  const [p, o, ob] = await Promise.all([
    api.get("/profile"),
    api.get("/my-orders"),
    api.get(`/orders?symbol=${symbol.value}`),
  ]);

  profile.value = p.data;
  myOrders.value = o.data.data;
  orderbook.value = ob.data;
}

async function placeOrder() {
  toast.value = "";
  try {
    await api.post("/orders", {
      symbol: symbol.value,
      side: side.value,
      price: price.value,
      amount: amount.value,
    });

    toast.value = "Order placed.";
    await loadAll();
  } catch (e) {
    toast.value = e?.response?.data?.message || "Failed to place order.";
  }
}

async function cancelOrder(id) {
  toast.value = "";
  try {
    await api.post(`/orders/${id}/cancel`);
    toast.value = "Order cancelled.";
    await loadAll();
  } catch (e) {
    toast.value = e?.response?.data?.message || "Failed to cancel order.";
  }
}

async function logout() {
  await auth.logout();
  router.push("/login");
}

function startRealtime() {
  echo = makeEcho();

  /**
   * Real-time events are notifications, not truth.
   * We refetch balances/orders after an event because:
   * - events can arrive out of order
   * - events can be dropped
   * - API is the single source of truth
   */
  echo.private(`user.${auth.user.id}`).listen(".OrderMatched", async (payload) => {
    const t = payload.trade;
    toast.value = `Matched: ${t.amount} ${t.symbol} @ ${t.price} (fee ${t.fee_usd})`;
    await loadAll();
  });
}

onMounted(async () => {
  try {
    if (!auth.user) await auth.fetchMe();
    await loadAll();
    startRealtime();
  } catch {
    router.push("/login");
  }
});

onBeforeUnmount(() => {
  if (echo) echo.disconnect();
});
</script>

<template>
  <div class="min-h-screen bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto space-y-6">
      <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Assessment Exchange</h1>
        <button @click="logout" class="text-sm underline">Logout</button>
      </div>

      <div v-if="toast" class="p-3 rounded bg-white shadow text-sm">
        {{ toast }}
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Limit Order Form -->
        <div class="bg-white rounded-2xl shadow p-4 space-y-3">
          <h2 class="font-semibold">Limit Order</h2>

          <label class="text-sm">Symbol</label>
          <select v-model="symbol" @change="loadAll" class="w-full border rounded p-2">
            <option>BTC</option>
            <option>ETH</option>
          </select>

          <label class="text-sm">Side</label>
          <select v-model="side" class="w-full border rounded p-2">
            <option value="buy">Buy</option>
            <option value="sell">Sell</option>
          </select>

          <label class="text-sm">Price (USD)</label>
          <input v-model="price" type="number" step="0.01" class="w-full border rounded p-2" />

          <label class="text-sm">Amount</label>
          <input v-model="amount" type="number" step="0.00000001" class="w-full border rounded p-2" />

          <button @click="placeOrder" class="w-full rounded bg-black text-white py-2">
            Place Order
          </button>

          <p class="text-xs text-gray-500">
            Full match only. Fee = 1.5% of USD volume (buyer pays).
          </p>
        </div>

        <!-- Wallet -->
        <div class="bg-white rounded-2xl shadow p-4 space-y-3">
          <h2 class="font-semibold">Wallet</h2>

          <div class="flex justify-between text-sm">
            <span>USD Balance</span>
            <span class="font-mono">{{ profile.usd_balance }}</span>
          </div>

          <div class="pt-2">
            <h3 class="text-sm font-semibold mb-2">Assets</h3>
            <div v-if="profile.assets.length === 0" class="text-sm text-gray-500">
              No assets yet.
            </div>
            <div v-for="a in profile.assets" :key="a.symbol" class="text-sm flex justify-between">
              <span>{{ a.symbol }}</span>
              <span class="font-mono">{{ a.amount }} (locked {{ a.locked_amount }})</span>
            </div>
          </div>
        </div>

        <!-- Orderbook -->
        <div class="bg-white rounded-2xl shadow p-4 space-y-3">
          <h2 class="font-semibold">Orderbook ({{ symbol }})</h2>
          <div class="text-xs text-gray-500">Open orders only</div>

          <div class="space-y-2 max-h-[360px] overflow-auto">
            <div v-for="o in orderbook" :key="o.id" class="border rounded p-2 text-sm">
              <div class="flex justify-between">
                <span :class="o.side === 'buy' ? 'text-green-700' : 'text-red-700'">
                  {{ o.side.toUpperCase() }}
                </span>
                <span class="font-mono">{{ o.price }}</span>
              </div>
              <div class="flex justify-between text-xs text-gray-600">
                <span>amount</span>
                <span class="font-mono">{{ o.amount }}</span>
              </div>
            </div>
          </div>

          <button @click="loadAll" class="text-sm underline">Refresh</button>
        </div>
      </div>

      <!-- My Orders -->
      <div class="bg-white rounded-2xl shadow p-4">
        <div class="flex items-center justify-between mb-3">
          <h2 class="font-semibold">My Orders</h2>
          <button @click="loadAll" class="text-sm underline">Refresh</button>
        </div>

        <div class="overflow-auto">
          <table class="w-full text-sm">
            <thead class="text-left text-gray-500">
              <tr>
                <th class="py-2">ID</th>
                <th>Symbol</th>
                <th>Side</th>
                <th>Price</th>
                <th>Amount</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="o in myOrders" :key="o.id" class="border-t">
                <td class="py-2 font-mono">{{ o.id }}</td>
                <td>{{ o.symbol }}</td>
                <td>{{ o.side }}</td>
                <td class="font-mono">{{ o.price }}</td>
                <td class="font-mono">{{ o.amount }}</td>
                <td>{{ statusText(o.status) }}</td>
                <td>
                  <button
                    v-if="o.status === 1"
                    @click="cancelOrder(o.id)"
                    class="text-sm underline"
                  >
                    cancel
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

      </div>
    </div>
  </div>
</template>
