/**
 * DentalSync - Content Script (Estilo Codental)
 * Injeta painel lateral no WhatsApp Web e monitora conversas ativas
 */

// Estado global
let currentPhoneNumber = null;
let currentContactName = null;
let currentContactPhoto = null;
let currentRemoteJid = null;
let currentConversationKey = null;
let panelElement = null;
let isAuthenticated = false;
let userData = null;
let tenantData = null;
let currentPatient = null;

// Inicialização
(async function init() {
  console.log('DentalSync: Iniciando extensão...');

  // Verifica autenticação
  const auth = await sendMessage({ action: 'get_auth' });
  if (auth.token) {
    isAuthenticated = true;
    userData = auth.user;
    tenantData = auth.tenant;
  }

  // Aguarda o WhatsApp Web carregar
  await waitForElement('#app');

  // Injeta o painel lateral
  injectPanel();

  // Observa mudanças na conversa ativa
  observeConversationChanges();

  console.log('DentalSync: Extensão carregada!');
})();

/**
 * Aguarda um elemento aparecer no DOM
 */
function waitForElement(selector, timeout = 30000) {
  return new Promise((resolve, reject) => {
    const element = document.querySelector(selector);
    if (element) {
      resolve(element);
      return;
    }

    const observer = new MutationObserver(() => {
      const element = document.querySelector(selector);
      if (element) {
        observer.disconnect();
        resolve(element);
      }
    });

    observer.observe(document.body, { childList: true, subtree: true });

    setTimeout(() => {
      observer.disconnect();
      reject(new Error('Timeout esperando elemento'));
    }, timeout);
  });
}

/**
 * Injeta o painel lateral no WhatsApp Web
 */
function injectPanel() {
  // Remove painel existente se houver
  const existing = document.getElementById('dentalsync-panel');
  if (existing) existing.remove();

  // Cria o container do painel
  panelElement = document.createElement('div');
  panelElement.id = 'dentalsync-panel';
  panelElement.innerHTML = getPanelHTML();

  // Encontra o container principal do WhatsApp
  const appContainer = document.getElementById('app');
  if (appContainer) {
    appContainer.parentNode.insertBefore(panelElement, appContainer.nextSibling);
  }

  // Adiciona event listeners
  setupPanelEventListeners();

  // Atualiza o estado do painel
  updatePanelState();
}

/**
 * Retorna o HTML do painel lateral - Estilo Codental
 */
function getPanelHTML() {
  const trialText = 'Você tem 30 dias restantes para testar este recurso.';
  const brandName = 'Dentistry';
  const brandLogo = getBrandLogoHTML();

  return `
    <div class="ds-panel">
      <button class="ds-restore-btn" id="ds-restore-btn" title="Restaurar Dentistry" aria-label="Restaurar Dentistry">
        ${brandLogo}
      </button>

      <!-- Trial Banner -->
      <div class="ds-trial-banner">
        ${trialText}
      </div>
      
      <!-- Header -->
      <div class="ds-header">
        <div class="ds-logo">
          ${brandLogo}
          <span class="ds-logo-text">${brandName}</span>
        </div>
        <div class="ds-header-actions">
          <button class="ds-icon-btn" id="ds-minimize-btn" title="Minimizar Dentistry" aria-label="Minimizar Dentistry">
            <span aria-hidden="true">&minus;</span>
          </button>
          <div class="ds-account-menu">
            <button class="ds-account-btn" id="ds-account-btn">
              <span>⚙️ Conta</span>
              <span class="ds-dropdown-arrow">▼</span>
            </button>
            <div class="ds-dropdown-menu" id="ds-dropdown-menu">
              <a href="#" id="ds-logout-link">Sair da conta</a>
            </div>
          </div>
        </div>
      </div>
      
      <div class="ds-content" id="ds-content">
        <!-- Login Form -->
        <div class="ds-section ds-login-form" id="ds-login-form" style="display: none;">
          <div class="ds-login-box">
            <h3>Entrar no Sistema</h3>
            <div class="ds-form-group">
              <label>Email</label>
              <input type="email" id="ds-email" placeholder="seu@email.com">
            </div>
            <div class="ds-form-group">
              <label>Senha</label>
              <input type="password" id="ds-password" placeholder="••••••••">
            </div>
            <button class="ds-btn ds-btn-primary" id="ds-login-btn">Entrar</button>
            <div class="ds-error" id="ds-login-error"></div>
          </div>
        </div>
        
        <!-- Paciente Encontrado -->
        <div class="ds-section ds-patient-found" id="ds-patient-found" style="display: none;">
          <div class="ds-patient-card">
            <div class="ds-patient-avatar-large" id="ds-patient-avatar">
              <span id="ds-patient-initial">P</span>
              <img id="ds-patient-photo" src="" alt="" style="display: none;">
            </div>
            <h3 class="ds-patient-name-large" id="ds-patient-name">Nome do Paciente</h3>
            <span class="ds-patient-phone-tag" id="ds-patient-phone">(00) 00000-0000</span>
            <div class="ds-debt-badge" id="ds-debt-badge" style="display: none;"></div>
          </div>
          
          <button class="ds-btn ds-btn-success ds-btn-full" id="ds-schedule-btn">
            📅 Agendar nova consulta
          </button>
          <button class="ds-btn ds-btn-outline ds-btn-full" id="ds-view-prontuario-btn">
            📋 Ver prontuário
          </button>
          
          <div class="ds-appointments-section">
            <h4>Últimas consultas</h4>
            <div class="ds-appointments-list" id="ds-appointments-list">
              <div class="ds-appointment-item">
                <div class="ds-appointment-date" id="ds-last-appointment-date">-</div>
                <div class="ds-appointment-status" id="ds-last-appointment-status">-</div>
              </div>
            </div>
          </div>
          
          <div class="ds-quick-actions">
            <h4>Ações rápidas</h4>
            <button class="ds-btn ds-btn-outline" id="ds-send-reminder-btn">
              🔔 Enviar lembrete
            </button>
            <button class="ds-btn ds-btn-outline" id="ds-view-history-btn">
              📜 Ver histórico completo
            </button>
          </div>
        </div>

        <!-- Formulário de Agendamento -->
        <div class="ds-section ds-schedule-form" id="ds-schedule-form" style="display: none;">
          <div class="ds-register-header">
            <h3>Agendar consulta</h3>
            <button class="ds-back-link" id="ds-schedule-back-btn">← Voltar</button>
          </div>
          <div class="ds-form-group">
            <label>Dentista</label>
            <select id="ds-schedule-dentist"></select>
          </div>
          <div class="ds-form-group">
            <label>Data</label>
            <input type="date" id="ds-schedule-date">
          </div>
          <div class="ds-form-group">
            <label>Horário</label>
            <select id="ds-schedule-slot"></select>
          </div>
          <div class="ds-form-group">
            <label>Observações</label>
            <textarea id="ds-schedule-notes" placeholder="Observações da consulta"></textarea>
          </div>
          <button class="ds-btn ds-btn-success ds-btn-full" id="ds-schedule-submit-btn">
            📅 Confirmar agendamento
          </button>
          <div class="ds-success" id="ds-schedule-status"></div>
          <div class="ds-error" id="ds-schedule-error"></div>
        </div>

        <!-- Prontuário Resumido -->
        <div class="ds-section ds-prontuario-view" id="ds-prontuario-view" style="display: none;">
          <div class="ds-register-header">
            <h3>Prontuário</h3>
            <button class="ds-back-link" id="ds-prontuario-back-btn">← Voltar</button>
          </div>
          <div id="ds-prontuario-alerts"></div>
          <div class="ds-appointments-section">
            <h4>Últimas evoluções</h4>
            <div class="ds-appointments-list" id="ds-prontuario-evolutions"></div>
          </div>
        </div>
        
        <!-- Contato Não Cadastrado -->
        <div class="ds-section ds-not-found" id="ds-not-found" style="display: none;">
          <div class="ds-not-found-card">
            <div class="ds-illustration-container">
              <div class="ds-illustration-circle">
                <span class="ds-illustration-icon">👤</span>
                <span class="ds-question-mark">?</span>
              </div>
            </div>
            <h3>Contato não cadastrado</h3>
            <p id="ds-not-found-message">Não encontramos nenhum paciente com este número de telefone. Vamos criar um novo prontuário para ele?</p>
            <button class="ds-btn ds-btn-primary ds-btn-full" id="ds-new-patient-btn">
              📋 Cadastrar novo paciente
            </button>
          </div>
        </div>
        
        <!-- Formulário de Cadastro -->
        <div class="ds-section ds-register-form" id="ds-register-form" style="display: none;">
          <div class="ds-register-header">
            <h3>Cadastrar novo paciente</h3>
            <button class="ds-back-link" id="ds-back-btn">← Voltar</button>
          </div>
          
          <div class="ds-form-group ds-photo-section">
            <label>Foto do perfil</label>
            <div class="ds-photo-container">
              <div class="ds-photo-upload" id="ds-photo-upload">
                <span class="ds-photo-placeholder" id="ds-photo-placeholder">📷</span>
                <img id="ds-new-patient-photo" src="" alt="" style="display: none;">
              </div>
            </div>
            <label class="ds-checkbox">
              <input type="checkbox" id="ds-use-whatsapp-photo" checked>
              <span class="ds-checkmark"></span>
              Salvar foto do WhatsApp
            </label>
          </div>
          
          <div class="ds-form-group">
            <label>Nome</label>
            <input type="text" id="ds-new-name" placeholder="Nome completo">
          </div>
          
          <div class="ds-form-group">
            <label>Celular</label>
            <input type="text" id="ds-new-phone" placeholder="Digite o celular com DDD">
          </div>
          
          <div class="ds-form-group">
            <label>Preferência de Lembrete</label>
            <select id="ds-reminder-pref">
              <option value="whatsapp">WhatsApp</option>
              <option value="sms">SMS</option>
              <option value="email">Email</option>
            </select>
          </div>
          
          <div class="ds-form-group">
            <label>Observações</label>
            <textarea id="ds-new-observations" placeholder="Observações sobre o paciente"></textarea>
          </div>
          
          <button class="ds-btn ds-btn-primary ds-btn-full" id="ds-save-patient-btn">
            📋 Cadastrar Paciente
          </button>
          <div class="ds-error" id="ds-register-error"></div>
        </div>
        
        <!-- Nenhuma Conversa Selecionada -->
        <div class="ds-section ds-no-chat" id="ds-no-chat" style="display: none;">
          <div class="ds-no-chat-content">
            <span class="ds-no-chat-icon">💬</span>
            <p>Selecione uma conversa para ver os dados do paciente</p>
          </div>
        </div>
        
        <!-- Loading -->
        <div class="ds-section ds-loading" id="ds-loading" style="display: none;">
          <div class="ds-spinner"></div>
          <p>Buscando paciente...</p>
        </div>
      </div>
    </div>
  `;
}

function getBrandLogoHTML() {
  return `
    <span class="ds-logo-svg" aria-hidden="true">
      <svg viewBox="0 0 64 64" fill="none">
        <path d="M20.4 9.3c-7.2 0-12.2 5.7-12.2 13.4 0 13.7 6.1 30.1 13.4 30.1 4.2 0 4.6-15 10.4-15 5.8 0 6.2 15 10.4 15 7.3 0 13.4-16.4 13.4-30.1 0-7.7-5-13.4-12.2-13.4-4 0-7.3 1.4-10.1 4.1-2.8-2.7-6.1-4.1-10.1-4.1Z" stroke="currentColor" stroke-width="3.4" stroke-linejoin="round"/>
        <path d="M25.5 14.3c2.2 0 4.3.6 6.5 2.1 2.3-1.5 4.3-2.1 6.5-2.1" stroke="currentColor" stroke-width="3.4" stroke-linecap="round"/>
      </svg>
    </span>
  `;
}

/**
 * Configura event listeners do painel
 */
function setupPanelEventListeners() {
  document.getElementById('ds-minimize-btn')?.addEventListener('click', minimizePanel);
  document.getElementById('ds-restore-btn')?.addEventListener('click', restorePanel);

  // Dropdown menu
  document.getElementById('ds-account-btn')?.addEventListener('click', () => {
    const menu = document.getElementById('ds-dropdown-menu');
    menu.classList.toggle('ds-show');
  });

  // Logout
  document.getElementById('ds-logout-link')?.addEventListener('click', async (e) => {
    e.preventDefault();
    await handleLogout();
  });

  // Login
  document.getElementById('ds-login-btn')?.addEventListener('click', handleLogin);
  document.getElementById('ds-password')?.addEventListener('keypress', (e) => {
    if (e.key === 'Enter') handleLogin();
  });

  // Novo paciente
  document.getElementById('ds-new-patient-btn')?.addEventListener('click', showRegisterForm);

  // Voltar
  document.getElementById('ds-back-btn')?.addEventListener('click', () => {
    hideAllSections();
    showNotFound();
  });

  // Salvar paciente
  document.getElementById('ds-save-patient-btn')?.addEventListener('click', handleSavePatient);

  // Enviar lembrete
  document.getElementById('ds-send-reminder-btn')?.addEventListener('click', handleSendReminder);

  // Ver histórico
  document.getElementById('ds-view-history-btn')?.addEventListener('click', handleViewHistory);

  // Agendamento
  document.getElementById('ds-schedule-btn')?.addEventListener('click', showScheduleForm);
  document.getElementById('ds-schedule-back-btn')?.addEventListener('click', () => {
    hideAllSections();
    document.getElementById('ds-patient-found').style.display = 'block';
  });
  document.getElementById('ds-schedule-dentist')?.addEventListener('change', loadAvailableSlots);
  document.getElementById('ds-schedule-date')?.addEventListener('change', loadAvailableSlots);
  document.getElementById('ds-schedule-submit-btn')?.addEventListener('click', handleScheduleSubmit);

  // Prontuário
  document.getElementById('ds-view-prontuario-btn')?.addEventListener('click', handleViewProntuario);
  document.getElementById('ds-prontuario-back-btn')?.addEventListener('click', () => {
    hideAllSections();
    document.getElementById('ds-patient-found').style.display = 'block';
  });

  // Fechar dropdown ao clicar fora
  document.addEventListener('click', (e) => {
    if (!e.target.closest('.ds-account-menu')) {
      document.getElementById('ds-dropdown-menu')?.classList.remove('ds-show');
    }
  });
}

/**
 * Atualiza o estado do painel baseado na autenticação
 */
function updatePanelState() {
  hideAllSections();

  if (!isAuthenticated) {
    document.getElementById('ds-login-form').style.display = 'block';
    return;
  }

  if (!currentPhoneNumber && !currentContactName) {
    document.getElementById('ds-no-chat').style.display = 'block';
    return;
  }

  searchPatientByConversation();
}

/**
 * Esconde todas as seções do painel
 */
function hideAllSections() {
  const sections = ['ds-login-form', 'ds-not-found', 'ds-patient-found', 'ds-register-form', 'ds-schedule-form', 'ds-prontuario-view', 'ds-no-chat', 'ds-loading'];
  sections.forEach(id => {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
  });
}

function minimizePanel() {
  document.getElementById('ds-dropdown-menu')?.classList.remove('ds-show');
  panelElement?.classList.add('ds-minimized');
}

function restorePanel() {
  panelElement?.classList.remove('ds-minimized');
}

/**
 * Observa mudanças na conversa ativa
 */
function observeConversationChanges() {
  // Verifica a cada 500ms se houve mudança de conversa
  let pollCount = 0;
  setInterval(() => {
    const data = extractContactData();
    pollCount++;
    // Log a cada 10 polls (5 segundos) para não poluir o console
    if (pollCount % 10 === 0) {
      console.log('DentalSync: Poll #' + pollCount + ' -', data);
    }

    const conversationKey = getConversationKey(data);
    if (conversationKey && conversationKey !== currentConversationKey) {
      setCurrentContactData(data, conversationKey);
      console.log('DentalSync: Contato detectado:', currentContactName || currentPhoneNumber);

      if (isAuthenticated) {
        searchPatientByConversation(data);
      }
    }
  }, 500);

  // Também observa mudanças no DOM
  const observer = new MutationObserver(() => {
    const data = extractContactData();
    const conversationKey = getConversationKey(data);
    if (conversationKey && conversationKey !== currentConversationKey) {
      setCurrentContactData(data, conversationKey);
      console.log('DentalSync: Contato detectado via observer:', currentContactName || currentPhoneNumber);

      if (isAuthenticated) {
        searchPatientByConversation(data);
      }
    }
  });

  observer.observe(document.body, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['title']
  });

  // Tenta extrair dados iniciais
  setTimeout(() => {
    const data = extractContactData();
    setCurrentContactData(data, getConversationKey(data));
    console.log('DentalSync: Dados iniciais:', data);
    updatePanelState();
  }, 2000);
}

function getConversationKey(data) {
  if (!data) return null;

  if (data.phone) {
    return `phone:${String(data.phone).replace(/\D/g, '')}`;
  }

  if (data.name) {
    return `name:${String(data.name).trim().toLowerCase()}`;
  }

  return null;
}

function setCurrentContactData(data, conversationKey = null) {
  currentPhoneNumber = data?.phone || null;
  currentContactName = data?.name || null;
  currentContactPhoto = data?.photo || null;
  currentRemoteJid = data?.remoteJid || data?.remote_jid || null;
  currentConversationKey = conversationKey;
  currentPatient = null;
}

/**
 * Extrai dados do contato ativo (nome, telefone, foto)
 */
function extractContactData() {
  try {
    let phone = null;
    let name = null;
    let photo = null;
    let remoteJid = null;

    const mainPanel = findConversationPanel();

    const candidateNodes = findConversationHeaderCandidates(mainPanel);

    if (candidateNodes.length === 0 && mainPanel?.firstElementChild) {
      candidateNodes.push(mainPanel.firstElementChild);
    }

    const leafTexts = [];
    const addText = (value) => addContactText(leafTexts, value);

    candidateNodes.forEach(node => {
      addText(node.getAttribute('aria-label'));
      addText(node.getAttribute('title'));
      node.querySelectorAll('[title], [aria-label], span, div, h1, h2, h3').forEach(el => {
        addText(el.getAttribute('title'));
        addText(el.getAttribute('aria-label'));
        if (!el.children.length || el.matches('[title], h1, h2, h3')) {
          addText(el.textContent || '');
        }
      });
    });

    for (const text of leafTexts) {
      phone ||= extractPhoneFromText(text);
      name ||= extractNameFromText(text);
      if (name && phone) break;
    }

    if (!name || !phone) {
      const selectedChat = findSelectedChatElement();
      if (selectedChat) {
        const chatTexts = [];
        const pushChatText = (val) => addContactText(chatTexts, val);

        pushChatText(selectedChat.getAttribute('aria-label'));
        pushChatText(selectedChat.getAttribute('title'));

        selectedChat.querySelectorAll('[title], [aria-label], span, div').forEach(el => {
          pushChatText(el.getAttribute('title'));
          pushChatText(el.getAttribute('aria-label'));
          if (!el.children.length || el.matches('[title]')) {
            pushChatText(el.textContent || '');
          }
        });

        for (const text of chatTexts) {
          phone ||= extractPhoneFromText(text);
          name ||= extractNameFromText(text);
          if (name && phone) break;
        }

        if (!photo) {
          const chatPhoto = selectedChat.querySelector('img[src^="http"], img[src*="pps.whatsapp.net"]');
          if (chatPhoto && chatPhoto.src) {
            photo = chatPhoto.src;
          }
        }
      }
    }

    if (!photo) {
      const photoRoot = mainPanel || document;
      const photoEl = photoRoot.querySelector('[data-testid="conversation-header"] img, [data-testid*="conversation-info"] img, header img[src^="http"], img[src*="pps.whatsapp.net"]');
      if (photoEl && photoEl.src && photoEl.src.startsWith('http')) {
        photo = photoEl.src;
      }
    }

    if (Math.random() < 0.02) {
      console.log('DentalSync DEBUG:', {
        nodes: candidateNodes.map(n => n.tagName),
        leafTextsSample: leafTexts.slice(0, 5),
        foundName: name,
        foundPhone: phone,
        hasMainPanel: !!mainPanel,
      });
    }

    if (name || phone) {
      console.log('DentalSync: Contato encontrado -', { name, phone, hasPhoto: !!photo });
    }

    return { phone, name, photo, remoteJid };
  } catch (error) {
    console.error('DentalSync: Erro extraindo dados do contato:', error);
    return { phone: null, name: null, photo: null, remoteJid: null };
  }
}

function findConversationPanel() {
  const directPanel = document.querySelector('#main') ||
    document.querySelector('[data-testid="conversation-panel-wrapper"]') ||
    document.querySelector('[data-testid="conversation-panel-messages"]')?.closest('[role="main"], section, div');

  if (directPanel) return directPanel;

  return Array.from(document.querySelectorAll('[role="main"], main')).find(node => {
    const text = (node.textContent || '').toLowerCase();
    return text.includes('digite uma mensagem') || text.includes('type a message');
  }) || null;
}

function findConversationHeaderCandidates(mainPanel) {
  const candidateNodes = [];
  const addNodes = (root, selectors) => {
    if (!root) return;
    selectors.forEach(sel => {
      try {
        candidateNodes.push(...root.querySelectorAll(sel));
      } catch (error) {
        // Ignora seletores que o navegador não aceite em versões antigas.
      }
    });
  };

  addNodes(mainPanel, [
    '[data-testid="conversation-header"]',
    '[data-testid*="conversation-info"]',
    '[data-testid*="conversation-header"]',
    '[data-testid*="chat-info"]',
    'header',
    '[role="banner"]',
  ]);

  if (!candidateNodes.length) {
    const headers = Array.from(document.querySelectorAll('header'));
    candidateNodes.push(...headers.filter(header => {
      const text = (header.textContent || '').trim();
      return text && !/^whatsapp$/i.test(text) && !text.toLowerCase().includes('pesquisar');
    }));
  }

  return [...new Set(candidateNodes)];
}

function findSelectedChatElement() {
  const selectors = [
    '[data-testid="cell-frame-container"][aria-selected="true"]',
    '[data-testid="cell-frame-container"][tabindex="-1"]',
    '[role="listitem"][aria-selected="true"]',
    '[role="option"][aria-selected="true"]',
    '[role="gridcell"][aria-selected="true"]',
    '[aria-selected="true"]',
    '[data-testid*="chat-list"] [tabindex="0"]',
    '[aria-label*="Lista de conversas"] [tabindex="0"]',
    '[aria-label*="Chat list"] [tabindex="0"]',
  ];

  for (const selector of selectors) {
    const element = document.querySelector(selector);
    if (element && looksLikeChatRow(element)) {
      return element;
    }
  }

  const rows = Array.from(document.querySelectorAll('[data-testid="cell-frame-container"], [role="listitem"], [role="option"]'))
    .filter(looksLikeChatRow);

  return rows.find(row => {
    const bg = window.getComputedStyle(row).backgroundColor;
    return bg && bg !== 'rgba(0, 0, 0, 0)' && bg !== 'transparent';
  }) || null;
}

function looksLikeChatRow(element) {
  const text = (element.textContent || '').trim();
  const hasAvatar = !!element.querySelector('img, [data-testid*="avatar"], [data-icon*="default-user"]');
  const hasTitle = !!element.querySelector('[title]');

  return (hasAvatar || hasTitle) && text.length >= 2 && !text.toLowerCase().includes('arquivadas');
}

function addContactText(list, value) {
  if (!value) return;
  const trimmed = String(value).replace(/\s+/g, ' ').trim();
  if (trimmed && !list.includes(trimmed)) {
    list.push(trimmed);
  }
}

function extractPhoneFromText(text) {
  if (!text) return null;
  const cleaned = String(text).replace(/[^\d+]/g, '');
  const digits = cleaned.replace(/\D/g, '');

  if (/^\+?\d{10,15}$/.test(cleaned) && digits.length >= 10) {
    return cleaned;
  }

  return null;
}

function extractNameFromText(text) {
  if (!text) return null;
  const value = String(text).replace(/\s+/g, ' ').trim();
  const lower = value.toLowerCase();

  if (value.length < 2 || value.length > 80) return null;
  if (extractPhoneFromText(value)) return null;
  if (value.includes(':')) return null;
  if (/^\d{1,2}[:/]\d{1,2}/.test(value)) return null;
  if (/^\d+$/.test(value)) return null;
  if ([
    'whatsapp',
    'online',
    'digitando',
    'visto',
    'clique',
    'pesquisar',
    'digite uma mensagem',
    'mensagem',
    'arquivadas',
    'não lidas',
    'favoritas',
    'grupos',
  ].some(term => lower.includes(term))) {
    return null;
  }

  return value;
}
async function searchPatientByConversation(contactData = {}) {
  hideAllSections();
  document.getElementById('ds-loading').style.display = 'block';

  try {
    const response = await sendMessage({
      action: 'api_request',
      endpoint: '/pacientes/buscar-whatsapp',
      method: 'POST',
      body: {
        telefone: contactData.phone || currentPhoneNumber,
        nome: contactData.name || currentContactName,
        foto: contactData.photo || currentContactPhoto,
        remote_jid: contactData.remoteJid || currentRemoteJid,
      },
    });

    hideAllSections();

    if (response.needsLogin) {
      isAuthenticated = false;
      document.getElementById('ds-login-form').style.display = 'block';
      return;
    }

    applyResolvedContact(response);

    if (response.encontrado && response.paciente) {
      showPatientInfo(response.paciente);
    } else {
      showNotFound(response.message);
    }
  } catch (error) {
    console.error('DentalSync: Erro buscando paciente:', error);
    hideAllSections();
    showNotFound('Erro de conexão ao buscar a conversa.');
  }
}

async function searchPatientByPhone(phone) {
  return searchPatientByConversation({ phone });
}

function applyResolvedContact(response) {
  const contact = response?.contato || response?.contact || response?.data?.contato || response?.data?.contact;
  if (!contact) return;

  const phone = contact.telefone || contact.phone || contact.celular;
  const name = contact.nome || contact.name;
  const photo = contact.foto || contact.photo || contact.profilePictureUrl || contact.profilePicUrl;
  const remoteJid = contact.remote_jid || contact.remoteJid;

  if (phone) currentPhoneNumber = phone;
  if (name) currentContactName = name;
  if (photo) currentContactPhoto = photo;
  if (remoteJid) currentRemoteJid = remoteJid;
}

function showNotFound(message = null) {
  const hasPhone = !!currentPhoneNumber;
  const messageEl = document.getElementById('ds-not-found-message');
  const newPatientBtn = document.getElementById('ds-new-patient-btn');

  if (messageEl) {
    messageEl.textContent = hasPhone
      ? 'Não encontramos nenhum paciente com este número de telefone. Vamos criar um novo prontuário para ele?'
      : (message || 'Não foi possível identificar o telefone automaticamente. Você pode cadastrar o paciente informando o celular manualmente.');
  }

  if (newPatientBtn) {
    newPatientBtn.disabled = false;
    newPatientBtn.title = '';
  }

  document.getElementById('ds-not-found').style.display = 'block';
}

/**
 * Exibe informações do paciente encontrado
 */
function showPatientInfo(patient) {
  currentPatient = patient;
  // Armazena ID do paciente
  const patientFoundEl = document.getElementById('ds-patient-found');
  patientFoundEl.dataset.pacienteId = patient.id;

  // Nome
  document.getElementById('ds-patient-name').textContent = patient.nome;

  // Telefone formatado
  const phoneFormatted = formatPhone(patient.celular);
  document.getElementById('ds-patient-phone').textContent = phoneFormatted;

  // Inadimplência
  const debtBadge = document.getElementById('ds-debt-badge');
  const debt = patient.inadimplencia;
  if (debt?.possui) {
    debtBadge.textContent = `⚠️ Em aberto: R$ ${Number(debt.total_em_aberto || 0).toFixed(2)}`;
    debtBadge.style.display = 'inline-block';
  } else {
    debtBadge.style.display = 'none';
  }

  // Avatar/Foto
  const avatarEl = document.getElementById('ds-patient-avatar');
  const photoEl = document.getElementById('ds-patient-photo');
  const initialEl = document.getElementById('ds-patient-initial');

  if (patient.foto_perfil || currentContactPhoto) {
    photoEl.src = patient.foto_perfil || currentContactPhoto;
    photoEl.style.display = 'block';
    initialEl.style.display = 'none';
  } else {
    photoEl.style.display = 'none';
    initialEl.style.display = 'flex';
    initialEl.textContent = patient.nome.charAt(0).toUpperCase();
  }

  // Última consulta
  const lastAppDateEl = document.getElementById('ds-last-appointment-date');
  const lastAppStatusEl = document.getElementById('ds-last-appointment-status');

  if (patient.ultima_consulta) {
    lastAppDateEl.textContent = patient.ultima_consulta.data;
    lastAppStatusEl.textContent = patient.ultima_consulta.status;
  } else {
    lastAppDateEl.textContent = 'Nenhuma consulta';
    lastAppStatusEl.textContent = '-';
  }

  document.getElementById('ds-patient-found').style.display = 'block';
}

/**
 * Formata número de telefone
 */
function formatPhone(phone) {
  if (!phone) return '';
  const cleaned = phone.replace(/\D/g, '');
  const local = cleaned.length >= 12 && cleaned.startsWith('55') ? cleaned.slice(2) : cleaned;
  if (local.length === 11) {
    return `(${local.slice(0, 2)}) ${local.slice(2, 7)}-${local.slice(7)}`;
  } else if (local.length === 10) {
    return `(${local.slice(0, 2)}) ${local.slice(2, 6)}-${local.slice(6)}`;
  }
  return phone;
}

/**
 * Exibe formulário de cadastro
 */
function showRegisterForm() {
  hideAllSections();

  // Preenche dados do contato do WhatsApp
  const phoneInput = document.getElementById('ds-new-phone');
  phoneInput.value = formatPhone(currentPhoneNumber) || '';
  phoneInput.readOnly = false;
  phoneInput.placeholder = 'Digite o celular com DDD';
  document.getElementById('ds-new-name').value = currentContactName || '';
  document.getElementById('ds-register-error').textContent = '';
  document.getElementById('ds-save-patient-btn').disabled = false;

  // Se tem foto do WhatsApp, exibe
  const photoEl = document.getElementById('ds-new-patient-photo');
  const placeholderEl = document.getElementById('ds-photo-placeholder');

  if (currentContactPhoto) {
    photoEl.src = currentContactPhoto;
    photoEl.style.display = 'block';
    placeholderEl.style.display = 'none';
  } else {
    photoEl.style.display = 'none';
    placeholderEl.style.display = 'flex';
  }

  document.getElementById('ds-register-form').style.display = 'block';
}

/**
 * Handle login
 */
async function handleLogin() {
  const email = document.getElementById('ds-email').value;
  const password = document.getElementById('ds-password').value;
  const errorEl = document.getElementById('ds-login-error');

  if (!email || !password) {
    errorEl.textContent = 'Preencha todos os campos';
    return;
  }

  try {
    const response = await sendMessage({
      action: 'api_request',
      endpoint: '/login',
      method: 'POST',
      body: { email, password, device_name: 'chrome-extension' },
      requiresAuth: false,
    });

    if (response.success && response.token) {
      await sendMessage({
        action: 'save_auth',
        token: response.token,
        user: response.user,
        tenant: response.tenant,
      });

      isAuthenticated = true;
      userData = response.user;
      tenantData = response.tenant;

      updatePanelState();
    } else {
      errorEl.textContent = response.message || 'Credenciais inválidas';
    }
  } catch (error) {
    errorEl.textContent = 'Erro de conexão';
  }
}

/**
 * Handle logout
 */
async function handleLogout() {
  await sendMessage({ action: 'clear_auth' });
  isAuthenticated = false;
  userData = null;
  tenantData = null;
  updatePanelState();
}

/**
 * Handle salvar novo paciente
 */
async function handleSavePatient() {
  const name = document.getElementById('ds-new-name').value;
  const phoneInput = document.getElementById('ds-new-phone').value;
  const phone = normalizePhoneForSubmit(phoneInput) || normalizePhoneForSubmit(currentPhoneNumber);
  const reminderPref = document.getElementById('ds-reminder-pref').value;
  const observations = document.getElementById('ds-new-observations').value;
  const useWhatsAppPhoto = document.getElementById('ds-use-whatsapp-photo').checked;
  const errorEl = document.getElementById('ds-register-error');

  if (!name) {
    errorEl.textContent = 'Nome é obrigatório';
    return;
  }

  if (!phone) {
    errorEl.textContent = 'Celular é obrigatório. Informe DDD e número.';
    return;
  }

  currentPhoneNumber = phone;

  try {
    const body = {
      nome: name,
      celular: phone,
      preferencia_lembrete: reminderPref,
      observacoes: observations,
    };

    // Se marcou para usar foto do WhatsApp
    if (useWhatsAppPhoto && currentContactPhoto) {
      body.foto_perfil = currentContactPhoto;
    }

    const response = await sendMessage({
      action: 'api_request',
      endpoint: '/pacientes',
      method: 'POST',
      body,
    });

    if (response.success) {
      showPatientInfo(response.paciente);
    } else {
      errorEl.textContent = response.message || 'Erro ao cadastrar';
    }
  } catch (error) {
    errorEl.textContent = 'Erro de conexão';
  }
}

function normalizePhoneForSubmit(phone) {
  if (!phone) return null;
  const digits = String(phone).replace(/\D/g, '');

  return digits.length >= 10 && digits.length <= 15 ? digits : null;
}

/**
 * Exibe formulário de agendamento
 */
async function showScheduleForm() {
  if (!currentPatient?.id) return;

  hideAllSections();
  document.getElementById('ds-schedule-form').style.display = 'block';
  document.getElementById('ds-schedule-error').textContent = '';
  document.getElementById('ds-schedule-status').textContent = '';

  const dateInput = document.getElementById('ds-schedule-date');
  if (!dateInput.value) {
    dateInput.value = new Date().toISOString().slice(0, 10);
  }

  await loadDentists();
  await loadAvailableSlots();
}

async function loadDentists() {
  const select = document.getElementById('ds-schedule-dentist');
  select.innerHTML = '<option value="">Carregando...</option>';

  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/dentistas',
    method: 'GET',
  });

  const dentists = response.data?.dentistas || [];
  select.innerHTML = dentists.map(d => `<option value="${d.id}">${d.name}</option>`).join('');
}

async function loadAvailableSlots() {
  const dentistId = document.getElementById('ds-schedule-dentist').value;
  const date = document.getElementById('ds-schedule-date').value;
  const slotSelect = document.getElementById('ds-schedule-slot');

  if (!dentistId || !date) {
    slotSelect.innerHTML = '<option value="">Selecione dentista e data</option>';
    return;
  }

  slotSelect.innerHTML = '<option value="">Carregando...</option>';

  const response = await sendMessage({
    action: 'api_request',
    endpoint: `/disponibilidade/${dentistId}/${date}`,
    method: 'GET',
  });

  const slots = response.data?.slots || [];
  slotSelect.innerHTML = slots.length
    ? slots.map(slot => `<option value="${slot}">${slot}</option>`).join('')
    : '<option value="">Sem horários livres</option>';
}

async function handleScheduleSubmit() {
  const errorEl = document.getElementById('ds-schedule-error');
  const statusEl = document.getElementById('ds-schedule-status');
  const dentistId = document.getElementById('ds-schedule-dentist').value;
  const date = document.getElementById('ds-schedule-date').value;
  const slot = document.getElementById('ds-schedule-slot').value;
  const notes = document.getElementById('ds-schedule-notes').value;

  errorEl.textContent = '';
  statusEl.textContent = '';

  if (!currentPatient?.id || !dentistId || !date || !slot) {
    errorEl.textContent = 'Preencha dentista, data e horário.';
    return;
  }

  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/consultas',
    method: 'POST',
    body: {
      paciente_id: parseInt(currentPatient.id),
      dentista_id: parseInt(dentistId),
      data_hora: `${date} ${slot}`,
      duracao_minutos: 60,
      origem: 'whatsapp',
      observacoes: notes,
    },
  });

  if (response.success) {
    statusEl.textContent = `Consulta agendada para ${date} às ${slot}.`;
    currentPatient.ultima_consulta = { data: `${date} ${slot}`, status: 'agendado' };
  } else {
    errorEl.textContent = response.message || 'Erro ao agendar consulta.';
  }
}

/**
 * Exibe resumo do prontuário no painel
 */
async function handleViewProntuario() {
  if (!currentPatient?.id) return;

  hideAllSections();
  document.getElementById('ds-prontuario-view').style.display = 'block';
  document.getElementById('ds-prontuario-alerts').innerHTML = '<div class="ds-loading-inline">Carregando...</div>';
  document.getElementById('ds-prontuario-evolutions').innerHTML = '';

  const [prontuarioResponse, anamneseResponse, iaResponse] = await Promise.all([
    sendMessage({ action: 'api_request', endpoint: `/prontuarios/paciente/${currentPatient.id}`, method: 'GET' }),
    sendMessage({ action: 'api_request', endpoint: `/anamneses/paciente/${currentPatient.id}`, method: 'GET' }),
    sendMessage({ action: 'api_request', endpoint: `/prontuarios/paciente/${currentPatient.id}/sugestoes-ia`, method: 'POST' }),
  ]);

  renderProntuarioAlerts(anamneseResponse.data?.anamnese, iaResponse.data?.sugestoes || []);
  renderProntuarioEvolutions(prontuarioResponse.data?.prontuarios || []);
}

function renderProntuarioAlerts(anamnese, sugestoes) {
  const alerts = [];

  if (anamnese?.alergias) {
    alerts.push(`⚠️ Alergias: ${anamnese.alergias}`);
  }

  if (anamnese?.medicamentos_uso) {
    alerts.push(`⚠️ Medicamentos: ${anamnese.medicamentos_uso}`);
  }

  sugestoes
    .filter(s => (s.urgencia || '').toLowerCase() === 'alta')
    .forEach(s => alerts.push(`🚨 ${s.tratamento}: ${s.justificativa || 'Urgência alta'}`));

  const container = document.getElementById('ds-prontuario-alerts');
  container.innerHTML = alerts.length
    ? alerts.map(alert => `<div class="ds-alert-item">${alert}</div>`).join('')
    : '<div class="ds-muted">Sem alertas clínicos.</div>';
}

function renderProntuarioEvolutions(prontuarios) {
  const container = document.getElementById('ds-prontuario-evolutions');
  const evolutions = prontuarios
    .filter(p => p.evolucao)
    .slice(0, 3);

  container.innerHTML = evolutions.length
    ? evolutions.map(item => `
        <div class="ds-evolution-item">
          <div class="ds-appointment-date">${formatDateTime(item.created_at)}</div>
          <div class="ds-evolution-text">${escapeHtml(item.evolucao)}</div>
        </div>
      `).join('')
    : '<div class="ds-muted">Nenhuma evolução registrada.</div>';
}

function formatDateTime(value) {
  if (!value) return '-';
  const date = new Date(value);
  return date.toLocaleDateString('pt-BR') + ' ' + date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
}

function escapeHtml(value) {
  return String(value || '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

/**
 * Envia mensagem para o background script
 */
function sendMessage(message) {
  return new Promise((resolve) => {
    chrome.runtime.sendMessage(message, resolve);
  });
}

/**
 * Handle enviar lembrete
 */
async function handleSendReminder() {
  const pacienteId = document.getElementById('ds-patient-found').dataset.pacienteId;
  
  if (!pacienteId) {
    alert('Erro: ID do paciente não encontrado');
    return;
  }

  const data = prompt('Data da consulta (ex: 25/04/2026):');
  if (!data) return;

  const horario = prompt('Horário da consulta (ex: 14:00):');
  if (!horario) return;

  const profissional = prompt('Nome do profissional (opcional):') || '';

  try {
    const response = await sendMessage({
      action: 'api_request',
      endpoint: '/whatsapp/send-reminder',
      method: 'POST',
      body: {
        paciente_id: parseInt(pacienteId),
        data,
        horario,
        profissional,
      },
    });

    if (response.success) {
      alert('✅ Lembrete enviado com sucesso!');
    } else {
      alert('❌ Erro ao enviar lembrete: ' + (response.message || 'Erro desconhecido'));
    }
  } catch (error) {
    alert('❌ Erro de conexão ao enviar lembrete');
  }
}

/**
 * Handle ver histórico completo
 */
async function handleViewHistory() {
  const pacienteId = document.getElementById('ds-patient-found').dataset.pacienteId;
  
  if (!pacienteId) {
    alert('Erro: ID do paciente não encontrado');
    return;
  }

  // Abre o sistema em nova aba
  const baseUrl = await sendMessage({ action: 'get_base_url' });
  window.open(`${baseUrl}/pacientes/${pacienteId}`, '_blank');
}
