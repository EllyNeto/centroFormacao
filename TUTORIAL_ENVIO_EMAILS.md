# Tutorial de Configuração e Disparo de Emails — Centro de Formação

Este guia explica passo a passo como está estruturado o sistema de disparo de emails no projecto do **Centro de Formação**, como configurar diferentes servidores de email (Local/Log, Mailtrap, Gmail SMTP e SMTP Institucional), como testar o envio e como criar novos emails no Laravel.

---

## 1. Como o Disparo de Emails Está Organizado no Projecto

O sistema segue a arquitectura nativa do Laravel (**Mailables** + **Vistas Blade** + **Serviço Centralizado**):

| Componente | Localização | Função |
| --- | --- | --- |
| Configuração global | `config/mail.php` e `.env` | Define o driver (`log`, `smtp`, `resend`, etc.), credenciais e remetente padrão |
| Serviço centralizado | `app/Services/EmailNotificationService.php` | Centraliza todos os disparos com tratamento seguro de erros e registo em log |
| Confirmação de Pré-Inscrição | `app/Mail/EnrollmentConfirmationMail.php` | Enviado ao candidato após pré-inscrição no site ou registo na secretaria |
| Confirmação de Pagamento | `app/Mail/PaymentConfirmedMail.php` | Enviado ao formando quando um pagamento é confirmado e o recibo é emitido |
| Confirmação de Matrícula | `app/Mail/RegistrationConfirmedMail.php` | Enviado ao formando quando a matrícula é activada (com n.º de estudante e turma) |
| Contacto do Site | `app/Mail/ContactMessageMail.php` | Encaminha para a secretaria as mensagens do formulário de contactos |
| Email de Teste | `app/Mail/TestMail.php` | Usado pelo comando `php artisan mail:test` para validar a configuração |
| Templates HTML | `resources/views/emails/` | Layout base (`layout.blade.php`) e vistas individuais de cada email |
| Comando de Teste | `app/Console/Commands/SendTestEmailCommand.php` | Permite disparar um email de teste directamente pelo terminal |

### Onde os emails são disparados automaticamente

1. **Pré-Inscrição Online no Site** (`POST /pre-inscricao` → `SiteEnrollmentController@store`): envia `EnrollmentConfirmationMail` com o código `INS-XXXX`.
2. **Nova Inscrição no Painel Admin** (`POST /inscricao` → `EnrollmentController@store`): envia `EnrollmentConfirmationMail` ao candidato.
3. **Confirmação de Pagamento** (`PaymentController@store`, `update` ou `confirm`): envia `PaymentConfirmedMail` com factura, recibo e saldo restante.
4. **Confirmação de Matrícula** (`RegistrationController@store`, `update` ou `confirm`): envia `RegistrationConfirmedMail` com o número oficial de estudante (`EST-AAAA-NNNN`), turma, sala, formador e horário.
5. **Formulário de Contactos do Site** (`POST /contactos` → `SiteController@sendContact`): envia `ContactMessageMail` para o endereço configurado em `MAIL_CONTACT_ADDRESS`, com `Reply-To` apontando para o visitante.
6. **Recuperação de Palavra-passe** (`POST /recuperar-palavra-passe` → `PasswordResetController@sendResetLinkEmail`): usa o sistema nativo de notificações de recuperação do Laravel.

---

## 2. Configurar o Ficheiro `.env`

Abra o ficheiro `.env` na raiz do projecto e escolha **uma** das opções abaixo conforme o seu ambiente.

> **Importante:** Sempre que alterar o ficheiro `.env`, execute o seguinte comando para limpar a cache de configuração:
>
> ```bash
> php artisan config:clear
> ```

---

### Opção A — Modo Desenvolvimento Local (sem enviar emails reais)

Ideal enquanto programa offline ou não quer enviar emails reais. O conteúdo completo do email é gravado no ficheiro `storage/logs/laravel.log`.

```env
MAIL_MAILER=log
MAIL_FROM_ADDRESS="secretaria@academia.ao"
MAIL_FROM_NAME="Centro de Formação"
MAIL_CONTACT_ADDRESS="secretaria@academia.ao"
```

Para ver os emails disparados, abra `storage/logs/laravel.log` ou acompanhe em tempo real no terminal:

```bash
tail -f storage/logs/laravel.log
```

---

### Opção B — Testes Visuais com Mailtrap (Recomendado em Desenvolvimento)

O [Mailtrap](https://mailtrap.io/) captura todos os emails numa caixa de entrada de testes para que possa ver o desenho HTML sem enviar nada a utilizadores reais.

1. Crie uma conta gratuita em `https://mailtrap.io`.
2. Aceda a **Email Testing → Inboxes → My Inbox**.
3. Em **SMTP Settings → Integrations**, seleccione **Laravel 9+**.
4. Copie as credenciais para o seu `.env`:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=SEU_USERNAME_MAILTRAP
MAIL_PASSWORD=SUA_PASSWORD_MAILTRAP
MAIL_FROM_ADDRESS="secretaria@academia.ao"
MAIL_FROM_NAME="Centro de Formação"
MAIL_CONTACT_ADDRESS="secretaria@academia.ao"
```

---

### Opção C — Envio Real com Gmail (SMTP)

O Gmail **não aceita a sua palavra-passe normal** em aplicações externas. É obrigatório gerar uma **Palavra-passe de Aplicação (App Password)**.

#### Passo 1: Gerar a Palavra-passe de Aplicação no Google
1. Aceda à sua Conta Google em `https://myaccount.google.com/security`.
2. Active a **Verificação em 2 passos** (se ainda não estiver activa).
3. Na barra de pesquisa da Conta Google, procure por **Palavras-passe de aplicações** (*App passwords*).
4. Crie uma nova palavra-passe com o nome `Centro de Formação Laravel`.
5. O Google irá gerar um código de **16 caracteres** (ex.: `abcd efgh ijkl mnop`). Remova os espaços ao colar no `.env`.

#### Passo 2: Configurar o `.env` para Gmail (Porta 587 — STARTTLS)

```env
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=seu.email@gmail.com
MAIL_PASSWORD=abcdefghijklmnop
MAIL_FROM_ADDRESS="seu.email@gmail.com"
MAIL_FROM_NAME="Centro de Formação"
MAIL_CONTACT_ADDRESS="seu.email@gmail.com"
```

> **Nota para porta 465 (SMTPS / SSL implícito):** se o seu servidor bloquear a porta 587, utilize `MAIL_PORT=465` e `MAIL_SCHEME=smtps`.

---

### Opção D — Servidor SMTP Institucional / cPanel / Hostinger

Se o Centro de Formação possuir domínio próprio (ex.: `secretaria@centroformacao.ao`), obtenha os dados SMTP no painel do alojamento (cPanel / Webmail) e configure:

```env
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.seudominio.ao
MAIL_PORT=465
MAIL_USERNAME=secretaria@seudominio.ao
MAIL_PASSWORD=SUA_SENHA_DO_EMAIL
MAIL_FROM_ADDRESS="secretaria@seudominio.ao"
MAIL_FROM_NAME="Centro de Formação"
MAIL_CONTACT_ADDRESS="secretaria@seudominio.ao"
```

*(Caso o provedor utilize STARTTLS na porta 587, use `MAIL_SCHEME=null` e `MAIL_PORT=587`.)*

---

## 3. Como Testar o Disparo de Emails

### Teste rápido pelo terminal (Comando Artisan)

O projecto inclui o comando dedicado `mail:test`:

```bash
php artisan config:clear
php artisan mail:test seu-email@exemplo.com
```

Se tudo estiver correcto, verá no terminal:

```text
A enviar email de teste para seu-email@exemplo.com usando o driver 'smtp'...
Email de teste disparado com sucesso!
```

### Teste pela interface do site

1. Inicie o servidor local (`php artisan serve`).
2. Aceda à página de contactos em `/contactos`, preencha o formulário e clique em **Enviar Mensagem**.
3. Aceda à página de pré-inscrição em `/pre-inscricao`, escolha um curso activo, submeta os dados e verifique a chegada do email de confirmação com o código `INS-XXXX`.

---

## 4. Activar Envio em Segundo Plano (Filas / Queues) — Opcional para Produção

Por defeito, os emails são enviados de forma **síncrona** (imediata), o que dispensa processos adicionais em segundo plano durante o desenvolvimento.

Em produção com muitos candidatos em simultâneo, recomenda-se enviar os emails em **fila (background)** para que o site responda instantaneamente sem esperar pelo servidor SMTP:

### Passo 1: Implementar `ShouldQueue` no Mailable desejado

Por exemplo, em `app/Mail/EnrollmentConfirmationMail.php`:

```php
use Illuminate\Contracts\Queue\ShouldQueue;

class EnrollmentConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    // ...
}
```

### Passo 2: Garantir que a tabela de jobs existe e configurar o `.env`

```env
QUEUE_CONNECTION=database
```

Se ainda não executou as migrações:

```bash
php artisan migrate
```

### Passo 3: Iniciar o worker de filas

Em desenvolvimento:

```bash
php artisan queue:work --tries=3
```

Em produção, mantenha o `queue:work` em execução contínua utilizando **Supervisor** ou um serviço `systemd`.

---

## 5. Como Criar um Novo Email no Projecto

Sempre que precisar de adicionar um novo tipo de notificação (por exemplo, um aviso de início de aulas):

### Passo 1: Gerar a classe Mailable

```bash
php artisan make:mail ClassStartReminderMail
```

### Passo 2: Criar a vista Blade em `resources/views/emails/`

Crie `resources/views/emails/class-start-reminder.blade.php` herdando o layout institucional:

```blade
@extends('emails.layout')

@section('title', 'Início das Aulas')
@section('header_subtitle', 'Aviso de Início de Turma')

@section('content')
    <p style="margin-top:0;">Olá, <strong>{{ $studentName }}</strong>,</p>
    <p>Lembramos que as aulas da turma <strong>{{ $roomName }}</strong> iniciam no dia {{ $startDate }}.</p>
@endsection
```

### Passo 3: Configurar `envelope()` e `content()` no Mailable

```php
public function envelope(): Envelope
{
    return new Envelope(
        subject: 'Aviso de Início das Aulas — Centro de Formação',
    );
}

public function content(): Content
{
    return new Content(
        view: 'emails.class-start-reminder',
    );
}
```

### Passo 4: Adicionar o método no `EmailNotificationService`

Adicione um método dedicado em `app/Services/EmailNotificationService.php` chamando `$this->deliverSafely(...)` para beneficiar automaticamente do tratamento seguro de excepções e registo em log.

---

## 6. Resolução de Problemas Comuns

| Sintoma / Erro | Causa Mais Provável | Como Resolver |
| --- | --- | --- |
| O email não chega e não há erro | `MAIL_MAILER=log` ainda está activo no `.env` | Altere para `MAIL_MAILER=smtp` e execute `php artisan config:clear` |
| `535 5.7.8 Username and Password not accepted` (Gmail) | Foi usada a senha normal da conta em vez da App Password | Active 2FA e gere uma Palavra-passe de Aplicação de 16 caracteres |
| `Connection could not be established` / timeout | Porta 587 ou 465 bloqueada pelo firewall/provedor | Teste a porta alternativa (`465` com `MAIL_SCHEME=smtps` ou `587` com `MAIL_SCHEME=null`) |
| Alterações no `.env` não surtem efeito | Cache de configuração desactualizada | Execute `php artisan config:clear` e reinicie o servidor |
| Emails caem na caixa de Spam | Falta de registos DNS no domínio institucional | Configure os registos **SPF**, **DKIM** e **DMARC** no DNS do seu domínio |
| Erro silencioso durante inscrição/pagamento | O `EmailNotificationService` captura falhas SMTP para não bloquear o registo | Consulte a causa exacta em `storage/logs/laravel.log` procurando por `Falha ao disparar email` |
