import { searchCities } from '../api.js';
import { getSavedCities, saveCity, removeCity } from '../storage.js';

export function renderHome(container) {
  const savedCities = getSavedCities();

  container.innerHTML = `
    <header class="mb-8">
      <h1 class="text-3xl font-bold text-sky-400">Sổ tay thời tiết</h1>
      <p class="text-slate-400 mt-1">Tìm kiếm và lưu các thành phố yêu thích của bạn</p>
    </header>

    <section class="mb-8">
      <form id="search-form" class="flex gap-2">
        <input
          id="search-input"
          type="text"
          placeholder="Nhập tên thành phố (VD: Hanoi, Ho Chi Minh, Tokyo)..."
          class="flex-1 rounded-lg bg-slate-900 border border-slate-700 px-4 py-2.5 text-slate-100 focus:outline-none focus:border-sky-500"
        />
        <button
          type="submit"
          class="rounded-lg bg-sky-500 hover:bg-sky-400 text-slate-950 font-semibold px-5 py-2.5 cursor-pointer transition"
        >
          Tìm
        </button>
      </form>
      <div id="search-results" class="mt-3 space-y-2"></div>
    </section>

    <section>
      <h2 class="text-xl font-semibold mb-4">Thành phố đã lưu (${savedCities.length})</h2>
      <div id="saved-list" class="grid gap-3 sm:grid-cols-2">
        ${
          savedCities.length === 0
            ? `<p class="text-slate-400 col-span-full bg-slate-900/50 border border-slate-800 rounded-lg p-6 text-center">
                Chưa có thành phố nào được lưu. Hãy tìm kiếm ở trên để thêm mới!
              </p>`
            : savedCities
                .map(
                  (city) => `
                <div class="bg-slate-900 border border-slate-800 rounded-xl p-4 flex items-center justify-between hover:border-sky-500/60 transition">
                  <a href="#/city/${city.id}" class="flex-1">
                    <div class="font-semibold text-lg text-slate-100">${city.name}</div>
                    <div class="text-sm text-slate-400">${city.country || ''}</div>
                  </a>
                  <button
                    data-remove-id="${city.id}"
                    class="ml-3 text-sm text-rose-400 hover:text-rose-300 px-2 py-1 rounded cursor-pointer"
                  >
                    Xóa
                  </button>
                </div>
              `
                )
                .join('')
        }
      </div>
    </section>
  `;

  // Xử lý tìm kiếm
  const form = container.querySelector('#search-form');
  const input = container.querySelector('#search-input');
  const resultsEl = container.querySelector('#search-results');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const query = input.value.trim();
    if (!query) {
      resultsEl.innerHTML = `<p class="text-amber-400 text-sm">Vui lòng nhập tên thành phố.</p>`;
      return;
    }

    resultsEl.innerHTML = `<p class="text-slate-400 text-sm">Đang tìm kiếm...</p>`;

    try {
      const results = await searchCities(query);
      if (results.length === 0) {
        resultsEl.innerHTML = `<p class="text-slate-400 text-sm">Không tìm thấy thành phố nào khớp với "${query}".</p>`;
        return;
      }

      resultsEl.innerHTML = results
        .map(
          (city) => `
          <div class="bg-slate-900 border border-slate-800 rounded-lg px-4 py-3 flex items-center justify-between">
            <div>
              <span class="font-medium">${city.name}</span>
              <span class="text-sm text-slate-400"> — ${city.country || ''}</span>
            </div>
            <button
              data-save='${JSON.stringify({
                id: city.id,
                name: city.name,
                country: city.country || '',
                latitude: city.latitude,
                longitude: city.longitude,
              }).replace(/'/g, '&apos;')}'
              class="text-sm bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 px-3 py-1 rounded-md cursor-pointer"
            >
              + Lưu
            </button>
          </div>
        `
        )
        .join('');

      resultsEl.querySelectorAll('[data-save]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const cityData = JSON.parse(btn.dataset.save);
          saveCity(cityData);
          renderHome(container);
        });
      });
    } catch (err) {
      resultsEl.innerHTML = `<p class="text-rose-400 text-sm">Lỗi: ${err.message}</p>`;
    }
  });

  // Xử lý xóa thành phố đã lưu
  container.querySelectorAll('[data-remove-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      removeCity(btn.dataset.removeId);
      renderHome(container);
    });
  });
}