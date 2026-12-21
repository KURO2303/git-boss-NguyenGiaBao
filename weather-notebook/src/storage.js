const STORAGE_KEY = 'weather_notebook_cities';

export function getSavedCities() {
  try {
    const raw = localStorage.getItem(STORAGE_KEY);
    return raw ? JSON.parse(raw) : [];
  } catch {
    return [];
  }
}

export function saveCity(city) {
  const cities = getSavedCities();
  if (!cities.some((c) => c.id === city.id)) {
    cities.push(city);
    localStorage.setItem(STORAGE_KEY, JSON.stringify(cities));
  }
}

export function removeCity(id) {
  const cities = getSavedCities().filter((c) => String(c.id) !== String(id));
  localStorage.setItem(STORAGE_KEY, JSON.stringify(cities));
}

export function getCityById(id) {
  return getSavedCities().find((c) => String(c.id) === String(id));
}