# BeTalent Payment API - Desafio Nível 2/3

Bem-vindo à API de gerenciamento de pagamentos construída para o desafio técnico da BeTalent. Esta solução aborda as premissas do Nível 3, demonstrando o domínio de organização de código, design de banco de dados, Multi-Gateways com estratégia de fallback, autorização baseada em Roles e TDD utilizando o framework Laravel.

## 🚀 Requisitos e Tecnologias Feitas

* **PHP 8.4** (Via Docker FPM)
* **Laravel 11.x**
* **MySQL 8.0**
* **Redis** (Serviços e Cache)
* **Docker & Docker Compose**
* **Autenticação**: Laravel Sanctum (Bearer Token)
* **Roles Supported**: ADMIN, MANAGER, FINANCE, USER
* **Testes**: PHPUnit/Pest (TDD)

### Diferenciais Implementados (Nível 3)

* Suporte a Checkout com múltiplos produtos (`transaction_products`). O Backend consolida o preço de cada produto para formar o Total cobrado pelo gateway.
* Implementação de um sistema de Controle de Acesso (Middlewares e Roles) dividindo permissões: `ADMIN`, `MANAGER`, `FINANCE`, `USER`.
* Suíte de testes criada no diretório `tests/Feature` abordando Fallback de Gateways via Mocks HTTP (`CheckoutTest`) e ACL (`RoleMiddlewareTest`).
* Serviço Isolado de Gateways (Design Pattern Strategy+Factory) para escalar a *n* plataformas no futuro.
* Infraestrutura Completa (App + DB + Redis + Mocks) rodando sob o `docker-compose.yml`.
  
---

## ⚙️ Como Instalar e Rodar o Projeto

Você precisará de ter o **Docker** e **Docker Compose** instalados na sua máquina. A criação da infraestrutura é altamente automatizada.

1. **Clone o repositório**

   ```bash
   git clone https://github.com/SeuUsuario/betalent-desafio.git
   cd betalent-desafio
   ```
2. **Suba os Containers (Isso fará o build da aplicação no Docker)**
   O comando abaixo irá subir a aplicação, banco MySQL, Redis e os Mocks dos gateways (3001 e 3002).

   ```bash
   docker compose up -d --build
   ```
3. **Acesse o container da Aplicação e execute as Migrations/Seeds**
   O Seed configurará as Roles, Produtos e Gateways Iniciais ativados!

   ```bash
   docker compose exec app php artisan migrate:fresh --seed
   ```

Sua aplicação estará respondendo em **`http://localhost:8000`** e os dados base já estarão populados no MySQL!

---

## 🧪 Rodando os Testes (TDD)

Para comprovar o processo TDD, bem como a validação do Multi-Gateway e dos Middlewares de Roles, execute os testes com o container da aplicação em pé:

```bash
docker compose exec app php artisan test
```

A suíte executará os cenários em `CheckoutTest.php` e `RoleMiddlewareTest.php`.

---

## 🛣️ Detalhamento das Rotas e Headers

Para as rotas privadas, o cabeçalho `Authorization: Bearer {token}` é obrigatório. Obtenha o token através do Endpoint de Login.

### 🔓 Públicas

* **`POST /api/login`**: Informando `email` e `password`. (Exemplo: `admin@betalent.tech` / `password`).
* **`POST /api/checkout`**: Endpoint principal de compra. Recebe o cartão, mock CVV e array de produtos. Se o *Gateway 1* falhar, automaticamente fará fallback do tráfego para o *Gateway 2*.

### 🔒 Privadas (Role: ADMIN, MANAGER, FINANCE)

* **`GET, POST, PUT, DELETE /api/products`** (Gestão de catálogo de produtos).
* **`GET /api/clients`**: Listagem de cartelas de clientes.
* **`GET /api/clients/{id}`**: Detalhamento do cliente com o anexo de suas transações relacionadas (Eager Loading do MySQL).

### 🔒 Privadas (Role: ADMIN, FINANCE)

* **`GET /api/transactions`**: Lista de transações da plataforma.
* **`POST /api/transactions/{id}/refund`**: Rota que envia o pedido de estorno/Chargeback para o gateway em que a compra foi operada com sucesso!

### 🔒 Privadas Exclusivas (Role: ADMIN, MANAGER)

* **`PATCH /api/gateways/{id}/toggle`**: Ativar/Desativar Gateway da rotação do Checkout.
* **`PATCH /api/gateways/{id}/priority`**: Promover Gateways na ordem de tentativas. Ex, passar Gateway 2 para prioridade `1` fará com que este seja o padrão primário.
* **`GET, POST, PUT, DELETE /api/users`** (Exclusivo ADMIN).

---

## 📚 Como Testar a API no Postman (Guia Visual)

Existe um arquivo JSON nativo na raiz (`multigateways_payment_api.json`) contendo as chamadas estáticas dos **Mocks de Gateway**. Porém, para testar a **Nossa Aplicação (A API betalent-app construída)** rodando na porta `8000`, siga o roteiro abaixo.

Certifique-se de configurar o **Header `Accept: application/json`** em TODAS as suas chamadas no Postman para garantir que os erros de validação do Laravel sejam retornados em JSON puro (e não em uma tela de erro HTML).

### 1. Autenticando e gerando Token (Login)

Na sua chamada de **POST `/api/login`**, forneça as credenciais criadas durante o `--seed` (`admin@betalent.tech` / `password`). A API lhe devolverá o Token de acesso.

![Rota Login](betalent-api/assets/rota-login.png)

### 2. Efetuando um Checkout (Multi-Produtos & Fallback)

A rota **POST `/api/checkout`** aceita múltiplos produtos e avalia de forma inteligente qual gateway utilizar. Caso você passe `"cvv": "100"`, o Gateway 1 irá falhar e o sistema fará o fallback (Plano B) passando a compra aprovada para o Gateway 2!

![Rota Checkout](betalent-api/assets/rota-checkout.png)

### 3. Rotas Privadas e Listagens

Para qualquer rota privada (como **GET `/api/transactions`** ou gerenciamento de clientes), acesse a aba **Authorization** do Postman, selecione o Type como **Bearer Token** e cole o token numérico recebido no Passo 1.

![Pegando Rotas Privadas](betalent-api/assets/get-rotas-privadas.png)

## 💡 Dificuldades e Considerações

O desafio foi rico tecnicamente, destacou-se a estruturação para respeitar os Princípios SOLID lidando com diferentes formas de autenticação no Mock. O container oficial do Laravel Sails também foi otimizado para um Dockerfile bruto, evitando conflitos de extensões em ambientes diferentes (Windows/Linux/Mac).

Feito por Alberto Emanuel. 🍀
