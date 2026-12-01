# Auth-MVC
# PHP MVC JWT Authentication System

A lightweight JWT-based authentication system built from scratch using **Core PHP, MySQL, PDO, HTML, and JavaScript**.

This project is developed as a practical exercise to understand authentication architecture, JWT implementation, MVC design patterns, HTTP request-response lifecycles, and secure database interactions without relying on authentication frameworks.

## Project Objectives

The primary objectives are:

- Implement JWT authentication without external authentication libraries.
- Understand how JWTs work internally, including encoding, signing, and verification.
- Build a simple MVC architecture using Core PHP.
- Handle asynchronous HTTP requests using JavaScript Fetch API.
- Implement access and refresh token mechanisms.
- Practice secure database operations using PDO and prepared statements.
- Understand token expiration, revocation, and authentication lifecycle management.

## Technology Stack

| Technology | Purpose |
|---|---|
| PHP | Backend application logic |
| MySQL | Relational database |
| PDO | Database connectivity and prepared statements |
| JavaScript | Frontend interactions and HTTP requests |
| HTML | Frontend structure |
| JWT (HS256) | Authentication and authorization |

## Project Architecture

The project follows a simple Model-View-Controller (MVC) structure.

```text
PHP-JWT-Authentication/
│
├── controllers/
│   └── AuthController.php
│
├── models/
│   └── User.php
│
├── helpers/
│   └── JWThandler.php
│
├── public/
│   ├── index.php
│   ├── login.html
│   ├── signup.html
│   └── js/
│       └── auth.js
│
├── config/
│   └── Database.php
│
├── .env
├── .gitignore
└── README.md
```

*The directory structure may evolve as additional features are implemented.*

## Authentication Architecture

The system uses a dual-token authentication mechanism.

### 1. Access Token

- Used to authenticate requests to protected endpoints.
- Contains the user's ID and role.
- Has a short expiration period.
- Current configured lifetime: **15 minutes (900 seconds)**.

### 2. Refresh Token

- Used to obtain a new access token without requiring the user to log in again.
- Has a longer expiration period.
- Current configured lifetime: **7 days (604800 seconds)**.

### JWT Structure

A JWT consists of three Base64URL-encoded components:

```text
HEADER.PAYLOAD.SIGNATURE
```

The implementation uses:

- Algorithm: HS256
- HMAC-SHA256 for digital signing
- Base64URL encoding
- Signature verification using `hash_equals()`
- Expiration validation using the `exp` claim
- Not-before validation using the `nbf` claim

### Token Payload Examples

**Access Token Payload**

```json
{
    "user_id": 1,
    "role": "user",
    "token_type": "access",
    "iat": 1796150000,
    "exp": 1796150900
}
```

**Refresh Token Payload**

```json
{
    "user_id": 1,
    "token_type": "refresh",
    "iat": 1796150000,
    "exp": 1796754800
}
```

## API Endpoints

| Method | Endpoint | Description | Authentication |
|---|---|---|---|
| POST | `/auth/signup` | Register a new user | Not required |
| POST | `/auth/login` | Authenticate an existing user | Not required |
| POST | `/auth/refresh` | Generate a new access token | Refresh token |
| POST | `/auth/logout` | Log out the authenticated user | Access and refresh tokens |
| GET | `/auth/profile` | Retrieve authenticated user information | Access token |

## Request Lifecycle

The application uses a Front Controller approach.

```text
JavaScript Fetch API
        |
        v
    HTTP Request
        |
        v
   Web Server
        |
        v
 public/index.php
        |
        v
   Match Router
        |
        v
  AuthController
        |
        v
     User Model
        |
        v
    MySQL Database
        |
        v
  JSON HTTP Response
        |
        v
 JavaScript Fetch API
```

The router identifies the incoming HTTP method and URI, selects the appropriate controller method, and executes it through a PHP callable.

JSON request bodies are read using:

```php
file_get_contents('php://input');
```

The resulting JSON string is decoded into a PHP associative array using `json_decode()`.

## Planned Features

The following improvements are planned for future development.

### JWT Token Blacklisting

Implement server-side token revocation to invalidate tokens before their natural expiration time.

Planned components:

- Create a `token_blacklist` database table.
- Create a `Token.php` model to manage revoked tokens.
- Store SHA-256 hashes of revoked JWTs instead of raw tokens.
- Check the blacklist whenever an authenticated token is presented.
- Revoke both access and refresh tokens during logout.
- Reject previously revoked refresh tokens.
- Remove blacklist records after their corresponding JWT expiration times.

### Additional Security Improvements

- Refresh token rotation.
- Improved JWT claim validation.
- Authentication rate limiting.
- Better error handling and exception management.
- Secure token storage and transport.
- Role-based authorization.

## Installation and Setup

### Prerequisites

- PHP 8+
- MySQL
- Apache/Nginx or PHP development server
- A modern web browser

### 1. Clone the repository

```bash
git clone https://github.com/YOUR_USERNAME/PHP-JWT-Authentication.git

cd PHP-JWT-Authentication
```

### 2. Create the database

Create a MySQL database:

```sql
CREATE DATABASE php_jwt_auth;
```

Configure your database connection inside `config/Database.php`.

### 3. Configure environment variables

Set your JWT secret using an environment variable:

```env
JWT_SECRET=YOUR_HIGH_ENTROPY_SECRET_KEY
```

Do not commit actual production secrets or database credentials to GitHub.

### 4. Start the PHP development server

From the project root:

```bash
php -S localhost:8000 -t public
```

For clean API routing, configure the development server or web server to forward application routes to `public/index.php`.

## Security Considerations

This project is intended for educational purposes and ongoing security improvements.

Important considerations:

- Passwords should be stored using PHP's `password_hash()` and verified using `password_verify()`.
- Database queries should use PDO prepared statements.
- JWT signatures must be verified before trusting token claims.
- JWT secrets must be stored securely outside source control.
- Protected endpoints must validate token type, signature, expiration, and revocation status.
- Authentication failures should not expose sensitive internal application details.
- Production deployments should use HTTPS.

## Learning Outcomes

Through this project, the following concepts are explored:

- MVC architecture in Core PHP.
- Object-oriented PHP.
- HTTP methods, headers, and status codes.
- JavaScript Fetch API.
- JSON request and response handling.
- JWT encoding, signing, and verification.
- Access and refresh token architecture.
- Authentication and authorization.
- PDO and SQL database interactions.
- Token revocation and blacklist architecture.
- Secure authentication lifecycle management.

## Project Status

**Currently under development.**

The core JWT generation, verification, access-token, refresh-token, and authentication routing components are being developed incrementally.

Token blacklisting and additional security mechanisms are planned for subsequent implementation.

## License

This project is open-source and available for educational and personal learning purposes under the MIT License.

---

**Built as a hands-on project to understand authentication systems from the ground up using Core PHP.**
