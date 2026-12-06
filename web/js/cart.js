import { createApp, ref } from 'https://unpkg.com/vue@3/dist/vue.esm-browser.js';

/** Справочник товаров (совпадает с data/catalog.json, без подарка). */
const CATALOG = [
  { id: 101, name: 'Whey Protein 1 кг', price: 1990, legalEntityId: 1 },
  { id: 102, name: 'BCAA 300 г', price: 990, legalEntityId: 1 },
  { id: 201, name: 'Футболка', price: 1500, legalEntityId: 2 },
  { id: 202, name: 'Кепка', price: 800, legalEntityId: 2 },
];

const PROMO_HINTS = ['SPORT10', 'BIG5 (от 5000 ₽ базы)', 'OLD (истёк)'];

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
    const loading = ref(false);
    const showRaw = ref(false);

    const catalog = CATALOG;
    const promoHints = PROMO_HINTS;

    const productName = (id) => catalog.find((p) => p.id === id)?.name ?? `#${id}`;

    function addItem() {
      items.value.push({ productId: catalog[0].id, qty: 1 });
    }

    function removeItem(index) {
      if (items.value.length === 1) return;
      items.value.splice(index, 1);
    }

    async function calculate() {
      error.value = null;
      result.value = null;
      loading.value = true;

      const payloadItems = items.value
        .filter((row) => row.productId != null && row.qty > 0)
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
            promoCode: promoCode.value.trim() || null,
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
      } finally {
        loading.value = false;
      }
    }

    const rub = (n) => `${Number(n).toLocaleString('ru-RU')} ₽`;

    return {
      catalog,
      promoHints,
      items,
      isRegistered,
      promoCode,
      deliveryType,
      result,
      error,
      loading,
      showRaw,
      productName,
      addItem,
      removeItem,
      calculate,
      rub,
    };
  },
  template: `
    <div class="cart-demo py-3">
      <h1>Корзина</h1>
      <p class="cart-lead">Демо расчёта: скидки, промокод, доставка, подарок, два платежа.</p>

      <div class="cart-table table-responsive mb-3">
        <table class="table table-sm align-middle mb-0">
          <thead>
            <tr>
              <th>Товар</th>
              <th style="width:7rem">Кол-во</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(row, index) in items" :key="index">
              <td>
                <select class="form-select form-select-sm" v-model.number="row.productId">
                  <option v-for="p in catalog" :key="p.id" :value="p.id">
                    {{ p.name }} — {{ rub(p.price) }} (юрлицо {{ p.legalEntityId }})
                  </option>
                </select>
              </td>
              <td>
                <input class="form-control form-control-sm" type="number" v-model.number="row.qty" min="1">
              </td>
              <td>
                <button type="button" class="btn-ghost"
                  @click="removeItem(index)" :disabled="items.length === 1">Удалить</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <button type="button" class="btn-ghost mb-3" @click="addItem">Добавить строку</button>

      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" id="reg" v-model="isRegistered">
            <label class="form-check-label" for="reg">Зарегистрирован (−5%, если выгоднее акции)</label>
          </div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Промокод</label>
          <input class="form-control form-control-sm" v-model="promoCode" list="promo-list" placeholder="Например SPORT10">
          <datalist id="promo-list">
            <option value="SPORT10"></option>
            <option value="BIG5"></option>
            <option value="OLD"></option>
          </datalist>
          <div class="form-text">Подсказки: {{ promoHints.join(', ') }}</div>
        </div>
        <div class="col-md-4">
          <label class="form-label">Доставка</label>
          <select class="form-select form-select-sm" v-model="deliveryType">
            <option value="standard">Обычная (бесплатно от 3000 ₽ после скидок)</option>
            <option value="express">Экспресс (всегда 700 ₽)</option>
          </select>
        </div>
      </div>

      <button type="button" class="btn-cart" @click="calculate" :disabled="loading">
        {{ loading ? 'Считаем…' : 'Рассчитать' }}
      </button>

      <div v-if="error" class="cart-error" role="alert">{{ error }}</div>

      <div v-if="result" class="cart-result">
        <h2>Строки</h2>
        <div class="cart-table table-responsive">
          <table class="table table-sm mb-0">
            <thead>
              <tr>
                <th>Товар</th>
                <th>Кол-во</th>
                <th>Цена</th>
                <th>База</th>
                <th>Скидка %</th>
                <th>Итого строки</th>
                <th>Юрлицо</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(line, idx) in result.lines" :key="idx">
                <td>{{ productName(line.productId) }}</td>
                <td>{{ line.qty }}</td>
                <td>{{ rub(line.unitPrice) }}</td>
                <td>{{ rub(line.lineBase) }}</td>
                <td>{{ line.lineDiscountPercent }}%</td>
                <td>{{ rub(line.lineTotal) }}</td>
                <td>{{ line.legalEntityId }}</td>
              </tr>
            </tbody>
          </table>
        </div>

        <h2>Итоги</h2>
        <ul class="cart-list">
          <li>
            <span class="label">База товаров</span>
            <span class="value">{{ rub(result.totals.itemsBase) }}</span>
          </li>
          <li>
            <span class="label">После скидок</span>
            <span class="value">{{ rub(result.totals.itemsAfterDiscounts) }}</span>
          </li>
          <li>
            <span class="label">Доставка</span>
            <span class="value">{{ rub(result.totals.delivery) }}</span>
          </li>
          <li class="is-total">
            <span class="label">К оплате</span>
            <span class="value">{{ rub(result.totals.grandTotal) }}</span>
          </li>
          <li v-if="result.giftProductId" class="is-note">
            <span class="label">Подарок</span>
            <span class="value">товар #{{ result.giftProductId }} (не в сумме)</span>
          </li>
          <li v-if="result.meta.promoCode" class="is-note">
            <span class="label">Промокод</span>
            <span class="value">{{ result.meta.promoCode }}</span>
          </li>
        </ul>

        <h2>Платежи</h2>
        <ul class="cart-list">
          <li v-for="p in result.payments" :key="p.legalEntityId">
            <span class="label">Юрлицо {{ p.legalEntityId }}</span>
            <span class="value">{{ rub(p.amount) }}</span>
          </li>
        </ul>

        <p class="mt-3 mb-0">
          <button type="button" class="btn-text" @click="showRaw = !showRaw">
            {{ showRaw ? 'Скрыть JSON' : 'Показать сырой JSON' }}
          </button>
        </p>
        <pre v-if="showRaw" class="cart-raw">{{ JSON.stringify(result, null, 2) }}</pre>
      </div>
    </div>
  `,
}).mount('#app');
