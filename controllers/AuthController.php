<?php

class AuthController extends Controller
{

    public function middleware()
    {
        return [
            'login' => [],
            'logout' => ['__auth']
        ];
    }



    public function login()
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if (!CSRF::validate($_POST['csrf_token'] ?? '')) {
                $this->view('auth.login', ['error' => 'Invalid security token. Please refresh the page.']);
                return;
            }

            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                $this->view('auth.login', ['error' => 'Email and password are required', 'email' => $email]);
                return;
            }

            $lockSeconds = Auth::lockoutSeconds($email);
            if ($lockSeconds > 0) {
                $minutes = (int)ceil($lockSeconds / 60);
                $this->view('auth.login', [
                    'error' => "Too many failed attempts. Try again in {$minutes} minute(s).",
                    'email' => $email
                ]);
                return;
            }

            if (Auth::attempt($email, $password)) {
                Auth::recordLoginAttempt($email, true);
                Auth::clearLoginAttempts($email);
                $this->redirect('dashboard');
            } else {
                Auth::recordLoginAttempt($email, false);
                $this->view('auth.login', ['error' => 'Invalid login credentials', 'email' => $email]);
            }
        } else {
            $this->view('auth.login');
        }
    }


    public function logout()
    {
        Auth::logout();
        $this->redirect('auth/login');
    }
}
