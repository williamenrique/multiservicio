<?php
/*
 * Clase principal de la aplicación (Enrutador)
 * Mapea la URL (controlador/metodo/parametros)
 */
class App {
    protected $controladorActual = 'ControllerDashboard'; // Controlador por defecto al abrir la app
    protected $metodoActual = 'index';          // Método por defecto
    protected $parametros = [];                 // Parámetros de la URL

    public function __construct() {
        $url = $this->getUrl();
        $urlPath = isset($_GET['url']) ? trim($_GET['url'], '/') : '';

        // 1. Cargar el mapa de rutas configurables y priorizar rutas más específicas (más largas)
        $manualRoutes = require_once APPROOT . '/Config/routes.php';
        if (is_array($manualRoutes)) {
            uksort($manualRoutes, function ($a, $b) {
                $lenDiff = strlen((string)$b) - strlen((string)$a);
                return $lenDiff !== 0 ? $lenDiff : strcmp((string)$a, (string)$b);
            });
        } else {
            $manualRoutes = [];
        }

        // 2. BUSCAR EN RUTAS EXPLÍCITAS (coincidencia exacta o prefijo más largo con parámetros)
        $matchedManualKey = null;
        if (array_key_exists($urlPath, $manualRoutes)) {
            $matchedManualKey = $urlPath;
        } else {
            foreach ($manualRoutes as $routeKey => $routeTarget) {
                if ($routeKey !== '' && strpos($urlPath, $routeKey . '/') === 0) {
                    $matchedManualKey = $routeKey;
                    break;
                }
            }
        }

        if ($matchedManualKey !== null) {
            $parts = explode('@', $manualRoutes[$matchedManualKey]);
            $this->controladorActual = $this->resolverNombreControlador($parts[0]);
            $this->metodoActual = $parts[1] ?? 'index';

            $matchedSegments = explode('/', $matchedManualKey);
            $extraParams = is_array($url) ? array_slice($url, count($matchedSegments)) : [];
            $this->parametros = array_values($extraParams);
        }
        // 3. FALLBACK: ENRUTAMIENTO AUTOMÁTICO (Convención)
        elseif (isset($url[0]) && $url[0] !== '') {
            $candidato = $this->resolverNombreControlador($url[0]);
            if (file_exists(APPROOT . '/Controllers/' . $candidato . '.php')) {
                $this->controladorActual = $candidato;
                unset($url[0]);
            } else {
                $this->controladorActual = 'ControllerErrores';
            }
        }

        // Cargar e instanciar el controlador final
        $archivo = APPROOT . '/Controllers/' . $this->controladorActual . '.php';
        if (!file_exists($archivo)) {
            $this->controladorActual = 'ControllerErrores';
            $archivo = APPROOT . '/Controllers/ControllerErrores.php';
        }

        require_once $archivo;
        $claseControlador = $this->controladorActual;
        $this->controladorActual = new $claseControlador();

        // 4. LÓGICA PARA EL MÉTODO (Si no fue definido por ruta manual)
        if (isset($url[1]) && $matchedManualKey === null) {
            $metodoUrl = lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', $url[1]))));
            if (method_exists($this->controladorActual, $metodoUrl)) {
                $this->metodoActual = $metodoUrl;
                unset($url[1]);
            } elseif (method_exists($this->controladorActual, $url[1])) {
                $this->metodoActual = $url[1];
                unset($url[1]);
            } else {
                if (get_class($this->controladorActual) !== 'ControllerErrores') {
                    $this->controladorActual = new ControllerErrores();
                    $this->metodoActual = 'methodNotAllowed';
                }
            }
        }

        // 5. OBTENER PARÁMETROS RESTANTES
        if (empty($this->parametros)) {
            $this->parametros = $url ? array_values($url) : [];
        }

        // 6. EJECUCIÓN
        call_user_func_array([$this->controladorActual, $this->metodoActual], $this->parametros);
    }

    /**
     * Resuelve el nombre real del archivo Controller*.php sin importar guiones bajos o mayúsculas
     */
    protected function resolverNombreControlador($nombre) {
        $nombreLimpio = preg_replace('/^Controller/i', '', trim((string)$nombre));
        $candidatos = [
            'Controller' . ucfirst($nombreLimpio),
            'Controller' . ucwords($nombreLimpio),
            'Controller' . strtolower($nombreLimpio),
            'Controller' . ucfirst(strtolower($nombreLimpio)),
        ];

        foreach ($candidatos as $cand) {
            if (file_exists(APPROOT . '/Controllers/' . $cand . '.php')) {
                return $cand;
            }
        }

        return 'Controller' . ucfirst($nombreLimpio);
    }

    /**
     * Obtiene y sanitiza la URL enviada por el archivo .htaccess
     */
    public function getUrl() {
        if (isset($_GET['url'])) {
            $url = trim($_GET['url'], '/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            if ($url === '') {
                return null;
            }
            return explode('/', $url);
        }
        return null;
    }
}