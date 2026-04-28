# ✅ Checklist de Deploy - CRM Dental

## 🔧 Preparação do Ambiente

### Backend (Laravel)

- [ ] Servidor configurado (PHP 8.2+, Composer, Nginx/Apache)
- [ ] Banco de dados criado (MySQL/PostgreSQL recomendado para produção)
- [ ] SSL/HTTPS configurado
- [ ] Domínio apontando para o servidor

### Evolution API

- [ ] Servidor separado ou container Docker
- [ ] Porta exposta (padrão: 8080)
- [ ] MongoDB instalado (se usar persistência)
- [ ] SSL/HTTPS configurado (recomendado)

### Extensão Chrome

- [ ] Conta Google Developer (se publicar na Chrome Web Store)
- [ ] Ícones e screenshots preparados
- [ ] Política de privacidade criada

## 📦 Deploy do Backend

### 1. Clonar e Configurar

```bash
# Clone o repositório
git clone <seu-repositorio>
cd <pasta-do-projeto>

# Instale dependências
composer install --optimize-autoloader --no-dev

# Configure permissões
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
```

### 2. Configurar .env

```bash
cp .env.example .env
nano .env
```

Configurações importantes:

```env
APP_NAME="CRM Dental"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dental_crm
DB_USERNAME=seu_usuario
DB_PASSWORD=senha_segura

# Evolution API
EVOLUTION_API_URL=https://whatsapp.seu-dominio.com
EVOLUTION_API_KEY=sua-chave-super-secreta
EVOLUTION_INSTANCE_NAME=dental-crm

# Cache & Queue
CACHE_STORE=redis
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### 3. Executar Migrations

```bash
php artisan key:generate
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 4. Configurar Nginx

```nginx
server {
    listen 80;
    listen [::]:80;
    server_name seu-dominio.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name seu-dominio.com;
    root /var/www/dental-crm/public;

    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

### 5. Configurar Supervisor (Queue Worker)

```bash
sudo nano /etc/supervisor/conf.d/dental-crm-worker.conf
```

```ini
[program:dental-crm-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/dental-crm/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/dental-crm/storage/logs/worker.log
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start dental-crm-worker:*
```

## 🤖 Deploy da Evolution API

### Docker Compose

```yaml
version: '3.8'

services:
  evolution-api:
    image: atendai/evolution-api:latest
    container_name: evolution-api
    restart: always
    ports:
      - "8080:8080"
    environment:
      - SERVER_URL=https://whatsapp.seu-dominio.com
      - AUTHENTICATION_API_KEY=sua-chave-super-secreta
      - DATABASE_ENABLED=true
      - DATABASE_CONNECTION_URI=mongodb://mongo:27017/evolution
      - WEBHOOK_GLOBAL_URL=https://seu-dominio.com/api/whatsapp/webhook
      - WEBHOOK_GLOBAL_ENABLED=true
    depends_on:
      - mongo
    networks:
      - evolution-network

  mongo:
    image: mongo:latest
    container_name: evolution-mongo
    restart: always
    volumes:
      - mongo_data:/data/db
    networks:
      - evolution-network

volumes:
  mongo_data:

networks:
  evolution-network:
    driver: bridge
```

```bash
docker-compose up -d
```

### Nginx para Evolution API

```nginx
server {
    listen 80;
    server_name whatsapp.seu-dominio.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name whatsapp.seu-dominio.com;

    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;

    location / {
        proxy_pass http://localhost:8080;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_cache_bypass $http_upgrade;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### Criar e Conectar Instância

```bash
# Criar instância
curl -X POST https://whatsapp.seu-dominio.com/instance/create \
  -H "apikey: sua-chave" \
  -d '{"instanceName": "dental-crm", "qrcode": true}'

# Obter QR Code
curl -X GET https://whatsapp.seu-dominio.com/instance/connect/dental-crm \
  -H "apikey: sua-chave"

# Configurar webhook
curl -X POST https://whatsapp.seu-dominio.com/webhook/set/dental-crm \
  -H "apikey: sua-chave" \
  -d '{
    "url": "https://seu-dominio.com/api/whatsapp/webhook",
    "events": ["MESSAGES_UPSERT", "CONNECTION_UPDATE"]
  }'
```

## 🔌 Deploy da Extensão Chrome

### 1. Atualizar Configurações

Edite `chrome-extension/background.js`:

```javascript
const API_BASE_URL = 'https://seu-dominio.com/api';
```

Edite `chrome-extension/manifest.json`:

```json
{
  "host_permissions": [
    "https://web.whatsapp.com/*",
    "https://seu-dominio.com/*"
  ]
}
```

### 2. Gerar Build

```bash
cd chrome-extension
zip -r dental-sync-extension.zip . -x "*.git*" -x "*.md"
```

### 3. Publicar na Chrome Web Store

1. Acesse: https://chrome.google.com/webstore/devconsole
2. Clique em "Novo item"
3. Faça upload do arquivo .zip
4. Preencha as informações:
   - Nome: DentalSync - CRM WhatsApp
   - Descrição: Integração WhatsApp para gestão odontológica
   - Categoria: Produtividade
   - Ícones: Prepare em 128x128, 48x48, 16x16
   - Screenshots: Pelo menos 1 (1280x800 ou 640x400)
   - Política de privacidade: URL da sua política
5. Envie para revisão

### 4. Distribuição Privada (Alternativa)

Se não quiser publicar publicamente:

1. Acesse o Google Admin Console
2. Vá em Dispositivos > Chrome > Apps e extensões
3. Faça upload do arquivo .zip
4. Configure para instalar automaticamente nos dispositivos da organização

## 🔐 Segurança

### Checklist de Segurança

- [ ] HTTPS configurado em todos os serviços
- [ ] Firewall configurado (apenas portas necessárias abertas)
- [ ] Senhas fortes e únicas
- [ ] API Keys seguras e não expostas
- [ ] Rate limiting configurado
- [ ] CORS configurado corretamente
- [ ] Backups automáticos configurados
- [ ] Logs de acesso habilitados
- [ ] Atualizações de segurança aplicadas

### Configurar Rate Limiting

No Laravel, edite `app/Http/Kernel.php`:

```php
protected $middlewareGroups = [
    'api' => [
        \Illuminate\Routing\Middleware\ThrottleRequests::class.':60,1',
        // ...
    ],
];
```

### Configurar CORS

Edite `config/cors.php`:

```php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['https://web.whatsapp.com'],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
```

## 📊 Monitoramento

### Logs

```bash
# Laravel logs
tail -f /var/www/dental-crm/storage/logs/laravel.log

# Nginx logs
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# Evolution API logs
docker logs -f evolution-api
```

### Ferramentas Recomendadas

- [ ] Sentry (monitoramento de erros)
- [ ] New Relic ou DataDog (APM)
- [ ] Uptime Robot (monitoramento de disponibilidade)
- [ ] LogRocket (sessões de usuário)

## 🔄 Backup

### Script de Backup Automático

```bash
#!/bin/bash
# /usr/local/bin/backup-dental-crm.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/backups/dental-crm"
DB_NAME="dental_crm"
DB_USER="seu_usuario"
DB_PASS="senha_segura"

# Criar diretório
mkdir -p $BACKUP_DIR

# Backup do banco
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# Backup dos arquivos
tar -czf $BACKUP_DIR/files_$DATE.tar.gz /var/www/dental-crm/storage

# Manter apenas últimos 7 dias
find $BACKUP_DIR -type f -mtime +7 -delete

echo "Backup concluído: $DATE"
```

### Agendar com Cron

```bash
crontab -e
```

```cron
# Backup diário às 2h da manhã
0 2 * * * /usr/local/bin/backup-dental-crm.sh >> /var/log/backup-dental-crm.log 2>&1
```

## 🧪 Testes Pós-Deploy

### Checklist de Testes

- [ ] Login funciona
- [ ] Cadastro de paciente funciona
- [ ] Busca por telefone funciona
- [ ] Extensão Chrome conecta à API
- [ ] Extensão detecta contatos no WhatsApp
- [ ] Envio de mensagens funciona
- [ ] Webhook recebe mensagens
- [ ] Lembretes são enviados
- [ ] Logs estão sendo gravados
- [ ] Backups estão funcionando

### Scripts de Teste

```bash
# Teste de API
curl https://seu-dominio.com/api/whatsapp/status \
  -H "Authorization: Bearer seu-token"

# Teste de webhook
curl -X POST https://seu-dominio.com/api/whatsapp/webhook \
  -H "Content-Type: application/json" \
  -d '{"event": "test"}'
```

## 📝 Documentação

- [ ] README atualizado com URLs de produção
- [ ] Credenciais documentadas (em local seguro)
- [ ] Procedimentos de manutenção documentados
- [ ] Contatos de suporte definidos
- [ ] Política de privacidade publicada
- [ ] Termos de uso publicados

## 🎉 Pós-Deploy

- [ ] Notificar equipe
- [ ] Treinar usuários
- [ ] Monitorar por 24-48h
- [ ] Coletar feedback inicial
- [ ] Ajustar conforme necessário

## 🆘 Rollback

Se algo der errado:

```bash
# Restaurar banco de dados
gunzip < /backups/dental-crm/db_YYYYMMDD_HHMMSS.sql.gz | mysql -u$DB_USER -p$DB_PASS $DB_NAME

# Restaurar arquivos
tar -xzf /backups/dental-crm/files_YYYYMMDD_HHMMSS.tar.gz -C /

# Reverter código
git checkout <commit-anterior>
composer install
php artisan migrate:rollback
```

## 📞 Suporte

Em caso de problemas:

1. Verifique os logs
2. Consulte a documentação
3. Teste em ambiente local
4. Entre em contato com o suporte técnico
