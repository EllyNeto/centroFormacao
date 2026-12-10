# Cronograma do Projecto — Academia (Centro de Formação)

- **Projecto:** Sistema Integrado de Gestão do Centro de Formação (**Academia**)
- **Stack:** Laravel 13 (`^13.17`) · PHP 8.4 · MySQL · Bootstrap 5 / Select2 / Chart.js · PHPUnit
- **Branch activa:** `eneto01` (22 commits acumulados; 12 commits à frente de `origin/eneto01`; `main` parada em `04/11/2026`)
- **Última actualização:** 07/12/2026

---

## Parte 1 — Cronograma Realizado (Consoante os Commits)

### Resumo por Fase

| Fase | Período | Commits | Principais Entregas |
| :--- | :--- | :--- | :--- |
| **Fase 1 — Arranque e Estrutura Base (Laravel 13)** | 03/11 – 04/11/2026 | `4c62aa9`, `2583deb`, `06811ee`, `4042c83`, `856ad1a`, `7b207e8`, `d29dc16`, `a2c538b`, `f6cf43a` | Inicialização do repositório, limpeza de ficheiros pesados (`vendor`), criação do projecto em **Laravel 13**, estrutura base completa e documentação inicial (`README.md`). |
| **Fase 2 — Recorte da Interface (Template)** | 17/11/2026 | `9ff4799` | Integração do recorte visual do painel administrativo (layouts Blade, CSS, JS e assets base). |
| **Fase 3 — Módulos Académicos Core (CRUDs)** | 20/11 – 22/11/2026 | `395067f`, `2b142db`, `9e1306a`, `07f80c0` | Implementação dos módulos de **Cursos**, **Salas de Aula**, **Formadores**, **Turmas**, **Inscrições** e **Matrículas** com migrations, models, controllers, views e testes iniciais. |
| **Fase 4 — Financeiro, RBAC, Relatórios e Redesign** | 24/11 – 25/11/2026 | `c198a85`, `7ecd61b` | Módulo de **Pagamentos e Factura A4**, serviço `PaymentEnrollmentSyncService`, **Relatório de Adesão aos Cursos**, pauta imprimível/CSV de turmas, **Autenticação + RBAC** (`admin`/`editor`/`viewer`), gestão de utilizadores, páginas de erro personalizadas, navegação PJAX, modo claro/escuro e `RELATORIO_PROJECTO.md`. |
| **Fase 5 — Estabilização, Integridade e Performance** | 26/11/2026 | `c91817d`, `8bcd475`, `a0403a6`, `2c620bb` | Correcção de testes sem GD; imutabilidade de pagamentos confirmados e cálculos em cêntimos inteiros; locks de sequência; guardas de `viewer` nas vistas de detalhe; detecção de conflitos de horário nas turmas; normalização de BI/telefone; protecção de integridade de cursos/salas; `preventLazyLoading`, `Africa/Luanda` / `pt_AO` e admin seeder via `.env`. |
| **Fase 6 — Evolução dos 8 Módulos** | 27/11/2026 | `004832c` | Saldos/créditos e pagamentos parciais; taxas adicionais; **Recibo A4** com valor por extenso (`AmountInWords`); anulação de pagamentos; métricas por género nos relatórios; dashboard académico; **Form Requests** para todos os módulos; paleta Azul Institucional; Lista Nominal. |
| **Fase 7 — Recuperação de Senha, Alertas e Dados Demo** | 06/12/2026 | `23ee095` | Remoção do fluxo de pedidos de acesso (`access_requests`); fluxo de **Recuperação/Redefinição de Palavra-passe** (`PasswordResetController`); redesign do login; alertas de validação padronizados em todos os formulários; criação de 7 novas Factories + `DemoDataSeeder` + testes; criação de `ANALISE_PROJECTO.md`. |
| **Em Curso (Alterações Locais Não Commitadas)** | 07/12/2026 | *Working tree* | Alteração do turno **`Pós-Laboral` → `Noite`** em 19 ficheiros (controllers, Form Requests, factories, seeder, views, testes e documentação). |

### Histórico Detalhado de Commits

| Data | Hash | Autor | Descrição |
| :--- | :--- | :--- | :--- |
| 03/11/2026 | `4c62aa9` | EllyNeto | Initial commit (`README.md`) |
| 03/11/2026 | `2583deb` | eneto | Adiciona a estrutura e o readme do projecto (envio inicial) |
| 03/11/2026 | `06811ee` | eneto | Adiciona `ESTRUTURA_DO_PROJETO.md` e actualiza `README.md` |
| 03/11/2026 | `4042c83` | eneto | Limpeza de ficheiros pesados (`vendor`) e ajuste do `README.md` |
| 04/11/2026 | `856ad1a` | eneto | Adiciona o projecto na versão 13 do Laravel |
| 04/11/2026 | `7b207e8` | eneto | `feat:` adiciona estrutura completa do projecto Laravel 13 |
| 04/11/2026 | `d29dc16` | eneto | Alteração no arquivo `README.md` |
| 04/11/2026 | `a2c538b` | EllyNeto | Actualização do `README.md` (branch `eneto`) |
| 04/11/2026 | `f6cf43a` | EllyNeto | Actualização do `README.md` (branch `main`) |
| 17/11/2026 | `9ff4799` | eneto | Adiciona o recorte do sistema (template e assets) |
| 20/11/2026 | `395067f` | eneto | CRUD de Cursos e Salas de Aula (`course` e `classroom`) |
| 22/11/2026 | `2b142db` | eneto | CRUD de Formadores (`teacher`) |
| 22/11/2026 | `9e1306a` | eneto | CRUD de Turmas (`room`) |
| 22/11/2026 | `07f80c0` | eneto | CRUD de Inscrições e Matrículas (`enrollment` e `registration`) |
| 24/11/2026 | `c198a85` | eneto | CRUD de Pagamentos, Perfis/RBAC, Utilizadores, Relatórios, Redesign e Testes |
| 25/11/2026 | `7ecd61b` | eneto | Ajustes na autenticação e no menu |
| 26/11/2026 | `c91817d` | eneto | `test:` correcção do setup base de autenticação e fixtures PNG sem GD |
| 26/11/2026 | `8bcd475` | eneto | `fix(finance,rbac):` imutabilidade de pagamentos confirmados, cêntimos inteiros, locks de sequência e guardas de `viewer` nas vistas de detalhe |
| 26/11/2026 | `a0403a6` | eneto | `fix(validation,select2):` integridade de cursos/salas, conflito de horários em turmas, normalização de BI/telefone e pesquisa Select2 em pagamentos |
| 26/11/2026 | `2c620bb` | eneto | `chore(perf,config):` `preventLazyLoading`, `Africa/Luanda` e `pt_AO`, admin seeder via `.env` e limpeza de regex PJAX |
| 27/11/2026 | `004832c` | eneto | `feat:` evolução em 8 módulos (saldos/créditos, taxas extras, recibo A4, anulação, taxas por género, dashboard académico, Form Requests, Azul Institucional, Lista Nominal) |
| 06/12/2026 | `23ee095` | eneto | Alteração do login, recuperação de palavra-passe, remoção de `access_requests`, alertas padronizados, factories, `DemoDataSeeder` e `ANALISE_PROJECTO.md` |

---

## Parte 2 — Cronograma do Que Falta Fazer

> **Nota:** Vários itens do antigo `RELATORIO_PROJECTO.md` (24/11/2026) já foram concluídos entre 26/11 e 06/12 (guardas de `viewer` nos detalhes, `EnrollmentFeatureTest` e `TeacherFeatureTest`, pagamentos parciais/saldos, recuperação de palavra-passe, `DemoDataSeeder` e factories). A lista abaixo reflecte apenas o que **ainda falta** no estado actual do projecto.

### Etapa 1 — Fecho de Pendências Imediatas e Higiene do Repositório *(1–2 dias)*
- [ ] **Commit e sincronização Git**: validar testes após a alteração `Pós-Laboral` → `Noite`, commitar os 19 ficheiros modificados, fazer `push` dos commits pendentes em `eneto01` e integrar (`merge`/PR) na branch `main`.
- [ ] **Padronizar nomes de Controllers (PSR-4 / Linux case-sensitive)**: renomear `courseController`, `classroomController`, `dashboardController`, `enrollmentController`, `paymentController`, `registrationController`, `roomController` e `teacherController` para StudlyCase (`CourseController`, `PaymentController`, etc.) e actualizar `routes/web.php`.
- [ ] **Limpeza técnica e alinhamento de documentação**:
  - Actualizar `ANALISE_PROJECTO.md` (ainda referencia `access_requests`, `/solicitar-acesso` e apenas `UserFactory`).
  - Se ainda estiver em pré-produção, consolidar/remover o par redundante de migrations `create_access_requests_table` + `drop_access_requests_table`.
  - Remover ficheiros temporários soltos na raiz (ex.: `teste.txt`).

### Etapa 2 — Gestão de Conta, Segurança e E-mails Reais *(3–4 dias)*
- [ ] **Página "O Meu Perfil" (`/perfil`)**: permitir que cada utilizador autenticado actualize o próprio nome e altere a palavra-passe (com validação da palavra-passe actual), sem depender do administrador.
- [ ] **Estado Activo/Inactivo de Utilizadores (`is_active`)**: permitir suspender e reactivar contas sem eliminar histórico, bloqueando o login de contas suspensas no `AuthController`.
- [ ] **Configuração de E-mails Transaccionais (SMTP + Fila)**: substituir `MAIL_MAILER=log` por envio real (Mailpit em dev / SMTP em produção) para recuperação de palavra-passe (`PasswordResetController`) e e-mail de boas-vindas ao criar conta.
- [ ] **Tratamento explícito de erros HTTP em PJAX**: melhorar em `public/js/academia-ui.js` o feedback visual e o tratamento de respostas `403`, `419` (sessão expirada) e `500` durante navegação PJAX.

### Etapa 3 — Auditoria e Pesquisa Global Real *(4–5 dias)*
- [ ] **Registo de Auditoria (`activity_logs`)**: registar utilizador, data/hora e detalhes em eventos críticos (criação/edição/eliminação de utilizadores, alteração de nível RBAC, confirmação e anulação de pagamentos, confirmação de matrículas) com ecrã de consulta exclusivo para `admin`.
- [ ] **Pesquisa Global no Servidor (`/pesquisa?q=...`)**: ligar a barra de pesquisa do cabeçalho (`resources/views/layout/header.blade.php`, hoje limitada a atalhos estáticos de menu) a resultados reais de cursos, turmas, formandos (nome, BI, nº de estudante) e facturas.

### Etapa 4 — Ciclo Académico Completo *(1–2 semanas)*
- [ ] **Controlo de Assiduidade (Presenças) por Turma**: registo de presenças/faltas por sessão/aula, cálculo automático da taxa de assiduidade por formando e integração na pauta da turma.
- [ ] **Notas / Avaliações Finais**: lançamento de notas por turma, cálculo automático de estado (Aprovado / Reprovado) e fecho de turma (`Concluída`).
- [ ] **Emissão de Certificados e Declarações A4**: geração de certificado de conclusão e declaração de matrícula/frequência em formato A4 (pronto a imprimir/PDF) condicionado à confirmação da matrícula e regularização financeira.

### Etapa 5 — Preparação para Produção e Entrega Final *(3–4 dias)*
- [ ] **Hardening e Deploy**: configurar `.env` de produção (`APP_ENV=production`, `APP_DEBUG=false`, `APP_NAME=Academia`, HTTPS), executar `php artisan optimize`, activar `queue:work` e agendar backups automáticos da base de dados MySQL.
- [ ] **Validação Final (UAT)**: correr toda a suite PHPUnit + `vendor/bin/pint --dirty --format agent`, validar `php artisan migrate:fresh --seed` no servidor alvo e testar integralmente os 3 perfis (`admin`, `editor`, `viewer`) em desktop e mobile (modo claro e escuro).

---

## Resumo do Progresso

```text
[████████████████████░░░░░] ~75-80% do MVP Operacional Completo
  ✓ Base Laravel 13 + Layout Academia + PJAX + Dark Mode
  ✓ CRUDs Core (Cursos, Salas, Formadores, Turmas, Inscrições, Matrículas)
  ✓ Financeiro (Pagamentos, Parciais/Saldos, Taxas, Factura A4, Recibo A4, Anulação)
  ✓ Relatórios (Adesão, Género, Impressão A4, Exportação CSV, Lista Nominal)
  ✓ Autenticação, Recuperação de Senha, RBAC, Factories, DemoDataSeeder e Testes
  ○ Pendente imediato: Commit/Merge para main + Controllers StudlyCase + Docs
  ○ Pendente funcional: Perfil/is_active, SMTP real, Auditoria, Pesquisa Global, Assiduidade, Notas & Certificados
  ○ Pendente entrega: Deploy em produção + Backups + UAT
```
