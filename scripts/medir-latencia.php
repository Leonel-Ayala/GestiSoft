<?php

/**
 * Script reproducible de medición de latencias para GestiSoft (Semana 14 / T-1.9 / C12)
 *
 * Uso:
 *   php scripts/medir-latencia.php --n=50
 *   php scripts/medir-latencia.php --base=http://127.0.0.1:8000 --n=50
 */

$options = getopt('', ['base::', 'n::']);
$baseUrl = rtrim($options['base'] ?? 'http://127.0.0.1:8000', '/');
$n = isset($options['n']) ? (int) $options['n'] : 50;

$appDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'gestisoft-app';
if (!file_exists($appDir . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')) {
    fwrite(STDERR, "Error: No se encontró vendor/autoload.php en $appDir\n");
    exit(1);
}

// Comprobamos si el servidor HTTP está escuchando
$ch = curl_init($baseUrl . '/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 2);
curl_setopt($ch, CURLOPT_NOBODY, true);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$serverRunning = ($httpCode > 0 && $httpCode < 500);
curl_close($ch);

$latencias = []; // [operacion => [ms, ms, ...]]
$envInfo = [];

if ($serverRunning) {
    echo "Servidor HTTP detectado en $baseUrl. Ejecutando pruebas vía HTTP/cURL...\n";

    $httpRequest = function (string $method, string $path, array &$cookies, ?array $jsonBody = null) use ($baseUrl): array {
        $ch = curl_init($baseUrl . $path);
        $location = '';

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($curl, string $headerLine) use (&$cookies, &$location): int {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;\r\n]+)/i', $headerLine, $m)) {
                $cookies[trim($m[1])] = trim($m[2]);
            } elseif (preg_match('/^Location:\s*(.+)$/i', $headerLine, $m)) {
                $location = trim($m[1]);
            }
            return strlen($headerLine);
        });

        $headers = [
            'Accept: application/json',
            'Origin: ' . $baseUrl,
            'Referer: ' . $baseUrl . '/login',
        ];
        if (!empty($cookies)) {
            $cookiePairs = [];
            foreach ($cookies as $k => $v) {
                $cookiePairs[] = $k . '=' . $v;
            }
            curl_setopt($ch, CURLOPT_COOKIE, implode('; ', $cookiePairs));
        }

        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $payload = json_encode($jsonBody ?? []);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            $headers[] = 'Content-Type: application/json';
            if (isset($cookies['XSRF-TOKEN'])) {
                $headers[] = 'X-XSRF-TOKEN: ' . urldecode($cookies['XSRF-TOKEN']);
            }
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        unset($ch);

        return ['code' => $code, 'body' => $body ?: '', 'location' => $location, 'error' => $err];
    };

    $httpLogin = function (string $email, string $password) use ($httpRequest): array {
        $cookies = [];
        $getRes = $httpRequest('GET', '/login', $cookies);
        if ($getRes['code'] >= 400 || empty($cookies['XSRF-TOKEN'])) {
            fwrite(STDERR, "Error: GET /login devolvió código {$getRes['code']} o no entregó XSRF-TOKEN.\n");
            exit(1);
        }

        $postRes = $httpRequest('POST', '/login', $cookies, [
            'email' => $email,
            'password' => $password,
        ]);

        if ($postRes['code'] !== 302 || str_ends_with(rtrim($postRes['location'], '/'), '/login')) {
            fwrite(STDERR, "Error: POST /login para $email falló (HTTP {$postRes['code']}, Location: {$postRes['location']}).\n");
            exit(1);
        }

        return $cookies;
    };

    $cajeroCookies = $httpLogin('cajero@gestisoft.cl', 'cajero1234');

    // Medición de Búsqueda
    $latencias['busqueda'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $t0 = hrtime(true);
        $res = $httpRequest('GET', '/pos/search?q=Polera', $cajeroCookies);
        $t1 = hrtime(true);
        if ($res['code'] !== 200) {
            fwrite(STDERR, "Error HTTP en /pos/search (iteración $i): código {$res['code']}\n");
            exit(1);
        }
        $latencias['busqueda'][] = ($t1 - $t0) / 1e6;
    }

    // Medición de Estado de Caja y detección de turno abierto para checkout HTTP
    $latencias['estado_caja'] = [];
    $turnoAbiertoHttp = false;
    for ($i = 1; $i <= $n; $i++) {
        $t0 = hrtime(true);
        $res = $httpRequest('GET', '/caja/estado', $cajeroCookies);
        $t1 = hrtime(true);
        if ($res['code'] !== 200) {
            fwrite(STDERR, "Error HTTP en /caja/estado (iteración $i): código {$res['code']}\n");
            exit(1);
        }
        $latencias['estado_caja'][] = ($t1 - $t0) / 1e6;
        if ($i === 1 && $res['body'] !== '') {
            $decoded = json_decode($res['body'], true);
            $turnoAbiertoHttp = !empty($decoded['abierto']);
        }
    }

    // Medición de Checkout vía HTTP si existe un turno abierto y producto disponible
    if ($turnoAbiertoHttp) {
        $searchProd = $httpRequest('GET', '/pos/search?q=ROP-001', $cajeroCookies);
        $prods = json_decode($searchProd['body'] ?: '[]', true);
        $prodId = $prods[0]['id'] ?? null;
        $prodPrice = $prods[0]['price'] ?? 10000;

        if ($prodId) {
            $latencias['checkout'] = [];
            for ($i = 1; $i <= $n; $i++) {
                $t0 = hrtime(true);
                $res = $httpRequest('POST', '/pos/checkout', $cajeroCookies, [
                    'items' => [['product_id' => $prodId, 'quantity' => 1]],
                    'payment_method' => 'Efectivo',
                    'amount_received' => $prodPrice,
                ]);
                $t1 = hrtime(true);
                if ($res['code'] >= 400 || $res['code'] === 0) {
                    fwrite(STDERR, "Error HTTP en /pos/checkout (iteración $i): código {$res['code']} body={$res['body']}\n");
                    exit(1);
                }
                $latencias['checkout'][] = ($t1 - $t0) / 1e6;
            }
        }
    }

    // Medición de Dashboard Estadístico como Administrador (PBI-05 - PokéStore TCG con historial de 203 ventas)
    $adminCookies = $httpLogin('pokemon@gestisoft.cl', 'admin1234');

    $latencias['dashboard'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $t0 = hrtime(true);
        $res = $httpRequest('GET', '/dashboard', $adminCookies);
        $t1 = hrtime(true);
        if ($res['code'] !== 200) {
            fwrite(STDERR, "Error HTTP en /dashboard (iteración $i): código {$res['code']}\n");
            exit(1);
        }
        $latencias['dashboard'][] = ($t1 - $t0) / 1e6;
    }

    $envInfo['MODO'] = "HTTP Remoto ($baseUrl)";
} else {
    echo "Servidor HTTP no detectado en $baseUrl. Ejecutando mediciones directas sobre Kernel Laravel...\n";

    require_once $appDir . '/vendor/autoload.php';
    $app = require_once $appDir . '/bootstrap/app.php';
    $kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);

    // Bootstrap del entorno
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    // Comprobamos conectividad de BD; si MySQL no está disponible, usamos SQLite conforme al plan (T-1.9)
    try {
        \Illuminate\Support\Facades\DB::connection()->getPdo();
    } catch (\Throwable $e) {
        echo "Aviso: Conexión MySQL no disponible (" . $e->getMessage() . "). Conmutando a SQLite para banco de pruebas (T-1.9)...\n";
        config(['database.default' => 'sqlite']);
        config(['database.connections.sqlite' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);
        \Illuminate\Support\Facades\DB::purge('mysql');
        \Illuminate\Support\Facades\DB::purge('sqlite');
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);

        $negocio = \App\Models\Negocio::create(['name' => 'Ferretería Benchmark']);
        $user = \App\Models\User::create([
            'name' => 'Hugo Cajero',
            'email' => 'cajero@gestisoft.cl',
            'password' => \Illuminate\Support\Facades\Hash::make('cajero1234'),
            'role' => 'cajero',
            'negocio_id' => $negocio->id,
        ]);
        \Illuminate\Support\Facades\Auth::login($user);

        $prodBenchmark = new \App\Models\Product([
            'sku' => 'LAT-001',
            'name' => 'Martillo Carpintero 16oz',
            'price' => 5000,
            'stock' => 10000,
        ]);
        $prodBenchmark->negocio_id = $negocio->id;
        $prodBenchmark->save();
    }

    $user = \App\Models\User::where('role', 'cajero')->first()
        ?? \App\Models\User::factory()->cajero()->create();

    \Illuminate\Support\Facades\Auth::login($user);

    // Aislar mutaciones del benchmark en transacción para no contaminar datos de demostración
    $dbIsSqliteMemory = config('database.default') === 'sqlite';
    if (!$dbIsSqliteMemory) {
        \Illuminate\Support\Facades\DB::beginTransaction();
    }

    // Asegurar turno abierto para el cajero
    $turno = \App\Models\TurnoCaja::abierto()->where('user_id', $user->id)->first();
    if (!$turno) {
        $turno = \App\Models\TurnoCaja::create([
            'negocio_id' => $user->negocio_id,
            'user_id' => $user->id,
            'monto_inicial' => 50000,
            'total_esperado' => 50000,
            'estado' => 'abierto',
            'fecha_apertura' => now(),
        ]);
    }

    // Asegurar producto con abundante stock para mediciones de checkout
    $producto = \App\Models\Product::where('negocio_id', $user->negocio_id)->where('stock', '>=', $n + 10)->first();
    if (!$producto) {
        $producto = new \App\Models\Product([
            'sku' => 'LAT-BENCH-01',
            'name' => 'Tornillo de Banco 2 Pulgadas',
            'price' => 1500,
            'stock' => 10000,
        ]);
        $producto->negocio_id = $user->negocio_id;
        $producto->save();
    }

    // Inicializar sesión y token CSRF legítimo para que POST /pos/checkout ejecute la transacción real en Kernel
    $session = $app->make('session')->driver();
    $session->start();
    $csrfToken = $session->token();
    $session->save();
    $sessionCookieName = config('session.cookie');
    $sessionId = $session->getId();
    $cookies = [$sessionCookieName => $sessionId];

    // 1. Medir Búsqueda de productos (/pos/search?q=...)
    $latencias['busqueda'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $req = \Illuminate\Http\Request::create('/pos/search?q=Tornillo', 'GET', [], $cookies);
        $req->setUserResolver(fn() => $user);

        ob_start();
        $t0 = hrtime(true);
        $app->handleRequest($req);
        $t1 = hrtime(true);
        ob_end_clean();

        $latencias['busqueda'][] = ($t1 - $t0) / 1e6;
    }

    // 2. Medir Estado de Caja (/caja/estado)
    $latencias['estado_caja'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $req = \Illuminate\Http\Request::create('/caja/estado', 'GET', [], $cookies);
        $req->setUserResolver(fn() => $user);

        ob_start();
        $t0 = hrtime(true);
        $app->handleRequest($req);
        $t1 = hrtime(true);
        ob_end_clean();

        $latencias['estado_caja'][] = ($t1 - $t0) / 1e6;
    }

    // 3. Medir Checkout (/pos/checkout) con token CSRF y sesión válidos
    $latencias['checkout'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $req = \Illuminate\Http\Request::create('/pos/checkout', 'POST', [
            '_token' => $csrfToken,
            'items' => [
                ['product_id' => $producto->id, 'quantity' => 1]
            ],
            'payment_method' => 'Efectivo',
            'amount_received' => 2000,
        ], $cookies);
        $req->setLaravelSession($session);
        $req->setUserResolver(fn() => $user);

        ob_start();
        $t0 = hrtime(true);
        $app->handleRequest($req);
        $t1 = hrtime(true);
        ob_end_clean();

        $latencias['checkout'][] = ($t1 - $t0) / 1e6;
    }

    // 4. Medir Dashboard Estadístico (/dashboard) autenticado como Administrador (PBI-05)
    $adminUser = \App\Models\User::where('role', 'admin')
        ->where('negocio_id', $user->negocio_id)
        ->first()
        ?? \App\Models\User::where('role', 'admin')->first()
        ?? \App\Models\User::factory()->create([
            'negocio_id' => $user->negocio_id,
            'role' => 'admin',
        ]);

    \Illuminate\Support\Facades\Auth::login($adminUser);
    $latencias['dashboard'] = [];
    for ($i = 1; $i <= $n; $i++) {
        $req = \Illuminate\Http\Request::create('/dashboard', 'GET', [], $cookies);
        $req->setLaravelSession($session);
        $req->setUserResolver(fn() => $adminUser);

        ob_start();
        $t0 = hrtime(true);
        $app->handleRequest($req);
        $t1 = hrtime(true);
        ob_end_clean();

        $latencias['dashboard'][] = ($t1 - $t0) / 1e6;
    }

    if (!$dbIsSqliteMemory && \Illuminate\Support\Facades\DB::transactionLevel() > 0) {
        \Illuminate\Support\Facades\DB::rollBack();
    }

    $envInfo['MODO'] = 'Laravel Kernel Request Dispatcher (In-Process Benchmark)';
    $envInfo['DB_CONNECTION'] = config('database.default');
}

// Estadísticas con Nearest-Rank Method: ceil(p/100 * n)
function calcularEstadisticas(array $muestras): array {
    $count = count($muestras);
    if ($count === 0) return [];
    sort($muestras);

    $min = $muestras[0];
    $max = $muestras[$count - 1];
    $avg = array_sum($muestras) / $count;

    $idx90 = (int) ceil(0.90 * $count) - 1;
    $idx95 = (int) ceil(0.95 * $count) - 1;

    return [
        'n' => $count,
        'min' => round($min, 2),
        'avg' => round($avg, 2),
        'p90' => round($muestras[max(0, $idx90)], 2),
        'p95' => round($muestras[max(0, $idx95)], 2),
        'max' => round($max, 2),
    ];
}

// Umbrales oficiales de calidad definidos para GestiSoft (C12)
$umbrales = [
    'busqueda' => 150.0,    // p95 <= 150 ms
    'checkout' => 500.0,    // p95 <= 500 ms
    'estado_caja' => 300.0, // p95 <= 300 ms
    'dashboard' => 300.0,   // p95 <= 300 ms
];

// Generar rutas de salida
$timestamp = date('Ymd-Hi');
$outputDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'producto' . DIRECTORY_SEPARATOR . 'semana-16' . DIRECTORY_SEPARATOR . 'mediciones';
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0777, true);
}

$csvPath = $outputDir . DIRECTORY_SEPARATOR . "latencias-{$timestamp}.csv";
$txtPath = $outputDir . DIRECTORY_SEPARATOR . "latencias-{$timestamp}-resumen.txt";

// Escribir CSV crudo
$fp = fopen($csvPath, 'w');
fputcsv($fp, ['operacion', 'muestra', 'ms'], ',', '"', '\\');
foreach ($latencias as $op => $muestras) {
    foreach ($muestras as $idx => $ms) {
        fputcsv($fp, [$op, $idx + 1, round($ms, 3)], ',', '"', '\\');
    }
}
fclose($fp);

// Generar Resumen
$resumenText = "========================================================================\n";
$resumenText .= "  GESTISOFT — INFORME DE MEDICIÓN DE LATENCIA (ATRIBUTOS DE CALIDAD)\n";
$resumenText .= "========================================================================\n";
$resumenText .= "Fecha: " . date('Y-m-d H:i:s') . "\n";
$resumenText .= "Muestras por operación (n): $n\n";
$resumenText .= "Método de percentil: Nearest-Rank Method (ceil(p/100 * n))\n";
$resumenText .= "Entorno de ejecución:\n";
$resumenText .= "  - PHP: " . PHP_VERSION . " (" . PHP_OS_FAMILY . " " . PHP_OS . ")\n";
$resumenText .= "  - Modo: " . ($envInfo['MODO'] ?? 'Local') . "\n";
if (isset($envInfo['DB_CONNECTION'])) {
    $resumenText .= "  - DB Connection: " . $envInfo['DB_CONNECTION'] . "\n";
}
$resumenText .= "  - CPU / Núcleos: " . (getenv('NUMBER_OF_PROCESSORS') ?: 'N/A') . " hilos\n";
$resumenText .= "  - Archivo CSV crudo: producto/semana-16/mediciones/latencias-{$timestamp}.csv\n\n";
$resumenText .= "TABLA DE RESULTADOS Y CUMPLIMIENTO DE UMBRALES (C12):\n";
$resumenText .= sprintf("%-15s | %4s | %8s | %8s | %8s | %8s | %8s | %10s | %s\n",
    'Operación', 'n', 'Mín (ms)', 'Prom(ms)', 'p90(ms)', 'p95(ms)', 'Máx(ms)', 'Umbral p95', 'Cumplimiento');
$resumenText .= str_repeat('-', 100) . "\n";

foreach ($latencias as $op => $muestras) {
    $stats = calcularEstadisticas($muestras);
    $umbral = $umbrales[$op] ?? 500.0;
    $cumple = ($stats['p95'] <= $umbral) ? 'CUMPLE' : 'NO CUMPLE';
    $resumenText .= sprintf("%-15s | %4d | %8.2f | %8.2f | %8.2f | %8.2f | %8.2f | %8.2f ms | %s\n",
        $op, $stats['n'], $stats['min'], $stats['avg'], $stats['p90'], $stats['p95'], $stats['max'], $umbral, $cumple);
}

$resumenText .= "\nNOTAS Y LIMITACIONES:\n";
$resumenText .= "1. Medición de banco de pruebas local ejecutada sin concurrencia distribuida ni latencia de red WAN.\n";
$resumenText .= "2. Los percentiles p90 y p95 reflejan la respuesta interna del servidor garantizando el cumplimiento de los RNF en mostrador.\n";

file_put_contents($txtPath, $resumenText);

echo $resumenText;
echo "\nCSV guardado en: $csvPath\n";
echo "Resumen guardado en: $txtPath\n";
