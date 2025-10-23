// Finance Manager App Script
// Script ini hanya berjalan jika elemen yang diperlukan ada di halaman

console.log('Finance Manager App Script loaded');

// Fungsi untuk mengecek apakah elemen ada sebelum mengaksesnya
function safeGetElement(id) {
    const element = document.getElementById(id);
    if (!element) {
        console.log(`Element with id '${id}' not found on this page`);
        return null;
    }
    return element;
}

// Cek elemen-elemen yang diperlukan
const transactionForm = safeGetElement("transaction-form");
const transactionList = safeGetElement("transaction-list");
const totalIncomeElement = safeGetElement("total-income");
const totalExpenseElement = safeGetElement("total-expense");
const totalBalanceElement = safeGetElement("total-balance");
const currentMonthElement = safeGetElement("current-month");
const prevMonthButton = safeGetElement("prev-month");
const nextMonthButton = safeGetElement("next-month");
const dailySummaryList = safeGetElement("daily-summary-list");

// Hanya jalankan fungsi transaksi jika form transaksi ada
if (transactionForm) {
    console.log('Transaction form found, initializing transaction functionality');
    
    let transactions = {
        "2024-12": [],
    };

    let currentDate = new Date();

    function formatMonth(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, "0")}`;
    }

    function displayMonth(date) {
        const months = [
            "Januari", "Februari", "Maret", "April", "Mei", "Juni",
            "Juli", "Agustus", "September", "Oktober", "November", "Desember",
        ];
        return `${months[date.getMonth()]} ${date.getFullYear()}`;
    }

    function formatDateTime(date) {
        const options = { day: "2-digit", month: "long", year: "numeric", hour: "2-digit", minute: "2-digit" };
        return date.toLocaleDateString("id-ID", options);
    }

    function formatDate(date) {
        const options = { day: "2-digit", month: "long", year: "numeric" };
        return date.toLocaleDateString("id-ID", options);
    }

    function updateMonth() {
        const currentMonthKey = formatMonth(currentDate);
        if (currentMonthElement) {
            currentMonthElement.textContent = displayMonth(currentDate);
        }

        if (!transactions[currentMonthKey]) {
            transactions[currentMonthKey] = [];
        }

        renderTransactions();
        updateSummary();
        renderDailySummary();
    }

    function updateSummary() {
        const currentMonthKey = formatMonth(currentDate);
        const monthTransactions = transactions[currentMonthKey];

        const totalIncome = monthTransactions
            .filter(txn => txn.amount > 0)
            .reduce((sum, txn) => sum + txn.amount, 0);
        const totalExpense = monthTransactions
            .filter(txn => txn.amount < 0)
            .reduce((sum, txn) => sum + Math.abs(txn.amount), 0);
        const totalBalance = totalIncome - totalExpense;

        if (totalIncomeElement) totalIncomeElement.textContent = `Rp${totalIncome.toLocaleString()}`;
        if (totalExpenseElement) totalExpenseElement.textContent = `Rp${totalExpense.toLocaleString()}`;
        if (totalBalanceElement) totalBalanceElement.textContent = `Rp${totalBalance.toLocaleString()}`;
    }

    function calculateDailySummary() {
        const currentMonthKey = formatMonth(currentDate);
        const monthTransactions = transactions[currentMonthKey];

        const dailySummary = {};

        monthTransactions.forEach(({ dateTime, amount }) => {
            const date = formatDate(new Date(dateTime));
            if (!dailySummary[date]) {
                dailySummary[date] = { income: 0, expense: 0 };
            }
            if (amount > 0) {
                dailySummary[date].income += amount;
            } else {
                dailySummary[date].expense += Math.abs(amount);
            }
        });

        return dailySummary;
    }

    function renderDailySummary() {
        if (!dailySummaryList) return;
        
        const dailySummary = calculateDailySummary();
        dailySummaryList.innerHTML = "";

        for (const [date, { income, expense }] of Object.entries(dailySummary)) {
            const summaryItem = document.createElement("div");
            summaryItem.className = "mb-4 p-4 border border-gray-300 rounded-lg bg-white shadow";

            summaryItem.innerHTML = `
                <h3 class="text-lg font-bold text-gray-700">${date}</h3>
                <p class="text-green-600">Pendapatan: Rp${income.toLocaleString()}</p>
                <p class="text-red-600">Pengeluaran: Rp${expense.toLocaleString()}</p>
            `;

            dailySummaryList.appendChild(summaryItem);
        }
    }

    function addTransaction(dateTime, description, amount) {
        const currentMonthKey = formatMonth(currentDate);
        const transaction = {
            id: Date.now(),
            dateTime,
            description,
            amount,
        };
        transactions[currentMonthKey].push(transaction);
        renderTransactions();
        updateSummary();
        renderDailySummary();
    }

    function renderTransactions() {
        if (!transactionList) return;
        
        const currentMonthKey = formatMonth(currentDate);
        const monthTransactions = transactions[currentMonthKey];
        transactionList.innerHTML = "";

        monthTransactions.forEach(txn => {
            const li = document.createElement("li");
            li.classList.add("bg-white", "shadow-md", "rounded-lg", "p-4", "flex", "justify-between", "items-start");
            li.innerHTML = `
                <div>
                    <p class="font-bold">${txn.description}</p>
                    <p class="text-gray-600 text-sm">${formatDateTime(new Date(txn.dateTime))}</p>
                </div>
                <div>
                    <span class="text-lg ${txn.amount > 0 ? "text-green-500" : "text-red-500"}">
                        Rp${txn.amount.toLocaleString()}
                    </span>
                    <button class="text-red-500 hover:text-red-700 ml-4" onclick="removeTransaction(${txn.id})">Hapus</button>
                </div>
            `;
            transactionList.appendChild(li);
        });
    }

    function removeTransaction(id) {
        const currentMonthKey = formatMonth(currentDate);
        transactions[currentMonthKey] = transactions[currentMonthKey].filter(txn => txn.id !== id);
        renderTransactions();
        updateSummary();
        renderDailySummary();
    }

    // Tambahkan event listener hanya jika elemen ada
    if (prevMonthButton) {
        prevMonthButton.addEventListener("click", () => {
            currentDate.setMonth(currentDate.getMonth() - 1);
            updateMonth();
        });
    }

    if (nextMonthButton) {
        nextMonthButton.addEventListener("click", () => {
            currentDate.setMonth(currentDate.getMonth() + 1);
            updateMonth();
        });
    }

    // Tambahkan event listener form hanya jika form ada
    if (transactionForm) {
        transactionForm.addEventListener("submit", function (e) {
            e.preventDefault();
            const dateTimeInput = safeGetElement("datetime");
            const descriptionInput = safeGetElement("description");
            const amountInput = safeGetElement("amount");
            
            if (!dateTimeInput || !descriptionInput || !amountInput) {
                alert("Form elements not found!");
                return;
            }
            
            const dateTime = dateTimeInput.value;
            const description = descriptionInput.value;
            const amount = parseFloat(amountInput.value);

            if (dateTime && description && !isNaN(amount)) {
                addTransaction(dateTime, description, amount);
                transactionForm.reset();
            } else {
                alert("Isi semua data dengan benar!");
            }
        });
    }

    // Hanya panggil updateMonth jika kita memiliki elemen yang diperlukan
    if (transactionList || totalIncomeElement || totalExpenseElement || totalBalanceElement) {
        updateMonth();
    }
} else {
    console.log('Transaction form not found, skipping transaction functionality');
}
