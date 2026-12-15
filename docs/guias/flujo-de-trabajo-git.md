# Flujo de trabajo con Git y GitHub

Versión corta y práctica, pensada para una sola persona programando.

## Conceptos en una línea

- **Repositorio:** la carpeta del proyecto más toda su historia.
- **Commit:** una foto del proyecto con un mensaje que explica qué cambió.
- **Rama (branch):** una línea de trabajo paralela. `main` es la versión estable.
- **Push / pull:** subir tus commits a GitHub / bajar los que están en GitHub.
- **Pull request (PR):** pedido para unir una rama a `main`. Permite revisar
  los cambios antes de aceptarlos. Queda como evidencia del trabajo para el Seminario.

## El ciclo de cada tarea

```powershell
git checkout main
git pull                                  # traer lo último de GitHub
git checkout -b etapa3/login              # rama nueva para la tarea
# ... programar ...
php artisan test                          # (en api-web) las pruebas tienen que pasar
git status                                # ver qué archivos cambiaron
git add .
git commit -m "Etapa 3: login con email y contraseña (RF-02)"
git push -u origin etapa3/login           # subir la rama
```

Después, en GitHub: **Compare & pull request** → revisar → **Merge**.

## Convenciones de CoCo

- **Nombre de rama:** `etapaN/tema-corto` (por ejemplo `etapa5/confirmar-menu`).
- **Mensaje de commit:** `Etapa N: qué se hizo (RF-xx)`. Citar el RF ayuda a la
  trazabilidad: después se puede buscar `git log --grep "RF-23"`.
- **Nunca** subir el archivo `.env` ni contraseñas (ya está en `.gitignore`).
- Commits chicos y frecuentes: es más fácil volver atrás un cambio chico.

## Si algo sale mal

| Situación | Comando |
|---|---|
| Quiero descartar cambios de un archivo que no commiteé | `git restore archivo` |
| Hice commit pero no push, y quiero cambiar el mensaje | `git commit --amend` |
| Quiero ver la historia | `git log --oneline --graph` |
