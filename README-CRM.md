# 🦷 Sistema CRM para Dentistas

Sistema completo de gestão para clínicas odontológicas com integração WhatsApp via Evolution API e extensão Chrome.

## 🚀 Funcionalidades

### Backend (Laravel)
- ✅ Gestão de pacientes com multi-tenancy
- ✅ Agendamento de consultas
- ✅ Controle financeiro
- ✅ API REST completa
- ✅ Integração Evolution API (WhatsApp)
- ✅ Webhooks para mensagens recebidas
- ✅ Envio automático de lembretes

### Extensão Chrome
- ✅ Painel lateral no WhatsApp Web
- ✅ Detecção automática de contatos
- ✅ Busca de pacientes por telefone
- ✅ Cadastro rápido de novos pacientes
- ✅ Visualização de histórico de consultas
- ✅ Sincronização em tempo real

## 📋 Pré-requisitos

- PHP 8.2+
- Composer
- Node.js 18+
- SQLite (ou MySQL/PostgreSQL)
- Evolution API instalada e configurada

## 🔧 Instalação

### 1. Backend

```bash
# Clone o repositório
git clone <seu-repositorio>
cd <pasta-do-projeto>

# Instale as dependências
composer install

# Configure o ambiente
cp .env.example .env
php artisan key:generate

# Configure as variáveis da Evolution API no .env
EVOLUTION_API_URL=http://localhost:8080
EVOLUTION_API_KEY=sua-chave-api
EVOLUTION_INSTANCE_NAME=dental-crm

# Execute as migrations
php artisan migrate

# (Opcional) Popule com dados de demonstração
php artisan db:seed --class=DemoSeeder

# Inicie o servidor
php artisan serve
```

### 2. Extensão Chrome

```bash
# Instale as dependências do frontend
npm install

# Build da extensão
npm run build

# Carregue a extensão no Chrome:
# 1. Abra chrome://extensions/
# 2. Ative "Modo do desenvolvedor"
# 3. Clique em "Carregar sem compactação"
# 4. Selecione a pasta chrome-extension/
```

### 3. Evolution API

Configure o webhook na Evolution API para apontar para:
```
POST http://seu-dominio.com/api/whatsapp/webhook
```

## 🎯 Como Usar

### Configurar a Extensão

1. Abra o WhatsApp Web
2. Clique no ícone da extensão DentalSync
3. Faça login com suas credenciais do sistema
4. O painel lateral será exibido automaticamente

### Buscar Paciente

1. Selecione uma conversa no WhatsApp Web
2. A extensão detecta automaticamente o número
3. Se o paciente estiver cadastrado, seus dados aparecem
4. Se não estiver, você pode cadastrá-lo rapidamente

### Enviar Mensagens via API

```bash
# Enviar mensagem de texto
curl -X POST http://localhost:8000/api/whatsapp/send \
  -H "Authorization: Bearer seu-token" \
  -H "Content-Type: application/json" \
  -d '{
    "paciente_id": 1,
    "mensagem": "Olá! Sua consulta está confirmada."
  }'

# Enviar lembrete de consulta
curl -X POST http://localhost:8000/api/whatsapp/send-reminder \
  -H "Authorization: Bearer seu-token" \
  -H "Content-Type: application/json" \
  -d '{
    "paciente_id": 1,
    "data": "25/04/2026",
    "horario": "14:00",
    "profissional": "Dr. João Silva"
  }'
```

## 📡 Endpoints da API

### Autenticação
- `POST /api/login` - Login
- `POST /api/logout` - Logout
- `GET /api/me` - Dados do usuário

### Pacientes
- `GET /api/pacientes` - Listar pacientes
- `POST /api/pacientes` - Criar paciente
- `GET /api/pacientes/{id}` - Detalhes do paciente
- `PUT /api/pacientes/{id}` - Atualizar paciente
- `DELETE /api/pacientes/{id}` - Remover paciente
- `POST /api/pacientes/buscar-telefone` - Buscar por telefone

### WhatsApp
- `POST /api/whatsapp/send` - Enviar mensagem
- `POST /api/whatsapp/send-reminder` - Enviar lembrete
- `GET /api/whatsapp/status` - Status da conexão
- `POST /api/whatsapp/webhook` - Webhook (público)

## 🗄️ Estrutura do Banco de Dados

### Tabelas Principais
- `tenants` - Clínicas (multi-tenancy)
- `users` - Usuários do sistema
- `pacientes` - Pacientes cadastrados
- `consultas` - Agendamentos
- `transacoes` - Controle financeiro
- `whatsapp_messages` - Histórico de mensagens

## 🔐 Segurança

- Autenticação via Laravel Sanctum
- Multi-tenancy para isolamento de dados
- Validação de requisições
- Proteção contra CSRF
- Rate limiting nas APIs

## 🛠️ Desenvolvimento

### Estrutura de Arquivos

```
app/
├── Http/Controllers/Api/
│   ├── AuthController.php
│   ├── PacienteController.php
│   └── WhatsAppController.php
├── Models/
│   ├── Paciente.php
│   ├── Consulta.php
│   ├── Transacao.php
│   └── WhatsAppMessage.php
└── Services/
    └── EvolutionApiService.php

chrome-extension/
├── manifest.json
├── background.js
├── content.js
├── popup/
│   ├── popup.html
│   └── popup.js
└── panel/
    └── panel.css
```

## 📝 Próximos Passos

- [ ] Dashboard com métricas
- [ ] Relatórios financeiros
- [ ] Envio de arquivos via WhatsApp
- [ ] Templates de mensagens
- [ ] Agendamento automático via WhatsApp
- [ ] Notificações push
- [ ] App mobile

## 🤝 Contribuindo

Contribuições são bem-vindas! Sinta-se à vontade para abrir issues e pull requests.

## 📄 Licença

Este projeto está sob a licença MIT.
