/**
 * DentalSync - Popup Script
 * Gerencia login e exibe status da extensão
 */

const API_BASE_URL = 'http://localhost/dental/public/api';

document.addEventListener('DOMContentLoaded', async () => {
    // Verifica se já está autenticado
    const auth = await getAuth();

    if (auth.token) {
        showConnectedSection(auth.user, auth.tenant);
    } else {
        showLoginSection();
    }

    // Event listeners
    document.getElementById('login-btn').addEventListener('click', handleLogin);
    document.getElementById('logout-btn').addEventListener('click', handleLogout);

    // Enter para submeter login
    document.getElementById('password').addEventListener('keypress', (e) => {
        if (e.key === 'Enter') handleLogin();
    });
});

/**
 * Obtém dados de autenticação do storage
 */
async function getAuth() {
    return new Promise((resolve) => {
        chrome.storage.local.get(['authToken', 'user', 'tenant'], (result) => {
            resolve({
                token: result.authToken || null,
                user: result.user || null,
                tenant: result.tenant || null,
            });
        });
    });
}

/**
 * Salva autenticação no storage
 */
async function saveAuth(token, user, tenant) {
    return new Promise((resolve) => {
        chrome.storage.local.set({ authToken: token, user, tenant }, resolve);
    });
}

/**
 * Limpa autenticação
 */
async function clearAuth() {
    return new Promise((resolve) => {
        chrome.storage.local.remove(['authToken', 'user', 'tenant'], resolve);
    });
}

/**
 * Exibe seção de login
 */
function showLoginSection() {
    document.getElementById('login-section').style.display = 'block';
    document.getElementById('connected-section').style.display = 'none';
}

/**
 * Exibe seção conectado
 */
function showConnectedSection(user, tenant) {
    document.getElementById('login-section').style.display = 'none';
    document.getElementById('connected-section').style.display = 'block';

    document.getElementById('user-name').textContent = user?.name || '-';
    document.getElementById('tenant-name').textContent = tenant?.nome || '-';
}

/**
 * Handle login
 */
async function handleLogin() {
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const errorEl = document.getElementById('error-message');

    errorEl.textContent = '';

    if (!email || !password) {
        errorEl.textContent = 'Preencha todos os campos';
        return;
    }

    try {
        const response = await fetch(`${API_BASE_URL}/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                email,
                password,
                device_name: 'chrome-extension'
            }),
        });

        const data = await response.json();

        if (data.success && data.token) {
            await saveAuth(data.token, data.user, data.tenant);
            showConnectedSection(data.user, data.tenant);
        } else {
            errorEl.textContent = data.message || 'Credenciais inválidas';
        }
    } catch (error) {
        errorEl.textContent = 'Erro de conexão com o servidor';
        console.error('Login error:', error);
    }
}

/**
 * Handle logout
 */
async function handleLogout() {
    const auth = await getAuth();

    if (auth.token) {
        try {
            await fetch(`${API_BASE_URL}/logout`, {
                method: 'POST',
                headers: {
                    'Authorization': `Bearer ${auth.token}`,
                    'Accept': 'application/json',
                },
            });
        } catch (error) {
            console.error('Logout error:', error);
        }
    }

    await clearAuth();
    showLoginSection();
}
