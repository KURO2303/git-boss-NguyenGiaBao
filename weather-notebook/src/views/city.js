import { getCityById } from '../storage.js';
import { getForecast, getWeatherText } from '../api.js';

export async function renderCity(container, id) {
  const city = getCityById(id);

  if (!city) {
    container.innerHTML = `
      <a href="#/" class="text-sky-400 hover:underline inline-block mb-6">&larr; Quay lại danh sách</a>
      <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 text-center">
        <p class="text-slate-300">Không tìm thấy thành phố này trong danh sách đã lưu.</p>
      </div>
    `;
    return;
  }

  // Trạng thái loading
  container.innerHTML = `
    <a href="#/" class="text-sky-400 hover:underline inline-block mb-6">&larr; Quay lại danh sách</a>
    <h1 class="text-3xl font-bold">${city.name}</h1>
    <p class="text-slate-400 mb-6">${city.country || ''}</p>
    <div class="bg-slate-900 border border-slate-800 rounded-xl p-6 text-slate-400">
      Đang tải dự báo thời tiết...
    </div>
  `;

  try {
    const data = await getForecast(city.latitude, city.longitude);
    const current = data.current;
    const daily = data.daily;

    container.innerHTML = `
      <a href="#/" class="text-sky-400 hover:underline inline-block mb-6">&larr; Quay lại danh sách</a>

      <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 mb-6">
        <h1 class="text-3xl font-bold">${city.name}</h1>
        <p class="text-slate-400">${city.country || ''}</p>
        <div class="mt-4 flex items-baseline gap-4">
          <span class="text-5xl font-bold text-sky-400">${current.temperature_2m}°C</span>
          <span class="text-lg text-slate-300">${getWeatherText(current.weather_code)}</span>
        </div>
        <div class="mt-4 flex gap-6 text-sm text-slate-400">
          <span>Độ ẩm: <strong class="text-slate-200">${current.relative_humidity_2m}%</strong></span>
          <span>Gió: <strong class="text-slate-200">${current.wind_speed_10m} km/h</strong></span>
        </div>
      </div>

      <h2 class="text-xl font-semibold mb-3">Dự báo 7 ngày tới</h2>
      <div class="grid gap-2">
        ${daily.time
          .map(
            (date, i) => `
            <div class="bg-slate-900 border border-slate-800 rounded-lg px-4 py-3 flex items-center justify-between">
              <span class="text-slate-300 w-28">${date}</span>
              <span class="text-slate-400 flex-1">${getWeatherText(daily.weather_code[i])}</span>
              <span class="font-medium">
                <span class="text-sky-300">${daily.temperature_2m_min[i]}°</span>
                /
                <span class="text-amber-300">${daily.temperature_2m_max[i]}°</span>
              </span>
            </div>
          `
          )
          .join('')}
      </div>
    `;
  } catch (err) {
    container.innerHTML = `
      <a href="#/" class="text-sky-400 hover:underline inline-block mb-6">&larr; Quay lại danh sách</a>
      <div class="bg-rose-950/50 border border-rose-800 rounded-xl p-6 text-rose-300">
        Đã xảy ra lỗi khi tải dữ liệu: ${err.message}
      </div>
    `;
  }
}