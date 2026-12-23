import './style.css';

const form = document.getElementById('tuition-form');
const resultEl = document.getElementById('result');

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  resultEl.innerHTML = `<p class="text-slate-400 text-sm">Đang tính toán...</p>`;

  try {
    const response = await fetch('/api/calculate.php', {
      method: 'POST',
      body: new FormData(form),
    });

    const html = await response.text();
    resultEl.innerHTML = html;
  } catch (err) {
    resultEl.innerHTML = `<div class="rounded-lg bg-rose-950/50 border border-rose-800 p-4 text-rose-300 text-sm">Không kết nối được PHP server. Hãy chắc chắn bạn đã chạy lệnh <code>php -S localhost:8000</code>.</div>`;
  }
});