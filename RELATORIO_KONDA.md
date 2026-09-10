# KONDA — Sistema de Gestão de Ocorrências Urbanas

## Relatório Técnico do Trabalho de Conclusão de Curso

---

## 1. Introdução e Objetivo

O **KONDA** é um sistema web desenvolvido do zero para a **gestão de ocorrências urbanas**, criado para o contexto angolano (com foco na província de **Luanda**). O sistema permite registar, validar, encaminhar, acompanhar e resolver ocorrências como incêndios, inundações, acumulações de lixo, esgotos entupidos, roubos, vandalismo, entre outras — conectando a população e os serviços municipais de resposta (Bombeiros, ELISAL, Polícia Nacional).

Este relatório documenta **todo o processo de desenvolvimento**, desde a criação do projeto até à sua implementação e testes, incluindo as decisões técnicas, a arquitetura, o modelo de dados, as funcionalidades e as melhorias feitas ao longo das revisões.

---

## 2. Tecnologias Utilizadas

| Camada | Tecnologia | Versão |
|---|---|---|
| Linguagem | PHP | ≥ 8.2 |
| Framework backend | Laravel | 11.31 |
| Frontend | Tailwind CSS + Alpine.js | 3.4 / 3.17 |
| Mapas interativos | Leaflet + Leaflet.heat + MarkerCluster | 1.9 / 0.2 / 1.5 |
| Gráficos | Chart.js | 4.5 |
| Exportação Excel | maatwebsite/excel | 1.1 |
| PDF | barryvdh/laravel-dompdf | 3.1 |
| Autenticação de API | Laravel Sanctum | 4.3 |
| Build de assets | Vite | 6.0 |
| Autenticação | Sessão própria (Breeze integrado na base) | 2.4 |
| Testes | PHPUnit | 11.5 |
| Base de dados | MySQL (produção) / SQLite (testes) | — |

O frontend é montado com **Blade** (templates servidor) e **componentes Alpine.js** para interatividade (mapa, filtros, menus). Os assets são compilados com **Vite**.

---

## 3. Arquitetura do Sistema

O sistema segue o padrão **MVC (Model-View-Controller)** do Laravel, com uma área administrativa protegida por autenticação. A estrutura principal é:

```
app/
  Http/Controllers/Admin/   ← Controladores da área administrativa
  Http/Middleware/          ← AdminAuth, CheckPermission
  Models/                   ← Eloquent ORM (18 modelos)
  Policies/                 ← OcorrenciaPolicy
  Providers/                ← AppServiceProvider (gates de permissão)
bootstrap/app.php           ← Registro do middleware
database/
  migrations/               ← 28 migrações (estrutura da BD)
  seeders/                  ← 5 seeders (dados de arranque)
resources/views/admin/      ← Views Blade da área administrativa
routes/web.php              ← 82 rotas da aplicação
tests/                      ← Testes de funcionalidade (PHPUnit)
```

### 3.1 Roteamento

Toda a aplicação está no prefixo `/admin`, com:

- **Rotas públicas**: login (`GET/POST /admin/login`, com limitador de tentativas `throttle:5,1`).
- **Rotas protegidas**: por trás do middleware `admin.auth` (verifica sessão e estado do utilizador).
- **Permissões**: rotas de gestão protegidas pelo middleware `permission:nome_da_permissao`, que consulta o papel do utilizador autenticado.

### 3.2 Controlo de Acesso (Autenticação e Autorização)

- **Autenticação**: sessão própria (`AuthController`); login com `email` e `password`; bloqueio de utilizadores com estado diferente de `ativo`.
- **Papéis** (`papeis`): foram **simplificados a dois** após revisão —
  - `administrador` — acesso total, gestão de utilizadores, categorias, entidades, serviços, configurações, visualização de auditoria e relatórios.
  - `operador_entidade` — operador ligado a uma entidade: valida, encaminha, aceita e resolve ocorrências da sua entidade, e vê relatórios.
- **Permissões** (14): `visualizar_dashboard`, `visualizar_mapa`, `visualizar_ocorrencias`, `gestao_ocorrencias`, `validar_ocorrencias`, `encaminhar_ocorrencias`, `atender_ocorrencias`, `gestao_categorias`, `gestao_usuarios`, `gestao_entidades`, `gestao_localizacoes`, `visualizar_relatorios`, `visualizar_auditoria`, `gestao_configuracoes`.
- **Gates** definidos no `AppServiceProvider` mapeiam as permissões (ex.: `gerir-configuracoes`, `visualizar-auditoria`).
- **Policies**: `OcorrenciaPolicy` restringe operações sobre ocorrências.

### 3.3 Alterações recentes no controlo de acesso

- O formulário de utilizadores passou a permitir selecionar **apenas o papel `operador_entidade`**; quando o utilizador editado é administrador, o seu papel mantém-se e o campo aparece bloqueado (o admin não se consegue "despromover" enganosamente).
- Papéis antigos (`operador`, `supervisor`, `super_administrador`) foram **eliminados** do sistema e os utilizadores migrados para os dois papéis atuais.
- O **painel de Papéis e Permissões** foi removido da interface (o mecanismo interno mantém-se funcional), pois a gestão ficou concentrada no administrador e simplificada.

---

## 4. Modelo de Dados (Base de Dados)

A base de dados é criada por **28 migrações**. Segue a descrição das tabelas principais:

| Tabela | Propósito |
|---|---|
| `users` | Utilizadores do sistema (nome, email, telefone, password, papel, entidade, estado) |
| `papeis`, `permissoes`, `papel_permissao` | Papéis, permissões e respetiva ligação N:N |
| `provincias`, `municipios`, `bairros` | Hierarquia de localização geográfica (Luanda + outras províncias) |
| `categorias` | Tipos de ocorrência (13 categorias relevantes para Angola) |
| `ocorrencias` | Ocorrências registadas com protocolo, categoria, localização, coordenadas, prioridade, confiança e estado |
| `ocorrencia_anexos` | Ficheiros/fotos anexados a ocorrências |
| `confirmacoes` | Confirmações de cidadãos sobre ocorrências |
| `ocorrencia_historico` | Histórico de mudanças de estado de cada ocorrência |
| `entidades` | Entidades de resposta (Bombeiros, ELISAL, Polícia) com localização e contactos |
| `servicos` | Serviços/linhas das entidades (ex.: 110, 112, 115, 118) |
| `atribuicoes` | Registo de encaminhamento de ocorrências a entidades/serviços |
| `notificacoes` | Notificações internas aos utilizadores (com link e data de leitura) |
| `avaliacoes` | Avaliação da resolução das ocorrências |
| `auditoria` | Registo de ações dos utilizadores (quem fez o quê e quando) |
| `configuracoes` | Parâmetros do sistema (nome, contactos, prazos por prioridade, paginação, limite de anexos) |

### 4.1 Estados da Ocorrência

O modelo `Ocorrencia` define os seguintes estados:

| Estado | Descrição |
|---|---|
| Pendente | Registada, aguarda validação |
| Em análise | Em avaliação pelos operadores |
| Validada | Confirmada e pronta para encaminhamento |
| Encaminhada | Atribuída a uma entidade/serviço |
| Em atendimento | A entidade aceitou e está a atender |
| Resolvida | Atendida e resolvida |
| Rejeitada | Não considerada uma ocorrência válida |
| Cancelada | Cancelada pelo sistema/operador |

Tipos com suporte no código:
- `ATIVAS` — estados considerados em aberto (pendente a em atendimento).
- `EM_ATENDIMENTO` — encaminhada e em atendimento.

### 4.2 Prioridade e Confiança

- **Prioridade** (4 níveis): `critica`, `alta`, `media`, `baixa` — cada uma tem um **prazo de resposta configurável** (por defeito: 24h, 48h, 72h, 120h).
- **Confiança** (4 níveis): `baixa`, `media`, `alta`, `confirmada`.

---

## 5. Funcionalidades Implementadas

### 5.1 Autenticação e Sessão
- Login e logout na área administrativa.
- Bloqueio de sessão para utilizadores inativos.
- Proteção contra força bruta (5 tentativas por minuto).

### 5.2 Dashboard
- Estatísticas gerais: total de ocorrências, ativas, pendentes, em atendimento, resolvidas e taxa de resolução.
- Tempo médio de resolução e ocorrências em atraso (**+48h sem resposta**).
- Gráficos dinâmicos (Chart.js): ocorrências por estado, por prioridade, evolução temporal e por categoria.
- **Desempenho das entidades**: por cada entidade mostra ocorrências em aberto, em atraso, estado atual ("Atendendo" / "Operacional") e ligação para a gestão.
- Uso de medidor de atraso com cores (verde/âmbar/vermelho) conforme o prazo da prioridade.

### 5.3 Ocorrências
- Listagem paginada com filtros por estado, prioridade, categoria, município/bairro e pesquisa de texto.
- **Página de detalhe**: protocolo, categoria, localização completa, coordenadas, anexos, histórico de estados, atribuições e ações consoante a permissão.
- **Edição** de ocorrências (descrição, localização, prioridade, confiança).
- **Validação** (marca como validada), **encaminhamento** para entidade/serviço com observação.
- **Aceitar atendimento**, **registar atualização/observação** e **resolver** a ocorrência (regista data de resolução).
- **Anexos** (fotografias/documentos) às ocorrências.
- **Geração de PDF** individual da ocorrência (Dompdf).
- **Protocolo automático** no formato `KON-AAAAMMDD-NNNNN`.
- **Prazo de resposta** calculado pelas configurações; deteção de `prazoAtingido` para escalar a ocorrência.
- **Alterações de estado** registadas automaticamente no histórico (`ocorrencia_historico`).
- **Notificações** internas criadas aquando de validação, encaminhamento e resolução.
- **Política de acesso**: operadores só veem/acção sobre ocorrências da sua entidade; admins veem tudo.

### 5.4 Mapa Interativo
- Mapa central de Luanda (Leaflet) com **marcadores coloridos por prioridade** das ocorrências ativas.
- **Calor (heatmap)** das ocorrências confirmadas.
- Base cartográfica variável: **Satélite** (esri World Imagery), Ruas, Híbrido e Terreno.
- Filtros por estado e pesquisa de bairros/categorias.
- Popups com protocolo, categoria, endereço e prioridade; clique abre a ocorrência.
- Opção de "Rastrear" motocicletas/viaturas (interativo de demonstração) e botão de localização.
- Decisão de revisão: **as entidades deixaram de ser desenhadas no mapa** (bolas azuis), mantendo-o focado nas ocorrências.

### 5.5 Gestão de Entidades e Serviços
- CRUD de entidades (nome, tipo, contactos, morada, coordenadas).
- CRUD de serviços de cada entidade (nome, telefone, descrição, estado).
- **Desativação/Ativação** de entidades (em vez de eliminação, preservando o histórico).
- **Indicadores de monitorização** na listagem: ocorrências recebidas, resolvidas (%, com cor), em aberto e tempo médio de resposta — para a coordenação avaliar o desempenho de cada entidade.
- Registo de ação na auditoria ao ativar/desativar.

### 5.6 Gestão de Categorias
- CRUD de categorias com prioridade padrão e ícone.
- **Categorias revistas para o contexto angolano** (13, alinhadas aos serviços de Luanda — ver secção 5.7).
- As categorias são usadas em filtros e badges em toda a aplicação.

### 5.7 Categorias de Ocorrências (revisadas)

Após análise, o sistema ficou com as seguintes **13 categorias**, relevantes para a realidade urbana angolana:

| Categoria | Prioridade padrão |
|---|---|
| Incêndio | crítica |
| Inundação / alagamento | crítica |
| Desabamento / estrutura em risco | crítica |
| Acidente de viação com feridos | crítica |
| Resgate / pessoa em perigo | crítica |
| Roubo / assalto ou furto em curso | crítica |
| Lixo não recolhido / acumulado | baixa |
| Esgoto entupido / a céu aberto | alta |
| Água parada | alta |
| Poluição de rio ou canal | média |
| Vandalismo / danos à via pública | média |
| Abandono de animal na via | média |
| Outros | média |

### 5.8 Gestão de Utilizadores
- CRUD de utilizadores: nome, email, telefone, papel e entidade.
- **Ativação/Desativação** de utilizadores (em vez de eliminar, preservando auditoria).
- O papel passou a estar **restrito a `operador_entidade`** no formulário (ver 3.3).
- Operadores de entidade aparecem ligados à respetiva entidade e só gerem o âmbito dela.

### 5.9 Relatórios
- **Relatórios gerais**: filtros por período, estado, prioridade, categoria e entidade.
- **Exportação Excel** (maatwebsite) das ocorrências filtradas.
- **Relatório PDF por ocorrência** individual com todos os detalhes e histórico.
- Acesso protegido pela permissão `visualizar_relatorios` (admin e operadores de entidade).

### 5.10 Notificações
- Notificações internas por utilizador, com título, mensagem, link para a ocorrência e data de leitura.
- **Sino no menu** com contador de não lidas.
- Página de notificações para listar/marcar como lida.
- Clicar numa notificação abre a ocorrência associada e marca como lida.
- Coberto por teste automático (ver secção 8).

### 5.11 Auditoria
- Registo automático de ações: login, criação/edição/eliminação, mudanças de estado, encaminhamentos e ativação/desativação.
- Página de consulta com pesquisa por ação, utilizador, recurso e intervalo de datas.
- Acesso restrito à permissão `visualizar_auditoria` (administrador).

### 5.12 Configurações
- Página protegida (`gestao_configuracoes`) para editar:
  - Nome do sistema, email, telefone e endereço de contacto.
  - Limite de anexos (MB) e paginação padrão.
  - **Prazos por prioridade**: crítica, alta, média, baixa (em horas).
- Valores guardados na tabela `configuracoes` e lidos com fallback de valores padrão.

---

## 6. Dados de Arranque (Seeders)

O `DatabaseSeeder` popula a aplicação na primeira execução:

1. **PapeisPermissoesSeeder** — cria os 2 papéis e as 14 permissões.
2. **LocalizacoesSeeder** — província de Luanda com 6 municípios (Luanda, Cazenga, Viana, Belas, Cacuaco, Talatona) e os respetivos bairros, mais as restantes províncias de Angola.
3. **CategoriasSeeder** — as 13 categorias acima com prioridade padrão.
4. **EntidadesSeeder** — 3 entidades de resposta:
   - **Serviço de Proteção Civil e Bombeiros** (Combate a incêndios – 115; Resgate e salvamento – 115).
   - **ELISAL — Limpeza e Saneamento** (Recolha de lixo – 118; Limpeza de vias – 118).
   - **Polícia Nacional de Angola** (Emergência 110; Trânsito BTR – 112).
5. **Utilizadores de demonstração**:
   - `admin@konda.ao` / `admin123` (administrador).
   - `ministro@konda.ao` / `ministro123` (administrador).
   - Operadores de entidade: `operador.elisal@konda.ao` (elisal123), `operador.bombeiros@konda.ao` (bombeiros123), `operador.policia@konda.ao` (policia123).
6. **Ocorrências de demonstração** — 10 ocorrências realistas em bairros de Luanda, com prioridades/estados variados, histórico coerente e atribuições a entidades.

---

## 7. Segurança

- **Autenticação** por sessão com password hasheada (bcrypt).
- **Middleware `admin.auth`** para todas as rotas administrativas.
- **Middleware `permission:*`** nas rotas sensíveis; **gates** e **policy** para autorização fina.
- **Proteção CSRF** nativa do Laravel em todos os formulários.
- **Blade escaped** (`{{ }}`) contra XSS.
- **Rate limiting** no login (5 tentativas/minuto).
- **Registo de auditoria** para rastreabilidade.
- Bloqueio de utilizadores desativados (`estado != ativo`).

---

## 8. Testes Automatizados

O projeto conta com **16 testes de funcionalidade (103 asserções)** aprovados, cobrindo o fluxo completo:

`tests/Feature/FuncionalTest.php`
- `test_dashboard_carregua` — dashboard carrega corretamente.
- `test_mapa_carregua` — página e API de dados do mapa funcionam (sem entidades no mapa).
- `test_relatorio_pdf_por_ocorrencia` — gera o PDF individual.
- `test_todas_as_paginas_admin_funcionam` — varrimento de todas as páginas administrativas (200 OK).
- `test_criar_editar_eliminar_categoria` — CRUD de categorias.
- `test_criar_editar_usuario` — CRUD de utilizadores.
- `test_criar_editar_entidade_e_servico` — CRUD de entidades e serviços.
- `test_workflow_ocorrencia` — ciclo completo: criar → validar → encaminhar → resolver.
- `test_configuracoes_update` — atualização de configurações com persistência.
- `test_sino_de_notificacao_mostra_e_marca_como_lida` — sino, listagem e marcação de notificações.

`tests/Feature/EncaminhamentoEntidadeTest.php`
- `test_operador_entidade_so_ve_ocorrencias_da_sua_entidade` — isolamento por entidade.
- `test_fluxo_aceitar_resolver_e_atualizar` — aceite, resolução e atualizações.
- `test_operador_entidade_pode_encaminhar` — reencaminhamento do operador.
- `test_aceitar_so_permitido_na_propria_entidade` — não aceita ocorrências de outras entidades.

Os testes usam **SQLite em memória** com `RefreshDatabase`, evitando dependência de MySQL e permitindo execução rápida.

---

## 9. Como Executar o Sistema

```bash
# 1. Instalar dependências PHP e JS
composer install
npm install

# 2. Configurar o ambiente (.env com ligação à BD)
cp .env.example .env
php artisan key:generate

# 3. Criar e popular a base de dados
php artisan migrate --seed

# 4. Compilar os assets
npm run build          # para produção
# npm run dev          # para desenvolvimento (HMR)

# 5. Iniciar o servidor
php artisan serve
# Aceder em http://localhost:8000/admin
```

**Acesso de demonstração**: `admin@konda.ao` / `admin123` (administrador) ou `operador.bombeiros@konda.ao` / `bombeiros123` (operador de entidade).

---

## 10. Decisões de Desenvolvimento e Revisões

Registo das principais decisões tomadas ao longo do desenvolvimento (relevantes para a defesa):

1. **Simplificação de papéis**: de 4 papéis iniciais para 2 (`administrador` e `operador_entidade`), com migração automática de utilizadores existentes.
2. **Remoção do painel de Papéis/Permissões** da interface — mantendo o mecanismo interno — para reduzir a complexidade de gestão.
3. **Criação de ocorrências desativada no painel**: a decisão foi que **ninguém cria ocorrências no painel** (botão, rotas e página removidas; `create()` da policy devolve `false`), deixando esse caminho reservado a um futuro portal do cidadão.
4. **Categorias contextualizadas a Angola**: ajustadas às necessidades reais (limpeza, saneamento, emergência) e alinhadas às respetivas entidades.
5. **Mapa focado nas ocorrências**: remoção das entidades do mapa; manutenção de vários tipos de base cartográfica.
6. **Entidades nunca são eliminadas**: apenas **desativadas/ativadas**, preservando histórico e integridade.
7. **Indicadores de desempenho por entidade** adicionados à listagem e ao dashboard, com cálculo do tempo médio de resposta.
8. **Prazos configuráveis por prioridade**, com lógica de ocorrências em atraso (> prazos) para escalamento.
9. **Notificações internas** como meio de comunicação dentro da equipa (sino, lista, marcação como lida).
10. **Auditoria e histórico** completos para rastreabilidade total das ações e de cada transição de estado.
11. **Sem envio real de email/SMS**: as notificações são internas à aplicação (o sistema está pronto para integrar notificações externas no futuro).
12. **Asset estático vs dados dinâmicos**: a aplicação devia puxar do banco todo o conteúdo gerido (ocorrências, categorias, entidades, utilizadores, notificações, configurações, auditoria); são estáticos apenas o layout/base do mapa (que vem de servidores externos de mapas), os textos de interface e o logótipo.

---

## 11. Estrutura de Testes e Verificação Final

- Comando de execução completa:
  ```bash
  php artisan test
  ```
- Resultado final registado neste relatório: **16 testes passaram (103 asserções)** — incluindo o teste do sino de notificações adicionado na reta final.
- O build de produção dos assets (`npm run build`) termina sem erros.

---

## 12. Conclusão

O **KONDA** cobre, de ponta a ponta, o ciclo de vida de uma ocorrência urbana: registo, validação, encaminhamento às entidades certas, acompanhamento com prazos, resolução, avaliação e relatório. A simplificação proposta (dois papéis, categorias contextuais, criação de ocorrências fora do painel, monitorização por entidade e indicadores de desempenho) torna o sistema **alinhado à realidade operacional de Luanda** e mais fácil de gerir pelos serviços municipais.

O projeto está **funcional, testado automaticamente e documentado**, pronto para ser apresentado como trabalho de conclusão de curso.