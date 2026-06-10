# 🏗️ Guía de Arquitecturas de Software — Ejercicios

Repositorio con los 7 ejercicios de arquitecturas de software basados en la guía:
https://velamds.github.io/ADSO/guia-arquitectura.html

---

## Estructura del repositorio

```
arquitecturas/
├── 1-monolitica/
│   ├── index.php          ← código del ejercicio
│   └── explicacion.md     ← respuestas escritas
├── 2-capas/
│   ├── index.php
│   └── explicacion.md
├── 3-microservicios/
│   ├── index.php
│   └── explicacion.md
├── 4-eventos/
│   ├── index.php
│   └── explicacion.md
├── 5-hexagonal/
│   ├── index.php
│   └── explicacion.md
├── 6-mvc/
│   ├── index.php
│   └── explicacion.md
└── 7-cqrs/
    ├── index.php
    └── explicacion.md
```

---

## Cómo ejecutar los ejemplos

Requiere PHP 8.1+ con extensión SQLite3:

```bash
php 1-monolitica/index.php
php 2-capas/index.php
php 3-microservicios/index.php
php 4-eventos/index.php
php 5-hexagonal/index.php
php 6-mvc/index.php
php 7-cqrs/index.php
```

---

## Resumen de arquitecturas

| # | Arquitectura | Patrón clave | Caso de uso |
|---|---|---|---|
| 1 | Monolítica | Todo en un artefacto | Apps pequeñas, prototipos |
| 2 | En Capas | Presentación → Aplicación → Dominio → Infraestructura | Apps empresariales |
| 3 | Microservicios | Servicios independientes + API Gateway | Sistemas grandes, multi-equipo |
| 4 | Orientada a Eventos | Productor → Event Bus → Consumidores | Flujos asíncronos desacoplados |
| 5 | Hexagonal | Dominio + Puertos + Adaptadores | Alta testeabilidad |
| 6 | MVC | Model · View · Controller | Aplicaciones web estándar |
| 7 | CQRS | Commands (escritura) / Queries (lectura) | Alta carga, auditoría |