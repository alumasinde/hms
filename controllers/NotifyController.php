<?php
// controllers/NotifyController.php
// Staff notification inbox.

class NotifyController extends Controller
{
    public function middleware()
    {
        return [
            'list' => ['__auth'],
            'read' => ['__auth'],
            'readAll' => ['__auth'],
        ];
    }

    public function list()
    {
        $this->view('notify.list', [
            'notifications' => Notify::unreadForUser(Auth::id(), $_SESSION['organization_id'])
        ]);
    }

    public function read($id)
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('notify/list');
        }
        $id = validateId($id, 'notify/list');
        Notify::markRead($id, Auth::id());
        $this->redirect('notify/list');
    }

    public function readAll()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('notify/list');
        }
        Notify::markAllRead(Auth::id(), $_SESSION['organization_id']);
        $this->redirect('notify/list');
    }
}
