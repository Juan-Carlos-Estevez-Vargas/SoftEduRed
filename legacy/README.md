# Código anterior (solo referencia)

Esta carpeta guarda la versión en PHP sin framework, tal como estaba en julio
de 2023. **No se despliega ni se mantiene**: tiene fallas de seguridad
conocidas (contraseñas en texto plano, inyección SQL, sin CSRF ni control de
acceso). Se borra módulo por módulo a medida que su reemplazo en Laravel pasa
las pruebas.

El volcado `assets/proyecto.sql` se eliminó porque traía datos personales; el
esquema nuevo está en `database/migrations/`.

| Módulo anterior | Reemplazo | Estado |
| --- | --- | --- |
| `Login/`, `services/loginService.php`, `controllers/loginController.php` | `LoginController`, `PasswordResetController` | Listo: se puede borrar |
| `persistence/DocumentTypeDAO.php`, `GenderDAO.php`, `RelationshipDAO.php`, `RoleDAO.php` | `app/Models/` + `CatalogSeeder` + `Admin\CatalogController` | Listo: se puede borrar |
| `persistence/CourseDAO.php`, `SubjectDAO.php`, `SubjectHasCourseDAO.php` | `Course`, `Subject`, `CourseSubject` + `Admin\SubjectController` | Listo: se puede borrar |
| `persistence/User*DAO.php`, `RoleHasUserDAO.php` | `User`, `Teacher`, `Attendant`, `Student` + `Admin\UserController` | Listo: se puede borrar |
| `persistence/atributes/NoAttendanceDAO.php` | `Absence` + `Teaching\AttendanceController` | Listo: se puede borrar |
| `SecurityQuestionDAO.php` | Se elimina: la recuperación será por correo con token | — |
