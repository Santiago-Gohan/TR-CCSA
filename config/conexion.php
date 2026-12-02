<?php

/**
 * Clase encargada de gestionar la conexión a la base de datos mediante PDO.
 */
class Conexion {

    /**
     * Crea y devuelve una instancia de conexión PDO hacia MySQL.
     * Se declara como static para poder llamarla directamente (Conexion::conectar()) sin instanciar la clase.
     *
     * @return PDO Objeto de conexión listo para ejecutar consultas.
     */
    public static function conectar() {
        // Parámetros de configuración del servidor y la base de datos
        $host    = "localhost";       // Dirección del servidor de base de datos (local)
        $db      = "almuerzos_sena";  // Nombre de la base de datos a la que nos conectamos
        $user    = "root";            // Usuario de MySQL (por defecto en entornos locales como XAMPP/Laragon)
        $pass    = "";                // Contraseña del usuario (vacía por defecto en entornos locales)
        $charset = "utf8mb4";         // Codificación de caracteres (soporta tildes, eñes y emojis)

        // Cadena de conexión (Data Source Name) que indica el motor, host, base de datos y codificación
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";

        try {
            // Se crea la instancia de PDO con opciones de seguridad y rendimiento
            $pdo = new PDO($dsn, $user, $pass, [
                // Lanza excepciones si ocurre algún error SQL, facilitando su captura en bloques try/catch
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Define que las consultas devuelvan los resultados como arreglos asociativos por defecto
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Desactiva la emulación de consultas preparadas para usar las nativas de MySQL (mayor seguridad contra inyección SQL)
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            // Retorna la conexión establecida si todo salió bien
            return $pdo;

        } catch (PDOException $e) {
            // Si falla la conexión, captura el error, detiene la ejecución del script y muestra el mensaje
            die("Error de conexión a la base de datos: " . $e->getMessage());
        }
    }
}
