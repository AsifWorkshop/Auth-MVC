<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/JWThandler.php';

class AuthController{
    private $secret_key;
    private $jwt;
    private $userModel;

    public function __construct()
    {
        $this->secret_key="MyDemoAuthKey";
        if(!is_string($this->secret_key) || $this->secret_key===""){
            throw new InvalidArgumentException("Invalid Secret key");
        }
        $this->jwt=new JWThandler($this->secret_key);
        $this->userModel=new User();
    }

    private function getInput(){
        $input=file_get_contents('php://input');
        $data=json_decode($input,true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new InvalidArgumentException("Invalid JSON input");
        }
        return $data;
    }

    private function sendResponse($statusCode, $data){
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data,JSON_THROW_ON_ERROR);
        exit;
    }

    public function signup(){
        try{
            $data=$this->getInput();
            $name=trim($data["name"]??"");
            $email=trim($data["email"]??"");
            $password=trim($data["password"]??"");

            if($name==="" || $email==="" || $password===""){
                $this->sendResponse(400,[
                    "success"=>false,
                    "message"=>"All Fields Are Required",
                ]);
            }

            if(!filter_var($email,FILTER_VALIDATE_EMAIL)){
                $this->sendResponse(400,[
                    "success"=>false,
                    "message"=>"Invalid Email Input",
                ]);
            }

            if(strlen($password)<8){
                $this->sendResponse(400,[
                    "success"=>false,
                    "message"=>"Password Must Be At Least 8 Charecters",
                ]);
            }

            $existingUser=$this->userModel->findByEmail($email);
            if($existingUser){
                $this->sendResponse(400,[
                    "success"=>false,
                    "message"=>"Email Already Registerd",
                ]);
            }

            $newUser=$this->userModel->create($name,$email,$password);
            if(!$newUser){
                $this->sendResponse(500, [
                    'success' => false,
                    'message' => 'Failed to create user'
                ]);
            }

            $this->sendResponse(201,[
                "success"=>true,
                "message"=>"Account Created Successfully",
                "user_id"=>$newUser,
            ]);

        }catch(InvalidArgumentException $err){
            $this->sendResponse(400,[
                "success"=>false,
                "message"=>$err->getMessage(),
            ]);
        }catch(Throwable $terr){
            $this->sendResponse(500,[
                "success"=>false,
                "message"=>"Internal Server Error",
            ]);
        }
    }


    public function login(){
        try{
            $data=$this->getInput();
            $email=trim($data["email"]??"");
            $password=trim($data["password"]??"");

            if ($email === '' || $password === '') {
                $this->sendResponse(400, [
                    'success' => false,
                    'message' => 'Email and password are required'
                ]);
            }

            $user=$this->userModel->findByEmail($email);
            if (!$user || !password_verify($password, $user['password_hash'])) {
                $this->sendResponse(401, [
                    'success' => false,
                    'message' => 'Invalid email or password'
                ]);
            }

            $role=$user["role"]??"user";
            $accessToken=$this->jwt->generateAccessToken(
                $user['id'],
                $role,
            );

            $refreshToken=$this->jwt->generateRefreshToken(
                $user['id'],
            );

            $this->sendResponse(200, [
                'success' => true,
                'message' => 'Login successful',
                'tokens' => [
                    'access_token' => $accessToken,
                    'refresh_token' => $refreshToken
                ],
            ]);
        }catch(InvalidArgumentException $err){
            $this->sendResponse(400,[
                "success"=>false,
                "message"=>$err->getMessage(),
            ]);
        }catch(Throwable $terr){
            $this->sendResponse(500,[
                "success"=>false,
                "message"=>"Internal Server Error",
            ]);
        }
    }

    public function refresh(){
        try{
            $data=$this->getInput();
            $refreshToken = $data['refresh_token'] ?? '';
            if (!is_string($refreshToken) || $refreshToken === '') {
                $this->sendResponse(400, [
                    'success' => false,
                    'message' => 'Refresh token is required'
                ]);
            }

            $payload=$this->jwt->validateRefreshToken($refreshToken);
            $user=$this->userModel->findById($payload['user_id']);
            if (!$user) {
                $this->sendResponse(401, [
                    'success' => false,
                    'message' => 'User no longer exists'
                ]);
            }
            $role = $user['role'] ?? 'user';
            $newAccessToken=$this->jwt->generateAccessToken(
                $user["user_id"],
                $role
            );
            $this->sendResponse(200,[
                "success"=>true,
                'access_token' => $newAccessToken,
            ]);
        }catch (Throwable $e) {
            $this->sendResponse(401, [
                'success' => false,
                'message' => 'Invalid or expired refresh token'
            ]);
        }
    }

    // todo need to build a blacklist_token table 
    // implement a tokenModel.php 
    // blacklist every refresh and access token with each successfull logout 
}