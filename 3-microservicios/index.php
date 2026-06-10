<?php
// ============================================================
// EJERCICIO 3 — Arquitectura de Microservicios
// ApiGateway con enrutamiento, timeout, log y error estándar
// ============================================================

class GatewayException extends RuntimeException {}

class ApiGateway {
    // Mapa de servicios a sus URLs base
    private array $serviceUrls = [
        'users'    => 'http://user-service/api',
        'orders'   => 'http://order-service/api',
        'payments' => 'http://payment-service/api',
    ];

    private array $logs = [];
    private int   $timeoutSeconds = 3;

    // ── Enrutamiento principal ────────────────────────────────
    public function handle(array $request): array {
        $service = $request['service'] ?? null;
        $path    = $request['path']    ?? '/';
        $method  = strtoupper($request['method'] ?? 'GET');
        $body    = $request['body']    ?? [];

        // Validar que el servicio exista
        if (!$service || !isset($this->serviceUrls[$service])) {
            $known = implode(', ', array_keys($this->serviceUrls));
            return $this->errorResponse(
                404,
                "Servicio '{$service}' no encontrado. Servicios disponibles: {$known}"
            );
        }

        $url       = $this->serviceUrls[$service] . $path;
        $startTime = microtime(true);

        try {
            $response = $this->forwardRequest($method, $url, $body);
            $elapsed  = round((microtime(true) - $startTime) * 1000, 2); // ms
            $this->log($method, $service, $elapsed, 200);
            return $response;

        } catch (GatewayException $e) {
            $elapsed = round((microtime(true) - $startTime) * 1000, 2);
            $this->log($method, $service, $elapsed, 504);
            return $this->errorResponse(504, $e->getMessage());
        }
    }

    // ── Simula el reenvío con timeout ─────────────────────────
    private function forwardRequest(string $method, string $url, array $body): array {
        // En producción usaríamos cURL con CURLOPT_TIMEOUT
        // Aquí simulamos la llamada y el timeout

        $context = stream_context_create([
            'http' => [
                'method'  => $method,
                'timeout' => $this->timeoutSeconds,
                'header'  => "Content-Type: application/json\r\n",
                'content' => json_encode($body),
                'ignore_errors' => true,
            ]
        ]);

        // Simulación: fingimos que el servicio responde
        // (en real: $result = @file_get_contents($url, false, $context))
        $simulatedResponses = [
            'http://user-service/api/users'    => ['users' => [['id'=>1,'name'=>'Ana'],['id'=>2,'name'=>'Luis']]],
            'http://order-service/api/orders'  => ['orders' => [['id'=>'ord_1','total'=>99.90]]],
            'http://payment-service/api/pay'   => ['status' => 'processed', 'txn' => 'txn_abc'],
        ];

        // Simular un servicio caído (timeout) si la URL no está en la lista
        if (!isset($simulatedResponses[$url])) {
            // Simula que esperamos y luego falla
            throw new GatewayException(
                "Timeout: el servicio en '{$url}' no respondió en {$this->timeoutSeconds}s."
            );
        }

        return ['status' => 200, 'data' => $simulatedResponses[$url]];
    }

    // ── Registro de peticiones ────────────────────────────────
    private function log(string $method, string $service, float $ms, int $statusCode): void {
        $entry = [
            'timestamp'   => date('Y-m-d H:i:s'),
            'method'      => $method,
            'service'     => $service,
            'response_ms' => $ms,
            'status'      => $statusCode,
        ];
        $this->logs[] = $entry;
        echo "📋 LOG [{$entry['timestamp']}] {$method} → {$service} | {$ms}ms | HTTP {$statusCode}\n";
    }

    // ── Respuesta de error estándar ───────────────────────────
    private function errorResponse(int $code, string $message): array {
        return [
            'status'  => $code,
            'error'   => true,
            'message' => $message,
            'data'    => null,
        ];
    }

    public function getLogs(): array {
        return $this->logs;
    }
}

// ── EJECUCIÓN ─────────────────────────────────────────────────
$gateway = new ApiGateway();

echo "=== Petición al servicio de usuarios ===\n";
$r1 = $gateway->handle(['service' => 'users', 'path' => '/users', 'method' => 'GET']);
echo "Respuesta: " . json_encode($r1['data'] ?? $r1['message']) . "\n\n";

echo "=== Petición al servicio de órdenes ===\n";
$r2 = $gateway->handle(['service' => 'orders', 'path' => '/orders', 'method' => 'GET']);
echo "Respuesta: " . json_encode($r2['data'] ?? $r2['message']) . "\n\n";

echo "=== Petición con timeout (servicio de pagos — ruta desconocida) ===\n";
$r3 = $gateway->handle(['service' => 'payments', 'path' => '/pay', 'method' => 'POST', 'body' => ['amount' => 50]]);
echo "Respuesta: " . json_encode($r3['data'] ?? $r3['message']) . "\n\n";

echo "=== Petición a servicio inexistente ===\n";
$r4 = $gateway->handle(['service' => 'inventory', 'path' => '/items']);
echo "Respuesta: {$r4['message']}\n\n";

echo "=== Log completo ===\n";
foreach ($gateway->getLogs() as $log) {
    print_r($log);
}

/*
 * NOTAS DE DISEÑO
 *
 * El ApiGateway implementa tres responsabilidades clave:
 *
 * 1. ENRUTAMIENTO: mapea el campo 'service' al URL real del microservicio.
 *    Si se agrega un nuevo servicio, solo se modifica el array $serviceUrls.
 *
 * 2. TIMEOUT: en producción con cURL se usaría CURLOPT_TIMEOUT = 3.
 *    Aquí lo simulamos lanzando GatewayException. El error estándar devuelto
 *    (HTTP 504 Gateway Timeout) permite al cliente saber exactamente qué falló.
 *
 * 3. LOGGING: cada petición queda registrada con timestamp, método, servicio
 *    y tiempo de respuesta. Esto es fundamental en microservicios para rastrear
 *    problemas de latencia o servicios caídos.
 */