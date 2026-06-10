# Ejercicio 3 — Arquitectura de Microservicios: Explicación

## ¿Qué hice en el código?

Implementé la clase `ApiGateway` que actúa como punto de entrada único para tres microservicios: `users`, `orders` y `payments`.

### Enrutamiento
El gateway tiene un mapa `$serviceUrls` que asocia el nombre del servicio con su URL real:
```
'users'    → http://user-service/api
'orders'   → http://order-service/api
'payments' → http://payment-service/api
```
Cuando llega una petición con `service: 'users'` y `path: '/users'`, construye la URL completa `http://user-service/api/users` y la reenvía.

### Timeout
El método `forwardRequest()` tiene configurado un timeout de 3 segundos (`$this->timeoutSeconds = 3`). Si el servicio no responde, lanza una `GatewayException` que el método `handle()` captura y convierte en una respuesta de error estándar HTTP 504 (Gateway Timeout).

### Logging
Cada petición queda registrada con:
- Timestamp del momento de la petición
- Método HTTP (GET, POST, etc.)
- Nombre del servicio al que se enrutó
- Tiempo de respuesta en milisegundos
- Código HTTP de resultado (200, 504, etc.)

### Respuesta de error estándar
Si el servicio no existe o hay timeout, el gateway siempre devuelve el mismo formato:
```php
['status' => 504, 'error' => true, 'message' => '...', 'data' => null]
```
Esto es importante para que el cliente (frontend o app móvil) tenga un contrato predecible.

---

## ¿Por qué es necesario un API Gateway en microservicios?

Sin gateway, el cliente tendría que conocer la URL de cada microservicio, manejar autenticación por separado en cada uno, y gestionar los timeouts individualmente. El gateway centraliza todo eso en un solo punto.

Además, si un servicio cambia de URL o se agrega uno nuevo, solo se actualiza el gateway. Los clientes no se enteran del cambio interno.

---

## Limitaciones del ejemplo

En producción se usaría cURL con `CURLOPT_TIMEOUT` para hacer la petición HTTP real. Aquí se simuló con respuestas fijas porque el entorno no tiene acceso real a los microservicios. La lógica de enrutamiento, timeout y logging es idéntica a una implementación real.