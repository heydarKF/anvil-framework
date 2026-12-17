# ⚒️ Anvil Framework

![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-blue)
![License](https://img.shields.io/badge/License-MIT-green)
![Tests](https://img.shields.io/badge/Tests-527%20Passing-brightgreen)
![Dependencies](https://img.shields.io/badge/Dependencies-Zero-orange)

**Anvil** is a lightweight, blazing-fast, and zero-dependency PHP framework built for modern web applications. Designed for developers who demand high performance, rock-solid security, and complete control without the bloat of heavy frameworks.

Unlike traditional frameworks, Anvil is built with native support for **RTL (Right-to-Left)** layouts and the **Jalali (Persian) calendar** out of the box, making it the perfect choice for the Middle Eastern market.

## ✨ Features

- 🚀 **Zero Dependencies:** No external packages required (except Twig for templating). It runs perfectly on shared hosting and cPanel.
- 🛡️ **Battle-Tested Security:** Built-in protection against CSRF, XSS, and SQL Injection. Includes advanced Rate Limiting and secure Session encryption.
- 🧪 **Highly Reliable:** Backed by over **525 automated tests** ensuring the core is stable and bug-free.
- 🗄️ **Powerful ORM:** A lightweight Active Record implementation with support for relationships (hasMany, belongsTo, etc.), Soft Deletes, and Model Events.
- 🎨 **RTL Native:** Built-in Twig filters for Persian numbers, Jalali date conversion, and human-readable time differences.
- 🏗️ **Clean Architecture:** Implements the Manager + Driver pattern, Dependency Injection (Container), and a robust Routing system.

## 📋 Requirements

- PHP >= 8.2
- Extensions: `pdo`, `pdo_mysql`, `mbstring`, `json`, `openssl`, `gd` (for image processing)
- Composer (only to install Twig)
- MySQL 5.7+ / MariaDB 10.3+

## 🚀 Installation

Clone the repository and install the dependencies:

```bash
git clone https://github.com/heydar/anvil.git my-project
cd my-project
composer install
Configuration
Rename .env.example to .env and set your database credentials.

Configure your app settings in Config/app.php.

Point your web server to the public/ directory.

Local Development
Run the built-in PHP development server:

bash
php -S localhost:8000 -t public
⚡ Quick Start
1. Define a Route
Open routes/web.php and define your first route:

php
<?php
use Core\Request;
use Core\Response;

/** @var \Core\Router $router */

$router->get('/', function () {
    return Response::html('<h1>Welcome to Anvil!</h1>');
});
2. Create a Controller
Generate a new controller in App/Controllers:

php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use Core\Response;
use App\Models\User;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::where('is_active', true)->get();
        
        return $this->render('users/index.twig', [
            'users' => $users
        ]);
    }
}
3. Interact with the Database
Using the built-in ORM is a breeze:

php
use App\Models\User;

// Create a user
$user = User::create(['name' => 'John Doe', 'email' => 'john@example.com']);

// Find by ID
$user = User::find(1);

// Query with conditions
$activeUsers = User::where('is_active', true)->get();
📁 Directory Structure
text
my-project/
├── App/                  # Your application logic (Controllers, Models, Views)
├── Core/                 # The framework's core engine (Do not modify)
├── Config/               # Configuration files
├── public/               # Entry point (index.php) and static assets
├── routes/               # Route definitions
├── Storage/              # Logs, cache, and uploads
├── tests/                # Automated testing suite
└── vendor/               # Composer dependencies
🧪 Testing
Anvil is heavily test-driven. You can run the entire test suite to ensure everything is working perfectly:

bash
php tests/run-all.php
📚 Documentation
For an in-depth guide on routing, middleware, ORM, views, and security, please refer to the official Anvil Documentation.

🤝 Contributing
Contributions are welcome! Please feel free to submit a Pull Request. For major changes, please open an issue first to discuss what you would like to change.

Fork the Project

Create your Feature Branch (git checkout -b feature/AmazingFeature)

Commit your Changes (git commit -m 'Add some AmazingFeature')

Push to the Branch (git push origin feature/AmazingFeature)

Open a Pull Request

📄 License
Distributed under the MIT License. See LICENSE for more information.

Anvil Framework — Built with ❤️ for PHP Developers.