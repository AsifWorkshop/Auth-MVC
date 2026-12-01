<?php 
require_once __DIR__ . '/../controllers/AuthController.php';

$authController=new AuthController();
$method=$_SERVER['REQUEST_METHOD']??'';
$uri=$_SERVER['REQUEST_URI']??'';

$path=parse_url($uri,PHP_URL_PATH);

if($path===''){
    $path='/';
}

$route=$method.$path;

$handeler=match($route){
    'POST/auth/signup'=>[$authController,'signup'],
    'POST/auth/login'=>[$authController,'login'],
    'POST/auth/refresh'=>[$authController,'refresh'],
    'POST/auth/logout'=>[$authController,'logout'],
    'GET/auth/profile'=>[$authController,'profile'],

    default=>null
};

if($handeler!==null){
    $handeler();
}else{
    http_response_code(404);

    header('Content-Type: application/json');

    echo json_encode([
        'success' => false,
        'message' => 'Route not found'
    ]);
}

