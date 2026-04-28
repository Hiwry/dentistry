# Sistema de Gestão Odontológica - Walkthrough

## ✅ O que foi criado

### Backend Laravel
- **Multi-tenancy**: Suporte para múltiplas clínicas
- **3 níveis de acesso**: Admin, Dentista, Recepcionista
- **API REST** com autenticação Sanctum para a extensão Chrome
- **CRUD completo de Pacientes**

### Extensão Chrome
- **Painel lateral** integrado ao WhatsApp Web
- **Detecção automática** do número de telefone do chat ativo
- **Busca de pacientes** por telefone
- **Cadastro rápido** de novos pacientes direto do WhatsApp

---

## 🚀 Como executar

### 1. Iniciar o XAMPP
Certifique-se de que **Apache** e **MySQL** estão rodando.

### 2. Testar a API
Acesse: [http://localhost/dental/public](http://localhost/dental/public)

### 3. Instalar a Extensão Chrome
1. Abra o Chrome e vá para `chrome://extensions/`
2. Ative o **Modo do desenvolvedor** (canto superior direito)
3. Clique em **Carregar sem compactação**
4. Selecione a pasta: `c:\xampp\htdocs\dental\chrome-extension`

### 4. Usar a extensão
1. Abra [web.whatsapp.com](https://web.whatsapp.com)
2. O painel DentalSync aparecerá à direita
3. Faça login com as credenciais abaixo
4. Selecione uma conversa para ver/cadastrar pacientes

---

## 🔐 Credenciais de Teste

| Usuário | Email | Senha |
|---------|-------|-------|
| Admin | `admin@demo.com` | `123456` |
| Dentista | `dentista@demo.com` | `123456` |
| Recepcionista | `recepcao@demo.com` | `123456` |

---

## 📁 Estrutura do Projeto

```
c:\xampp\htdocs\dental\
├── app/
│   ├── Http/Controllers/Api/
│   │   ├── AuthController.php
│   │   └── PacienteController.php
│   └── Models/
│       ├── Tenant.php
│       ├── Paciente.php
│       ├── Consulta.php
│       └── Transacao.php
├── chrome-extension/
│   ├── manifest.json
│   ├── background.js
│   ├── content.js
│   ├── panel/panel.css
│   └── popup/
│       ├── popup.html
│       └── popup.js
└── routes/api.php
```

---

## 📡 Endpoints da API

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| `POST` | `/api/login` | Autenticação |
| `POST` | `/api/logout` | Logout |
| `GET` | `/api/me` | Dados do usuário |
| `GET` | `/api/pacientes` | Listar pacientes |
| `POST` | `/api/pacientes/buscar-telefone` | Buscar por telefone |
| `POST` | `/api/pacientes` | Criar paciente |

---

## 🎨 Design

O sistema usa a paleta **verde jade** (`#10b981`) conforme solicitado:
- **Cor primária**: #10b981 (verde jade)
- **Cor secundária**: #ffffff (branco)

---

## 📝 Próximos Passos

Para continuar o desenvolvimento:
- [ ] Módulo de Agenda/Calendário
- [ ] Módulo Financeiro
- [ ] Interface web completa do sistema
