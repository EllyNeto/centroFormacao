# Relatório Técnico de Alterações, Dificuldades e Plano Semanal — Academia (Centro de Formação)

- **Projecto:** Sistema de Gestão de Centro de Formação (**Academia**)
- **Stack:** Laravel 13 (`^13.17`) · PHP 8.4/8.5 · MySQL · Bootstrap 5 / Select2 / Chart.js · PHPUnit
- **Branch actual:** `eneto01` (baseado no commit `07f80c0`)
- **Data do relatório:** 24 de Novembro de 2026
- **Estado dos testes:** **91/91 testes aprovados** (PHPUnit com migrations frescas) · Laravel Pint sem erros

---

## 1. Resumo das Alterações Realizadas

### 1.1 Módulos Funcionais Implementados / Evoluídos
1. **Pagamentos, Facturas A4 e Sincronização Financeira–Académica**
   - Criação da tabela `payments`, modelo `Payment`, controller `paymentController` e serviço transaccional `PaymentEnrollmentSyncService`.
   - Emissão de factura oficial A4 pronta para impressão (`payment.invoice`) sem dependências externas de CDN.
   - Confirmação de pagamento gera automaticamente o número oficial de estudante (`student_number`, formato `EST-AAAA-NNNN`) e grava `confirmed_at` na matrícula correspondente.
   - Bloqueio de eliminação de pagamentos já confirmados e cálculo automático de indicadores financeiros no painel e listagem.

2. **Relatório de Adesão aos Cursos e Exportação de Pautas**
   - Novo módulo `ReportController` com painel analítico (`Adesão aos Cursos`), gráficos interactivos (`report-charts.js`) e versão de impressão A4 (`course-adoption/print.blade.php`).
   - Impressão de pauta oficial da turma (`room.printStudents`) e exportação da lista de formandos em CSV (`room.exportStudents`).

3. **Autenticação, Pedido de Acesso Restrito e Gestão Interna de Utilizadores**
   - Autenticação por sessão Laravel (`GET/POST /login`, `POST /logout`) com protecção contra força bruta (`throttle:login`).
   - Remoção do auto-registo público (`/registar` e `/register` devolvem `404`).
   - Fluxo de solicitação de acesso ao administrador (`GET/POST /solicitar-acesso`) com tabela `access_requests`, modelo `AccessRequest`, `StoreAccessRequestRequest` e rate limiting (`throttle:access-request`).
   - Módulo interno **Utilizadores** (`UserController`): listagem, criação, edição, eliminação, aprovação directa a partir de pedidos pendentes e rejeição de pedidos.

4. **Controlo de Acesso por Níveis (RBAC)**
   - Três níveis definidos no utilizador (`users.role`):
     - **Administrador (`admin`)**: acesso total, incluindo gestão de utilizadores (`/utilizadores/*`) e aprovação/rejeição de pedidos de acesso.
     - **Editor (`editor`)**: leitura e operações de escrita (criar, editar, confirmar, eliminar) nos módulos operacionais; bloqueado em `/utilizadores/*` (`403`).
     - **Visualizador (`viewer`)**: consulta apenas (dashboard, listagens, detalhes, relatórios, impressão A4 e CSV); botões de escrita ocultos na interface e rotas de escrita protegidas (`403`).
   - Middleware dedicado `EnsureUserRole` registado com alias `role` em `bootstrap/app.php`.
   - Salvaguardas contra auto-despromoção do administrador autenticado e contra eliminação/despromoção do último administrador activo.

5. **Redesign Visual Academia SaaS, Performance e Navegação Instantânea**
   - Aplicação integral da identidade visual **Academia** (`#5B4CE6`, `#F6F7FB`, modo claro e modo escuro persistente, sidebar branca em desktop, cabeçalho roxo + barra de navegação inferior fixa em mobile).
   - Remoção de 20 regras `@import` bloqueantes em `public/css/style.css` (fontes e packs de ícones não utilizados), remoção do `bootstrap-select` e padronização de todos os `<select>` com Select2.
   - Navegação PJAX instantânea (`public/js/academia-ui.js`) com *skeleton loaders* específicos por módulo e hidratação progressiva (`cf:page-loaded`), evitando ecrãs em branco ou congelamento entre separadores.
   - Limpeza de conteúdo UI em todo o sistema (remoção de subtítulos redundantes, textos duplicados e redução de ruído visual em mobile mantendo `aria-label`).
   - Eliminação total de CSS e JS inline nas vistas Blade activas.

6. **Páginas de Erro Personalizadas (Academia)**
   - Layout dedicado `resources/views/errors/layout.blade.php` com suporte a modo escuro, responsividade e animações leves (`public/css/errors.css` e `public/js/errors.js`).
   - Vistas personalizadas para os códigos **401**, **403** (com exibição do nível actual do utilizador), **404**, **419**, **429**, **500** e **503**.

7. **Consolidação de Migrations (Regra pré-produção)**
   - Integração directa das colunas `role` em `create_users_table` e `student_number` + `confirmed_at` em `create_registrations_table`, com eliminação de todas as migrations de apoio (`add_*`), pronto para `php artisan migrate:fresh --seed`.

---

## 2. Inventário Completo de Ficheiros Alterados e Criados

### 2.1 Backend — Controllers, Middleware, Requests, Models e Services

| Estado | Ficheiro | Descrição |
| --- | --- | --- |
| Criado | `app/Http/Controllers/Auth/AuthController.php` | Login, logout e formulário público de pedido de acesso |
| Criado | `app/Http/Controllers/UserController.php` | CRUD de utilizadores, aprovação e rejeição de pedidos de acesso |
| Criado | `app/Http/Controllers/paymentController.php` | Gestão de pagamentos, confirmação e factura A4 |
| Criado | `app/Http/Controllers/ReportController.php` | Relatório de adesão aos cursos e impressão A4 |
| Modificado | `app/Http/Controllers/dashboardController.php` | Métricas KPI, gráficos de receita, distribuição por curso e agenda |
| Modificado | `app/Http/Controllers/enrollmentController.php` | Ajustes de listagem, estado de pagamento e validações |
| Modificado | `app/Http/Controllers/registrationController.php` | Confirmação de matrícula, número de estudante e filtros |
| Modificado | `app/Http/Controllers/roomController.php` | Contagens confirmados/pendentes, impressão de pauta e exportação CSV |
| Criado | `app/Http/Middleware/EnsureUserRole.php` | Middleware RBAC (`role:admin`, `role:admin,editor`) |
| Criado | `app/Http/Requests/Auth/LoginRequest.php` | Validação de credenciais de login |
| Criado | `app/Http/Requests/Auth/StoreAccessRequestRequest.php` | Validação de pedido de acesso por email |
| Criado | `app/Http/Requests/User/StoreUserRequest.php` | Validação e autorização de criação de utilizador com `role` |
| Criado | `app/Http/Requests/User/UpdateUserRequest.php` | Validação e autorização de edição de utilizador com `role` |
| Criado | `app/Models/AccessRequest.php` | Modelo de pedidos de acesso ao administrador |
| Criado | `app/Models/Payment.php` | Modelo financeiro de pagamentos e facturas |
| Modificado | `app/Models/User.php` | Constantes de níveis (`admin`, `editor`, `viewer`) e helpers RBAC |
| Modificado | `app/Models/Course.php` | Relações e métodos de apoio a relatórios/pagamentos |
| Modificado | `app/Models/Enrollment.php` | Helpers de estado de pagamento e código formatado |
| Modificado | `app/Models/Registration.php` | `student_number`, `confirmed_at`, confirmação e estados |
| Modificado | `app/Models/Room.php` | Escopos e relações de ocupação/turmas |
| Criado | `app/Services/PaymentEnrollmentSyncService.php` | Sincronização transaccional entre pagamento, matrícula e inscrição |
| Modificado | `app/Providers/AppServiceProvider.php` | Definição de rate limiters (`login`, `access-request`) e paginação |
| Modificado | `bootstrap/app.php` | Registo do alias de middleware `role` |
| Modificado | `routes/web.php` | Protecção por `auth`, `guest` e `role:*` em todas as rotas |

### 2.2 Base de Dados — Migrations, Factories e Seeders

| Estado | Ficheiro | Descrição |
| --- | --- | --- |
| Modificado | `database/migrations/0001_01_01_000000_create_users_table.php` | Coluna `role` consolidada directamente na tabela `users` |
| Modificado | `database/migrations/2026_11_22_165914_create_registrations_table.php` | Colunas `student_number` e `confirmed_at` consolidadas |
| Criado | `database/migrations/2026_11_23_141741_create_payments_table.php` | Tabela de pagamentos e facturas |
| Criado | `database/migrations/2026_11_24_012000_create_access_requests_table.php` | Tabela de pedidos de acesso ao sistema |
| Removido | `database/migrations/2026_11_23_180131_add_confirmed_at_to_registrations_table.php` | Consolidada em `create_registrations_table` |
| Removido | `database/migrations/2026_11_23_221621_add_student_number_to_registrations_table.php` | Consolidada em `create_registrations_table` |
| Removido | `database/migrations/2026_11_24_013500_add_role_to_users_table.php` | Consolidada em `create_users_table` |
| Modificado | `database/factories/UserFactory.php` | Suporte a `role` e estados `admin()`, `editor()`, `viewer()` |
| Modificado | `database/seeders/DatabaseSeeder.php` | Seed do administrador inicial (`admin@academia.ao` / `Academia@2026`) |

### 2.3 Frontend — CSS e JavaScript (`public/`)

| Estado | Ficheiro | Descrição |
| --- | --- | --- |
| Criado | `public/css/academia-theme.css` | Design system Academia (cores, sidebar, mobile bottom nav, skeletons, dark mode, micro-interacções) |
| Criado | `public/css/errors.css` | Estilos e animações das páginas de erro personalizadas |
| Criado | `public/css/print-documents.css` | Estilos de impressão A4 para facturas e relatórios |
| Modificado | `public/css/auth.css` | Redesign split-card Academia para Login e Pedido de Acesso |
| Modificado | `public/css/style.css` | Remoção de 20 `@import` bloqueantes |
| Modificado | `public/css/custom-selects.css` | Padronização visual Select2 (modo claro e escuro) |
| Modificado | `public/css/custom-tables.css` | Cartões mobile `.cf-mobile-cards` e melhorias de tabelas |
| Modificado | `public/css/payment-form.css` | Métricas financeiras e formulário de pagamentos |
| Modificado | `public/css/print-students.css` | Pauta A4 de formandos sem CDNs |
| Modificado | `public/css/teacher-form.css` | Ajustes de formulário de formadores |
| Criado | `public/js/academia-ui.js` | Navegação PJAX instantânea, skeletons por rota, pesquisa global, mobile menu e confirmações |
| Criado | `public/js/auth.js` | Toggle de palavra-passe e estado de submissão em autenticação |
| Criado | `public/js/errors.js` | Acções seguras de voltar atrás e recarregar nas páginas de erro |
| Criado | `public/js/registration-form.js` | Comportamento dinâmico do formulário de matrículas |
| Criado | `public/js/report-charts.js` | Gráficos do relatório de adesão aos cursos |
| Modificado | `public/js/dashboard-init.js` | Gráficos Chart.js do dashboard compatíveis com PJAX (`cf:page-loaded`) |
| Modificado | `public/js/dlabnav-init.js` | Configuração `sidebarBg: "color_1"` para compatibilidade com sidebar branca |
| Modificado | `public/js/enrollment-form.js` | Reinicialização segura em navegação PJAX |
| Modificado | `public/js/payment-form.js` | Cálculo dinâmico e pré-preenchimento por inscrição/matrícula |
| Modificado | `public/js/plugins-init/datatables.init.js` | Correcção do crash `_DT_CellIndex` em tabelas vazias e eliminação de paginação dupla |
| Modificado | `public/js/table-dropdown.js` | Posicionamento de menus dropdown em tabelas |
| Modificado | `public/js/theme-init.js` | Inicialização e persistência do modo claro/escuro sem flash |
| Modificado | `public/js/turma-form.js` | Comportamento dinâmico do formulário de turmas |

### 2.4 Vistas Blade (`resources/views/`)

| Estado | Ficheiros | Descrição |
| --- | --- | --- |
| Criado | `resources/views/layout/auth.blade.php`, `auth/login.blade.php`, `auth/request-access.blade.php` | Ecrãs de autenticação e pedido de acesso |
| Criado | `resources/views/errors/layout.blade.php`, `401`, `403`, `404`, `419`, `429`, `500`, `503.blade.php` | Páginas de erro personalizadas Academia |
| Criado | `resources/views/admin/user/{list,create,edit}/index.blade.php` | Gestão interna de utilizadores, níveis RBAC e pedidos de acesso |
| Criado | `resources/views/admin/payment/{list,create,edit,details,invoice}/index.blade.php` | Módulo financeiro completo + factura A4 |
| Criado | `resources/views/admin/report/course-adoption/{index,print}.blade.php` | Relatório analítico e versão de impressão |
| Modificado | `resources/views/layout/{main,header,menu,footer}.blade.php` | Layout Academia, menu por permissões, bottom nav mobile e cache-busting |
| Modificado | `resources/views/admin/dashboard/{index,walletbar}.blade.php` | Dashboard Academia com 4 KPIs, gráficos, agenda e controlo por perfil |
| Modificado | `resources/views/admin/{course,classroom,teacher,room,enrollment,registration}/{list,create,edit,details}/index.blade.php`, `room/details/listOfStudents.blade.php`, `components/delete-button.blade.php` | UI cleanup, `.cf-mobile-cards`, remoção de CSS/JS inline e ocultação de acções de escrita para `Visualizador` |

### 2.5 Testes Automatizados (`tests/`)

| Estado | Ficheiro | Cobertura |
| --- | --- | --- |
| Criado | `tests/Feature/AuthFeatureTest.php` | Login, logout, bloqueio de `/registar` (404), pedidos de acesso e protecção de rotas |
| Criado | `tests/Feature/UserFeatureTest.php` | CRUD de utilizadores, 3 níveis RBAC (`admin`/`editor`/`viewer`), aprovação/rejeição e salvaguardas |
| Criado | `tests/Feature/ErrorPagesFeatureTest.php` | Renderização 404, 403 com perfil actual e compilação das 7 vistas de erro |
| Criado | `tests/Feature/PaymentFeatureTest.php` | Fluxo financeiro, confirmação, factura A4 e sincronização com matrícula |
| Criado | `tests/Feature/ReportFeatureTest.php` | Relatório de adesão aos cursos e versão de impressão |
| Criado | `tests/Feature/UserJourneyFeatureTest.php` | Jornada completa inscrição → pagamento → matrícula → pauta |
| Criado | `tests/Unit/PaymentUnitTest.php` | Regras unitárias de pagamento |
| Modificado | `tests/Feature/{Classroom,Course,Dashboard,Registration,Room}FeatureTest.php`, `tests/Unit/RegistrationUnitTest.php` | Adaptação para autenticação obrigatória e novas regras |

---

## 3. O Que Ainda Falta Fazer (Backlog Prioritário)

### Prioridade Alta (Operação e Segurança)
- [ ] **Executar `php artisan migrate:fresh --seed` no ambiente local MySQL** após consolidação das migrations e validar o seed de dados iniciais.
- [ ] **Ocultar botões de edição/eliminação nas páginas de detalhes (`*/details/index.blade.php`) para perfil `Visualizador`** (nas listagens e dashboard já estão ocultos; falta aplicar o mesmo `@if (Auth::user()?->canEdit())` nas vistas de detalhe).
- [ ] **Gestão do próprio perfil e alteração de palavra-passe** (`/perfil` — permitir que cada utilizador autenticado altere o seu nome e palavra-passe actual sem depender do administrador).
- [ ] **Recuperação de palavra-passe por e-mail** (`Esqueceu a palavra-passe?` com envio real via SMTP configurado ou reset assistido pelo administrador com palavra-passe temporária).
- [ ] **Notificação por e-mail nos pedidos de acesso** (enviar aviso ao administrador quando um novo pedido é submetido e notificar o utilizador quando a conta é aprovada).
- [ ] **Rever vistas de erro e mensagens em contexto AJAX/PJAX**: garantir que respostas `403`/`419`/`500` durante navegação PJAX apresentam feedback claro em vez de falharem silenciosamente.

### Prioridade Média (Gestão Académica e Qualidade)
- [ ] **Registo de Auditoria (Activity Log)**: registar quem criou, editou, confirmou pagamentos ou eliminou registos (essencial agora que existem vários `Editores` e `Administradores`).
- [ ] **Filtros e pesquisa global unificada**: ligar a barra de pesquisa global do cabeçalho a resultados reais em cursos, formandos, turmas e facturas (hoje faz filtragem local / encaminhamento básico).
- [ ] **Controlo de assiduidade e notas/avaliações por turma** (pauta de frequência, lançamento de notas finais e emissão de certificado de conclusão em A4).
- [ ] **Pagamentos parcelados / prestações e recibos de quitação** (suporte a múltiplos pagamentos parciais para o mesmo curso com saldo em dívida).
- [ ] **Desactivação temporária de utilizadores (`is_active`)** em vez de eliminação definitiva, preservando histórico.
- [ ] **Testes dedicados de `EnrollmentFeatureTest` e `TeacherFeatureTest`** (expandir cobertura CRUD isolada destes dois módulos).

### Prioridade Baixa (Produção e DevOps)
- [ ] **Padronizar nomenclatura de controllers** (`paymentController`, `roomController`, `dashboardController`, etc. → StudlyCase `PaymentController`, etc., antes de ir para produção Linux case-sensitive).
- [ ] **Configuração de ambiente de produção**: `APP_DEBUG=false`, cache de rotas/views/config, fila de e-mails (`queue:work`), backups automáticos da base de dados e HTTPS.
- [ ] **Seeders de demonstração realistas** (`DemoDataSeeder` opcional separado do `DatabaseSeeder` para apresentações/testes manuais rápidos).

---

## 4. Dificuldades Encontradas e Soluções Aplicadas

| Dificuldade | Causa Raiz | Solução Implementada |
| --- | --- | --- |
| **Texto da barra lateral invisível após aplicar tema Academia** | O tema base (`style.css`) forçava cor branca nos links quando `data-sidebarbg="color_2"` estava activo via `dlabnav-init.js`. | Alterado `sidebarBg` para `"color_1"` em `public/js/dlabnav-init.js` e adicionadas regras de alta especificidade em `public/css/academia-theme.css`. |
| **Crash `_DT_CellIndex` e paginação duplicada nas tabelas** | DataTables tentava indexar linhas `@empty` com `colspan` e coexistia com a paginação server-side do Laravel. | Protecção no `public/js/plugins-init/datatables.init.js` para ignorar tabelas com `colspan` vazio e desactivar paginação redundante. |
| **Carregamento lento e bloqueio de renderização** | 20 regras `@import` encadeadas em `public/css/style.css` carregavam fontes e packs de ícones não usados. | Removidos todos os `@import` bloqueantes e carregados apenas os recursos necessários em paralelo via `<link>` em `layout/main.blade.php`. |
| **Links de impressão e CSV interceptados pela navegação PJAX** | A regex de exclusão do PJAX em `academia-ui.js` não cobria rotas como `/exportar-lista` e `/imprimir-formandos`. | Ampliada a regex para `/\/(exportar|imprimir|factura|pauta)/i`, mantendo abertura normal / download nativo. |
| **Falha `No hint path defined for [errors]` nas páginas de erro** | O namespace `errors::layout` só é registado pelo Exception Handler do Laravel em tempo de excepção HTTP, falhando quando renderizado directamente via `view('errors.401')`. | Alterado `@extends('errors::layout')` para `@extends('errors.layout')` em todas as 7 vistas de erro e validado com `ErrorPagesFeatureTest`. |
| **Divergência entre binários PHP no ambiente local** | O `php` padrão (`~/.local/bin/php`) tem `pdo_mysql` e `gd`, mas não `pdo_sqlite`; o `/usr/bin/php` (8.5) tem `pdo_sqlite` para testes rápidos em memória, mas não `gd`. | Separada a execução: `php` para comandos MySQL (`migrate`, `tinker`) e `/usr/bin/php artisan test` para a suite PHPUnit em SQLite. |
| **Migrations de apoio acumuladas (`add_*`)** | Durante iterações rápidas foram criadas 3 migrations `add_*` em vez de actualizar as migrations principais (em pré-produção). | Consolidadas todas as colunas directamente em `create_users_table` e `create_registrations_table`, removidas as 3 migrations de apoio e validada a suite completa com `RefreshDatabase`. |

---

## 5. Plano de Trabalho para a Semana

### Segunda-feira — Estabilização da Base de Dados, RBAC nas Vistas de Detalhe e Revisão de Nomenclatura
- Executar `php artisan migrate:fresh --seed` na base de dados local e criar um `DemoDataSeeder` opcional para testes manuais.
- Aplicar `@if (Auth::user()?->canEdit())` nos botões de acção de todas as vistas `admin/*/details/index.blade.php` para que o perfil `Visualizador` seja 100% consistente em todo o sistema.
- Padronizar nomes de controllers para StudlyCase (`DashboardController`, `PaymentController`, `RoomController`, etc.) e actualizar `routes/web.php`.
- **Critério de conclusão:** `migrate:fresh --seed` limpo + todos os testes a passar + navegação validada nos 3 perfis (`admin`, `editor`, `viewer`).

### Terça-feira — Perfil do Utilizador, Alteração de Senha e Estado Activo/Inactivo
- Criar página **O Meu Perfil** (`/perfil`) para edição de nome e alteração de palavra-passe com validação da senha actual.
- Adicionar coluna `is_active` (consolidada directamente em `create_users_table`) para suspender/reactivar contas sem perda de histórico.
- Bloquear login de contas inactivas com mensagem clara no `AuthController`.
- Escrever testes de funcionalidade para perfil, troca de senha e suspensão de conta.
- **Critério de conclusão:** Utilizadores conseguem actualizar senha em segurança e o administrador pode suspender/reactivar contas.

### Quarta-feira — Fluxo de E-mails e Recuperação de Palavra-passe
- Configurar envio de e-mails (`MAIL_*` com Mailpit/log em desenvolvimento).
- Implementar notificações por e-mail para:
  1. Novo pedido de acesso submetido em `/solicitar-acesso` (notifica administradores).
  2. Conta criada/aprovada pelo administrador (boas-vindas e link de login).
  3. Recuperação de palavra-passe (`Esqueceu a palavra-passe?` com token seguro e ecrã no design system Academia).
- Escrever testes com `Mail::fake()` / `Notification::fake()`.
- **Critério de conclusão:** Fluxo completo de recuperação de senha e notificações de acesso testados.

### Quinta-feira — Pesquisa Global Funcional e Registo de Auditoria
- Implementar endpoint de pesquisa global unificada (`/pesquisa?q=...`) cobrindo cursos, turmas, formandos/inscrições, matrículas e facturas, respeitando as permissões do utilizador.
- Criar tabela `activity_logs` (migration principal única) e registar acções críticas (criação/edição/eliminação de utilizadores, alteração de nível RBAC, confirmação de pagamentos e matrículas).
- Adicionar separador/ecrã de **Histórico de Actividade** exclusivo para `Administrador`.
- **Critério de conclusão:** Pesquisa global retorna resultados reais em <200ms e acções críticas ficam auditadas.

### Sexta-feira — Polimento Mobile/PJAX, Testes de Cobertura e Preparação para Entrega
- Tratar respostas `403`, `419` e `500` na navegação PJAX (`academia-ui.js`) com redireccionamento limpo ou recarga controlada.
- Adicionar `EnrollmentFeatureTest` e `TeacherFeatureTest` para cobertura completa de todos os módulos CRUD.
- Fazer revisão completa em desktop e mobile (modo claro e escuro), verificar acessibilidade, correr Laravel Pint e toda a suite PHPUnit.
- Preparar checklist de deploy (variáveis `.env` de produção, `optimize`, backup MySQL e documentação de entrega).
- **Critério de conclusão:** 100% dos testes verdes, zero erros de consola/rede em desktop e mobile, e versão pronta para validação final.
