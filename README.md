# KONDA — Sistema de Gestão de Ocorrências Públicas

Plataforma web para gestão e acompanhamento de ocorrências públicas em Angola (foco inicial: província de Luanda).

## Stack

- Laravel 11 · PHP 8.3 · MySQL 8.0 · Blade + Tailwind CSS · Alpine.js
- Eloquent ORM · Sanctum · Policies/Gates · Queues · Notifications
- Leaflet.js (OpenStreetMap) com clustering e heatmap · Chart.js · Vite
- barryvdh/laravel-dompdf (PDF) · maatwebsite/excel (CSV/Excel)

## Requisitos

- PHP 8.2+ · Composer · Node.js 18+ · MySQL 8.0
- Extensões PHP: pdo_mysql, mbstring, openssl, tokenizer, fileinfo, bcmath

## Instalação

```bash
git clone https://github.com/Renatomalebo10/Konda.git
cd Konda
composer install
cp .env.example .env    # ajuste DB_*, APP_URL
php artisan key:generate
php artisan migrate:fresh --seed
npm install && npm run build
php artisan storage:link
```

### .env (exemplo)

```
APP_NAME=KONDA
APP_URL=http://localhost:8000
APP_TIMEZONE=Africa/Luanda
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=konda
DB_USERNAME=konda
DB_PASSWORD=konda
```

## Executar

```bash
php artisan serve          # http://localhost:8000
```

## Credenciais demo (seed)

| Email | Senha | Papel |
|-------|-------|-------|
| `ministro@konda.ao` | `ministro123` | Super Administrador (Ministro de Luanda) — dashboard geral |
| `admin@konda.ao` | `admin123` | Super Administrador |
| `joao@konda.ao` | `password` | Administrador |
| `maria@konda.ao` | `password` | Administrador |
| `pedro@konda.ao` | `password` | Operador |
| `ana@konda.ao` | `password` | Operador |
| `carlos@konda.ao` | `password` | Supervisor |
| `operador.elisal@konda.ao` | `elisal123` | Operador — ELISAL |
| `operador.bombeiros@konda.ao` | `bombeiros123` | Operador — Proteção Civil e Bombeiros |
| `operador.policia@konda.ao` | `policia123` | Operador — Polícia Nacional |

## Estrutura do banco (principais entidades)

- **Papéis / Permissões** — RBAC com 4 perfis: super_administrador, administrador, operador, supervisor, cidadão
- **Localizações** — Província → Município → Bairro ( dados de Luanda no seed )
- **Categorias** — com ícone emoji e prioridade padrão
- **Ocorrências** — protocolo único `KON-YYYYMMDD-NNNNN`, workflow de 6 estados, histórico, anexos, auditoria
- **Entidades / Serviços** — organizações responsáveis pelo atendimento, com geolocalização
- **Atribuições** — vinculação de ocorrência → entidade/serviço + operador responsável
- **Notificações** — in-app, automáticas a cada mudança de estado
- **Avaliações** — pós-resolução (1 a 5 estrelas)
- **Auditoria** — registo de ações (criar/editar/excluir/alterar_estado) com IP e user-agent
- **Configurações** — nome do sistema, limites, contactos

## Fluxo de estados de uma ocorrência

```
pendente → em_analise → validada → encaminhada → em_atendimento → resolvida
                                          ↘ rejeitada / cancelada
```

Regras:
- Ao ser resolvida, regista `resolvido_em`; ao ser validada, regista `validado_em`.
- Cada mudança de estado gera registo em `ocorrencia_historico`, `auditoria` e notificações automáticas.
- Operações de "desativar" são usadas em vez de eliminção física para registros importantes.

## Mapa

- Aba **Mapa** (`/admin/mapa`) mostra ocorrências no Leaflet com clustering e heatmap.
- Filtros por categoria, prioridade, estado e bairro.
- Ocorrências e entidades podem ser ligados/desligados no mapa.
- Dados via API `/admin/mapa/dados` (parâmetros: `categoria_id`, `prioridade`, `status`, `bairro_id`, `bbox`).

## API REST (preparada para Flutter mobile)

Prefixo: `/api/v1` · Autenticação: Bearer Token (Sanctum)

| Rota | Método | Descrição |
|------|--------|-----------|
| `/auth/login` | POST | Login (email, password) |
| `/auth/logout` | POST | Logout |
| `/ocorrencias` | GET/POST | Listar / criar ocorrências |
| `/ocorrencias/{id}` | GET/PUT/PATCH | Detalhes / atualizar / alterar estado |
| `/ocorrencias/{id}/confirmacoes` | POST | Submeter confirmação de ocorrência |
| `/ocorrencias/{id}/historico` | GET | Histórico de estados |
| `/ocorrencias/{id}/anexos` | POST | Upload de anexo |
| `/mapa/dados` | GET | Dados geolocalizados (bbox, filtros) |

## Ferramentas de relatório

- `/admin/relatorios` — filtros, gráficos, tabela de ocorrências.
- Exportar **CSV** ou **PDF** (via DomPDF).
- Filtros: período, município, categoria, prioridade, estado.

## Deploy

Apoia Laravel Jets ou breeze (login UI). Para produção:
```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

## Licença

Projeto privado — © KONDA 2026
