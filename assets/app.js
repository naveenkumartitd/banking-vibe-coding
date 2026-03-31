document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const targetId = btn.getAttribute('data-password-toggle');
        const input = document.getElementById(targetId);
        if (!input) return;
        const hidden = input.type === 'password';
        input.type = hidden ? 'text' : 'password';
        btn.textContent = hidden ? 'Hide' : 'Show';
    });
});

const transferForm = document.getElementById('transferForm');
if (transferForm) {
    transferForm.addEventListener('submit', (event) => {
        const amountEl = document.getElementById('amount');
        const amount = Number(amountEl?.value || 0);
        if (Number.isNaN(amount) || amount <= 0) {
            event.preventDefault();
            alert('Enter a valid amount greater than zero.');
        }
    });

    const transferMode = document.getElementById('transfer_mode');
    const scheduleAt = document.getElementById('schedule_at');
    const recurrence = document.getElementById('recurrence');

    const syncTransferMode = () => {
        if (!transferMode || !scheduleAt || !recurrence) return;
        const scheduled = transferMode.value === 'scheduled';
        scheduleAt.disabled = !scheduled;
        recurrence.disabled = !scheduled;
        if (!scheduled) {
            recurrence.value = 'none';
        }
    };

    if (transferMode) {
        transferMode.addEventListener('change', syncTransferMode);
        syncTransferMode();
    }
}

const menuToggle = document.getElementById('menuToggle');
const topNavLinks = document.getElementById('topNavLinks');

if (menuToggle && topNavLinks) {
    menuToggle.addEventListener('click', () => {
        const open = topNavLinks.classList.toggle('open');
        menuToggle.classList.toggle('open', open);
        menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;
        if (!topNavLinks.contains(target) && !menuToggle.contains(target)) {
            topNavLinks.classList.remove('open');
            menuToggle.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }
    });
}

const themeToggle = document.getElementById('themeToggle');
const savedTheme = localStorage.getItem('bank_theme');
if (savedTheme === 'dark') {
    document.body.setAttribute('data-theme', 'dark');
}

if (themeToggle) {
    themeToggle.addEventListener('click', () => {
        const darkModeEnabled = document.body.getAttribute('data-theme') === 'dark';
        if (darkModeEnabled) {
            document.body.removeAttribute('data-theme');
            localStorage.setItem('bank_theme', 'light');
        } else {
            document.body.setAttribute('data-theme', 'dark');
            localStorage.setItem('bank_theme', 'dark');
        }
    });
}

const balanceLabel = document.getElementById('liveBalance');
const txCount = document.getElementById('liveTxCount');

if (balanceLabel && txCount) {
    const refreshBalance = async () => {
        try {
            const response = await fetch('balance_api.php', {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            });

            if (!response.ok) return;
            const data = await response.json();
            if (!data.ok) return;

            balanceLabel.textContent = data.balanceText;
            txCount.textContent = String(data.totalTx);
        } catch (error) {
            // Silently skip polling errors and keep dashboard usable.
        }
    };

    window.setInterval(refreshBalance, 15000);
}

const otpTimer = document.getElementById('otpTimer');
if (otpTimer) {
    const expiry = otpTimer.getAttribute('data-expiry');
    if (expiry) {
        let timerId = 0;
        const updateTimer = () => {
            const expiryMs = new Date(expiry.replace(' ', 'T')).getTime();
            const diff = Math.max(0, expiryMs - Date.now());
            const mins = Math.floor(diff / 60000);
            const secs = Math.floor((diff % 60000) / 1000);
            otpTimer.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            if (diff <= 0) {
                otpTimer.textContent = 'Expired';
                clearInterval(timerId);
            }
        };

        updateTimer();
        timerId = window.setInterval(updateTimer, 1000);
    }
}

const downloadStatementPdfBtn = document.getElementById('downloadStatementPdf');
const statementTable = document.getElementById('statementTable');

if (downloadStatementPdfBtn && statementTable && window.jspdf) {
    downloadStatementPdfBtn.addEventListener('click', () => {
        try {
            const raw = statementTable.getAttribute('data-statement');
            const rows = raw ? JSON.parse(raw) : [];
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF({ orientation: 'landscape' });
            doc.setFontSize(14);
            doc.text('Nova Bank - Transaction Statement', 14, 14);

            const body = rows.map((item) => [item.date, item.type, item.from, item.to, item.amount, item.note]);
            doc.autoTable({
                head: [['Date', 'Type', 'From', 'To', 'Amount', 'Note']],
                body,
                startY: 20,
                styles: { fontSize: 8 },
            });

            doc.save('statement.pdf');
        } catch (error) {
            alert('Unable to generate statement PDF.');
        }
    });
}

const registerForm = document.getElementById('registerForm');
if (registerForm) {
    const fullName = document.getElementById('full_name');
    const email = document.getElementById('email');
    const phone = document.getElementById('phone');
    const dob = document.getElementById('dob');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');

    const validateRegister = () => {
        let valid = true;

        if (fullName) {
            const ok = /^[A-Za-z ]{3,80}$/.test(fullName.value.trim());
            fullName.setCustomValidity(ok ? '' : 'Enter a valid full name (letters/spaces, min 3).');
            valid = valid && ok;
        }

        if (email) {
            const ok = /^\S+@\S+\.\S+$/.test(email.value.trim());
            email.setCustomValidity(ok ? '' : 'Enter a valid email address.');
            valid = valid && ok;
        }

        if (phone) {
            const ok = /^[0-9]{10}$/.test(phone.value.trim());
            phone.setCustomValidity(ok ? '' : 'Phone number must be exactly 10 digits.');
            valid = valid && ok;
        }

        if (dob && dob.value) {
            const dobDate = new Date(dob.value);
            const now = new Date();
            const age = now.getFullYear() - dobDate.getFullYear() - (new Date(now.getFullYear(), dobDate.getMonth(), dobDate.getDate()) > now ? 1 : 0);
            const ok = age >= 18;
            dob.setCustomValidity(ok ? '' : 'Age must be at least 18 years.');
            valid = valid && ok;
        }

        if (password) {
            const ok = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/.test(password.value);
            password.setCustomValidity(ok ? '' : 'Password must include upper, lower, number, special and be 8+ chars.');
            valid = valid && ok;
        }

        if (confirmPassword && password) {
            const ok = confirmPassword.value === password.value;
            confirmPassword.setCustomValidity(ok ? '' : 'Passwords do not match.');
            valid = valid && ok;
        }

        return valid;
    };

    ['input', 'change', 'blur'].forEach((eventName) => {
        registerForm.addEventListener(eventName, () => {
            validateRegister();
        }, true);
    });

    registerForm.addEventListener('submit', (event) => {
        if (!validateRegister() || !registerForm.checkValidity()) {
            event.preventDefault();
            registerForm.reportValidity();
        }
    });
}
