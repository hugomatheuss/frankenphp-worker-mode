<?php

#Garbage collector
gc_enable();

function worker_log(string $message): void
{
    error_log($message);
}

$estoqueSimulado = [
    'combustivel_foguete' => 10,
    'bateria_quantica'    => 5
];

$totalRequests = 0;
$maxRequests = 20;

worker_log("[BOOTSTRAP] Worker iniciado. Max Requests configurado para: $maxRequests");

for ($nbRequests = 1; $nbRequests <= $maxRequests; ++$nbRequests) {
    
    $keepRunning = frankenphp_handle_request(function () use (&$estoqueSimulado, &$totalRequests, $nbRequests, $maxRequests) {
        $totalRequests++;
        
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        header('Content-Type: application/json');

        // Simulando memory leak
        global $historicoVazado;
        $historicoVazado[] = str_repeat("DADO_PESADO_DE_LOG_", 5000); // Adiciona ~100kb por request

        if ($uri === '/status' && $method === 'GET') {
            echo json_encode([
                'status' => 'sucesso',
                'request_atual_do_processo' => $nbRequests,
                'limite_do_processo' => $maxRequests,
                'total_geral_atendido' => $totalRequests,
                'memoria_ram_atual' => round(memory_get_usage() / 1024 / 1024, 2) . ' MB',
                'memoria_ram_pico' => round(memory_get_peak_usage() / 1024 / 1024, 2) . ' MB'
            ]);
            return;
        }

        if ($uri === '/estoque' && $method === 'GET') {
            echo json_encode([
                'status' => 'sucesso',
                'worker_req_count' => $totalRequests,
                'dados' => $estoqueSimulado
            ]);
            return;
        }

        if ($uri === '/estoque/baixa' && $method === 'POST') {
            $input = json_decode(file_get_contents('php://input'), true);
            $produto = $input['produto'] ?? '';
            $arquivoBanco = '/app/estoque.json';

            $banco = json_decode(file_get_contents($arquivoBanco), true);

            if (isset($banco[$produto])) {
                if ($banco[$produto] > 0) {
                    
                    // Simula um delay de I/O ou processamento para forçar as 
                    // threads do FrankenPHP a se entrelaçarem na leitura/escrita
                    usleep(10000);

                    $banco[$produto]--;

                    file_put_contents($arquivoBanco, json_encode($banco));

                    echo json_encode([
                        'status' => 'sucesso',
                        'mensagem' => "Baixa computada para $produto",
                        'novo_estoque' => $banco[$produto]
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

    gc_collect_cycles();

    $ramAtual = round(memory_get_usage() / 1024 / 1024, 2);
    worker_log("[MONITOR] Request #$nbRequests processado. RAM Utilizada: {$ramAtual} MB");

    if (!$keepRunning) {
        worker_log("[SHUTDOWN] Caddy solicitou a parada do Worker.");
        break;
    }
}