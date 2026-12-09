<?php
	require_once __DIR__ . '/../../config/env.php';

	class Database
	{

		/**
		 * Connects to the database and returns a PDO object.
		 *
		 * @return PDO object representing the database connection.
		 */
		public static function connect()
		{
			try {
				$dsn = "mysql:host=" . env('DB_HOST', 'localhost') . ";dbname=" . env('DB_NAME', 'soft_edu_red') . ";charset=utf8mb4";
				$options = [
						PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
						PDO::ATTR_EMULATE_PREPARES => false,
				];
				return new PDO($dsn, env('DB_USER', ''), env('DB_PASS', ''), $options);
			} catch (PDOException $e) {
				// El detalle va al log; la persona solo ve un mensaje general.
				error_log('Error de conexión a la base de datos: ' . $e->getMessage());
				http_response_code(500);
				die(env('APP_DEBUG') === 'true' ? $e->getMessage() : 'No fue posible conectar con la base de datos.');
			}
		}
	}
?>