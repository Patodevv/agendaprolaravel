# AgendaPro

Agenda de contatos desenvolvida em Laravel, com autenticação, organização de contatos pessoais e profissionais, exportação em PDF e administração de usuários.

## Funcionalidades

- Cadastro, login, logout e gerenciamento do perfil.
- Ativação e desativação de usuários pelo administrador.
- Cadastro, edição e exclusão de contatos vinculados ao usuário autenticado.
- Busca de contatos por nome ou e-mail.
- Categorias Pessoal, Trabalho e Outros, com telefone, anotações e foto.
- Dashboard com totais de contatos e indicadores administrativos.
- Exportação da agenda em PDF.

Novos usuários começam inativos. O administrador deve liberar o acesso em **Gestão de Usuários**.

## Tecnologias

- Laravel 13 e PHP 8.4.
- Laravel Breeze para autenticação.
- Blade, Tailwind CSS, Alpine.js e Vite.
- SQLite na configuração local; conexão MySQL disponível em `config/database.php`.
- DomPDF para geração de PDFs.
- PHPUnit para testes e Laravel Pint para formatação de código.

## Como abrir neste computador

A instalação já está preparada em:

```text
C:\xampp\htdocs\proagenda-main\proagenda-main
```

1. Abra a pasta `C:\xampp\htdocs\proagenda-main` no Explorador de Arquivos.
2. Dê dois cliques em **iniciar-proagenda.cmd**.
3. O navegador padrão abrirá o [AgendaPro](http://127.0.0.1:8000).

O iniciador mantém o servidor em segundo plano. Depois de reiniciar o computador, execute o arquivo novamente. Apache e MySQL do XAMPP não são necessários para esta configuração com SQLite.

Os arquivos `iniciar-proagenda.cmd` e `iniciar-proagenda.ps1` estão na pasta acima da aplicação e foram preparados para esta instalação. Eles dependem do PHP separado instalado em `%LOCALAPPDATA%\ProAgenda\runtime`; não instalam as dependências automaticamente.

### Conta administrativa inicial

| Campo | Valor |
| --- | --- |
| E-mail | `admin@admin.com` |
| Senha | `admin123` |

A conta é criada pelo `AdminSeeder`. Essas são credenciais de desenvolvimento local; altere a senha antes de disponibilizar o sistema para outras pessoas. Executar o seeder novamente redefine os dados e a senha dessa conta.

## Requisitos para uma nova instalação

- PHP **8.4.1 ou superior**, compatível com o `composer.lock` atual. O PHP 8.2 do XAMPP não atende às dependências.
- Composer 2.
- Node.js 22.12 ou superior e npm. O Vite instalado também aceita Node.js 20 a partir da versão 20.19.
- Extensões PHP exigidas pelo Composer, além de `pdo_sqlite` para o banco local, `fileinfo` para uploads e `gd` para processamento de imagens.

Verifique o ambiente:

```powershell
php -v
composer --version
node --version
npm.cmd --version
```

Neste computador, para usar o PHP separado em uma sessão do PowerShell:

```powershell
$projectPhpDir = (Get-Content "$env:LOCALAPPDATA\ProAgenda\runtime\php-path.txt" -Raw).Trim()
$env:Path = "$projectPhpDir;$env:Path"
php -v
```

Essa alteração do `PATH` vale somente para o terminal atual.

## Instalação manual no Windows

Os passos abaixo são para uma **nova instalação**. A cópia já configurada neste computador pode ser aberta diretamente pelo iniciador.

### 1. Entre na pasta da aplicação e crie o ambiente

Execute os comandos na pasta que contém o arquivo `artisan`:

```powershell
Set-Location 'C:\xampp\htdocs\proagenda-main\proagenda-main'
if (-not (Test-Path '.env')) {
    Copy-Item '.env.example' '.env'
}
```

Ajuste estes valores no `.env`:

```dotenv
APP_NAME=AgendaPro
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
APP_FAKER_LOCALE=pt_BR

DB_CONNECTION=sqlite
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

Para SQLite, deixe `DB_DATABASE` sem definição para usar o arquivo padrão `database/database.sqlite`. Não reutilize o nome de um banco MySQL nessa variável.

### 2. Instale as dependências e prepare o banco

```powershell
composer install
composer check-platform-reqs
php artisan key:generate --no-interaction

if (-not (Test-Path 'database/database.sqlite')) {
    New-Item -ItemType File -Path 'database/database.sqlite' | Out-Null
}

php artisan migrate --seed --no-interaction
php artisan storage:link --no-interaction
npm.cmd ci --ignore-scripts
npm.cmd run build
```

Gere a chave apenas na preparação de uma instalação nova. Preserve o `.env`, a chave e o banco nas próximas inicializações.

O comando `storage:link` disponibiliza as fotos dos contatos. Os arquivos CSS e JavaScript compilados ficam em `public/build`.

### 3. Inicie o servidor

```powershell
php artisan serve --host=127.0.0.1 --port=8000 --no-interaction
```

Acesse o [sistema no navegador](http://127.0.0.1:8000). Nesse modo, mantenha o terminal aberto e use **Ctrl+C** para parar o servidor.

Para trabalhar no CSS ou JavaScript com atualização automática, mantenha o servidor PHP ativo e execute em outro terminal, na mesma pasta:

```powershell
npm.cmd run dev
```

Ao encerrar o Vite, execute `npm.cmd run build` para gerar os arquivos atualizados.

## Testes e verificações

Na pasta da aplicação, com o PHP compatível selecionado:

```powershell
php artisan test --compact
composer check-platform-reqs
composer audit
```

Os testes usam SQLite em memória, conforme `phpunit.xml`.

Na última verificação, em **26/11/2026**, 20 testes passaram e 5 falharam em `ProfileTest`. Essas falhas já existiam: a fábrica cria usuários inativos, e o middleware redireciona as solicitações de perfil para o login. A auditoria de dependências registrou 14 alertas em 6 pacotes, pendentes de atualização.

Login administrativo, dashboard, criação, edição, busca e exclusão de contatos, exportação PDF e arquivos de CSS/JavaScript foram validados no ambiente local.

## Solução de problemas

| Situação | O que conferir |
| --- | --- |
| O navegador não abre o sistema | Execute `iniciar-proagenda.cmd` ou inicie o servidor manualmente. |
| Erro de versão do PHP | Use o PHP separado; confira `php -v` e `composer check-platform-reqs`. |
| Porta 8000 ocupada | Identifique o programa que está usando a porta. No modo manual, é possível escolher outra porta com `--port` e ajustar `APP_URL`. |
| Erro de chave da aplicação | Em uma instalação nova, execute `php artisan key:generate --no-interaction`. |
| Erro de banco ou tabela ausente | Confira `DB_CONNECTION`, o arquivo SQLite e execute as migrations pendentes com `php artisan migrate --no-interaction`. |
| Tela sem estilos ou erro de manifesto do Vite | Execute `npm.cmd ci --ignore-scripts` e `npm.cmd run build`. |
| Fotos não aparecem | Confira o link `public/storage` e execute `php artisan storage:link --no-interaction` se ainda não existir. |
| Conta inativa | Entre como administrador e ative o usuário em **Gestão de Usuários**. |
| E-mail de recuperação não chega | `MAIL_MAILER=log` grava as mensagens no log; envio real exige configurar um serviço de e-mail. |

Os logs ficam em `storage/logs/laravel.log`. O iniciador local também grava `storage/logs/servidor-local.log` e `storage/logs/servidor-local-erros.log`.

Para copiar os dados locais, preserve `database/database.sqlite`, `storage/app/public` e o `.env` com a chave da aplicação. Faça a cópia com o servidor parado. Não publique esses arquivos com dados pessoais ou credenciais.
