async function renderReport(url, container) {
    // 1. Hiện chữ "Đang tải..." trong container
    container.textContent = "Đang tải...";
    try {
        // 2. Gọi api bằng fetch
        const response = await fetch(url);
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        const students = await response.json();

        // 3. Lọc học viên đã đóng tiền và tính tổng học phí theo từng khoá
        const paidStudents = students.filter(s => s.paid === true);

        if (paidStudents.length === 0) {
            container.textContent = "Chưa có học viên nào đóng tiền";
            return;
        }

        const totals = paidStudents.reduce((acc, s) => {
            acc[s.course] = (acc[s.course] || 0) + Number(s.fee);
            return acc;
        }, {});

        // 4. Vẽ danh sách <ul> an toàn 
        const ul = document.createElement("ul");
        for (const [course, totalFee] of Object.entries(totals)) {
            const li = document.createElement("li");
            li.textContent = `${course}: ${totalFee.toLocaleString("vi-VN")} đ`;
            ul.appendChild(li);
        }

        container.replaceChildren(ul);
    } catch (error) {
        container.textContent = `Lỗi khi tải dữ liệu`;
    }
}