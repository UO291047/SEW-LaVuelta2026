<?php
/*
 * Clase GestorBaseDatos - Capa de Modelo y Persistencia (LaVuelta2026)
 * 
 * Gestiona la conexión con el servidor MySQL, la creación y mantenimiento de la
 * base de datos en Tercera Forma Normal (3FN), la importación de datos desde
 * ficheros heterogéneos (SQL, CSV, JSON y XML), la extracción web mediante scraping
 * y las consultas SQL necesarias para generar las clasificaciones oficiales de LaVuelta 2026.
 *
 * v1 - Jaime Solís Martínez 
 * v2 - B. Cristina Pelayo García-Bustelo
 */

declare(strict_types=1);
require_once 'scraper.php';

class GestorBaseDatos
{
    /* URL base que contiene las clasificaciones para usar en el scraper */
    private string $urlBaseEtapa = "https://www.lavuelta.es/es/clasificaciones/etapa-";

    /* Datos de conexión con el servidor de bases de datos */
    private string $server;
    private string $username;
    private string $password;
    private string $database;

    public function __construct()
    {
        $this->server = "localhost";
        $this->username = "DBUSERSEW";
        $this->password = "DBPSWDSEW";
        $this->database = "lavuelta2026";
    }
    
    /* Establece una conexión con el servidor de bases de datos MySQL */
    private function conectarServidor(): mysqli
    {
        try {
            return new mysqli($this->server, $this->username, $this->password);
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con el servidor de base de datos: " . $e->getMessage());
        }
    }   

    /* Establece una conexión con la base de datos */
    private function conectarBaseDatos(): mysqli
    {
        try {
            $conexion = new mysqli($this->server, $this->username, $this->password, $this->database);
            $conexion->set_charset("utf8mb4"); /* Codificación de caracteres para nombres con tildes */
            return $conexion;
        } catch (mysqli_sql_exception $e) {
            throw new Exception("No se pudo conectar con la base de datos '{$this->database}': " . $e->getMessage());
        }
    }

    /* Lee y valida el contenido de un archivo .sql ubicado en la carpeta scripts-SQL */
    private function leerScriptSQL(string $nombreScript): string
    {
        $ruta = __DIR__ . "/scripts-SQL/" . $nombreScript;

        if (!file_exists($ruta)) {
            throw new Exception("No se encuentra el archivo '$ruta'.");
        }

        $contenido = file_get_contents($ruta);
        if ($contenido === false) {
            throw new Exception("No se pudo leer el contenido de '$ruta'.");
        }

        return $contenido;
    }

    /* Ejecuta todas las sentencias de un script SQL y consume sus resultados */
    private function ejecutarScriptSQL(mysqli $conexion, string $script): void
    {
        $conexion->multi_query($script);
        do {
            $resultado = $conexion->store_result();
            if ($resultado instanceof mysqli_result) {
                $resultado->free();
            }
        } while ($conexion->more_results() && $conexion->next_result());
    }

    /* Crea la base de datos y todas sus tablas ejecutando el script SQL inicial */
    public function crearBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("crearBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScriptSQL($conexion, $script);
            return "Base de datos '{$this->database}' creada correctamente.";
        } catch (Exception $e) {
            return "Error al crear la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Elimina por completo la base de datos (estructura y datos) ejecutando el script SQL de borrado */
    public function borrarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("borrarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScriptSQL($conexion, $script);
            return "Base de datos '{$this->database}' borrada correctamente.";
        } catch (Exception $e) {
            return "Error al borrar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Vacía el contenido de todas las tablas ejecutando el script SQL de reinicialización */
    /* Las claves foráneas se reactivan siempre antes de finalizar el método */
    public function inicializarBaseDatos(): string
    {
        $conexion = null;
        try {
            $script = $this->leerScriptSQL("reinicializarBD-Lavuelta2026.sql");
            $conexion = $this->conectarServidor();
            $this->ejecutarScriptSQL($conexion, $script);
            return "Base de datos '{$this->database}' reinicializada correctamente.";
        } catch (Exception $e) {
            return "Error al reinicializar la base de datos: " . $e->getMessage();
        } finally {
            if ($conexion !== null) {
                $conexion->query("SET FOREIGN_KEY_CHECKS = 1");
                $conexion->close();
            }
        }
    }
    
    /* Carga la información de las 21 etapas de la carrera desde el archivo en formato CSV (etapas.csv) */
    public function cargarCSV(): string
    {
        $conexion = null;
        $sentencia = null;
        $archivo = false;
        try {
            $consulta = $this->leerScriptSQL("insertarEtapa.sql");
            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($consulta);

            $archivo = fopen(__DIR__ . "/etapas.csv", "r");
            if ($archivo === false) {
                throw new Exception("No se pudo abrir el archivo 'etapas.csv'.");
            }

            /* La primera línea contiene los nombres de las columnas */
            fgetcsv($archivo, 0, ";", "\"", "\\");

            $insertadas = 0;
            while (($linea = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                if (count($linea) < 5) {
                    continue;
                }

                $numero = (int) $linea[0];
                $fecha = $linea[1];
                $salida = $linea[2];
                $llegada = $linea[3];
                $kilometros = (float) str_replace("km", "", $linea[4]);

                $sentencia->bind_param("isssd", $numero, $fecha, $salida, $llegada, $kilometros);
                $sentencia->execute();
                $insertadas++;
            }

            return "Se han cargado $insertadas etapas desde 'etapas.csv'.";
        } catch (Exception $e) {
            return "Error al cargar las etapas (CSV): " . $e->getMessage();
        } finally {
            if ($archivo !== false) {
                fclose($archivo);
            }
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los equipos y sus corredores desde el archivo en formato JSON (lavuelta.json) */
    public function cargarJSON(): string
    {
        $conexion = null;
        $sentenciaEquipo = null;
        $sentenciaCorredor = null;
        try {
            $consultaEquipo = $this->leerScriptSQL("insertarEquipo.sql");
            $consultaCorredor = $this->leerScriptSQL("insertarCorredor.sql");

            $datos = file_get_contents(__DIR__ . "/../js/lavuelta.json");
            if ($datos === false) {
                throw new Exception("No se pudo leer el archivo 'lavuelta.json'.");
            }

            $json = json_decode($datos);
            if ($json === null) {
                throw new Exception("Error en el archivo JSON 'lavuelta.json'.");
            }

            $conexion = $this->conectarBaseDatos();
            $sentenciaEquipo = $conexion->prepare($consultaEquipo);
            $sentenciaCorredor = $conexion->prepare($consultaCorredor);

            $equipos = 0;
            $corredores = 0;
            foreach ($json->equipos as $indice => $equipo) {
                $idEquipo = $indice + 1;
                $codigoUci = $equipo->codigo_uci;
                $nombreEquipo = $equipo->nombre;

                $sentenciaEquipo->bind_param("iss", $idEquipo, $codigoUci, $nombreEquipo);
                $sentenciaEquipo->execute();
                $equipos++;

                foreach ($equipo->corredores as $corredor) {
                    $dorsal = (int) $corredor->dorsal;
                    $nombre = $corredor->nombre . " " . $corredor->apellidos;
                    $nacionalidad = $corredor->nacionalidad_codigo;

                    $sentenciaCorredor->bind_param("issi", $dorsal, $nombre, $nacionalidad, $idEquipo);
                    $sentenciaCorredor->execute();
                    $corredores++;
                }
            }

            return "Se han cargado $equipos equipos y $corredores corredores desde 'lavuelta.json'.";
        } catch (Exception $e) {
            return "Error al cargar los equipos y corredores (JSON): " . $e->getMessage();
        } finally {
            if ($sentenciaEquipo instanceof mysqli_stmt) {
                $sentenciaEquipo->close();
            }
            if ($sentenciaCorredor instanceof mysqli_stmt) {
                $sentenciaCorredor->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Carga los abandonos de la carrera desde el archivo en formato XML (abandonos.xml) */
    public function cargarXML(): string
    {
        $conexion = null;
        $sentencia = null;
        try {
            $consulta = $this->leerScriptSQL("insertarAbandono.sql");

            $datos = file_get_contents(__DIR__ . "/abandonos.xml");
            if ($datos === false) {
                throw new Exception("No se pudo leer el archivo 'abandonos.xml'.");
            }

            $xml = new SimpleXMLElement($datos);

            $conexion = $this->conectarBaseDatos();
            $sentencia = $conexion->prepare($consulta);

            $abandonos = 0;
            foreach ($xml->etapa as $etapa) {
                $numeroEtapa = (int) $etapa["numero"];

                foreach ($etapa->abandono as $abandono) {
                    $dorsal = (int) $abandono["dorsal"];
                    $motivo = trim((string) $abandono);

                    $sentencia->bind_param("iis", $dorsal, $numeroEtapa, $motivo);
                    $sentencia->execute();
                    $abandonos++;
                }
            }

            return "Se han cargado $abandonos abandonos desde 'abandonos.xml'.";
        } catch (Exception $e) {
            return "Error al cargar los abandonos (XML): " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Llama al scraper para obtener los corredores clasificados en una etapa concreta */
    /* Para la etapa 21 los datos se leen de etapa21.csv */
    private function descargarDatosEtapa(int $numEtapa): array
    {
        if ($numEtapa === 21) {
            $archivo = false;
            try {
                $archivo = fopen(__DIR__ . "/etapa21.csv", "r");
                if ($archivo === false) {
                    throw new Exception("No se pudo abrir el archivo 'etapa21.csv'.");
                }

                /* La primera línea contiene los nombres de las columnas */
                fgetcsv($archivo, 0, ";", "\"", "\\");

                $corredores = [];
                while (($linea = fgetcsv($archivo, 0, ";", "\"", "\\")) !== false) {
                    if (count($linea) < 8) {
                        continue;
                    }
                    $corredores[] = new Corredor($linea[0], $linea[1], $linea[2], $linea[3], $linea[4], $linea[5], $linea[6], $linea[7]);
                }

                return $corredores;
            } catch (Exception $e) {
                throw new Exception("Error al leer la etapa 21: " . $e->getMessage());
            } finally {
                if ($archivo !== false) {
                    fclose($archivo);
                }
            }
        }

        $scraper = new ScraperVuelta($this->urlBaseEtapa . $numEtapa);
        return $scraper->procesar();
    }
    
    /* Vacía las clasificaciones previas y carga desde la etapa 1 hasta la etapa indicada utilizando el método descargarDatosEtapa */
    public function obtenerClasificacionEtapas(int $etapa): string
    {
        set_time_limit(600);

        $conexion = null;
        $sentencia = null;
        try {
            $vaciado = $this->leerScriptSQL("vaciarClasificacionEtapa.sql");
            $consulta = $this->leerScriptSQL("insertarClasificacionEtapa.sql");

            $conexion = $this->conectarBaseDatos();
            $conexion->query($vaciado);
            $sentencia = $conexion->prepare($consulta);

            $registros = 0;
            for ($numEtapa = 1; $numEtapa <= $etapa; $numEtapa++) {
                foreach ($this->descargarDatosEtapa($numEtapa) as $corredor) {
                    /* Se descartan las filas sin puesto o dorsal válidos (etapas sin clasificación publicada) */
                    if (!ctype_digit($corredor->puesto) || !ctype_digit($corredor->dorsal) || (int) $corredor->dorsal === 0) {
                        continue;
                    }

                    $dorsal = (int) $corredor->dorsal;
                    $posicion = (int) $corredor->puesto;
                    $tiempo = $this->tiempoEnSegundos($corredor->tiempo);
                    $bonificacion = $this->tiempoEnSegundos($corredor->bonificacion);
                    $penalizacion = $this->tiempoEnSegundos($corredor->penalizacion);

                    $sentencia->bind_param("iiiiii", $numEtapa, $dorsal, $posicion, $tiempo, $bonificacion, $penalizacion);
                    $sentencia->execute();
                    $registros++;
                }
            }

            return "Se han cargado las clasificaciones de las etapas 1 a $etapa ($registros registros).";
        } catch (Exception $e) {
            return "Error al obtener las clasificaciones de las etapas: " . $e->getMessage();
        } finally {
            if ($sentencia instanceof mysqli_stmt) {
                $sentencia->close();
            }
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }
    
    /* Método que abre una única conexión, detecta cual es la última etapa y devuelve todos los datos de las clasificaciones */
    public function obtenerDatosClasificaciones(): array
    {
        $conexion = null;
        try {
            $consulta = $this->leerScriptSQL("consultarUltimaEtapa.sql");
            $conexion = $this->conectarBaseDatos();

            $resultado = $conexion->query($consulta);
            $fila = $resultado->fetch_assoc();
            $resultado->free();

            $etapaActual = (int) ($fila["ultima"] ?? 0);

            if ($etapaActual === 0) {
                return [
                    'etapaActual' => 0,
                    'infoEtapa'   => '',
                    'etapa'       => [],
                    'general'     => [],
                    'equipos'     => []
                ];
            }

            return [
                'etapaActual' => $etapaActual,
                'infoEtapa'   => $this->obtenerInfoEtapa($conexion, $etapaActual),
                'etapa'       => $this->obtenerClasificacionEtapaIndividual($conexion, $etapaActual),
                'general'     => $this->obtenerClasificacionGeneral($conexion, $etapaActual),
                'equipos'     => $this->obtenerClasificacionEquipos($conexion, $etapaActual)
            ];
        } catch (mysqli_sql_exception $e) {
            throw new Exception("Error al consultar la base de datos: " . $e->getMessage());
        } finally {
            if ($conexion !== null) {
                $conexion->close();
            }
        }
    }

    /* Devuelve el texto ("Salida > Llegada - dd/mm/aaaa") de una etapa concreta */
    private function obtenerInfoEtapa(mysqli $conexion, int $etapa): string
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarInfoEtapa.sql"));
        $sentencia->bind_param("i", $etapa);
        $sentencia->execute();

        $resultado = $sentencia->get_result();
        $fila = $resultado->fetch_assoc();
        $resultado->free();
        $sentencia->close();

        if ($fila === null) {
            return "";
        }

        $fecha = DateTime::createFromFormat("Y-m-d", $fila["fecha"]);
        return $fila["salida"] . " > " . $fila["llegada"] . " - " . $fecha->format("d/m/Y");
    }

    /* Clasificación individual de una etapa concreta */
    private function obtenerClasificacionEtapaIndividual(mysqli $conexion, int $etapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEtapa.sql"));
        $sentencia->bind_param("i", $etapa);
        $sentencia->execute();

        $resultado = $sentencia->get_result();
        $clasificacion = [];
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => $fila["posicion"],
                'dorsal'       => $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo"]
            ];
        }
        $resultado->free();
        $sentencia->close();

        return $clasificacion;
    }

    /* Clasificación general individual acumulada hasta $hastaEtapa */
    private function obtenerClasificacionGeneral(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionGeneral.sql"));
        $sentencia->bind_param("ii", $hastaEtapa, $hastaEtapa);
        $sentencia->execute();

        $resultado = $sentencia->get_result();
        $clasificacion = [];
        $posicion = 1;
        while ($fila = $resultado->fetch_assoc()) {
            $clasificacion[] = [
                'posicion'     => $posicion++,
                'dorsal'       => $fila["dorsal"],
                'ciclista'     => $fila["ciclista"],
                'nacionalidad' => $fila["nacionalidad"],
                'equipo'       => $fila["equipo"],
                'tiempo'       => $fila["tiempo_total"]
            ];
        }
        $resultado->free();
        $sentencia->close();

        return $clasificacion;
    }

    /* Clasificación general por equipos hasta $hastaEtapa (suma de los 3 mejores tiempos por etapa) */
    private function obtenerClasificacionEquipos(mysqli $conexion, int $hastaEtapa): array
    {
        $sentencia = $conexion->prepare($this->leerScriptSQL("consultarClasificacionEquipos.sql"));
        $sentencia->bind_param("i", $hastaEtapa);
        $sentencia->execute();

        /* Agrupación de los tiempos por etapa y equipo (vienen ordenados de menor a mayor) */
        $resultado = $sentencia->get_result();
        $tiemposEtapa = [];
        $equipos = [];
        while ($fila = $resultado->fetch_assoc()) {
            $tiemposEtapa[$fila["etapa"]][$fila["id_equipo"]][] = $fila["tiempo_segundos"];
            $equipos[$fila["id_equipo"]] = ['codigo_uci' => $fila["codigo_uci"], 'equipo' => $fila["equipo"]];
        }
        $resultado->free();
        $sentencia->close();

        /* Suma de los 3 mejores tiempos de cada equipo en cada etapa */
        $totales = [];
        foreach ($tiemposEtapa as $tiemposEquipos) {
            foreach ($tiemposEquipos as $idEquipo => $tiempos) {
                $totales[$idEquipo] = ($totales[$idEquipo] ?? 0) + array_sum(array_slice($tiempos, 0, 3));
            }
        }
        asort($totales);

        $clasificacion = [];
        $posicion = 1;
        foreach ($totales as $idEquipo => $segundos) {
            $clasificacion[] = [
                'posicion'   => $posicion++,
                'codigo_uci' => $equipos[$idEquipo]['codigo_uci'],
                'equipo'     => $equipos[$idEquipo]['equipo'],
                'tiempo'     => sprintf("%02d:%02d:%02d", intdiv($segundos, 3600), intdiv($segundos % 3600, 60), $segundos % 60)
            ];
        }

        return $clasificacion;
    }


    /* Convierte cadenas de tiempo ("04h 58' 01''", "B : 10''") a segundos enteros */
    private function tiempoEnSegundos(string $tiempo): int
    {
        $limpio = trim(str_replace(['B :', 'P :', '+', 'h', "''", "'"], ' ', $tiempo));

        if ($limpio === '' || $limpio === '-') {
            return 0;
        }

        $partes = array_map('intval', preg_split('/\s+/', $limpio));

        if (count($partes) === 3) {
            return ($partes[0] * 3600) + ($partes[1] * 60) + $partes[2];
        }
        if (count($partes) === 2) {
            return ($partes[0] * 60) + $partes[1];
        }

        return $partes[0] ?? 0;
    }

} // Fin de la clase GestorBaseDatos
