# Catálogo e estoque API

API didática para aulas de desenvolvimento de software. O projeto permite estudar autenticação, validação, filtros e paginação em uma API REST, além de registrar entradas e saídas de estoque com segurança contra requisições repetidas.

## Funcionalidades

- Tokens de acesso com perfis de leitura e escrita.
- Cadastro e consulta de categorias e produtos.
- Busca, filtros validados e paginação.
- Movimentações de estoque com histórico e chave de idempotência.
- Controle transacional do saldo e respostas JSON padronizadas.

## Tecnologias

PHP 8.4, Laravel 13, PostgreSQL 18 e Laravel Sanctum.

## Executar localmente

Requisitos: PHP 8.3 ou superior com pdo_pgsql, Composer 2 e PostgreSQL 18.

Crie o banco demo_catalogo no PostgreSQL e configure DB_PASSWORD no .env. Em seguida, na raiz do repositório:

```powershell
Copy-Item .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8012
```

A API ficará disponível em http://127.0.0.1:8012/api/v1. O seed cria os usuários locais leitor@catalogo.test e editor@catalogo.test, ambos com a senha CatalogoDemo#2026.

## Documentação

- [Contrato OpenAPI](docs/openapi.yaml)
- [Coleção Postman](docs/postman/catalogo.postman_collection.json)
- [Ambiente Postman de exemplo](docs/postman/catalogo-local.postman_environment.json)
- [Exemplo de resposta para saldo insuficiente](docs/screenshots/insufficient-stock.json)

Os dados e as contas são fictícios. O projeto é destinado a fins didáticos e não possui finalidade comercial.