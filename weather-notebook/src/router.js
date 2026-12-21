import { renderHome } from './views/home.js';
import { renderCity } from './views/city.js';

export function router() {
  const app = document.getElementById('app');
  const hash = window.location.hash || '#/';

  if (hash.startsWith('#/city/')) {
    const id = hash.replace('#/city/', '');
    renderCity(app, id);
  } else {
    renderHome(app);
  }
}