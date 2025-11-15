<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\Mailer;
use App\Models\User;

class AuthController extends Controller {
    public function showLogin() {
      
        $this->view('auth/login.php');
    }

    public function showRegister() {
        $this->view('auth/register.php');
    }

    public function register() {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo "Invalid email address.";
            return;
        }
        if (strlen($password) < 6) {
            echo "Password must be at least 6 characters.";
            return;
        }

        // Prevent duplicate registration
        $existing = User::findByEmail($email);
        if ($existing) {
            Session::set('flash', ['type' => 'error', 'message' => 'Email is already registered. Please login or use another email.']);
            header('Location: /register');
            exit;
        }

        // Handle optional avatar upload
        $avatarName = null;
        if (!empty($_FILES['avatar']['name'])) {
            $allowedExt = ['jpg', 'jpeg', 'png', 'gif'];
            $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExt)) {
                $uploadDir = __DIR__ . '/../../public/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $avatarName = time() . '_' . preg_replace("/[^a-zA-Z0-9_-]/", "", basename($_FILES['avatar']['name']));
                $targetFile = $uploadDir . $avatarName;
                if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile)) {
                    // If upload failed, clear avatarName
                    $avatarName = null;
                }
            }
        }

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        User::create($name, $email, $hashed, $avatarName);

        // send welcome email (Mailtrap for dev)
        Mailer::send($email, 'Welcome to AuthBoard', "Hello $name,\n\nThanks for registering at AuthBoard.");

        header('Location: /login');
    }

    public function login() {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = User::findByEmail($email);
        if ($user && password_verify($password, $user['password'])) {
            Session::set('user', [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'avatar' => $user['avatar'] ?? null,
            ]);
            header('Location: /dashboard');
            return;
        }

        echo 'Invalid credentials.';
    }

    public function logout(): void
    {
        Session::destroy();
        header('Location: /login');
    }
}
