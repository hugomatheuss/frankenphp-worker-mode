# FrankenPHP Worker Mode Lab

Laboratorio pratico de API em PHP usando FrankenPHP no modo worker.

O objetivo deste projeto e mostrar como manter estado em memoria entre requisicoes HTTP, evitando bootstrap completo a cada request.

## O que este projeto demonstra

- Worker em loop usando `frankenphp_handle_request`
- Estado compartilhado em memoria por processo worker (estoque simulado)
- API JSON simples com GET e POST
- Execucao via Docker Compose

## Stack

- PHP 8.5+
- FrankenPHP (imagem `dunglas/frankenphp:latest`)
- Caddy embutido no FrankenPHP
- Docker e Docker Compose

## Estrutura

- `worker.php`: loop worker e rotas da API
- `Caddyfile`: configuracao do servidor HTTP e worker
- `docker-compose.yml`: servico da aplicacao e volumes

## Como rodar

1. Suba o container.

```bash
docker compose up -d
```

2. Confira se o servico esta de pe.

```bash
docker compose ps
```

3. Teste a API.

```bash
curl -i http://localhost:8080/estoque
```

Resposta esperada: `HTTP/1.1 200 OK` com JSON contendo o estoque.

## Endpoints

### GET /estoque

Retorna o estado atual do estoque e contador de requisicoes processadas pelo worker.

Exemplo:

```bash
curl -s http://localhost:8080/estoque
```

Resposta exemplo:

```json
{
   "status": "sucesso",
   "worker_req_count": 1,
   "dados": {
      "combustivel_foguete": 10,
      "bateria_quantica": 5
   }
}
```

### POST /estoque/baixa

Da baixa de 1 unidade de um produto.

Exemplo:

```bash
curl -i -X POST http://localhost:8080/estoque/baixa \
   -H 'Content-Type: application/json' \
   -d '{"produto":"combustivel_foguete"}'
```

Resposta exemplo:

```json
{
   "status": "sucesso",
   "mensagem": "Baixa computada para combustivel_foguete",
   "novo_estoque": 9
}
```

## Comportamento de estado em memoria

Se voce chamar `GET /estoque`, depois `POST /estoque/baixa`, e novamente `GET /estoque`, vai perceber que o valor do produto diminui sem reiniciar o processo.

Isso acontece porque o array `$estoqueSimulado` fica em memoria no worker.

## Configuracao importante

No `docker-compose.yml`, o arquivo de configuracao do Caddy deve ser montado em:

- `/etc/frankenphp/Caddyfile`

No `Caddyfile`, o trecho abaixo e essencial para este laboratorio:

- `auto_https off`: evita redirect para HTTPS
- `rewrite * /worker.php`: envia as rotas para o script worker
- `php_server`: integra o processamento PHP