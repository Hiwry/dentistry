# 📡 Exemplos de Uso da API - Extensão Chrome

## Configuração Inicial

Certifique-se de que o `background.js` está configurado com a URL correta:

```javascript
const API_BASE_URL = 'http://localhost:8000/api';
// ou em produção:
// const API_BASE_URL = 'https://seu-dominio.com/api';
```

## Autenticação

### Login

```javascript
// No content.js
async function handleLogin() {
  const email = document.getElementById('ds-email').value;
  const password = document.getElementById('ds-password').value;

  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/login',
    method: 'POST',
    body: { 
      email, 
      password, 
      device_name: 'chrome-extension' 
    },
    requiresAuth: false,
  });

  if (response.success && response.token) {
    // Salva token
    await sendMessage({
      action: 'save_auth',
      token: response.token,
      user: response.user,
      tenant: response.tenant,
    });
    
    console.log('Login realizado com sucesso!');
  }
}
```

### Logout

```javascript
async function handleLogout() {
  await sendMessage({ action: 'clear_auth' });
  console.log('Logout realizado!');
}
```

### Verificar Autenticação

```javascript
async function checkAuth() {
  const auth = await sendMessage({ action: 'get_auth' });
  
  if (auth.token) {
    console.log('Usuário autenticado:', auth.user);
    return true;
  }
  
  return false;
}
```

## Pacientes

### Buscar Paciente por Telefone

```javascript
async function searchPatientByPhone(phone) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/pacientes/buscar-telefone',
    method: 'POST',
    body: { telefone: phone },
  });

  if (response.encontrado) {
    console.log('Paciente encontrado:', response.paciente);
    return response.paciente;
  } else {
    console.log('Paciente não encontrado');
    return null;
  }
}
```

### Listar Pacientes

```javascript
async function listPatients(searchTerm = '') {
  const endpoint = searchTerm 
    ? `/pacientes?busca=${encodeURIComponent(searchTerm)}`
    : '/pacientes';

  const response = await sendMessage({
    action: 'api_request',
    endpoint,
    method: 'GET',
  });

  if (response.success) {
    console.log('Pacientes:', response.data);
    return response.data;
  }
}
```

### Criar Paciente

```javascript
async function createPatient(patientData) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/pacientes',
    method: 'POST',
    body: {
      nome: patientData.nome,
      celular: patientData.celular,
      cpf: patientData.cpf || null,
      email: patientData.email || null,
      foto_perfil: patientData.foto_perfil || null,
      preferencia_lembrete: patientData.preferencia_lembrete || 'whatsapp',
      observacoes: patientData.observacoes || null,
    },
  });

  if (response.success) {
    console.log('Paciente criado:', response.paciente);
    return response.paciente;
  } else {
    console.error('Erro ao criar paciente:', response.message);
    return null;
  }
}
```

### Atualizar Paciente

```javascript
async function updatePatient(patientId, updates) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: `/pacientes/${patientId}`,
    method: 'PUT',
    body: updates,
  });

  if (response.success) {
    console.log('Paciente atualizado:', response.paciente);
    return response.paciente;
  }
}
```

### Obter Detalhes do Paciente

```javascript
async function getPatientDetails(patientId) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: `/pacientes/${patientId}`,
    method: 'GET',
  });

  if (response.success) {
    console.log('Detalhes do paciente:', response.paciente);
    return response.paciente;
  }
}
```

## WhatsApp

### Enviar Mensagem

```javascript
async function sendWhatsAppMessage(patientId, message) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/whatsapp/send',
    method: 'POST',
    body: {
      paciente_id: patientId,
      mensagem: message,
    },
  });

  if (response.success) {
    console.log('Mensagem enviada com sucesso!');
    return true;
  } else {
    console.error('Erro ao enviar mensagem:', response.message);
    return false;
  }
}
```

### Enviar Lembrete de Consulta

```javascript
async function sendAppointmentReminder(patientId, appointmentData) {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/whatsapp/send-reminder',
    method: 'POST',
    body: {
      paciente_id: patientId,
      data: appointmentData.data,        // "25/04/2026"
      horario: appointmentData.horario,  // "14:00"
      profissional: appointmentData.profissional || '',
    },
  });

  if (response.success) {
    console.log('Lembrete enviado!');
    return true;
  } else {
    console.error('Erro ao enviar lembrete:', response.message);
    return false;
  }
}
```

### Verificar Status da Conexão WhatsApp

```javascript
async function checkWhatsAppStatus() {
  const response = await sendMessage({
    action: 'api_request',
    endpoint: '/whatsapp/status',
    method: 'GET',
  });

  if (response.success) {
    console.log('Status WhatsApp:', response.data);
    return response.data;
  }
}
```

## Exemplos Completos

### Exemplo 1: Fluxo Completo de Cadastro

```javascript
async function completeRegistrationFlow() {
  // 1. Extrair dados do contato
  const contactData = extractContactData();
  
  // 2. Buscar se já existe
  const existing = await searchPatientByPhone(contactData.phone);
  
  if (existing) {
    console.log('Paciente já cadastrado!');
    showPatientInfo(existing);
    return;
  }
  
  // 3. Criar novo paciente
  const newPatient = await createPatient({
    nome: contactData.name,
    celular: contactData.phone,
    foto_perfil: contactData.photo,
    preferencia_lembrete: 'whatsapp',
  });
  
  if (newPatient) {
    console.log('Paciente cadastrado com sucesso!');
    showPatientInfo(newPatient);
    
    // 4. Enviar mensagem de boas-vindas
    await sendWhatsAppMessage(
      newPatient.id,
      `Olá ${newPatient.nome}! Bem-vindo à nossa clínica! 🦷`
    );
  }
}
```

### Exemplo 2: Enviar Lembrete Automático

```javascript
async function sendReminderToCurrentContact() {
  // 1. Obter dados do contato atual
  const contactData = extractContactData();
  
  // 2. Buscar paciente
  const patient = await searchPatientByPhone(contactData.phone);
  
  if (!patient) {
    alert('Paciente não encontrado!');
    return;
  }
  
  // 3. Solicitar dados da consulta
  const data = prompt('Data da consulta (ex: 25/04/2026):');
  const horario = prompt('Horário (ex: 14:00):');
  
  if (!data || !horario) return;
  
  // 4. Enviar lembrete
  const success = await sendAppointmentReminder(patient.id, {
    data,
    horario,
    profissional: 'Dr. Carlos Silva',
  });
  
  if (success) {
    alert('✅ Lembrete enviado com sucesso!');
  } else {
    alert('❌ Erro ao enviar lembrete');
  }
}
```

### Exemplo 3: Atualizar Foto do Paciente

```javascript
async function updatePatientPhoto(patientId, photoUrl) {
  const success = await updatePatient(patientId, {
    foto_perfil: photoUrl,
  });
  
  if (success) {
    console.log('Foto atualizada!');
  }
}
```

### Exemplo 4: Buscar e Exibir Histórico

```javascript
async function showPatientHistory(patientId) {
  const patient = await getPatientDetails(patientId);
  
  if (patient) {
    console.log('Nome:', patient.nome);
    console.log('Telefone:', patient.celular);
    console.log('Consultas:', patient.consultas);
    
    // Exibir no painel
    displayPatientHistory(patient);
  }
}
```

## Tratamento de Erros

### Exemplo com Try-Catch

```javascript
async function safeApiCall() {
  try {
    const response = await sendMessage({
      action: 'api_request',
      endpoint: '/pacientes',
      method: 'GET',
    });
    
    if (response.needsLogin) {
      console.log('Usuário não autenticado');
      showLoginForm();
      return;
    }
    
    if (response.success) {
      console.log('Sucesso:', response.data);
    } else {
      console.error('Erro na API:', response.message);
    }
  } catch (error) {
    console.error('Erro de conexão:', error);
    alert('Erro de conexão com o servidor');
  }
}
```

## Utilitários

### Formatar Telefone

```javascript
function formatPhone(phone) {
  if (!phone) return '';
  const cleaned = phone.replace(/\D/g, '');
  
  if (cleaned.length === 11) {
    return `(${cleaned.slice(0, 2)}) ${cleaned.slice(2, 7)}-${cleaned.slice(7)}`;
  } else if (cleaned.length === 10) {
    return `(${cleaned.slice(0, 2)}) ${cleaned.slice(2, 6)}-${cleaned.slice(6)}`;
  }
  
  return phone;
}
```

### Validar CPF

```javascript
function isValidCPF(cpf) {
  cpf = cpf.replace(/\D/g, '');
  
  if (cpf.length !== 11) return false;
  if (/^(\d)\1+$/.test(cpf)) return false;
  
  // Validação dos dígitos verificadores
  let sum = 0;
  for (let i = 0; i < 9; i++) {
    sum += parseInt(cpf.charAt(i)) * (10 - i);
  }
  let digit = 11 - (sum % 11);
  if (digit >= 10) digit = 0;
  if (digit !== parseInt(cpf.charAt(9))) return false;
  
  sum = 0;
  for (let i = 0; i < 10; i++) {
    sum += parseInt(cpf.charAt(i)) * (11 - i);
  }
  digit = 11 - (sum % 11);
  if (digit >= 10) digit = 0;
  if (digit !== parseInt(cpf.charAt(10))) return false;
  
  return true;
}
```

### Debounce para Busca

```javascript
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Uso:
const debouncedSearch = debounce(async (searchTerm) => {
  const results = await listPatients(searchTerm);
  displayResults(results);
}, 500);
```

## Dicas de Performance

1. **Cache de dados**: Armazene dados frequentemente acessados
2. **Debounce**: Use para buscas em tempo real
3. **Lazy loading**: Carregue dados sob demanda
4. **Batch requests**: Agrupe múltiplas requisições quando possível

## Debugging

### Console Logs Úteis

```javascript
// Ativar logs detalhados
const DEBUG = true;

function log(...args) {
  if (DEBUG) {
    console.log('[DentalSync]', ...args);
  }
}

// Uso:
log('Buscando paciente:', phoneNumber);
```

### Inspecionar Requisições

```javascript
// No background.js, adicione logs
async function handleApiRequest(request) {
  console.log('📤 Request:', request);
  
  const response = await fetch(...);
  const data = await response.json();
  
  console.log('📥 Response:', data);
  
  return data;
}
```
