# 🚀 Guia Rápido - CRM Dental

## ⚡ Início Rápido (5 minutos)

### 1. Configurar Backend

```bash
# Copie o .env
cp .env.example .env

# Configure a Evolution API no .env
EVOLUTION_API_URL=http://localhost:8080
EVOLUTION_API_KEY=sua-chave-aqui
EVOLUTION_INSTANCE_NAME=dental-crm

# Instale e rode
composer install
php artisan key:generate
php artisan migrate
php artisan serve
```

### 2. Instalar Extensão Chrome

1. Abra `chrome://extensions/`
2. Ative "Modo do desenvolvedor"
3. Clique "Carregar sem compactação"
4. Selecione a pasta `chrome-extension/`

### 3. Configurar Evolution API

```bash
# Criar instância
curl -X POST http://localhost:8080/instance/create \
  -H "apikey: sua-chave" \
  -d '{"instanceName": "dental-crm", "qrcode": true}'

# Conectar WhatsApp (escanear QR Code)
curl -X GET http://localhost:8080/instance/connect/dental-crm \
  -H "apikey: sua-chave"

# Configurar webhook
curl -X POST http://localhost:8080/webhook/set/dental-crm \
  -H "apikey: sua-chave" \
  -d '{
    "url": "http://localhost:8000/api/whatsapp/webhook",
    "events": ["MESSAGES_UPSERT"]
  }'
```

## 📱 Usando a Extensão

### Primeiro Acesso

1. Abra o WhatsApp Web
2. Clique no ícone DentalSync
3. Faça login com suas credenciais
4. O painel lateral aparecerá automaticamente

### Buscar Paciente

1. Selecione uma conversa no WhatsApp
2. A extensão busca automaticamente
3. Se encontrado, mostra os dados
4. Se não, oferece cadastro rápido

### Cadastrar Paciente

1. Clique em "Cadastrar novo paciente"
2. Preencha os dados (nome já vem do WhatsApp)
3. Marque se quer salvar a foto do WhatsApp
4. Clique em "Cadastrar Paciente"

### Enviar Lembrete

1. Com um paciente selecionado
2. Clique em "🔔 Enviar lembrete"
3. Informe data e horário
4. A mensagem é enviada automaticamente

## 🔧 Configuração da API no Background.js

Edite `chrome-extension/background.js`:

```javascript
const API_BASE_URL = 'http://seu-dominio.com/api';
```

## 📊 Testando a Integração

### Teste 1: Enviar Mensagem

```bash
# Obtenha um token de autenticação primeiro
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "password": "password",
    "device_name": "test"
  }'

# Use o token para enviar mensagem
curl -X POST http://localhost:8000/api/whatsapp/send \
  -H "Authorization: Bearer SEU_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "paciente_id": 1,
    "mensagem": "Olá! Teste de mensagem."
  }'
```

### Teste 2: Verificar Status

```bash
curl -X GET http://localhost:8000/api/whatsapp/status \
  -H "Authorization: Bearer SEU_TOKEN"
```

### Teste 3: Webhook

```bash
# Simule uma mensagem recebida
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
        "conversation": "Olá, quero agendar"
      }
    }
  }'
```

## 🎯 Casos de Uso Comuns

### 1. Lembrete Automático de Consultas

```php
// No Laravel, crie um comando agendado
// app/Console/Commands/SendAppointmentReminders.php

use App\Models\Consulta;
use App\Services\EvolutionApiService;

$amanha = now()->addDay()->startOfDay();
$consultas = Consulta::whereDate('data_hora', $amanha)
    ->where('status', 'agendada')
    ->with('paciente')
    ->get();

$evolutionApi = app(EvolutionApiService::class);

foreach ($consultas as $consulta) {
    $evolutionApi->sendAppointmentReminder(
        $consulta->paciente->celular,
        [
            'paciente_nome' => $consulta->paciente->nome,
            'data' => $consulta->data_hora->format('d/m/Y'),
            'horario' => $consulta->data_hora->format('H:i'),
        ]
    );
}
```

### 2. Confirmação Automática de Agendamento

```php
// Após criar uma consulta
$consulta = Consulta::create([...]);

$evolutionApi = app(EvolutionApiService::class);
$evolutionApi->sendAppointmentConfirmation(
    $consulta->paciente->celular,
    [
        'paciente_nome' => $consulta->paciente->nome,
        'data' => $consulta->data_hora->format('d/m/Y'),
        'horario' => $consulta->data_hora->format('H:i'),
        'profissional' => $consulta->profissional->name,
    ]
);
```

### 3. Buscar Paciente por Mensagem Recebida

O webhook já faz isso automaticamente! Quando uma mensagem chega:
1. Extrai o número de telefone
2. Busca o paciente no banco
3. Salva a mensagem vinculada ao paciente
4. Você pode criar automações baseadas no conteúdo

## 🐛 Problemas Comuns

### Extensão não aparece no WhatsApp Web
- Verifique se está em `https://web.whatsapp.com`
- Recarregue a página (F5)
- Verifique o console (F12) por erros

### Não consegue fazer login
- Verifique se o backend está rodando
- Confirme a URL no `background.js`
- Verifique as credenciais

### Mensagens não são enviadas
- Verifique se a Evolution API está conectada
- Confirme as variáveis no `.env`
- Veja os logs: `tail -f storage/logs/laravel.log`

### Webhook não recebe mensagens
- Verifique se o webhook está configurado na Evolution API
- Use ngrok para testes locais
- Confirme que a URL é acessível

## 📚 Próximos Passos

1. **Personalize as mensagens** em `EvolutionApiService.php`
2. **Adicione mais campos** aos pacientes conforme necessário
3. **Crie automações** baseadas em palavras-chave
4. **Implemente dashboard** para visualizar métricas
5. **Configure backups** automáticos

## 💡 Dicas

- Use o `php artisan tinker` para testar rapidamente
- Monitore os logs da Evolution API e Laravel
- Configure rate limiting para evitar spam
- Use filas (queues) para envios em massa
- Implemente retry logic para mensagens falhadas

## 🔗 Links Úteis

- [Documentação Evolution API](https://doc.evolution-api.com/)
- [Laravel Sanctum](https://laravel.com/docs/sanctum)
- [Chrome Extensions](https://developer.chrome.com/docs/extensions/)
- [WhatsApp Business API](https://developers.facebook.com/docs/whatsapp)
