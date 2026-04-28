# 📚 Documentação da API - CRM Dental

Base URL: `http://localhost:8000/api` (desenvolvimento)  
Base URL: `https://seu-dominio.com/api` (produção)

## 🔐 Autenticação

A API usa Laravel Sanctum para autenticação. Após o login, você receberá um token que deve ser incluído no header de todas as requisições protegidas.

### Header de Autenticação

```
Authorization: Bearer {seu-token-aqui}
```

---

## 📋 Endpoints

### Autenticação

#### POST /login

Realiza login e retorna token de acesso.

**Body:**
```json
{
  "email": "admin@demo.com",
  "password": "123456",
  "device_name": "chrome-extension"
}
```

**Response 200:**
```json
{
  "success": true,
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Administrador",
    "email": "admin@demo.com",
    "role": "admin",
    "tenant_id": 1
  },
  "tenant": {
    "id": 1,
    "nome": "Clínica Demo",
    "slug": "clinica-demo"
  }
}
```

**Response 401:**
```json
{
  "success": false,
  "message": "Credenciais inválidas"
}
```

---

#### POST /logout

Revoga o token atual.

**Headers:** `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "message": "Logout realizado com sucesso"
}
```

---

#### GET /me

Retorna dados do usuário autenticado.

**Headers:** `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "user": {
    "id": 1,
    "name": "Administrador",
    "email": "admin@demo.com",
    "role": "admin",
    "tenant_id": 1,
    "tenant": {
      "id": 1,
      "nome": "Clínica Demo"
    }
  }
}
```

---

### Pacientes

#### GET /pacientes

Lista todos os pacientes do tenant.

**Headers:** `Authorization: Bearer {token}`

**Query Parameters:**
- `busca` (opcional): Busca por nome, celular ou CPF
- `page` (opcional): Número da página (paginação)

**Exemplo:**
```
GET /pacientes?busca=João&page=1
```

**Response 200:**
```json
{
  "success": true,
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 1,
        "nome": "João da Silva",
        "celular": "(82) 99109-2411",
        "cpf": "123.456.789-00",
        "email": "joao@email.com",
        "data_nascimento": null,
        "foto_perfil": null,
        "preferencia_lembrete": "whatsapp",
        "observacoes": "Paciente regular",
        "created_at": "2026-04-24T10:00:00.000000Z",
        "updated_at": "2026-04-24T10:00:00.000000Z"
      }
    ],
    "per_page": 20,
    "total": 1
  }
}
```

---

#### POST /pacientes/buscar-telefone

Busca paciente por número de telefone.

**Headers:** `Authorization: Bearer {token}`

**Body:**
```json
{
  "telefone": "82991092411"
}
```

**Response 200 (Encontrado):**
```json
{
  "success": true,
  "encontrado": true,
  "paciente": {
    "id": 1,
    "nome": "João da Silva",
    "celular": "(82) 99109-2411",
    "cpf": "123.456.789-00",
    "email": "joao@email.com",
    "foto_perfil": null,
    "observacoes": "Paciente regular",
    "ultima_consulta": {
      "data": "25/04/2026 14:00",
      "status": "agendada"
    }
  }
}
```

**Response 200 (Não Encontrado):**
```json
{
  "success": false,
  "encontrado": false,
  "message": "Paciente não encontrado"
}
```

---

#### GET /pacientes/{id}

Retorna detalhes de um paciente específico.

**Headers:** `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "paciente": {
    "id": 1,
    "nome": "João da Silva",
    "celular": "(82) 99109-2411",
    "cpf": "123.456.789-00",
    "email": "joao@email.com",
    "data_nascimento": null,
    "foto_perfil": null,
    "preferencia_lembrete": "whatsapp",
    "observacoes": "Paciente regular",
    "consultas": [
      {
        "id": 1,
        "data_hora": "2026-04-25T14:00:00.000000Z",
        "status": "agendada",
        "observacoes": null
      }
    ]
  }
}
```

**Response 404:**
```json
{
  "message": "Paciente não encontrado"
}
```

---

#### POST /pacientes

Cria um novo paciente.

**Headers:** `Authorization: Bearer {token}`

**Body:**
```json
{
  "nome": "Maria Oliveira",
  "celular": "11987654321",
  "cpf": "987.654.321-00",
  "email": "maria@email.com",
  "data_nascimento": "1990-05-15",
  "foto_perfil": "https://exemplo.com/foto.jpg",
  "preferencia_lembrete": "whatsapp",
  "observacoes": "Alérgica a dipirona"
}
```

**Campos obrigatórios:**
- `nome`
- `celular`

**Campos opcionais:**
- `cpf`
- `email`
- `data_nascimento`
- `foto_perfil`
- `preferencia_lembrete` (whatsapp, sms, email)
- `observacoes`

**Response 201:**
```json
{
  "success": true,
  "message": "Paciente cadastrado com sucesso!",
  "paciente": {
    "id": 2,
    "nome": "Maria Oliveira",
    "celular": "11987654321",
    "cpf": "987.654.321-00",
    "email": "maria@email.com",
    "tenant_id": 1,
    "created_at": "2026-04-24T10:30:00.000000Z"
  }
}
```

**Response 422 (Validação):**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "nome": ["O campo nome é obrigatório."],
    "celular": ["O campo celular é obrigatório."]
  }
}
```

**Response 422 (Duplicado):**
```json
{
  "success": false,
  "message": "Já existe um paciente cadastrado com este número de celular.",
  "paciente": {
    "id": 1,
    "nome": "João da Silva",
    "celular": "11987654321"
  }
}
```

---

#### PUT /pacientes/{id}

Atualiza dados de um paciente.

**Headers:** `Authorization: Bearer {token}`

**Body:**
```json
{
  "nome": "Maria Oliveira Santos",
  "email": "maria.santos@email.com",
  "observacoes": "Alérgica a dipirona e penicilina"
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Paciente atualizado com sucesso!",
  "paciente": {
    "id": 2,
    "nome": "Maria Oliveira Santos",
    "email": "maria.santos@email.com",
    "observacoes": "Alérgica a dipirona e penicilina",
    "updated_at": "2026-04-24T11:00:00.000000Z"
  }
}
```

---

#### DELETE /pacientes/{id}

Remove um paciente.

**Headers:** `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "message": "Paciente removido com sucesso!"
}
```

---

### WhatsApp

#### POST /whatsapp/send

Envia mensagem de texto via WhatsApp.

**Headers:** `Authorization: Bearer {token}`

**Body:**
```json
{
  "paciente_id": 1,
  "mensagem": "Olá! Sua consulta está confirmada para amanhã às 14h."
}
```

**Response 200:**
```json
{
  "success": true,
  "message": "Mensagem enviada com sucesso!"
}
```

**Response 500:**
```json
{
  "success": false,
  "message": "Erro ao enviar mensagem",
  "error": "Connection timeout"
}
```

---

#### POST /whatsapp/send-reminder

Envia lembrete de consulta formatado.

**Headers:** `Authorization: Bearer {token}`

**Body:**
```json
{
  "paciente_id": 1,
  "data": "25/04/2026",
  "horario": "14:00",
  "profissional": "Dr. Carlos Silva"
}
```

**Campos obrigatórios:**
- `paciente_id`
- `data`
- `horario`

**Campos opcionais:**
- `profissional`

**Response 200:**
```json
{
  "success": true,
  "message": "Lembrete enviado com sucesso!"
}
```

**Mensagem enviada:**
```
🦷 *Lembrete de Consulta*

Olá João da Silva!

Você tem uma consulta agendada:
📅 Data: 25/04/2026
🕐 Horário: 14:00
👨‍⚕️ Profissional: Dr. Carlos Silva

Nos vemos em breve! 😊
```

---

#### GET /whatsapp/status

Verifica status da conexão WhatsApp.

**Headers:** `Authorization: Bearer {token}`

**Response 200:**
```json
{
  "success": true,
  "data": {
    "instance": "dental-crm",
    "state": "open",
    "status": "connected"
  }
}
```

**Response 500:**
```json
{
  "success": false,
  "error": "Instance not found"
}
```

---

#### POST /whatsapp/webhook

Recebe eventos da Evolution API (webhook).

**Nota:** Este endpoint é público (sem autenticação) para receber webhooks.

**Body (Mensagem Recebida):**
```json
{
  "event": "messages.upsert",
  "data": {
    "key": {
      "remoteJid": "5511999999999@s.whatsapp.net",
      "fromMe": false,
      "id": "ABC123"
    },
    "message": {
      "conversation": "Olá, gostaria de agendar uma consulta"
    },
    "messageTimestamp": 1714000000
  }
}
```

**Body (Atualização de Conexão):**
```json
{
  "event": "connection.update",
  "data": {
    "state": "open",
    "status": "connected"
  }
}
```

**Response 200:**
```json
{
  "success": true
}
```

---

## 🔄 Códigos de Status HTTP

| Código | Significado |
|--------|-------------|
| 200 | OK - Requisição bem-sucedida |
| 201 | Created - Recurso criado com sucesso |
| 400 | Bad Request - Requisição inválida |
| 401 | Unauthorized - Não autenticado |
| 403 | Forbidden - Sem permissão |
| 404 | Not Found - Recurso não encontrado |
| 422 | Unprocessable Entity - Erro de validação |
| 500 | Internal Server Error - Erro no servidor |

---

## 🧪 Exemplos com cURL

### Login

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@demo.com",
    "password": "123456",
    "device_name": "test"
  }'
```

### Listar Pacientes

```bash
curl -X GET http://localhost:8000/api/pacientes \
  -H "Authorization: Bearer 1|abc123..."
```

### Criar Paciente

```bash
curl -X POST http://localhost:8000/api/pacientes \
  -H "Authorization: Bearer 1|abc123..." \
  -H "Content-Type: application/json" \
  -d '{
    "nome": "Pedro Santos",
    "celular": "21998765432",
    "preferencia_lembrete": "whatsapp"
  }'
```

### Enviar Mensagem

```bash
curl -X POST http://localhost:8000/api/whatsapp/send \
  -H "Authorization: Bearer 1|abc123..." \
  -H "Content-Type: application/json" \
  -d '{
    "paciente_id": 1,
    "mensagem": "Olá! Teste de mensagem."
  }'
```

---

## 📦 Exemplos com JavaScript (Fetch)

### Login

```javascript
const response = await fetch('http://localhost:8000/api/login', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    email: 'admin@demo.com',
    password: '123456',
    device_name: 'web-app',
  }),
});

const data = await response.json();
const token = data.token;
```

### Buscar Paciente

```javascript
const response = await fetch('http://localhost:8000/api/pacientes/buscar-telefone', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    telefone: '82991092411',
  }),
});

const data = await response.json();
if (data.encontrado) {
  console.log('Paciente:', data.paciente);
}
```

### Enviar Lembrete

```javascript
const response = await fetch('http://localhost:8000/api/whatsapp/send-reminder', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    paciente_id: 1,
    data: '25/04/2026',
    horario: '14:00',
    profissional: 'Dr. Carlos Silva',
  }),
});

const data = await response.json();
console.log(data.message);
```

---

## 🔒 Segurança

### Rate Limiting

A API possui rate limiting de 60 requisições por minuto por IP.

**Response 429 (Too Many Requests):**
```json
{
  "message": "Too Many Attempts."
}
```

### CORS

A API aceita requisições de:
- `https://web.whatsapp.com` (extensão Chrome)
- Seu domínio configurado

### Tokens

- Tokens não expiram automaticamente
- Revogue tokens ao fazer logout
- Use um token por dispositivo/sessão

---

## 📊 Webhooks da Evolution API

### Eventos Suportados

| Evento | Descrição |
|--------|-----------|
| `messages.upsert` | Nova mensagem recebida |
| `connection.update` | Status da conexão alterado |

### Configurar Webhook

```bash
curl -X POST http://localhost:8080/webhook/set/dental-crm \
  -H "apikey: sua-chave" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://seu-dominio.com/api/whatsapp/webhook",
    "webhook_by_events": false,
    "events": [
      "MESSAGES_UPSERT",
      "CONNECTION_UPDATE"
    ]
  }'
```

---

## 🐛 Debugging

### Logs

Verifique os logs em `storage/logs/laravel.log`:

```bash
tail -f storage/logs/laravel.log
```

### Testar Webhook Localmente

Use ngrok para expor seu servidor local:

```bash
ngrok http 8000
```

Configure o webhook com a URL do ngrok:
```
https://abc123.ngrok.io/api/whatsapp/webhook
```

---

## 📞 Suporte

Para dúvidas ou problemas:
- Verifique os logs
- Consulte a documentação da Evolution API
- Entre em contato com o suporte técnico
