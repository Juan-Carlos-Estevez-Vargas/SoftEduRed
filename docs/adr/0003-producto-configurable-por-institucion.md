# 0003. Producto configurable por institución

- Fecha: 2026-12-10
- Estado: aceptada; la decisión de una instalación por colegio la reemplaza el [ADR 0004](0004-modos-de-despliegue-y-multiples-colegios.md)

## Contexto

SoftEduRed se va a vender a varios colegios. Cada uno tiene su nombre, su NIT,
su correo para datos personales, su escudo y su escala de notas (el Decreto
1290 de 2009 deja que cada institución la defina en su SIEE). No es razonable
cambiar código ni variables de entorno por cada colegio.

## Decisión

- Una instalación por colegio (una base de datos por colegio). No se hace
  multi-inquilino en la misma base: es más simple, aísla los datos de cada
  colegio y facilita cumplir la Ley 1581.
- Los datos de la institución viven en la tabla `settings` y se editan en
  Administración → Institución. `config/institution.php` solo da los valores
  iniciales.
- La escala de notas (mínima, máxima y para aprobar) es configurable y se fija
  cuando se registra la primera nota, para no cambiar el sentido de notas ya
  puestas.
- La primera cuenta de administración se crea con `softedured:crear-admin`.

## Consecuencias

- Cada colegio se instala y se actualiza por separado.
- Si más adelante se quiere un servicio en la nube con muchos colegios en una
  sola instalación, habrá que agregar la institución a cada tabla (nuevo ADR).
