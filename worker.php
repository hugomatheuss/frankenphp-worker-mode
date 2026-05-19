<?php

$estoqueSimulado = [
    'combustivel_foguete' => 10,
    'bateria_quantica'    => 5
];

$totalRequisicoesDoWorker = 0;
$maxRequests = 1000;

for ($nbRequests = 1; $nbRequests <= $maxRequests; ++$nbRequests) {
    
    $keepRunning = frankenphp_handle_request(function () use (&$estoqueSimulado, &$totalRequisicoesDoWorker) {
        $totalRequisicoesDoWorker++;
        
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        header('Content-Type: application/json');

        if ($uri === '/estoque' && $method === 'GET') {
            echo json_encode([
                'status' => 'sucesso',
                'worker_req_count' => $totalRequisicoesDoWorker,
                'dados' => $estoqueSimulado
            ]);
            return;
        }

        if ($uri === '/estoque/baixa' && $method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $produto = $input['produto'] ?? '';

            if (isset($estoqueSimulado[$produto])) {
                if ($estoqueSimulado[$produto] > 0) {
                    $estoqueSimulado[$produto]--;
                    echo json_encode([
                        'status' => 'sucesso',
                        'mensagem' => "Baixa computada para $produto",
                        'novo_estoque' => $estoqueSimulado[$produto]
                    ]);
                } else {
                    http_response_code(400);
                    echo json_encode(['erro' => "Produto $produto esgotado!"]);
                }
            } else {
                http_response_code(404);
                echo json_encode(['erro' => "Produto nao encontrado"]);
            }
            return;
        }

        http_response_code(404);
        echo json_encode(['erro' => 'Rota nao encontrada no worker']);
    });

    if (!$keepRunning) {
        break;
    }
}