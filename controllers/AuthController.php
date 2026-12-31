<?php

class AuthController extends Controller
{

    public function middleware()
    {
        return [
            'login' => [],
            'logout' => [ROLE_ADMIN, ROLE_DOCTOR, ROLE_PHARMACIST, ROLE_SECRETARY]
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

            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';

            $email_safe = htmlspecialchars(trim($email));
            $password_safe = htmlspecialchars(trim($password));

            if (empty($email_safe) || empty($password_safe)) {
                $this->view('auth.login', ['error' => 'Email and password are required']);
                return;
            }

            if (Auth::attempt($email_safe, $password_safe)) {
                $this->redirect('dashboard');
            } else {
                $this->view('auth.login', ['error' => 'Invalid login credentials']);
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
