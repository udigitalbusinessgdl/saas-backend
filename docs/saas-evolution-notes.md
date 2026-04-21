# SaaS Evolution Notes

Objetivo: guiar evolución a multi-tenant sin sobre-acoplar ni romper delivery actual.

## 1) Reusable core disponible hoy

`IMPLEMENTED` como base reusable:
- Estructura de módulos editoriales
- Contrato API pública v1
- RBAC base
- Media en R2
- Flujo admin + API desacoplado del frontend

## 2) Acoplamientos actuales a un cliente/proyecto

`PARTIAL`:
- Configuración y operación principalmente single-tenant
- Paths/convenciones operativas todavía orientadas a un deployment por cliente
- No existe tenant context transversal en modelos, servicios y políticas

## 3) Qué faltaría para multi-tenant real

`FUTURE PHASE`:
- Tenant model y tenant context obligatorio en request lifecycle
- Tenant scoping en todas las entidades de negocio
- Aislamiento fuerte de media por tenant
- Usuarios/roles scoped por tenant
- Configuración y branding por tenant
- Estrategia de migración de datos y observabilidad por tenant

## 4) Riesgos de mover demasiado pronto

- Incremento de complejidad operativa sin cerrar estabilidad de v1
- Deuda de contrato API si no se congela primero BE/FE
- Riesgo de regressions en delivery actual multi-cliente “manual”

## 5) Recomendación de timing

1. Cerrar Core Web Platform v1 (hardening + QA + playbook).
2. Estandarizar delivery repetible por cliente (sin multi-tenant aún).
3. Iniciar diseño multi-tenant con ADRs y pruebas de concepto acotadas.
