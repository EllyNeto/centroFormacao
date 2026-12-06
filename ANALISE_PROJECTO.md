# Análise do Fluxo Actual do Projecto — Academia (Centro de Formação)

Este documento descreve detalhadamente cada funcionalidade do sistema, a sua arquitetura, os modelos de dados, o fluxo de requisições e como cada feature foi criada.

---

## 1. Visão Geral do Projecto

### Identidade
* **Nome:** Academia — Sistema Integrado de Gestão do Centro de Formação
* **Stack:** Laravel 13 (`^13.17`), PHP 8.4, MySQL, Bootstrap 5, Select2, Chart.js, FontAwesome, PHPUnit
* **Idioma:** Português (Angola — `pt-AO`)
* **Moeda:** Kwanza (Kz / AOA)
* **Autenticação:** Sessão Laravel (sem registo público automático)

### Propósito
O sistema permite à secretaria de um centro de formação gerir todo o ciclo académico e financeiro: catálogo de cursos, salas físicas, formadores, turmas, inscrições de candidatos, matrículas em turmas, pagamentos com emissão de facturas A4, relatórios de adesão aos cursos e gestão de utilizadores com níveis de acesso.

---

## 2. Arquitetura e Padrões de Código

### Padrão Arquitectural
O projecto segue o padrão **MVC** (Model–View–Controller) do Laravel:

| Camada | Localização | Responsabilidade |
|--------|-------------|------------------|
| **Routes** | `routes/web.php` | Define todas as URLs, agrupadas por middleware de autenticação e role |
| **Controllers** | `app/Http/Controllers/` | Recebe a requisição, valida, chama modelos/serviços e devolve a view |
| **Models** | `app/Models/` | Entidades Eloquent com relações, casts, constantes de estado e métodos de negócio |
| **Views** | `resources/views/` | Templates Blade que estendem `layout.main` |
| **Requests** | `app/Http/Requests/` | Form Requests com validação e autorização (usuários e auth) |
| **Middleware** | `app/Http/Middleware/EnsureUserRole.php` | Controlo de acesso baseado em role (`admin`, `editor`, `viewer`) |
| **Services** | `app/Services/` | Lógica de negócio transaccional (sincronização pagamento ↔ matrícula) |
| **Migrations** | `database/migrations/` | Estrutura das tabelas com SoftDeletes e chaves estrangeiras |

### Principais convenções (conforme AGENTS.md / Laravel Boost)
* PHP 8 constructor property promotion, tipos de retorno explícitos, type hints em parâmetros
* Curly braces em todas as estruturas de controlo
* PHPDoc em vez de comentários inline (salvo lógica excepcionalmente complexa)
* Título Case para Enum keys (quando aplicável)
* SoftDeletes em todos os modelos de negócio
* Validação via Form Requests (`StoreUserRequest`, `UpdateUserRequest`, `LoginRequest`, `StoreAccessRequestRequest`)
* Named routes + `route()` para geração de URLs
* Pint como formatador de código (`vendor/bin/pint --dirty --format agent`)
* Mensagens de validação e interface em Português

---

## 3. Base de Dados — Modelos e Migrations

Todas as tabelas de negócio usam **SoftDeletes** (exclusão lógica) e timestamps (`created_at`, `updated_at`, `deleted_at`).

### 3.1 Tabela `users`
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string | Nome completo |
| `email` | string, unique | Email de login |
| `role` | string(20), default `viewer`, indexado | Nível: `admin`, `editor`, `viewer` |
| `email_verified_at` | timestamp, nullable | Verificação de email |
| `password` | string | Hash da palavra-passe |
| `remember_token` | string | Token "Lembrar de mim" |

**Modelo:** `app/Models/User.php` — estende `Authenticatable`. Define constantes `ROLE_ADMIN`, `ROLE_EDITOR`, `ROLE_VIEWER` e helpers `isAdmin()`, `isEditor()`, `isViewer()`, `canEdit()`, `canManageUsers()`, `roleLabel()`, `roleBadgeClass()`.

### 3.2 Tabela `courses`
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string | Nome do curso |
| `description` | text, nullable | Descrição |
| `duration` | integer | Carga horária |
| `status` | boolean | Activo / Inactivo |
| `value` | float | Valor da propina (Kz) |

**Modelo:** `app/Models/Course.php` — relações `rooms()`, `enrollments()`, `registrations()` (HasManyThrough).

### 3.3 Tabela `classrooms` (salas físicas)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `number_of_classroom` | integer, unique | Número da sala |
| `capacity` | integer | Lotação física |
| `description` | text, nullable | Descrição |

**Modelo:** `app/Models/Classroom.php` — relação `rooms()`.

### 3.4 Tabela `teachers` (formadores)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string | Nome completo |
| `number_of_identify` | string(50), unique | BI / identificação |
| `email` | string, unique | Email |
| `gender` | string(20) | Masculino / Feminino |
| `specialization` | string | Especialização |
| `phone` | string(30) | Telefone |
| `image` | string, nullable | Caminho da imagem (disco `public`) |

**Modelo:** `app/Models/Teacher.php` — relação `rooms()`.

### 3.5 Tabela `rooms` (turmas / classes)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string | Nome da turma |
| `course_id` | foreignId → courses | Curso da turma |
| `teacher_id` | foreignId → teachers | Formador responsável |
| `classroom_id` | foreignId → classrooms, nullable | Sala física atribuída |
| `max_capacity` | unsignedInteger | Lotação máxima (herdada da sala) |
| `status` | string(30), default `Aberta` | `Aberta`, `Em curso`, `Concluída` |
| `shift` | string(30) | `Manhã`, `Tarde`, `Pós-Laboral` |
| `start_time`, `end_time` | time | Horário |
| `start_date`, `end_date` | date, nullable | Datas |
| `days_of_week` | json | Dias da semana (array) |

**Modelo:** `app/Models/Room.php` — relações `course()`, `teacher()`, `classroom()`, `registrations()`, `students()`, `confirmedRegistrations()`, `pendingRegistrations()`. Métodos `occupiedSeats()`, `availableSeats()`, `isFull()`, `occupancyPercentage()`.

### 3.6 Tabela `enrollments` (inscrições / candidaturas)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string | Nome do candidato |
| `email` | string | Email |
| `phone` | string(30) | Telefone |
| `number_of_identify` | string(50) | BI |
| `image` | string, nullable | Foto |
| `shift` | string(30) | Turno pretendido |
| `status` | string(30), default `Pendente` | `Pendente`, `Pago`, `Matriculado`, `Lista de Espera`, `Cancelado` |
| `date` | dateTime, nullable | Data da inscrição |
| `course_id` | foreignId → courses | Curso escolhido |

**Modelo:** `app/Models/Enrollment.php` — relações `course()`, `registrations()`, `payments()`. Métodos financeiros: `confirmedPaymentsTotal()`, `pendingPaymentsTotal()`, `remainingBalance()`, `hasConfirmedPayment()`, `paymentStatusLabel()`, `paymentStatusBadgeClass()`, `statusBadgeClass()`.

### 3.7 Tabela `registrations` (matrículas)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `student_number` | string(40), nullable, index | Nº oficial do estudante (`EST-AAAA-NNNN`) |
| `enrollment_id` | foreignId → enrollments | Inscrição associada |
| `room_id` | foreignId → rooms | Turma associada |
| `academic_year` | string(20) | Ano lectivo |
| `registration_date` | date | Data da matrícula |
| `status` | string(30), default `Activa` | `Pendente`, `Activa`, `Concluída`, `Trancada`, `Cancelada` |
| `confirmed_at` | timestamp, nullable | Data de confirmação |
| `notes` | text, nullable | Observações |

**Modelo:** `app/Models/Registration.php` — relações `enrollment()`, `room()`, `payments()`. Constantes de estado: `STATUS_PENDING`, `STATUS_ACTIVE`, `STATUS_COMPLETED`, `STATUS_LOCKED`, `STATUS_CANCELED`. Método estático `generateStudentNumber()`. Métodos `isConfirmed()`, `isPending()`, `hasConfirmedPayment()`, `latestPayment()`, `statusBadgeClass()`, `formattedCode()`, `displayStudentNumber()`.

### 3.8 Tabela `payments` (pagamentos / facturas)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `invoice_number` | string(40), unique | Nº da factura (`FT-AAAA-NNNN`) |
| `reference` | string(60), unique | Referência do comprovativo |
| `enrollment_id` | foreignId → enrollments | Inscrição titular |
| `registration_id` | foreignId → registrations, nullable | Matrícula vinculada |
| `amount` | decimal(12,2) | Montante (Kz) |
| `payment_method` | string(40) | Dinheiro, Transferência, Multicaixa Express, TPA, Depósito |
| `payment_date` | date | Data contabilística |
| `paid_at` | timestamp, nullable | Data/hora de confirmação |
| `status` | string(30), default `Pendente` | `Pendente`, `Confirmado`, `Anulado` |
| `notes` | text, nullable | Observações |
| `cancellation_reason` | text, nullable | Justificação de anulação |

**Modelo:** `app/Models/Payment.php` — relações `enrollment()`, `registration()`. Escopes `confirmed()`, `pending()`, `canceled()`. Métodos `generateInvoiceNumber()`, `generateReference()`, `invoiceTitle()`, `statusBadgeClass()`, `isConfirmed()`, `isPending()`, `isCanceled()`, `formattedCode()`.

### 3.9 Tabela `access_requests` (pedidos de acesso)
| Coluna | Tipo | Descrição |
|--------|------|-----------|
| `id` | bigIncrements | PK |
| `name` | string(120) | Nome do solicitante |
| `email` | string, index | Email |
| `department_or_role` | string(100), nullable | Departamento / função |
| `message` | text, nullable | Mensagem |
| `status` | string(30), default `Pendente`, index | `Pendente`, `Aprovado`, `Rejeitado` |
| `reviewed_at` | timestamp, nullable | Data de revisão |

**Modelo:** `app/Models/AccessRequest.php` — constantes `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`. Método `statusBadgeClass()`.

---

## 4. Fluxo de Autenticação e Controlo de Acesso (RBAC)

### 4.1 Níveis de utilizador
| Nível | Código | Permissões |
|-------|--------|------------|
| Administrador | `admin` | Acesso total, incluindo `/utilizadores/*` (CRUD de utilizadores, aprovar/rejeitar pedidos de acesso) |
| Editor | `editor` | Leitura + escrita operacional (criar, editar, confirmar, eliminar nos módulos académicos/financeiros). Bloqueado em `/utilizadores/*` → `403` |
| Visualizador | `viewer` | Apenas leitura (dashboard, listagens, detalhes, relatórios, impressão A4, CSV). Botões de escrita ocultos na UI |

### 4.2 Middleware `EnsureUserRole`
Localizado em `app/Http/Middleware/EnsureUserRole.php`. Recebe uma lista de roles permitidas (ex: `role:admin` ou `role:admin,editor`). Aborta com `403` se o utilizador autenticado não tiver um dos roles.

Registado com alias `role` em `bootstrap/app.php`.

### 4.3 Fluxo de autenticação
1. Visitante acede a `/login` (middleware `guest` → apenas não autenticados)
2. Submete credenciais via `AuthController@login` (validação por `LoginRequest`)
3. `Auth::attempt()` valida email/password; se falhar → `throttle:login` (rate limiting contra força bruta)
4. Sucesso → regenera sessão e redireciona para o dashboard (`/`)
5. Logout via `POST /logout` → invalida sessão e regenera token CSRF

### 4.4 Pedido de acesso (sem auto-registo público)
Não existe registo público automático (`/registar` devolvia 404). O fluxo é:
1. Visitante acede a `/solicitar-acesso`
2. Preenche formulário validado por `StoreAccessRequestRequest`
3. Validações de negócio: impede email já activo como utilizador e impede pedido pendente duplicado para o mesmo email
4. Cria registo em `access_requests` com `status = Pendente`
5. O administrador lista pedidos em `/utilizadores/listar`, pode criar utilizador a partir de um pedido pendente (aprovando-o automaticamente) ou rejeitá-lo via `/utilizadores/pedidos/{id}/rejeitar`

---

## 5. Detalhe de Cada Feature e Como Está Criada

Todas as features operacionais seguem o mesmo padrão **CRUD** (Create–Read–Update–Delete) com:
* **Controller** com métodos: `index`, `create`, `store`, `show`, `edit`, `update`, `destroy`
* **Views** Blade em `resources/views/admin/<entidade>/{list,create,details,edit}/index.blade.php`
* **Rotas** nomeadas (ex: `course.index`, `course.create`, `course.store`, …)
* **SoftDelete** em todas as tabelas de negócio
* **Feedback** via `session('success')` / `session('error')` apresentado em alerts Bootstrap

Abaixo, cada feature em detalhe.

### 5.1 Dashboard — Painel de Controlo Principal
* **Controller:** `app/Http/Controllers/dashboardController.php` (método `index`)
* **Rota:** `GET /` → `dashboard.index` (acessível a `admin`, `editor`, `viewer`)
* **View:** `resources/views/admin/dashboard/index.blade.php`
* **O que faz:** Consolida KPIs operacionais e financeiros em tempo real:
  * Cursos (total / activos), salas (total / lugares físicos), formadores (total)
  * Turmas (total, abertas, em curso), inscrições (total, pendentes), matrículas (total, activas, pendentes, ano corrente)
  * Receita confirmada, receita do mês corrente, pagamentos confirmados/pendentes
  * Taxa de ocupação das salas (vagas ocupadas vs. capacidade)
  * Gráficos Chart.js: receita dos últimos 6 meses, distribuição por curso (doughnut), turno das turmas, estado dos pagamentos
  * Feed de actividade recente (inscrições e matrículas)
  * Tabelas de pagamentos recentes e turmas activas com link directo para a pauta
* **JS:** `public/js/dashboard-init.js` inicializa os gráficos a partir de dados JSON embutidos na view (`@json($chartData)`)

### 5.2 Cursos (Catálogo Formativo)
* **Controller:** `app/Http/Controllers/courseController.php`
* **Modelo:** `app/Models/Course.php`
* **Rotas (escrita — admin/editor):** `curso/adicionar` (create), `curso` (store), `curso/edit/{id}` (edit), `curso/update/{id}` (update), `curso/{id}` (destroy)
* **Rotas (leitura — todos):** `curso/list` (index), `curso/{id}` (show)
* **Validação (store/update):** `name` obrigatório, `description` opcional, `duration` inteiro ≥ 1, `status` booleano, `value` numérico ≥ 0
* **Detalhe (`show`):** carrega relações `rooms.teacher` e `rooms.classroom` para mostrar as turmas do curso
* **View:** `admin/course/{list,create,details,edit}/index.blade.php`

### 5.3 Salas de Aula (Recursos Físicos)
* **Controller:** `app/Http/Controllers/classroomController.php`
* **Modelo:** `app/Models/Classroom.php`
* **Rotas (escrita — admin/editor):** `sala/adicionar`, `sala`, `sala/edit/{id}`, `sala/update/{id}`, `sala/{id}`
* **Rotas (leitura — todos):** `sala/listar`, `sala/{id}`
* **Validação:** `number_of_classroom` inteiro ≥ 1 e único; `capacity` inteiro ≥ 1; `description` opcional
* **Regras de negócio:**
  * Ao actualizar a capacidade, propaga automaticamente o novo `max_capacity` para todas as turmas associadas (`update`)
  * Ao eliminar uma sala, desvincula as turmas (define `classroom_id = null`) antes de apagar (`destroy`)
* **View:** `admin/classroom/{list,create,details,edit}/index.blade.php`

### 5.4 Formadores
* **Controller:** `app/Http/Controllers/teacherController.php`
* **Modelo:** `app/Models/Teacher.php`
* **Rotas (escrita — admin/editor):** `formador/adicionar`, `formador`, `formador/edit/{id}`, `formador/update/{id}`, `formador/{id}`
* **Rotas (leitura — todos):** `formador/listar`, `formador/{id}`
* **Validação:** `name`, `number_of_identify` (único), `email` (único, email), `gender` (`Masculino`\|`Feminino`), `specialization`, `phone`, `image` (imagem, jpg/jpeg/png/webp, ≤ 4MB)
* **Upload de imagem:** guarda em `storage/app/public/teachers`; na actualização, apaga a imagem anterior do disco se existir
* **Bloqueio de eliminação:** não permite eliminar um formador que tenha turmas associadas (retorna `error`)
* **View:** `admin/teacher/{list,create,details,edit}/index.blade.php`

### 5.5 Turmas (Classes / Turmas de Formação)
* **Controller:** `app/Http/Controllers/roomController.php`
* **Modelo:** `app/Models/Room.php`
* **Rotas (escrita — admin/editor):** `turma/adicionar`, `turma`, `turma/edit/{id}`, `turma/update/{id}`, `turma/{id}`
* **Rotas (leitura — todos):** `turma/listar`, `turma/{id}`, `turma/{id}/imprimir-formandos`, `turma/{id}/exportar-lista`
* **Listagem (`index`):** filtros combinados por curso, estado (`Aberta`/`Em curso`/`Concluída`) e turno (`Manhã`/`Tarde`/`Pós-Laboral`); contagens de registos confirmados e pendentes via `withCount` (evita N+1)
* **Criação (`store`):** valida dias da semana (array, mínimo 1, valores fixos segunda–sábado); `end_time` deve ser após `start_time`; `max_capacity` é herdado automaticamente da sala física escolhida; `status` inicia como `Aberta`
* **Detalhe (`show`):** carrega curso, formador, sala, matrículas com inscrições e pagamentos
* **Impressão de pauta (`printStudents`):** view A4 pronta para imprimir/Guardar em PDF. Filtro por `confirmados` (default) ou `todos`. Ordena alfabeticamente pelo nome do formando; ignora matrículas canceladas. Conta confirmados vs. pendentes
* **Exportação CSV (`exportStudents`):** `response()->streamDownload` com BOM UTF-8 (`\xEF\xBB\xBF`) e separador `;` para compatibilidade com Excel em português. Inclui cabeçalho da turma e colunas detalhadas de cada formando (nº estudante, código matrícula, nome, BI, telefone, email, ano lectivo, estados, data de confirmação)
* **View:** `admin/room/{list,create,details,edit}/index.blade.php` + `admin/room/details/listOfStudents.blade.php`

### 5.6 Inscrições (Candidaturas)
* **Controller:** `app/Http/Controllers/enrollmentController.php`
* **Modelo:** `app/Models/Enrollment.php`
* **Rotas (escrita — admin/editor):** `inscricao/adicionar`, `inscricao`, `inscricao/edit/{id}`, `inscricao/update/{id}`, `inscricao/{id}`
* **Rotas (leitura — todos):** `inscricao/listar`, `inscricao/{id}`
* **Validação:** `name`, `number_of_identify`, `email` (email), `phone`, `course_id` (existe), `shift` (Manhã/Tarde/Pós-Laboral), `image` (imagem ≤ 4MB)
* **Estado inicial:** toda inscrição nova fica com `status = Pendente` e `date = now()`
* **Upload de imagem:** disco `public/enrollments`
* **Bloqueio de eliminação:** não permite eliminar inscrição que tenha matrículas ou pagamentos associados
* **Métodos de negócio:** `isPaid()`, `isEnrolled()`, `isWaitlist()`, `isCanceled()`, `paymentStatusLabel()`, `paymentStatusBadgeClass()`, `statusBadgeClass()`, `formattedCode()` (`INS-0001`)
* **View:** `admin/enrollment/{list,create,details,edit}/index.blade.php`

### 5.7 Matrículas (Vínculo Candidato → Turma)
* **Controller:** `app/Http/Controllers/registrationController.php`
* **Modelo:** `app/Models/Registration.php`
* **Rotas (escrita — admin/editor):** `matricula/adicionar`, `matricula`, `matricula/edit/{id}`, `matricula/update/{id}`, `matricula/{id}/confirmar` (confirm), `matricula/{id}` (destroy)
* **Rotas (leitura — todos):** `matricula/listar`, `matricula/{id}`
* **Regras de negócio centrais:**
  1. A turma deve pertencer ao mesmo curso da inscrição
  2. A turma não pode estar cheia (`isFull()`)
  3. Não permite matrícula duplicada do mesmo candidato na mesma turma e ano lectivo (exceto canceladas)
  4. **Regra de confirmação:** matrículas `Activa`/`Concluída` exigem pagamento confirmado na inscrição; caso contrário, fica como `Pendente` até o pagamento ser validado
* **Número de estudante:** só é gerado (`EST-AAAA-NNNN`, independente do ID da inscrição) quando a matrícula é confirmada/paga. Reutiliza o número se o mesmo BI já for estudante confirmado anteriormente
* **Sincronização de pagamento:** ao criar/confirmar uma matrícula, pagamentos sem `registration_id` da mesma inscrição são vinculados automaticamente
* **Ação `confirm`:** confirma explicitamente uma matrícula `Pendente` quando o pagamento já está validado
* **Estados:** `Pendente`, `Activa`, `Concluída`, `Trancada`, `Cancelada`
* **View:** `admin/registration/{list,create,details,edit}/index.blade.php`

### 5.8 Pagamentos e Facturação
* **Controller:** `app/Http/Controllers/paymentController.php`
* **Modelo:** `app/Models/Payment.php`
* **Serviço:** `app/Services/PaymentEnrollmentSyncService.php`
* **Rotas (escrita — admin/editor):** `pagamento/adicionar`, `pagamento`, `pagamento/edit/{id}`, `pagamento/update/{id}`, `pagamento/{id}/confirmar` (confirm), `pagamento/{id}` (destroy)
* **Rotas (leitura — todos):** `pagamento/listar`, `pagamento/{id}`, `pagamento/{id}/factura` (invoice)
* **Validação (store):** `enrollment_id`, `registration_id` (opcional), `amount` (> 0), `payment_method` (lista fixa), `payment_date`, `status` (`Pendente`\|`Confirmado`), `reference` (único, opcional), `notes`
* **Regras de negócio:**
  * Bloqueia novo pagamento se o curso já estiver totalmente liquidado (`hasConfirmedPayment()`)
  * Impede pagamento acima do saldo em dívida (`remainingBalance()`)
  * Gera número de factura sequencial (`FT-AAAA-NNNN`) e referência única (`REC-AAAAMMDD-XXXX`)
  * Persistência e sincronização dentro de `DB::transaction` (atómica)
* **Factura A4 (`invoice`):** view `admin/payment/invoice/index.blade.php` com CSS `@media print`. Título varia conforme estado: `Factura-Recibo` (Confirmado), `Factura Pró-Forma` (Pendente), `Factura Anulada` (Anulado)
* **Confirmação rápida (`confirm`):** altera `Pendente` → `Confirmado`, regista `paid_at`, dispara sincronização
* **Eliminação:** só permite apagar pagamentos `Pendente`; pagamentos `Confirmado` são protegidos por integridade contabilística
* **Sincronização (`PaymentEnrollmentSyncService`):** após qualquer alteração de pagamento, reavalia se a inscrição está paga:
  * Se paga → confirma matrículas `Pendente` (atribui `student_number`, `confirmed_at`, `status = Activa`), actualiza inscrição para `Matriculado` ou `Pago`
  * Se não paga → reverte matrículas `Activa` para `Pendente`
* **View:** `admin/payment/{list,create,details,edit,invoice}/index.blade.php`

### 5.9 Utilizadores e Pedidos de Acesso (Admin apenas)
* **Controller:** `app/Http/Controllers/UserController.php`
* **Modelos:** `app/Models/User.php`, `app/Models/AccessRequest.php`
* **Requests:** `StoreUserRequest`, `UpdateUserRequest`
* **Rotas (admin apenas — middleware `role:admin`):** `utilizadores/listar`, `utilizadores/adicionar`, `utilizadores`, `utilizadores/edit/{id}`, `utilizadores/update/{id}`, `utilizadores/{id}`, `utilizadores/pedidos/{id}/rejeitar`
* **Funcionalidades:**
  * Listagem de utilizadores + pedidos de acesso pendentes (contadores)
  * Criação de utilizador com nível (`admin`/`editor`/`viewer`) e palavra-passe (≥ 8 carateres, confirmação)
  * Ao criar utilizador a partir de um pedido pendente, aprova automaticamente esse pedido
  * Edição de dados e nível; palavra-passe opcional
  * Salvaguardas: não permite auto-despromoção do admin autenticado; não permite eliminar/despromover o último admin activo
  * Rejeição de pedido de acesso (`status = Rejeitado`)
* **Autorização nos Requests:** `authorize()` retorna `$this->user()?->canManageUsers()` (apenas admin)
* **View:** `admin/user/{list,create,edit}/index.blade.php`

### 5.10 Relatório de Adesão aos Cursos
* **Controller:** `app/Http/Controllers/ReportController.php`
* **Rotas (leitura — todos):** `relatorios/adesao-cursos` (index), `relatorios/adesao-cursos/imprimir` (print), `relatorios/adesao-cursos/exportar` (export CSV)
* **Três formatos a partir dos mesmos dados (`buildCourseAdoptionData`):**
  1. **Painel interactivo web:** `admin/report/course-adoption/index.blade.php` com filtros (ano lectivo, curso, turno, período), KPIs, gráficos Chart.js e tabela de métricas por curso
  2. **Impressão A4:** `admin/report/course-adoption/print.blade.php` com CSS `@media print`, mesmos filtros
  3. **Exportação CSV:** `response()->streamDownload` com BOM UTF-8 e separador `;`
* **Métricas por curso:** inscrições, matrículas totais/confirmadas/pendentes/outros, taxa de conversão, quota de adesão, receita confirmada e pendente
* **Distribuição por turno e tendência mensal (últimos 6 meses)**
* **View:** `admin/report/course-adoption/{index,print}/index.blade.php`

---

## 6. Frontend — Layout e Componentes

### Layout principal (`resources/views/layout/main.blade.php`)
* Estende todas as páginas; define `<head>`, `<body>`, scripts e navegação inferior móvel
* Carrega assets sob demanda conforme a rota (`$needsDataTables`, `$needsCharts`, `$needsSelect2`, `$needsPaymentCss`, etc.)
* Cache busting via `filemtime` nos URLs de CSS/JS (`?v=...`)
* Navegação inferior fixa em mobile (Dashboard, Cursos, Matrículas, Pagamentos)
* Sidebar em desktop, cabeçalho roxo
* Suporte a modo claro/escuro persistente (`theme-init.js`)

### Componentes Blade reutilizáveis (`resources/views/components/`)
* `alerts.blade.php` — mensagens de sucesso/erro
* `delete-button.blade.php` — botão de eliminação
* `graphic.blade.php`, `graphic_class.blade.php` — elementos gráficos

### Erros personalizados (`resources/views/errors/`)
* Layout dedicado `errors/layout.blade.php` com modo escuro
* Vistas para 401, 403 (mostra nível do utilizador), 404, 419, 429, 500, 503

---

## 7. Fluxo de Requisição Típico (Exemplo: Criar uma Matrícula)

1. **Utilizador autenticado** (role `admin` ou `editor`) acede a `GET /matricula/adicionar` → `registrationController@create`
2. Controller carrega inscrições com cursos e pagamentos, e turmas abertas com contagem de vagas → devolve `admin/registration/create/index.blade.php`
3. Utilizador preenche formulário (inscrição, turma, ano lectivo, data, estado, notas) e submete `POST /matricula` → `registrationController@store`
4. Validações de negócio executadas:
   - Turma pertence ao mesmo curso da inscrição?
   - Turma tem vaga disponível?
   - Não existe duplicata?
   - Se estado for `Activa`/`Concluída`, pagamento da inscrição está confirmado?
5. Dentro de `DB::transaction`:
   - Gera `student_number` se confirmado
   - Cria a `Registration`
   - Vincula pagamentos pendentes da inscrição à matrícula
   - Actualiza estado da inscrição para `Matriculado`
6. Redireciona para `registration.index` com mensagem de sucesso

---

## 8. Testes e Qualidade de Código

* **PHPUnit:** 91 testes aprovados (conforme `RELATORIO_PROJECTO.md`)
* **Laravel Pint:** sem erros de formatação
* **Factories:** `database/factories/UserFactory.php` (apenas User)
* **Seeders:** `database/seeders/DatabaseSeeder.php`
* **Comando de teste:** `php artisan test` ou `vendor/bin/phpunit`
* **Formatação:** `vendor/bin/pint --dirty --format agent`

---

## 9. Como Instalar e Executar

```bash
# 1. Instalar dependências PHP
composer install

# 2. Copiar ambiente e gerar chave
cp .env.example .env
php artisan key:generate

# 3. Configurar base de dados no .env (DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD)

# 4. Executar migrations
php artisan migrate

# 5. (Opcional) Executar seeders
php artisan db:seed

# 6. Instalar dependências front-end e build
npm install
npm run build   # ou npm run dev para desenvolvimento

# 7. Servidor de desenvolvimento
php artisan serve

# 8. Executar testes
php artisan test

# 9. Formatar código PHP
vendor/bin/pint --dirty --format agent
```

### Primeiro utilizador
Não há registo público automático. O primeiro admin deve ser criado directamente na base de dados ou via tinker, e depois utilzará `/solicitar-acesso` para que outros utilizadores possam ser aprovados pelo administrador.

---

## 10. Resumo das Features e Ficheiros-Chave

| Feature | Controller | Modelo | Service | View principal |
|---------|-----------|--------|---------|----------------|
| Autenticação / Pedido de acesso | `AuthController` | `AccessRequest` | — | `auth/login`, `auth/request-access` |
| Dashboard | `dashboardController` | vários | — | `admin/dashboard/index` |
| Cursos | `courseController` | `Course` | — | `admin/course/{list,create,details,edit}` |
| Salas de aula | `classroomController` | `Classroom` | — | `admin/classroom/{list,create,details,edit}` |
| Formadores | `teacherController` | `Teacher` | — | `admin/teacher/{list,create,details,edit}` |
| Turmas | `roomController` | `Room` | — | `admin/room/{list,create,details,edit}` + `listOfStudents` |
| Inscrições | `enrollmentController` | `Enrollment` | — | `admin/enrollment/{list,create,details,edit}` |
| Matrículas | `registrationController` | `Registration` | — | `admin/registration/{list,create,details,edit}` |
| Pagamentos / Factura | `paymentController` | `Payment` | `PaymentEnrollmentSyncService` | `admin/payment/{list,create,details,edit,invoice}` |
| Utilizadores / Pedidos | `UserController` | `User`, `AccessRequest` | — | `admin/user/{list,create,edit}` |
| Relatório de adesão | `ReportController` | `Course`, `Enrollment`, `Registration`, `Payment` | — | `admin/report/course-adoption/{index,print}` |

---

*Documentação gerada a partir da análise do código-fonte do projecto Academia (Centro de Formação) — Laravel 13, PHP 8.4.*
