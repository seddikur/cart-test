import { createApp, ref } from 'https://unpkg.com/vue@3/dist/vue.esm-browser.js';

createApp({
  setup() {
    const items = ref([
      { productId: 101, qty: 2 },
      { productId: 201, qty: 1 },
    ]);
    const isRegistered = ref(true);
    const promoCode = ref('');
    const deliveryType = ref('standard');
    const result = ref(null);
    const error = ref(null);

    function addItem() {
      items.value.push({ productId: null, qty: 1 });
    }

    function removeItem(index) {
      items.value.splice(index, 1);
    }

    async function calculate() {
      error.value = null;
      result.value = null;

      const payloadItems = items.value
        .filter((row) => row.productId != null && row.productId !== '' && row.qty > 0)
        .map((row) => ({
          productId: Number(row.productId),
          qty: Number(row.qty),
        }));

      try {
        const res = await fetch('/api/cart/calculate', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            items: payloadItems,
            isRegistered: isRegistered.value,
            promoCode: promoCode.value || null,
            deliveryType: deliveryType.value,
          }),
        });

        const data = await res.json();
        if (!res.ok) {
          error.value = data.error ?? `Ошибка ${res.status}`;
          return;
        }
        result.value = data;
      } catch (e) {
        error.value = e instanceof Error ? e.message : 'Сеть недоступна';
      }
    }

    return {
      items,
      isRegistered,
      promoCode,
      deliveryType,
      result,
      error,
      addItem,
      removeItem,
      calculate,
    };
  },
  template: `
    <h1>Корзина</h1>

    <table>
      <thead>
        <tr>
          <th>productId</th>
          <th>qty</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, index) in items" :key="index">
          <td>
            <input type="number" v-model.number="row.productId" min="1" placeholder="ID">
          </td>
          <td>
            <input type="number" v-model.number="row.qty" min="1">
          </td>
          <td>
            <button type="button" @click="removeItem(index)" :disabled="items.length === 1">Удалить</button>
          </td>
        </tr>
      </tbody>
    </table>
    <button type="button" @click="addItem">Добавить строку</button>

    <p>
      <label><input type="checkbox" v-model="isRegistered"> Зарегистрирован</label>
    </p>
    <p>
      <input v-model="promoCode" placeholder="Промокод">
      <select v-model="deliveryType">
        <option value="standard">Обычная</option>
        <option value="express">Экспресс</option>
      </select>
      <button type="button" @click="calculate">Рассчитать</button>
    </p>

    <p v-if="error" style="color:red">{{ error }}</p>
    <pre v-if="result">{{ JSON.stringify(result, null, 2) }}</pre>
  `,
}).mount('#app');
