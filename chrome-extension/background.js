/**
 * DentalSync - Service Worker (Background Script)
 * Gerencia comunicação entre content script e API do sistema
 */

// Configuração da API
const API_BASE_URL = 'http://localhost/dental/public/api';

// Listener para mensagens do content script
chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
  if (request.action === 'api_request') {
    handleApiRequest(request)
      .then(sendResponse)
      .catch(error => sendResponse({ success: false, error: error.message }));
    return true; // Mantém o canal aberto para resposta assíncrona
  }

  if (request.action === 'get_auth') {
    getAuthToken().then(sendResponse);
    return true;
  }

  if (request.action === 'save_auth') {
    saveAuthToken(request.token, request.user, request.tenant)
      .then(() => sendResponse({ success: true }));
    return true;
  }

  if (request.action === 'clear_auth') {
    clearAuthToken().then(() => sendResponse({ success: true }));
    return true;
  }

  if (request.action === 'get_base_url') {
    sendResponse(API_BASE_URL.replace('/api', ''));
    return true;
  }
});

/**
 * Faz requisição à API com autenticação
 */
async function handleApiRequest(request) {
  const auth = await getAuthToken();
  
  if (!auth.token && request.requiresAuth !== false) {
    return { success: false, error: 'Não autenticado', needsLogin: true };
  }

  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  };

  if (auth.token) {
    headers['Authorization'] = `Bearer ${auth.token}`;
  }

  try {
    const response = await fetch(`${API_BASE_URL}${request.endpoint}`, {
      method: request.method || 'GET',
      headers,
      body: request.body ? JSON.stringify(request.body) : undefined,
    });

    const data = await response.json();

    if (response.status === 401) {
      await clearAuthToken();
      return { success: false, error: 'Sessão expirada', needsLogin: true };
    }

    return data;
  } catch (error) {
    console.error('API Error:', error);
    return { success: false, error: 'Erro de conexão com o servidor' };
  }
}

/**
 * Obtém token de autenticação do storage
 */
async function getAuthToken() {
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
 * Salva token de autenticação
 */
async function saveAuthToken(token, user, tenant) {
  return new Promise((resolve) => {
    chrome.storage.local.set({ authToken: token, user, tenant }, resolve);
  });
}

/**
 * Remove token de autenticação
 */
async function clearAuthToken() {
  return new Promise((resolve) => {
    chrome.storage.local.remove(['authToken', 'user', 'tenant'], resolve);
  });
}
