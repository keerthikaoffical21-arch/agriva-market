<?php
namespace Agriva\Core;

class Router {
    private static array $routes = [];

    public static function get(string $path, callable|array|string $handler, array $options = []): void {
        self::addRoute('GET', $path, $handler, $options);
    }

    public static function post(string $path, callable|array|string $handler, array $options = []): void {
        self::addRoute('POST', $path, $handler, $options);
    }

    public static function any(string $path, callable|array|string $handler, array $options = []): void {
        self::addRoute('GET', $path, $handler, $options);
        self::addRoute('POST', $path, $handler, $options);
    }

    private static function addRoute(string $method, string $path, callable|array|string $handler, array $options): void {
        self::$routes[] = [
            'method' => strtoupper($method),
            'path' => rtrim($path, '/') ?: '/',
            'handler' => $handler,
            'options' => $options
        ];
    }

    public static function dispatch(): void {
        Session::start();

        $requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $requestUri = rtrim($requestUri, '/') ?: '/';

        // Check language switch query param (?lang=ta or ?lang=en)
        if (!empty($_GET['lang'])) {
            Session::setLang($_GET['lang']);
        }

        foreach (self::$routes as $route) {
            if ($route['method'] !== $requestMethod) {
                continue;
            }

            $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $route['path']);
            $pattern = '#^' . $pattern . '$#';

            if (preg_match($pattern, $requestUri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Check Options / Middleware
                $options = $route['options'];

                // 1. Auth required check
                if (!empty($options['auth']) && !Auth::isLoggedIn()) {
                    if (str_starts_with($requestUri, '/api/')) {
                        Response::error('Authentication required.', 'உள்நுழைவு தேவை.', [], 401);
                    }
                    Response::redirect('/login?redirect=' . urlencode($requestUri));
                }

                // 2. Role required check
                if (!empty($options['role'])) {
                    $requiredRoles = (array)$options['role'];
                    if (!Auth::isLoggedIn()) {
                        Response::redirect('/login?redirect=' . urlencode($requestUri));
                    }
                    if (!Auth::hasRole($requiredRoles) && Auth::role() !== 'super_admin') {
                        if (str_starts_with($requestUri, '/api/')) {
                            Response::error('Unauthorized for your role.', 'உங்கள் பதவிக்கு இந்த அனுமதி இல்லை.', [], 403);
                        }
                        http_response_code(403);
                        Response::render('errors/403', ['message' => 'Access Denied: Role Not Permitted']);
                    }
                }

                // 3. Permission required check
                if (!empty($options['permission'])) {
                    if (!Auth::isLoggedIn() || !Auth::hasPermission($options['permission'])) {
                        if (str_starts_with($requestUri, '/api/')) {
                            Response::error('Permission denied.', 'இந்த அனுமதி உங்களுக்கு இல்லை.', [], 403);
                        }
                        http_response_code(403);
                        Response::render('errors/403', ['message' => 'Access Denied: Missing Permission ' . $options['permission']]);
                    }
                }

                // 4. CSRF Validation for POST requests
                if ($requestMethod === 'POST' && !empty($options['csrf'])) {
                    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
                    if (!Session::validateCsrfToken($token)) {
                        Response::error('Invalid CSRF token.', 'பாதுகாப்பு சான்றிதழ் பிழை.', [], 403);
                    }
                }

                // Execute handler
                $handler = $route['handler'];
                if (is_callable($handler)) {
                    call_user_func_array($handler, array_values($params));
                    return;
                }

                if (is_array($handler) && count($handler) === 2) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    call_user_func_array([$controller, $action], array_values($params));
                    return;
                }

                if (is_string($handler)) {
                    Response::render($handler, $params);
                    return;
                }
            }
        }

        // No route matched: 404
        if (str_starts_with($requestUri, '/api/')) {
            Response::error('API Endpoint Not Found', 'பக்கம் கிடைக்கவில்லை', [], 404);
        }

        http_response_code(404);
        Response::render('errors/404');
    }
}
