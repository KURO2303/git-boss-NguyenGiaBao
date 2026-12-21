import './style.css';
import { router } from './router.js';

window.addEventListener('hashchange', router);
window.addEventListener('load', router);