# Especificação Técnica: Prontuário Odontológico Digital Integrado

Esta especificação técnica detalha os requisitos funcionais, não funcionais, arquitetura de dados, fluxo clínico, regras de negócio, interface do usuário (UX/UI) e plano de implementação para o módulo de Prontuário Odontológico do sistema clínico.

---

## 1. Resumo Geral do Sistema

O sistema é uma plataforma web (SaaS) voltada para a gestão clínica e administrativa de consultórios e clínicas odontológicas. O núcleo operacional do sistema é o **Prontuário Odontológico Integrado**, que atua como o Cockpit Clínico do dentista. Ele consolida informações médicas, tratamentos, exames, odontograma interativo, evolução de procedimentos, emissão de documentos eletrônicos e controle financeiro de forma unificada e ágil, com foco em usabilidade (UX), segurança de dados (LGPD) e integridade clínica do paciente.

---

## 2. Lista de Módulos do Sistema

O sistema é dividido nos seguintes módulos interdependentes:

```
[MÓDULO DE AGENDAMENTO] <--- Sincroniza ---> [CADASTRO DE PACIENTE]
                                                      |
                                                      v
                                            [PRONTUÁRIO INTEGRADO]
                                          (Abas de 1 a 9 organizadas)
                                                      |
  +------------------+------------------+-------------+-------------+-------------------+
  |                  |                  |             |             |                   |
[ANAMNESE]       [EXAMES]         [ODONTOGRAMA]   [PLANO TRAT.]  [EVOLUÇÃO]        [DOCUMENTOS]
  |                  |                  |             |             |                   |
  +------------------+------------------+-------------+-------------+-------------------+
                                                      |
                                                      v
                                            [CONFIGURAÇÕES GERAIS]
                                      (Tabelas auxiliares e cadastros)
```

1. **Módulo de Pacientes (Cadastro & Prontuário Base)**: Gerencia dados pessoais, fotos, informações de responsáveis e parametrização do tipo de perfil clínico (Infantil, Adulto, Idoso, Ortodôntico).
2. **Módulo de Agendamento (Agenda Clínica)**: Controla datas, horários, profissionais, status de comparecimento e integrações de mensagens (SMS/E-mail/WhatsApp).
3. **Módulo de Anamnese & Histórico Clínico**: Ficha médica digital que mapeia queixas, doenças, hábitos e faz a correlação inteligente com a farmácia do paciente.
4. **Módulo de Odontograma Interativo**: Representação gráfica da arcada dentária (decídua e permanente) para marcação de condições e exames vinculados a cada dente.
5. **Módulo de Plano de Tratamento**: Orçamentação e planejamento cronológico de prioridades e procedimentos sugeridos.
6. **Módulo de Evolução Clínica**: Diário de bordo clínico onde o profissional registra o que foi efetivamente executado no paciente, com amarração de materiais, profissionais e datas de retorno.
7. **Módulo de Documentos & Papelaria**: Gerador automático de receitas, atestados, declarações, termos de consentimento e contratos usando templates dinâmicos.
8. **Módulo Financeiro Integrado**: Controle de orçamentos aprovados, formas de pagamento, parcelamentos e fluxo de caixa clínico associado aos tratamentos.
9. **Módulo de Configurações**: Painel do administrador para parametrização de tabelas de suporte (doenças, medicamentos, exames, tabelas de procedimentos, modelos de documentos).

---

## 3. Fluxo do Atendimento Odontológico

O fluxo a seguir mapeia a jornada do paciente e as interações do profissional com o sistema, garantindo consistência e integridade das regras clínicas.

```mermaid
sequenceDiagram
    autonumber
    actor P as Paciente
    actor R as Recepção / Secretaria
    actor D as Cirurgião-Dentista
    actor S as Sistema (Backend/DB)

    %% Fase de Agendamento
    R->>S: Cadastra agendamento ("Aguardando Confirmação")
    S->>P: Envia e-mail/SMS/WhatsApp com link de confirmação
    P->>S: Clica no link e confirma presença
    S->>S: Altera status para "Confirmado"

    %% Fase de Recepção
    P->>R: Comparece à clínica
    R->>S: Realiza check-in e adiciona/atualiza foto e dados (Idade calcula tela)
    R->>S: Altera status do agendamento para "Em Espera"

    %% Fase de Atendimento Clínico (Dentro do Prontuário)
    D->>S: Abre Prontuário do Paciente (Sistema carrega tela conforme tipo de prontuário)
    Note over D, S: Aba 1: Validação dos dados do paciente e responsável
    D->>S: Abre Aba 2: Preenche/Revisa Anamnese & Histórico Médico
    S->>D: Exibe alertas críticos de saúde (Alergias, interações medicamentosas)
    D->>S: Abre Aba 3: Registra exames prévios/solicitados
    D->>S: Abre Aba 4: Avalia Odontograma interativo (clica nos dentes, marca condições)
    D->>S: Abre Aba 5: Elabora Plano de Tratamento (Procedimentos, valores, prioridades)
    P->>D: Aprova ou ajusta orçamento
    D->>S: Abre Aba 6: Executa tratamento e registra Evolução Clínica (Bloqueia dados retroativos)
    D->>S: Abre Aba 7: Gera e imprime Documentos (Atestado/Receita) com assinatura digital
    D->>S: Abre Aba 8: Envia dados financeiros para faturamento/recebimento
    D->>S: Abre Aba 9: Salva anexos, radiografias e fotos do dia

    %% Fase de Checkout
    D->>S: Finaliza Atendimento (Gera snapshot do Odontograma, ativa "Somente Leitura" para o dia)
    S->>P: Dispara NPS e orientações pós-operatórias via WhatsApp
```

---

## 4. Estrutura das Telas e Navegação

O prontuário do paciente adota uma navegação horizontal por abas com a seguinte ordem lógica obrigatória:

1. **Aba 1: Paciente**
2. **Aba 2: Anamnese**
3. **Aba 3: Exames**
4. **Aba 4: Odontograma**
5. **Aba 5: Plano de Tratamento**
6. **Aba 6: Evolução**
7. **Aba 7: Documentos**
8. **Aba 8: Financeiro**
9. **Aba 9: Anexos**

### Comportamento Dinâmico de Telas (Interface Adaptativa)

O sistema analisa a data de nascimento e o tipo de prontuário selecionado para chavear dinamicamente os componentes da interface gráfica:

*   **Idade <= 12 anos (Prontuário Infantil)**:
    *   Exibe obrigatoriamente campos de Responsável Legal e autorização assinada.
    *   O Odontograma renderizado por padrão é o **Odontograma Decíduo** (dentes 51 a 55, 61 a 65, 71 a 75, 81 a 85).
    *   Exibe seção de Hábitos Infantis (chupeta, mamadeira, sucção digital) e histórico pediátrico.
    *   Interface com paleta visual adaptada e facilitadores lúdicos (ex. ícones de bichinhos nas orientações).
*   **Idade > 12 anos (Prontuário Adulto)**:
    *   O Odontograma renderizado é o **Odontograma Permanente** (dentes 11 a 18, 21 a 28, 31 a 38, 41 a 48).
    *   Foco em Histórico Médico Geral Completo, doenças sistêmicas crônicas, hábitos como tabagismo e álcool.
*   **Prontuário de Idoso**:
    *   Adiciona ao prontuário adulto campos específicos para uso de próteses (parcial, total, fixa, móvel), xerostomia (boca seca), risco periodontal avançado, mobilidade dentária e acompanhamento de doenças crônicas polimedicadas.
*   **Prontuário Ortodôntico**:
    *   Adiciona painel lateral/seção para controle de tipo de aparelho (fixo metálico, estético, autoligável, alinhadores), data de instalação, histórico de manutenções (troca de fios), uso de elásticos, registro de quebras/intercorrências e previsão estimada de término.

---

## 5. Campos Detalhados de Cada Tela

Abaixo estão listados todos os campos necessários para cada tela do sistema.

### 5.1. Cadastro do Paciente (Aba 1)
*   **Foto do Paciente**: Upload de imagem (PNG/JPG/WEBP), recorte inteligente (aspect-ratio 1:1) ou captura direta por webcam.
*   **Nome Completo**: Texto curto (obrigatório).
*   **Data de Nascimento**: Campo tipo data (obrigatório).
*   **Idade**: Numérico (calculado automaticamente em tempo real, somente leitura).
*   **Telefone (WhatsApp)**: Texto formatado `(XX) XXXXX-XXXX` (obrigatório).
*   **E-mail**: Texto formatado (validação de e-mail).
*   **Tipo de Prontuário Clínico**: Select (`Infantil`, `Adulto`, `Idoso`, `Ortodôntico`).
*   **Se Infantil (Idade <= 12 anos)**:
    *   **Nome do Responsável Legal**: Texto curto (obrigatório se infantil).
    *   **CPF do Responsável**: Texto formatado `XXX.XXX.XXX-XX`.
    *   **Telefone do Responsável**: Texto formatado.
    *   **Termo de Autorização de Tratamento**: Upload de PDF assinado pelo responsável.

### 5.2. Agendamento (Tela Independente & Dashboard)
*   **Data do Agendamento**: Data (campo de calendário otimizado para evitar erros de digitação).
*   **Horário de Início / Fim**: Seleção de horário em intervalos parametrizáveis (ex: 15/30min).
*   **Paciente**: Autocomplete/Busca rápida integrada ao banco de pacientes.
*   **Profissional Executante**: Select dos dentistas ativos na clínica.
*   **Canal de Confirmação**: Checkbox/Select (`E-mail`, `SMS`, `WhatsApp`).
*   **Status do Agendamento**:
    *   `Aguardando confirmação`
    *   `Confirmado`
    *   `Cancelado`
    *   `Reagendado`
    *   `Não compareceu`
*   **Observações**: Texto livre.

### 5.3. Anamnese & Ficha Médica (Aba 2)
*   **Queixa Principal**: Texto longo (obrigatório).
*   **Histórico Médico (Doenças)**: Dropdown multiselect alimentado pela tabela de Configurações de Doenças.
*   **Medicamentos em Uso**: Dropdown multiselect + campo de texto para medicamentos de uso livre que o paciente consome.
*   **Alergias**: Campo de texto de destaque visual vermelho (tags auto-completáveis para alergia a penicilina, látex, anestésicos, etc.).
*   **Observações Clínicas Gerais**: Texto longo.
*   **Se Prontuário Infantil**:
    *   **Dentição Atual**: Select (`Decídua`, `Mista`, `Permanente`).
    *   **Hábitos Infantis**: Checkbox list (`Uso de chupeta`, `Uso de mamadeira`, `Sucção digital/dedo`, `Respiração bucal`, `Onicofagia/roer unhas`).
    *   **Histórico Pediátrico**: Texto longo.
*   **Se Prontuário Idoso**:
    *   **Uso de Prótese**: Checkbox list (`Superior Total`, `Superior Parcial`, `Inferior Total`, `Inferior Parcial`, `Fixa`).
    *   **Xerostomia**: Booleano (Sim/Não).
    *   **Grau de Mobilidade Dentária**: Select (`Leve`, `Moderada`, `Severa`, `Não apresenta`).
*   **Se Prontuário Ortodôntico**:
    *   **Tipo de Aparelho**: Select (`Fixo Metálico`, `Fixo Estético`, `Alinhador`, `Ortopédico`).
    *   **Data de Instalação**: Data.
    *   **Previsão de Término**: Data.

### 5.4. Farmácia do Paciente (Aba 2 - Integrado)
Esta seção exibe e detalha os medicamentos que o paciente consome rotineiramente, vinculando-os às suas doenças:
*   **Nome do Medicamento**: Texto curto/Busca rápida no cadastro de medicamentos.
*   **Dosagem**: Texto curto (ex: `500mg`, `5ml`, `1 comprimido`).
*   **Frequência de Uso**: Texto curto (ex: `8h em 8h`, `Uma vez ao dia`).
*   **Indicação Clínico-Paciente**: Texto livre (para qual finalidade ele usa).
*   **Doença Relacionada**: Select vinculado às doenças marcadas no histórico médico do paciente.
*   **Observações**: Texto explicativo.

### 5.5. Exames (Aba 3)
Lista de exames solicitados e recebidos do paciente.
*   **Lista de Checkbox de Tipos de Exames**:
    *   `Radiografia`
    *   `Tomografia`
    *   `Biópsia`
    *   `Fotografia intraoral`
    *   `Exame clínico`
    *   `Outros` (com campo para digitar o nome do exame)
*   **Vínculo com Dente**: Select opcional contendo os dentes da arcada correspondente.
*   **Data da Solicitação**: Data.
*   **Data do Recebimento/Realização**: Data.
*   **Resultado/Laudo**: Texto longo descritivo.
*   **Upload de Anexo de Exame**: Campo drag-and-drop para múltiplos arquivos (PDF, DICOM, JPEG).

### 5.6. Odontograma Interativo (Aba 4)
*   **Visualização Gráfica**: Gráfico interativo (SVG) que renderiza dentes numerados. Permite clique individual em cada dente.
*   **Painel Lateral do Dente (Drawer)**: Abre ao clicar em qualquer dente, contendo:
    *   **Número do Dente**: Exibição visual destacada (ex: `Dente 21`).
    *   **Condições do Dente (Checkboxes)**:
        *   `Cárie mesial`
        *   `Cárie distal`
        *   `Cárie oclusal`
        *   `Cárie cervical`
        *   `Lesão`
        *   `Ausente`
        *   `Incluso`
        *   `Ectópico`
        *   `Tártaro/cálculo`
        *   `Restaurado`
        *   `Escurecido`
    *   **Exames Vinculados a este Dente**: Listagem dos exames e atalho para anexar novos exames específicos para este dente.
    *   **Procedimento Planejado**: Exibe procedimentos planejados na Aba 5 que mencionam este dente.
    *   **Procedimento Realizado**: Exibe o histórico de evoluções (Aba 6) associadas a este dente.
    *   **Upload de Imagens do Dente**: Upload de fotos clínicas aproximadas.
    *   **Observações Localizadas**: Texto livre para anotações rápidas sobre o dente.

### 5.7. Plano de Tratamento (Aba 5)
*   **Procedimento Planejado**: Select vinculado à tabela de procedimentos de configurações.
*   **Dente/Região**: Texto ou Select (pode ser o número do dente ou regiões como "Geral", "Arcada Superior", "Hemiarcada Direita").
*   **Prioridade**: Select (`Baixa`, `Média`, `Alta`, `Urgente`).
*   **Valor Previsto**: Campo financeiro (decimal formatado em BRL).
*   **Data Prevista para Execução**: Data.
*   **Necessita Acompanhamento?**: Booleano (Sim/Não).
*   **Status do Plano**: Select (`Planejado`, `Aprovado`, `Recusado`, `Executado`).
*   **Observações**: Texto.

### 5.8. Evolução Clínica (Aba 6)
*   **Data da Execução**: Data e hora (padrão: data/hora atual, permitida alteração manual sob regras de auditoria).
*   **Procedimento Realizado**: Select vinculado aos procedimentos configurados no sistema ou carregado a partir do Plano de Tratamento (Aba 5).
*   **Dente/Região**: Texto/Select identificando a região.
*   **Descrição da Evolução**: Detalhamento clínico detalhado do procedimento executado (obrigatório).
*   **Profissional Responsável**: Select do profissional (padrão: usuário logado).
*   **Necessidade de Acompanhamento**: Booleano (Sim/Não).
*   **Data Programada de Retorno**: Data (se acompanhamento for Sim).
*   **Anexos da Evolução**: Upload de fotos ou relatórios específicos desse atendimento.

### 5.9. Documentação Clínica (Aba 7)
*   **Tipo de Documento**: Select (`Atestado`, `Receituário`, `Declaração`, `Encaminhamento`, `Solicitação de Exame`, `Termo de Consentimento`, `Orçamento`, `Plano de Tratamento Impresso`).
*   **Modelo Base**: Select com os templates previamente cadastrados nas configurações.
*   **Editor Rich-Text**: Editor de texto interativo contendo tags dinâmicas preenchidas pelo sistema (ex: `{{paciente_nome}}` é substituído pelo nome real). O profissional pode alterar e complementar o texto livremente antes de gerar.
*   **Status do Documento**: `Rascunho`, `Emitido`, `Assinado Digitalmente`.
*   **Exportar**: Botões para `Exportar PDF`, `Imprimir`, `Enviar por WhatsApp/E-mail`.

---

## 6. Regras de Negócio Fundamentais

1.  **Cálculo Automático de Idade e Chaveamento de Interfaces**:
    *   No cadastro/edição do paciente, ao preencher ou modificar o campo `data_nascimento`, o sistema deve calcular a idade atualizada com base na data do servidor.
    *   Se `idade <= 12 anos`, o sistema deve setar o tipo de prontuário inicial como `Infantil` e forçar a renderização do Odontograma Decíduo.
    *   Se `idade > 12 anos`, o sistema seta o prontuário como `Adulto` e renderiza o Odontograma Permanente.
    *   *Exceção*: O cirurgião-dentista pode alterar manualmente o tipo de prontuário para tratar de dentição mista ou casos específicos, porém o sistema registrará logs dessa alteração.
2.  **Mecanismo Inteligente de Alertas e Farmácia (Interações Médicas)**:
    *   Quando uma doença é selecionada no Histórico Médico do paciente (Aba 2), o sistema deve ler imediatamente as configurações de saúde daquela doença e:
        *   Exibir um card persistente no topo do prontuário (Header) com o **Alerta Clínico** e **Grau de Risco** (ex: Risco de Sangramento Alto se paciente tem Hemofilia).
        *   Disparar sugestões de cuidados odontológicos no painel de evolução ou plano de tratamento (ex: "Evitar anestésicos com vasoconstritor").
        *   Mostrar na aba de Farmácia do Paciente os medicamentos sugeridos associados àquela patologia para facilitar a anamnese farmacológica.
3.  **Fluxo Rígido de Tratamento vs. Evolução**:
    *   O **Plano de Tratamento** (Aba 5) representa o *planejado/orçado* e deve preceder logicamente a **Evolução** (Aba 6).
    *   Ao criar uma Evolução, o sistema deve permitir carregar diretamente um item do Plano de Tratamento aprovado. Ao finalizar a evolução deste item, o status do item no Plano de Tratamento correspondente deve ser atualizado automaticamente para `Executado`.
4.  **Assinatura de Documentos e Validação de Responsáveis**:
    *   Para pacientes menores de 12 anos (infantis), o sistema bloqueia a emissão de planos de tratamento, cirurgias e termos de consentimento se não houver um `Responsável Legal` cadastrado e o upload do respectivo termo assinado na aba 1.
5.  **Imutabilidade de Evoluções e Snapshots Históricos**:
    *   Após a finalização do dia ou transcorridas 24 horas do atendimento (regra parametrizável de auditoria), o registro da **Evolução Clínica** torna-se **Somente Leitura** (imutável). Qualquer retificação posterior deve ser feita sob a forma de um "Termo Aditivo" ou "Nova Evolução de Retificação" vinculado à evolução original.
    *   Ao finalizar um atendimento, o sistema salva um snapshot do estado visual das condições do odontograma para que seja possível recuperar o "histórico visual cronológico" da boca do paciente.

---

## 7. Modelagem de Banco de Dados

Abaixo está a especificação das tabelas para o banco de dados relacional.

### Tabelas do Banco de Dados

#### 1. Tabela: `pacientes`
```sql
CREATE TABLE pacientes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL,
    data_nascimento DATE NOT NULL,
    foto_path VARCHAR(500),
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(255),
    tipo_prontuario VARCHAR(50) NOT NULL DEFAULT 'adulto', -- infantil, adulto, idoso, ortodontico
    responsavel_nome VARCHAR(255),
    responsavel_cpf VARCHAR(14),
    responsavel_telefone VARCHAR(20),
    termo_responsavel_path VARCHAR(500),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 2. Tabela: `configuracoes_doencas`
```sql
CREATE TABLE configuracoes_doencas (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL UNIQUE,
    descricao TEXT,
    cuidados_odontologicos TEXT,
    contraindicacoes TEXT,
    alerta_clinico_grau VARCHAR(20) NOT NULL DEFAULT 'baixo', -- baixo, medio, alto, critico
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 3. Tabela: `paciente_doencas`
```sql
CREATE TABLE paciente_doencas (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    doenca_id UUID NOT NULL REFERENCES configuracoes_doencas(id) ON DELETE RESTRICT,
    observacao TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 4. Tabela: `configuracoes_medicamentos`
```sql
CREATE TABLE configuracoes_medicamentos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL UNIQUE,
    principio_ativo VARCHAR(255),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 5. Tabela: `configuracoes_doencas_medicamentos`
```sql
CREATE TABLE configuracoes_doencas_medicamentos (
    doenca_id UUID NOT NULL REFERENCES configuracoes_doencas(id) ON DELETE CASCADE,
    medicamento_id UUID NOT NULL REFERENCES configuracoes_medicamentos(id) ON DELETE CASCADE,
    PRIMARY KEY (doenca_id, medicamento_id)
);
```

#### 6. Tabela: `medicamentos_paciente`
```sql
CREATE TABLE medicamentos_paciente (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    medicamento_id UUID REFERENCES configuracoes_medicamentos(id) ON DELETE SET NULL,
    nome_medicamento VARCHAR(255) NOT NULL,
    dosagem VARCHAR(100) NOT NULL,
    frequencia VARCHAR(100) NOT NULL,
    indicacao VARCHAR(255),
    doenca_relacionada_id UUID REFERENCES configuracoes_doencas(id) ON DELETE SET NULL,
    observacoes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 7. Tabela: `agendamentos`
```sql
CREATE TABLE agendamentos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    profissional_id INT NOT NULL,
    data_hora TIMESTAMP WITH TIME ZONE NOT NULL,
    duracao_minutos INT NOT NULL DEFAULT 30,
    status VARCHAR(50) NOT NULL DEFAULT 'aguardando_confirmacao',
    canal_confirmacao VARCHAR(50),
    observacoes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 8. Tabela: `anamnese`
```sql
CREATE TABLE anamnese (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    queixa_principal TEXT NOT NULL,
    observacoes_clinicas TEXT,
    metadados_especificos JSONB,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 9. Tabela: `configuracoes_condicoes`
```sql
CREATE TABLE configuracoes_condicoes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(100) NOT NULL UNIQUE,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    cor_legenda VARCHAR(7) NOT NULL,
    icone_legenda VARCHAR(100),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 10. Tabela: `odontograma`
```sql
CREATE TABLE odontograma (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    dente_numero INT NOT NULL,
    observacoes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT dente_valido CHECK (
        (dente_numero BETWEEN 11 AND 18) OR 
        (dente_numero BETWEEN 21 AND 28) OR 
        (dente_numero BETWEEN 31 AND 38) OR 
        (dente_numero BETWEEN 41 AND 48) OR
        (dente_numero BETWEEN 51 AND 55) OR 
        (dente_numero BETWEEN 61 AND 65) OR 
        (dente_numero BETWEEN 71 AND 75) OR 
        (dente_numero BETWEEN 81 AND 85)
    )
);
```

#### 11. Tabela: `odontograma_condicoes`
```sql
CREATE TABLE odontograma_condicoes (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    odontograma_id UUID NOT NULL REFERENCES odontograma(id) ON DELETE CASCADE,
    condicao_id UUID NOT NULL REFERENCES configuracoes_condicoes(id) ON DELETE RESTRICT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 12. Tabela: `configuracoes_exames`
```sql
CREATE TABLE configuracoes_exames (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL UNIQUE,
    descricao TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 13. Tabela: `exames`
```sql
CREATE TABLE exames (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    exame_tipo_id UUID NOT NULL REFERENCES configuracoes_exames(id) ON DELETE RESTRICT,
    dente_numero INT,
    data_solicitacao DATE NOT NULL,
    data_realizacao DATE,
    resultado TEXT,
    status VARCHAR(50) NOT NULL DEFAULT 'solicitado',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 14. Tabela: `exames_anexos`
```sql
CREATE TABLE exames_anexos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    exame_id UUID NOT NULL REFERENCES exames(id) ON DELETE CASCADE,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    uploaded_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 15. Tabela: `configuracoes_procedimentos`
```sql
CREATE TABLE configuracoes_procedimentos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL UNIQUE,
    codigo_tuss VARCHAR(50),
    valor_sugerido DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 16. Tabela: `plano_tratamento`
```sql
CREATE TABLE plano_tratamento (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    procedimento_id UUID NOT NULL REFERENCES configuracoes_procedimentos(id) ON DELETE RESTRICT,
    dente_regiao VARCHAR(100),
    prioridade VARCHAR(50) NOT NULL DEFAULT 'media',
    valor_previsto DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    data_prevista DATE,
    necessita_acompanhamento BOOLEAN NOT NULL DEFAULT FALSE,
    status VARCHAR(50) NOT NULL DEFAULT 'planejado', -- planejado, aprovado, recusado, executado
    observacoes TEXT,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 17. Tabela: `evolucao`
```sql
CREATE TABLE evolucao (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    plano_tratamento_id UUID REFERENCES plano_tratamento(id) ON DELETE SET NULL,
    procedimento_id UUID NOT NULL REFERENCES configuracoes_procedimentos(id) ON DELETE RESTRICT,
    dente_regiao VARCHAR(100),
    data TIMESTAMP WITH TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
    descricao_evolucao TEXT NOT NULL,
    profissional_id INT NOT NULL,
    necessidade_acompanhamento BOOLEAN NOT NULL DEFAULT FALSE,
    data_retorno DATE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 18. Tabela: `evolucao_anexos`
```sql
CREATE TABLE evolucao_anexos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    evolucao_id UUID NOT NULL REFERENCES evolucao(id) ON DELETE CASCADE,
    file_path VARCHAR(500) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 19. Tabela: `configuracoes_documentos`
```sql
CREATE TABLE configuracoes_documentos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nome VARCHAR(255) NOT NULL,
    tipo VARCHAR(50) NOT NULL,
    template_html TEXT NOT NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

#### 20. Tabela: `documentos`
```sql
CREATE TABLE documentos (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    paciente_id UUID NOT NULL REFERENCES pacientes(id) ON DELETE CASCADE,
    documento_tipo_id UUID NOT NULL REFERENCES configuracoes_documentos(id) ON DELETE RESTRICT,
    conteudo_gerado TEXT NOT NULL,
    profissional_id INT NOT NULL,
    pdf_path VARCHAR(500),
    status VARCHAR(50) NOT NULL DEFAULT 'rascunho',
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);
```

---

## 8. Sugestão de UX/UI (Experiência e Interface)

A interface deve ser premium, visualmente limpa (reduzindo fadiga do dentista) e responsiva para tablets e desktops.

### Paleta de Cores e Estética
*   **Tema Principal**: Modo Claro / Modo Escuro integrados.
    *   **Base Claro**: Fundo `#F8FAFC` (Slate 50), Cards em `#FFFFFF`, Texto principal em `#0F172A` (Slate 900).
    *   **Base Escuro**: Fundo `#0F172A`, Cards em `#1E293B` (Slate 800), Texto em `#F8FAFC`.
*   **Acentos e Status**:
    *   **Destaques de Ação (CTAs)**: Azul Royal Muted (`#2563EB`) ou Verde Clínico (`#0D9488`).
    *   **Alertas Críticos / Risco Alto**: Vermelho Vivo Clínico (`#EF4444`).
    *   **Informações/Alertas Moderados**: Laranja Coral (`#F97316`).
*   **Legenda Visual do Odontograma**:
    *   Utilizar padrões universais e hachuras, ou preenchimentos vetoriais semitransparentes sobre o desenho do dente (SVG):
        *   **Cárie (qualquer face)**: Contorno/preenchimento Vermelho (`#EF4444`).
        *   **Ausente / Extraído**: X (ícone de remoção) cinza-escuro sobre o dente (`#64748B`).
        *   **Restaurado**: Preenchimento Azul Claro Semitransparente (`#3B82F6`).
        *   **Incluso / Ectópico**: Seta indicando direção ou contorno tracejado Amarelo (`#EAB308`).
        *   **Lesão**: Círculo vermelho pulsante na raiz do dente.
        *   **Escurecido**: Tons de Cinza/Marrom escuros no preenchimento total.

### Interatividade no Odontograma
*   O odontograma deve consistir em um componente SVG interativo.
*   Cada dente é um botão ou elemento manipulável. Ao passar o mouse (Hover), o dente deve brilhar ligeiramente.
*   Ao clicar, abre-se um **Drawer lateral (Painel Deslizante)** da direita para a esquerda, mantendo o odontograma visível à esquerda. Isso evita a perda de contexto que ocorreria com um modal centralizado tradicional.
*   Legenda visual deve ser fixada na parte inferior ou superior do Odontograma como um guia rápido, com atalho para a edição das condições nas configurações.

---

## 9. Lista de Tarefas para o Programador (WBS)

Abaixo está o cronograma lógico sugerido para o desenvolvimento do sistema, focado em dependências técnicas:

### Milestone 1: Modelagem e Banco de Dados (Backend Core)
- [x] Executar migrations para todas as 20 tabelas descritas na especificação.
- [x] Configurar relacionamentos (HasMany, BelongsTo, BelongsToMany) e validações nos Models.
- [x] Implementar seeds básicos com doenças comuns, medicamentos principais, exames e procedimentos padrão da tabela TUSS.
- [x] Configurar logs de auditoria no banco para rastrear acessos às tabelas clínicas (LGPD).

### Milestone 2: Cadastros Base e Painel de Configurações
- [x] Desenvolver APIs e interfaces CRUD para o painel administrativo:
  - [x] CRUD de Doenças e mapeamento de alertas clínicos.
  - [x] CRUD de Medicamentos.
  - [x] CRUD de Exames e Procedimentos.
  - [x] CRUD de Modelos de Documentos com editor rich-text.
- [x] Criar a tela de cadastro do paciente com foto (suporte a upload de arquivo e captura por webcam).
- [x] Implementar regra do cálculo automático da idade no backend e frontend no momento da alteração de nascimento.

### Milestone 3: Agendamento & Confirmação Automática
- [x] Desenvolver calendário de agendamento clínico (visualização Dia, Semana, Mês).
- [x] Criar fluxo de alteração de status do agendamento (Aguardando, Confirmado, Cancelado, etc.).
- [x] Implementar serviço de envio de e-mail/SMS/WhatsApp de confirmação (utilizando filas para processamento em segundo plano).
- [x] Criar página pública simplificada para o paciente clicar em "Confirmar" ou "Reagendar" o compromisso.

### Milestone 4: Anamnese Inteligente e Integrações Clínicas
- [x] Implementar aba de Anamnese com dropdown multiselect de Doenças integrando ao banco de dados.
- [x] Implementar seção de Farmácia do Paciente relacionada com as Doenças selecionadas.
- [x] Criar gatilho em tempo real: ao selecionar uma doença na anamnese, o frontend consome a API de detalhes e exibe banners em destaque com cuidados, alertas clínicos e medicamentos sugeridos.
- [x] Implementar campos condicionais para prontuários de Idoso, Infantil e Ortodôntico.

### Milestone 5: Odontograma e Exames
- [ ] Criar o componente SVG interativo de odontograma (com suporte a alternância dinâmica entre Dentição Decídua e Dentição Permanente).
- [ ] Implementar o Drawer lateral de detalhes do dente.
- [ ] Desenvolver a lógica de salvar as condições do dente associando à tabela pivô de condições.
- [ ] Criar a renderização visual dinâmica dos dentes baseada em suas condições salvas (cores e ícones do SVG).
- [ ] Desenvolver a aba de Exames (checklist, upload de arquivos e possibilidade de amarrar o exame a um dente).

### Milestone 6: Plano de Tratamento e Evolução
- [ ] Desenvolver interface de cadastro do Plano de Tratamento (Procedimentos, valores, prioridades e acompanhamento).
- [ ] Desenvolver interface da Evolução Clínica.
- [ ] Criar lógica de preenchimento automático da Evolução a partir de itens selecionados no Plano de Tratamento.
- [ ] Implementar trigger de atualização de status do plano de tratamento (`Aprovado` -> `Executado`) ao finalizar a evolução correspondente.
- [ ] Desenvolver regra de segurança de imutabilidade: impedir edição de evoluções com mais de 24 horas de criação.

### Milestone 7: Emissão de Documentos e Financeiro
- [ ] Desenvolver engine de substituição de variáveis dinâmicas em templates HTML.
- [ ] Criar o editor de documentos integrado para o dentista alterar o texto do documento final antes da emissão.
- [ ] Integrar biblioteca de geração de PDF no backend para exportação de documentos.
- [ ] Implementar controle básico financeiro de recebimento dos planos de tratamento.

---

## 10. Checklist Final de Implementação (Homologação)

Antes de mover a funcionalidade para o ambiente de produção, certifique-se de validar todos os itens abaixo:

### Funcionalidades Clínicas
- [ ] O sistema altera automaticamente a interface para prontuário infantil quando o paciente tem menos de 12 anos?
- [ ] Ao marcar "Hipertensão" ou "Diabetes" no histórico médico do paciente, os alertas vermelhos e recomendações clínicas são exibidos de forma clara e imediata no topo do prontuário?
- [ ] O Odontograma altera corretamente entre dentes de leite (decíduos) e dentes permanentes?
- [ ] As cores do dente no odontograma refletem com precisão as condições marcadas no painel lateral do dente?
- [ ] É possível anexar uma imagem diretamente de dentro do drawer do dente selecionado e visualizar essa imagem nos anexos gerais do paciente?

### Fluxo e Processos
- [ ] O fluxo de agendamento dispara corretamente a notificação externa e atualiza o status para "Confirmado" ao simular a resposta do paciente?
- [ ] O plano de tratamento gerado exibe os valores corretos e atualiza o status para `Executado` assim que a evolução correspondente é assinada?
- [ ] É possível imprimir e gerar PDF formatado de um atestado ou receita gerada?

### Segurança, Privacidade e Performance
- [ ] **LGPD (Segurança de Dados)**: O acesso ao prontuário clínico e dados financeiros é restrito por perfis de usuário?
- [ ] **Imutabilidade**: O sistema bloqueia com sucesso tentativas de alteração em evoluções clínicas que tenham mais de 24 horas?
- [ ] Os logs de auditoria registram quem acessou ou editou o prontuário de cada paciente?
- [ ] Os uploads de arquivos limitam o tamanho (ex: max 15MB) e os tipos aceitos (PDF, JPG, PNG, DICOM)?
- [ ] A navegação entre as 9 abas do prontuário é rápida (Lazy Loading)?
