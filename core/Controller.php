<?php

class Controller
{
    public function middleware()
    {
        return [];
    }

    protected function view($view, $data = [])
    {
        extract($data);

        $veiwfile = VIEWS_PATH . str_replace('.', DS, $view) . '.php';
        if (!file_exists($veiwfile)) {
            die(" File: " . $veiwfile . " Not Found");
        }

        require VIEWS_PATH . 'layouts' . DS . 'header.php';

        if (Auth::check()) {
            require VIEWS_PATH . 'layouts' . DS . 'sidebar.php';
        }

        require $veiwfile;

        require VIEWS_PATH . 'layouts' . DS . 'footer.php';
    }

    protected function plain($view, $data = [])
    {
        extract($data);

        $viewfile = VIEWS_PATH . str_replace('.', DS, $view) . '.php';
        if (!file_exists($viewfile)) {
            die(" File: " . $viewfile . " Not Found");
        }

        require $viewfile;
    }


    protected function json($data, $statuscode = 200)
    {
        http_response_code($statuscode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }

    protected function redirect($url)
    {
        header('Location:' . BASE_URL . $url);
        exit;
    }

    /**
     * Standard success envelope for JSON actions
     */
    protected function jsonOk($data = [], $statuscode = 200)
    {
        $this->json(array_merge(['success' => true], $data), $statuscode);
    }

    /**
     * Standard error envelope for JSON actions
     */
    protected function jsonError($message, $statuscode = 400)
    {
        $this->json(['success' => false, 'error' => $message], $statuscode);
    }

    protected function isAjax()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}
