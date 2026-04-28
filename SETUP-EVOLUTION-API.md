# 🔧 Configuração da Evolution API

Guia completo para configurar a Evolution API com o sistema CRM.

## 📦 Instalação da Evolution API

### Opção 1: Docker (Recomendado)

```bash
# Clone o repositório da Evolution API
git clone https://github.com/EvolutionAPI/evolution-api.git
cd evolution-api

# Configure as variáveis de ambiente
cp .env.example .env

# Edite o .env com suas configurações
nano .env

# Inicie com Docker
docker-compose up -d
```

### Opção 2: NPM

```bash
# Instale globalmente
npm install -g @evolution/api

# Ou localmente
npm install @evolution/api

# Inicie o servidor
evolution-api start
```

## ⚙️ Configuração Básica

### 1. Variáveis de Ambiente (.env da Evolution API)

```env
# Servidor
SERVER_URL=http://localhost:8080
PORT=8080

# API Key (gere uma chave segura)
AUTHENTICATION_API_KEY=sua-chave-super-secreta-aqui

# Database (opcional, para persistência)
DATABASE_ENABLED=true
DATABASE_CONNECTION_URI=mongodb://localhost:27017/evolution

# Webhook Global (opcional)
WEBHOOK_GLOBAL_URL=http://seu-dominio.com/api/whatsapp/webhook
WEBHOOK_GLOBAL_ENABLED=true
```

### 2. Criar Instância WhatsApp

Após iniciar a Evolution API, crie uma instância:

```bash
# Via cURL
curl -X POST http://localhost:8080/instance/create \
  -H "apikey: sua-chave-api" \
  -H "Content-Type: application/json" \
  -d '{
    "instanceName": "dental-crm",
    "qrcode": true,
    "integration": "WHATSAPP-BAILEYS"
  }'
```

Ou via Postman/Insomnia:
- URL: `POST http://localhost:8080/instance/create`
- Headers: `apikey: sua-chave-api`
- Body:
```json
{
  "instanceName": "dental-crm",
  "qrcode": true,
  "integration": "WHATSAPP-BAILEYS"
}
```

### 3. Conectar WhatsApp

```bash
# Obter QR Code
curl -X GET http://localhost:8080/instance/connect/dental-crm \
  -H "apikey: sua-chave-api"
```

Resposta incluirá um QR Code em base64. Escaneie com o WhatsApp.

### 4. Configurar Webhook

```bash
# Configurar webhook para a instância
curl -X POST http://localhost:8080/webhook/set/dental-crm \
  -H "apikey: sua-chave-api" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "http://seu-dominio.com/api/whatsapp/webhook",
    "webhook_by_events": false,
    "webhook_base64": false,
    "events": [
      "MESSAGES_UPSERT",
      "CONNECTION_UPDATE"
    ]
  }'
```

## 🔗 Integração com o CRM

### 1. Configure o .env do Laravel

```env
EVOLUTION_API_URL=http://localhost:8080
EVOLUTION_API_KEY=sua-chave-api
EVOLUTION_INSTANCE_NAME=dental-crm
```

### 2. Execute as Migrations

```bash
php artisan migrate
```

### 3. Teste a Conexão

```bash
# Via artisan tinker
php artisan tinker

# No tinker:
$service = app(\App\Services\EvolutionApiService::class);
$status = $service->getInstanceStatus();
dd($status);
```

## 🧪 Testando a Integração

### 1. Enviar Mensagem de Teste

```php
// Via tinker
$service = app(\App\Services\EvolutionApiService::class);
$result = $service->sendTextMessage('5511999999999', 'Teste de mensagem!');
dd($result);
```

### 2. Testar Webhook

```bash
# Simule um webhook
curl -X POST http://localhost:8000/api/whatsapp/webhook \
  -H "Content-Type: application/json" \
  -d '{
    "event": "messages.upsert",
    "data": {
      "key": {
        "remoteJid": "5511999999999@s.whatsapp.net",
        "fromMe": false
      },
      "message": {
        "conversation": "Olá, gostaria de agendar uma consulta"
      }
    }
  }'
```

### 3. Verificar Logs

```bash
# Laravel logs
tail -f storage/logs/laravel.log

# Evolution API logs
docker logs -f evolution-api
```

## 🔍 Endpoints Úteis da Evolution API

### Status da Instância
```bash
GET http://localhost:8080/instance/connectionState/dental-crm
Headers: apikey: sua-chave-api
```

### Enviar Mensagem
```bash
POST http://localhost:8080/message/sendText/dental-crm
Headers: apikey: sua-chave-api
Body: {
  "number": "5511999999999",
  "text": "Sua mensagem aqui"
}
```

### Enviar Mídia
```bash
POST http://localhost:8080/message/sendMedia/dental-crm
Headers: apikey: sua-chave-api
Body: {
  "number": "5511999999999",
  "mediaUrl": "https://exemplo.com/imagem.jpg",
  "caption": "Legenda da imagem"
}
```

### Listar Instâncias
```bash
GET http://localhost:8080/instance/fetchInstances
Headers: apikey: sua-chave-api
```

### Desconectar Instância
```bash
DELETE http://localhost:8080/instance/logout/dental-crm
Headers: apikey: sua-chave-api
```

## 🚨 Troubleshooting

### Problema: QR Code não aparece
**Solução:** Verifique se a instância foi criada corretamente e se o serviço está rodando.

### Problema: Webhook não recebe mensagens
**Solução:** 
1. Verifique se o webhook está configurado corretamente
2. Certifique-se de que a URL é acessível publicamente (use ngrok para testes locais)
3. Verifique os logs da Evolution API

### Problema: Mensagens não são enviadas
**Solução:**
1. Verifique se a instância está conectada
2. Confirme que o número está no formato correto (5511999999999)
3. Verifique os logs do Laravel

### Usando ngrok para Testes Locais

```bash
# Instale o ngrok
# https://ngrok.com/download

# Exponha seu servidor local
ngrok http 8000

# Use a URL fornecida pelo ngrok no webhook
# Exemplo: https://abc123.ngrok.io/api/whatsapp/webhook
```

## 📚 Documentação Oficial

- Evolution API: https://doc.evolution-api.com/
- WhatsApp Business API: https://developers.facebook.com/docs/whatsapp

## 🔐 Segurança

⚠️ **IMPORTANTE:**
- Nunca exponha sua API Key publicamente
- Use HTTPS em produção
- Configure rate limiting
- Implemente autenticação no webhook se necessário
- Mantenha a Evolution API atualizada

## 💡 Dicas

1. **Backup:** Configure backup automático do banco de dados da Evolution API
2. **Monitoramento:** Use ferramentas como PM2 para manter o serviço rodando
3. **Logs:** Configure rotação de logs para evitar disco cheio
4. **Performance:** Use Redis para cache se tiver muitas mensagens
5. **Escalabilidade:** Considere usar múltiplas instâncias para diferentes clínicas
